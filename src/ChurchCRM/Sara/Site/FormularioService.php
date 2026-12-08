<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\model\ChurchCRM\ListOptionQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\RespostaDoSite;
use ChurchCRM\model\ChurchCRM\RespostaDoSiteQuery;
use ChurchCRM\model\ChurchCRM\VolunteerMinistryQuery;
use ChurchCRM\Sara\Celulas\CelulaService;
use ChurchCRM\Sara\Consolidacao\ConsolidacaoService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Pessoa\DadosPessoaisService;
use ChurchCRM\Service\RateLimiter;
use ChurchCRM\Utils\KeyManagerUtils;
use InvalidArgumentException;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Formulários do site público: recebe o que o visitante enviou, guarda como mensagem da igreja
 * e deixa a equipe atender, cadastrar a pessoa ou apagar. Nenhuma mensagem vira cadastro sozinha:
 * quem decide é a equipe, para que um envio falso não entre na lista de pessoas.
 */
final class FormularioService
{
    public const TIPOS = ['visitante', 'oracao', 'contato', 'ministerio', 'celula'];
    public const NOVA = 'nova';
    public const ATENDIDA = 'atendida';

    /** Um robô preenche e envia em menos tempo que isso. */
    private const SEGUNDOS_MINIMOS = 3;
    private const VALIDADE_DO_TOKEN = 86400;
    private const ENVIOS_POR_ENDERECO = 5;
    private const JANELA_DE_ENVIOS = 600;

    /** Nome de cada formulário, no painel e nas mensagens. */
    public static function nome(string $tipo): string
    {
        return match ($tipo) {
            'visitante' => gettext('Sou visitante'),
            'oracao' => gettext('Pedido de oração'),
            'contato' => gettext('Contato'),
            'ministerio' => gettext('Quero servir'),
            'celula' => gettext('Quero participar de uma célula'),
            default => $tipo,
        };
    }

    /** Marca de tempo assinada que vai escondida no formulário. */
    public static function token(?int $agora = null): string
    {
        $agora ??= time();

        return $agora . '.' . self::assinatura((string) $agora);
    }

    /**
     * Confere os sinais de envio automático: o campo escondido preenchido, o token adulterado,
     * vencido ou rápido demais.
     */
    public static function pareceRobo(array $dados, ?int $agora = null): bool
    {
        $agora ??= time();
        if (trim((string) ($dados['site'] ?? '')) !== '') {
            return true;
        }
        $partes = explode('.', (string) ($dados['token'] ?? ''), 2);
        if (count($partes) !== 2 || !ctype_digit($partes[0]) || !hash_equals(self::assinatura($partes[0]), $partes[1])) {
            return true;
        }
        $idade = $agora - (int) $partes[0];

        return $idade < self::SEGUNDOS_MINIMOS || $idade > self::VALIDADE_DO_TOKEN;
    }

    /** Conta o envio do endereço de rede; false quando ele já mandou demais na janela. */
    public static function dentroDoLimite(): bool
    {
        return (new RateLimiter('site-formulario.ip', self::ENVIOS_POR_ENDERECO, self::JANELA_DE_ENVIOS))
            ->attempt(RateLimiter::clientIpKey());
    }

