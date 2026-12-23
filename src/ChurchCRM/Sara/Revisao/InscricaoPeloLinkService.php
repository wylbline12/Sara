<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Revisao;

use ChurchCRM\model\ChurchCRM\CandidatoDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\FichaDaRevisao;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\RevisaoDeVidas;
use ChurchCRM\Sara\Brasil\Telefone;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Pessoa\DadosPessoaisService;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use ChurchCRM\Sara\Site\FormularioService;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * A inscrição aberta da Revisão de Vidas, como a de um evento: a igreja divulga um link só e quem
 * quer ir se inscreve e preenche a ficha. A pessoa entra no funil já na etapa "ficha", com o
 * discipulador dela para acompanhar; quem não tem discipulador fica para a secretaria distribuir.
 */
final class InscricaoPeloLinkService
{
    public const TIPO = 'link';

    public function __construct(private readonly RevisaoDeVidasService $revisao = new RevisaoDeVidasService())
    {
    }

    /** Por que o link não aceita inscrições agora, ou null quando aceita. */
    public static function motivoDeFechada(bool $encerrado, string $inicio, ?string $inscricoesAte, ?int $vagasRestantes, string $hoje): ?string
    {
        if ($encerrado) {
            return gettext('As inscrições desta Revisão estão encerradas.');
        }
        if ($inscricoesAte !== null && $inscricoesAte !== '' ? $hoje > $inscricoesAte : $hoje >= $inicio) {
            return gettext('O prazo de inscrição desta Revisão terminou. Fale com o seu líder.');
        }
        if ($vagasRestantes === 0) {
            return gettext('As vagas desta Revisão acabaram. Fale com o seu líder para entrar na lista de espera.');
        }

        return null;
    }

    /**
     * Confere nome e celular de quem se inscreve.
     *
     * @throws \InvalidArgumentException
     *
     * @return array{nome: string, celular: string, convidou: string}
     */
    public static function validarContato(array $dados): array
    {
        $nome = is_string($dados['nome'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $dados['nome']) ?? '') : '';
        $celular = is_string($dados['celular'] ?? null) ? trim($dados['celular']) : '';
        if (mb_strlen($nome) < 3 || !str_contains($nome, ' ')) {
            throw new \InvalidArgumentException(gettext('Escreva seu nome e sobrenome.'));
        }
        if (Telefone::internacional($celular) === null) {
            throw new \InvalidArgumentException(gettext('Escreva seu celular com DDD.'));
        }
        $convidou = is_string($dados['convidou'] ?? null) ? trim($dados['convidou']) : '';

        return ['nome' => mb_substr($nome, 0, 100), 'celular' => mb_substr($celular, 0, 30), 'convidou' => mb_substr($convidou, 0, 100)];
    }

    public function motivoDeFechadaDa(RevisaoDeVidas $evento, string $hoje): ?string
    {
        $vagas = $evento->getVagas() === null ? null : (int) $evento->getVagas();

        return self::motivoDeFechada(
            (bool) $evento->getEncerrado(),
            (string) $evento->getInicio('Y-m-d'),
            $evento->getInscricoesAte('Y-m-d'),
            RevisaoDeVidasService::vagasRestantes($vagas, $this->revisao->inscritos($evento)),
            $hoje
        );
    }

    /**
     * Inscreve pelo link: acha a pessoa pelo celular (ou cadastra), põe no funil e grava a ficha.
     * Devolve a ficha, cujo código abre o pagamento e, depois, o QR Code do check-in.
     *
     * @throws \InvalidArgumentException
     */
    public function inscrever(RevisaoDeVidas $evento, array $dados, string $hoje): FichaDaRevisao
    {
        $motivo = $this->motivoDeFechadaDa($evento, $hoje);
        if ($motivo !== null) {
            throw new \InvalidArgumentException($motivo);
        }
        $contato = self::validarContato($dados);
        $dados['telefone'] = $contato['celular'];
        FichaDaRevisaoService::validar($dados, $hoje);

        return EscopoDeRede::semFiltro(function () use ($evento, $dados, $contato): FichaDaRevisao {
            $internacional = (string) Telefone::internacional($contato['celular']);
            $pessoa = $this->pessoaComCelular($internacional) ?? $this->cadastrar($contato['nome'], $contato['celular'], $dados['email'] ?? '');
            $candidato = CandidatoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->filterByPessoaId((int) $pessoa->getId())->findOne();
            $fichas = new FichaDaRevisaoService($this->revisao);
            if ($candidato === null) {
                $candidato = $this->revisao->indicar($evento, (int) $pessoa->getId(), $this->discipuladorDe((int) $pessoa->getId()), 0);
                $nota = gettext('Inscreveu-se pelo link da Revisão.');
                if ($contato['convidou'] !== '') {
                    $nota .= ' ' . sprintf(gettext('Quem convidou: %s.'), $contato['convidou']);
                }
                $this->revisao->registrar($candidato, self::TIPO, $nota, 0);
            } elseif ($fichas->fichaDo($candidato)?->getPreenchidaEm() !== null) {
                throw new \InvalidArgumentException(gettext('Já recebemos uma inscrição com este celular. Use o link que você recebeu depois de se inscrever, ou fale com o seu líder.'));
            } elseif ($candidato->getDesistiu()) {
                $this->revisao->reabrir($candidato, 0);
            }
            $ficha = $fichas->linkDa($candidato);
            $fichas->preencher($ficha, $candidato, $dados, 0);

            return $ficha;
        });
    }

    private function discipuladorDe(int $pessoaId): int
    {
        return (int) ((new IndicacaoDoMembroService($this->revisao))->liderDe($pessoaId) ?? 0);
    }

    private function pessoaComCelular(string $internacional): ?Person
    {
        $parecidos = IgrejaContexto::semFiltro(fn () => PersonQuery::create()
            ->filterByIgrejaId(IgrejaContexto::id())
            ->filterByCellPhone('%' . substr($internacional, -4) . '%', Criteria::LIKE)
            ->find());
        foreach ($parecidos as $pessoa) {
            if (Telefone::internacional((string) $pessoa->getCellPhone()) === $internacional) {
                return $pessoa;
            }
        }

        return null;
    }

    private function cadastrar(string $nome, string $celular, mixed $email): Person
    {
        [$primeiro, $sobrenome] = FormularioService::partesDoNome($nome);
        $email = is_string($email) ? trim($email) : '';
        $pessoa = (new Person())
            ->setIgrejaId(IgrejaContexto::id())
            ->setFirstName(mb_substr($primeiro, 0, 50))
            ->setLastName(mb_substr($sobrenome, 0, 50))
            ->setCellPhone($celular)
            ->setEmail(filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? mb_substr($email, 0, 100) : null)
            ->setClsId(FormularioService::classificacaoDeVisitante())
            ->setEnteredBy(0)
            ->setDateEntered(new \DateTime());
        DadosPessoaisService::registrarConsentimento($pessoa, true, DadosPessoaisService::ORIGEM_SITE);
        $pessoa->save();

        return $pessoa;
    }
}
