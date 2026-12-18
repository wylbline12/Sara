<?php

namespace ChurchCRM\Sara\Revisao;

use ChurchCRM\model\ChurchCRM\CandidatoDaRevisao;
use ChurchCRM\model\ChurchCRM\CandidatoDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\HistoricoDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\RedeDiscipuladoQuery;
use ChurchCRM\model\ChurchCRM\RevisaoDeVidas;
use ChurchCRM\model\ChurchCRM\RevisaoDeVidasQuery;
use ChurchCRM\Sara\Brasil\Telefone;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use ChurchCRM\Sara\Site\FormularioService;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * O membro indica um amigo para a Revisão de Vidas pelo aplicativo. O amigo entra no funil como
 * "Indicado", com o líder (discipulador) de quem indicou para acompanhar; sem discipulador, fica
 * para a secretaria e o pastor distribuírem.
 */
final class IndicacaoDoMembroService
{
    public const TIPO = 'app';

    public function __construct(private readonly RevisaoDeVidasService $revisao = new RevisaoDeVidasService())
    {
    }

    /**
     * Confere o que o membro digitou e devolve os erros por campo.
     *
     * @return array<string, string>
     */
    public static function validar(array $dados): array
    {
        $erros = [];
        if (mb_strlen(trim((string) ($dados['nome'] ?? ''))) < 3) {
            $erros['nome'] = gettext('Escreva o nome do seu amigo.');
        }
        if (Telefone::internacional((string) ($dados['telefone'] ?? '')) === null) {
            $erros['telefone'] = gettext('Escreva o celular com DDD, para o líder entrar em contato.');
        }

        return $erros;
    }

    /** Revisões que ainda recebem indicações: não encerradas e que ainda não começaram. */
    public function abertas(string $hoje): array
    {
        return EscopoDeRede::semFiltro(fn (): array => iterator_to_array(RevisaoDeVidasQuery::create()
            ->filterByEncerrado(false)
            ->filterByInicio($hoje, Criteria::GREATER_THAN)
            ->orderByInicio()
            ->find(), false));
    }

    public function liderDe(int $pessoaId): ?int
    {
        $linha = RedeDiscipuladoQuery::create()->filterByDiscipuloId($pessoaId)->findOne();

        return $linha !== null ? (int) $linha->getDiscipuladorId() : null;
    }

    /**
     * @return array{candidato: ?CandidatoDaRevisao, erros: array<string, string>}
     */
    public function indicar(RevisaoDeVidas $evento, Person $membro, array $dados, string $hoje): array
    {
        $erros = self::validar($dados);
        if ($evento->getEncerrado() || $evento->getInicio('Y-m-d') <= $hoje) {
            $erros['revisao'] = gettext('Esta Revisão não está recebendo indicações.');
        }
        if ($erros !== []) {
            return ['candidato' => null, 'erros' => $erros];
        }

        return EscopoDeRede::semFiltro(function () use ($evento, $membro, $dados): array {
            $telefone = (string) Telefone::internacional((string) $dados['telefone']);
            $amigo = $this->pessoaComTelefone((int) $membro->getIgrejaId(), $telefone)
                ?? $this->cadastrar($membro, trim((string) $dados['nome']), trim((string) $dados['telefone']));
            if ((int) $amigo->getId() === (int) $membro->getId()) {
                return ['candidato' => null, 'erros' => ['nome' => gettext('Indique outra pessoa: você mesmo fala com o seu líder.')]];
            }
            if (CandidatoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->filterByPessoaId((int) $amigo->getId())->exists()) {
                return ['candidato' => null, 'erros' => ['nome' => gettext('Esta pessoa já foi indicada para esta Revisão. O líder já está cuidando dela.')]];
            }
            $candidato = $this->revisao->indicar($evento, (int) $amigo->getId(), $this->liderDe((int) $membro->getId()) ?? 0, (int) $membro->getId());
            $nota = trim((string) ($dados['nota'] ?? ''));
            $this->revisao->registrar(
                $candidato,
                self::TIPO,
                sprintf(gettext('Indicado pelo aplicativo por %s.'), trim($membro->getFirstName() . ' ' . $membro->getLastName())) . ($nota !== '' ? ' ' . mb_substr($nota, 0, 500) : ''),
                (int) $membro->getId()
            );

            return ['candidato' => $candidato, 'erros' => []];
        });
    }

    /**
     * As indicações que o membro fez, com o nome do amigo e a etapa em que ele está.
     *
     * @return list<array{nome: string, revisao: string, etapa: string, desistiu: bool}>
     */
    public function minhas(int $membroId): array
    {
        return EscopoDeRede::semFiltro(function () use ($membroId): array {
            $ids = array_map('intval', HistoricoDaRevisaoQuery::create()->filterByTipo(self::TIPO)->filterByAutorId($membroId)->select(['CandidatoId'])->find()->toArray());
            if ($ids === []) {
                return [];
            }
            $lista = [];
            foreach (CandidatoDaRevisaoQuery::create()->filterById($ids, Criteria::IN)->orderByCriadoEm(Criteria::DESC)->find() as $candidato) {
                $pessoa = IgrejaContexto::semFiltro(fn () => PersonQuery::create()->findPk((int) $candidato->getPessoaId()));
                $evento = RevisaoDeVidasQuery::create()->findPk((int) $candidato->getRevisaoId());
                $lista[] = [
                    'nome' => $pessoa !== null ? trim($pessoa->getFirstName() . ' ' . $pessoa->getLastName()) : '',
                    'revisao' => $evento !== null ? (string) $evento->getNome() : '',
                    'etapa' => RevisaoDeVidasService::nomeDaEtapa((string) $candidato->getEtapa()),
                    'desistiu' => (bool) $candidato->getDesistiu(),
                ];
            }

            return $lista;
        });
    }

    private function pessoaComTelefone(int $igrejaId, string $internacional): ?Person
    {
        $final = substr($internacional, -4);
        $parecidos = IgrejaContexto::semFiltro(fn () => PersonQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByCellPhone('%' . $final . '%', Criteria::LIKE)
            ->find());
        foreach ($parecidos as $pessoa) {
            if (Telefone::internacional((string) $pessoa->getCellPhone()) === $internacional) {
                return $pessoa;
            }
        }

        return null;
    }

    private function cadastrar(Person $membro, string $nome, string $telefone): Person
    {
        [$primeiro, $sobrenome] = FormularioService::partesDoNome($nome);
        $pessoa = (new Person())
            ->setIgrejaId((int) $membro->getIgrejaId())
            ->setFirstName(mb_substr($primeiro, 0, 50))
            ->setLastName(mb_substr($sobrenome, 0, 50))
            ->setCellPhone(mb_substr($telefone, 0, 30))
            ->setClsId(FormularioService::classificacaoDeVisitante())
            ->setEnteredBy((int) $membro->getId())
            ->setDateEntered(new \DateTime());
        $pessoa->save();

        return $pessoa;
    }
}