    /**
     * Valida e normaliza um envio. Lança InvalidArgumentException com a mensagem para o visitante.
     *
     * @param list<int> $ministerios ministérios ativos da igreja, para o formulário "Quero servir"
     * @param list<int> $celulas     células do site, para o formulário "Quero participar de uma célula"
     *
     * @return array{tipo: string, nome: string, email: string, telefone: string, mensagem: string, dados: array<string, mixed>}
     */
    public static function validar(string $tipo, array $dados, array $ministerios = [], array $celulas = []): array
    {
        if (!in_array($tipo, self::TIPOS, true)) {
            throw new InvalidArgumentException(gettext('Formulário desconhecido.'));
        }
        $nome = self::texto($dados['nome'] ?? '', 120);
        $email = self::texto($dados['email'] ?? '', 150);
        $telefone = self::texto($dados['telefone'] ?? '', 30);
        $mensagem = self::texto($dados['mensagem'] ?? '', 5000, true);

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException(gettext('Confira o e-mail: ele parece incompleto.'));
        }
        $digitos = strlen(preg_replace('/\D/', '', $telefone) ?? '');
        if ($telefone !== '' && ($digitos < 8 || $digitos > 15)) {
            throw new InvalidArgumentException(gettext('Confira o telefone, com DDD.'));
        }
        if ($tipo !== 'oracao' && $nome === '') {
            throw new InvalidArgumentException(gettext('Diga seu nome.'));
        }
        if ($tipo !== 'oracao' && $email === '' && $telefone === '') {
            throw new InvalidArgumentException(gettext('Deixe um telefone ou e-mail para a gente responder.'));
        }
        if (in_array($tipo, ['oracao', 'contato'], true) && $mensagem === '') {
            throw new InvalidArgumentException($tipo === 'oracao' ? gettext('Escreva o seu pedido de oração.') : gettext('Escreva a sua mensagem.'));
        }
        if (!DadosPessoaisService::consentiu($dados['consentimento'] ?? null)) {
            throw new InvalidArgumentException(gettext('Para enviar, marque que concorda com o uso dos seus dados.'));
        }

        $extras = [];
        if ($tipo === 'visitante') {
            $extras['comoConheceu'] = self::texto($dados['comoConheceu'] ?? '', 200);
        } elseif ($tipo === 'oracao') {
            $extras['privado'] = DadosPessoaisService::consentiu($dados['privado'] ?? null);
        } elseif ($tipo === 'ministerio') {
            $ministerio = (int) ($dados['ministerio'] ?? 0);
            if (!in_array($ministerio, $ministerios, true)) {
                throw new InvalidArgumentException(gettext('Escolha um ministério.'));
            }
            $extras['ministerio'] = $ministerio;
        } elseif ($tipo === 'celula') {
            $celula = (int) ($dados['celula'] ?? 0);
            if ($celula !== 0 && !in_array($celula, $celulas, true)) {
                throw new InvalidArgumentException(gettext('Escolha uma célula da lista.'));
            }
            $extras['celula'] = $celula;
            $extras['bairro'] = self::texto($dados['bairro'] ?? '', 80);
        }

        return ['tipo' => $tipo, 'nome' => $nome, 'email' => $email, 'telefone' => $telefone, 'mensagem' => $mensagem, 'dados' => array_filter($extras, static fn ($v): bool => $v !== '' && $v !== false && $v !== 0)];
    }

    /** Recebe um envio do site da igreja. */
    public function receber(int $igrejaId, string $tipo, array $dados, string $pagina): RespostaDoSite
    {
        $ministerios = [];
        if ($tipo === 'ministerio') {
            $ministerios = array_map('intval', IgrejaContexto::semFiltro(fn () => VolunteerMinistryQuery::create()
                ->filterByIgrejaId($igrejaId)
                ->filterByActive(true)
                ->select(['Id'])
                ->find()
                ->toArray()));
        }
        $celulas = $tipo === 'celula' ? array_column((new CelulaService())->noSite($igrejaId), 'nome', 'id') : [];
        $valido = self::validar($tipo, $dados, $ministerios, array_keys($celulas));
        if ($tipo === 'celula' && isset($valido['dados']['celula'])) {
            $valido['dados']['celulaNome'] = $celulas[$valido['dados']['celula']];
        }
        if ($tipo === 'ministerio') {
            $ministerio = IgrejaContexto::semFiltro(fn () => VolunteerMinistryQuery::create()->findPk($valido['dados']['ministerio']));
            $valido['dados']['ministerioNome'] = (string) $ministerio?->getName();
        }
        $agora = new \DateTimeImmutable();
        $resposta = (new RespostaDoSite())
            ->setIgrejaId($igrejaId)
            ->setTipo($tipo)
            ->setNome($valido['nome'] ?: null)
            ->setEmail($valido['email'] ?: null)
            ->setTelefone($valido['telefone'] ?: null)
            ->setMensagem($valido['mensagem'] ?: null)
            ->setDados($valido['dados'] === [] ? null : json_encode($valido['dados'], JSON_UNESCAPED_UNICODE))
            ->setPagina(mb_substr($pagina, 0, 200) ?: null)
            ->setStatus(self::NOVA)
            ->setConsentimentoEm($agora)
            ->setCriadoEm($agora);
        $resposta->save();

        return $resposta;
    }

    /** @return list<RespostaDoSite> */
    public function lista(int $igrejaId, string $tipo = '', string $status = ''): array
    {
        $consulta = RespostaDoSiteQuery::create()->filterByIgrejaId($igrejaId);
        if (in_array($tipo, self::TIPOS, true)) {
            $consulta->filterByTipo($tipo);
        }
        if (in_array($status, [self::NOVA, self::ATENDIDA], true)) {
            $consulta->filterByStatus($status);
        }

        return iterator_to_array(IgrejaContexto::semFiltro(fn () => $consulta->orderByCriadoEm(Criteria::DESC)->orderById(Criteria::DESC)->limit(500)->find()), false);
    }

    /** @return array<string, int> mensagens novas por formulário */
    public function novas(int $igrejaId): array
    {
        $contagem = array_fill_keys(self::TIPOS, 0);
        foreach ($this->lista($igrejaId, '', self::NOVA) as $resposta) {
            $contagem[(string) $resposta->getTipo()] = ($contagem[(string) $resposta->getTipo()] ?? 0) + 1;
        }

        return $contagem;
    }

    public function resposta(int $igrejaId, int $id): ?RespostaDoSite
    {
        return IgrejaContexto::semFiltro(fn () => RespostaDoSiteQuery::create()->filterByIgrejaId($igrejaId)->findPk($id));
    }

    public function marcar(int $igrejaId, int $id, string $status, ?int $usuarioId): RespostaDoSite
    {
        $resposta = $this->resposta($igrejaId, $id) ?? throw new InvalidArgumentException(gettext('Mensagem não encontrada.'));
        if (!in_array($status, [self::NOVA, self::ATENDIDA], true)) {
            throw new InvalidArgumentException(gettext('Situação inválida.'));
        }
        $atendida = $status === self::ATENDIDA;
        $resposta->setStatus($status)
            ->setAtendidoEm($atendida ? new \DateTimeImmutable() : null)
            ->setAtendidoPor($atendida ? $usuarioId : null)
            ->save();

        return $resposta;
    }

    /**
     * Cadastra quem mandou a mensagem como pessoa da igreja, com a classificação de visitante.
     * Quem já tem cadastro com o mesmo e-mail na igreja é só ligado à mensagem. Quem preencheu o
     * formulário de visitante entra no acompanhamento da consolidação.
     */
    public function cadastrarPessoa(int $igrejaId, int $id, int $usuarioId): Person
    {
        $resposta = $this->resposta($igrejaId, $id) ?? throw new InvalidArgumentException(gettext('Mensagem não encontrada.'));
        if ($resposta->getPessoaId() !== null) {
            $existente = IgrejaContexto::semFiltro(fn () => PersonQuery::create()->findPk($resposta->getPessoaId()));
            if ($existente !== null) {
                return $existente;
            }
        }
        $nome = trim((string) $resposta->getNome());
        if ($nome === '') {
            throw new InvalidArgumentException(gettext('A mensagem não tem nome para cadastrar.'));
        }
        $email = (string) ($resposta->getEmail() ?? '');
        $pessoa = $email === '' ? null : IgrejaContexto::semFiltro(fn () => PersonQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByEmail($email)
            ->findOne());
        if ($pessoa === null) {
            [$primeiro, $sobrenome] = self::partesDoNome($nome);
            $pessoa = (new Person())
                ->setIgrejaId($igrejaId)
                ->setFirstName($primeiro)
                ->setLastName($sobrenome)
                ->setEmail($email !== '' ? $email : null)
                ->setCellPhone($resposta->getTelefone())
                ->setClsId(self::classificacaoDeVisitante())
                ->setEnteredBy($usuarioId)
                ->setDateEntered(new \DateTime());
            DadosPessoaisService::registrarConsentimento($pessoa, true, DadosPessoaisService::ORIGEM_SITE);
            $pessoa->save();
        }
        $resposta->setPessoaId((int) $pessoa->getId())->save();
        if ($resposta->getTipo() === 'visitante') {
            (new ConsolidacaoService())->iniciar($igrejaId, $pessoa, $usuarioId, 'site', (int) $resposta->getId());
        } elseif ($resposta->getTipo() === 'celula') {
            $this->levarParaCelula($igrejaId, $resposta, $pessoa, $usuarioId);
        }

        return $pessoa;
    }

    /**
     * Quem pediu para participar de uma célula entra nela (quando escolheu uma) e na
     * consolidação, para a equipe e o líder darem as boas-vindas.
     */
    private function levarParaCelula(int $igrejaId, RespostaDoSite $resposta, Person $pessoa, int $usuarioId): void
    {
        $dados = json_decode((string) ($resposta->getDados() ?? ''), true);
        $celulas = new CelulaService();
        $celula = is_array($dados) && isset($dados['celula']) ? $celulas->celula($igrejaId, (int) $dados['celula']) : null;
        if ($celula !== null && $celula->getAtiva()) {
            $celulas->adicionarParticipante($celula, (int) $pessoa->getId());
        }
        $nota = $celula !== null
            ? sprintf(gettext('Pediu pelo site para participar de uma célula: %s.'), $celula->getNome())
            : gettext('Pediu pelo site ajuda para escolher uma célula.');
        (new ConsolidacaoService())->iniciar($igrejaId, $pessoa, $usuarioId, 'site', (int) $resposta->getId(), $nota);
    }

    public function excluir(int $igrejaId, int $id): bool
    {
        $resposta = $this->resposta($igrejaId, $id);
        if ($resposta === null) {
            return false;
        }
        $resposta->delete();

        return true;
    }

    /** @return array{0: string, 1: string} primeiro nome e o resto */
    public static function partesDoNome(string $nome): array
    {
        $partes = preg_split('/\s+/u', trim($nome), 2) ?: [''];

        return [$partes[0], $partes[1] ?? ''];
    }

    /** A classificação "Visitante" (ou "Guest", nas instalações em inglês); 0 quando não existe. */
    public static function classificacaoDeVisitante(): int
    {
        $opcao = ListOptionQuery::create()
            ->filterById(1)
            ->filterByOptionName(['Visitante', 'Guest'], Criteria::IN)
            ->findOne();

        return $opcao === null ? 0 : (int) $opcao->getOptionId();
    }

    private static function assinatura(string $valor): string
    {
        return substr(hash_hmac('sha256', 'site-formulario:' . $valor, (string) KeyManagerUtils::getTwoFASecretKey() . __DIR__), 0, 32);
    }

    private static function texto(mixed $valor, int $maximo, bool $varias = false): string
    {
        if (!is_string($valor)) {
            return '';
        }
        $valor = str_replace("\r\n", "\n", $valor);
        $valor = $varias ? trim(preg_replace('/\n{3,}/', "\n\n", $valor) ?? '') : trim(preg_replace('/\s+/u', ' ', $valor) ?? '');

        return mb_substr(strip_tags($valor), 0, $maximo);
    }
}
