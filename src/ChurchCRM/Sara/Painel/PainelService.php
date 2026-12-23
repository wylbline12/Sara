<?php

namespace ChurchCRM\Sara\Painel;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\AcompanhamentoQuery;
use ChurchCRM\model\ChurchCRM\CelulaQuery;
use ChurchCRM\model\ChurchCRM\DepositQuery;
use ChurchCRM\model\ChurchCRM\EventQuery;
use ChurchCRM\model\ChurchCRM\FamilyQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\PledgeQuery;
use ChurchCRM\model\ChurchCRM\RelatorioDaCelulaQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\model\ChurchCRM\VolunteerAssignmentQuery;
use ChurchCRM\model\ChurchCRM\VolunteerMinistryQuery;
use ChurchCRM\model\ChurchCRM\VolunteerOccurrenceQuery;
use ChurchCRM\Sara\Celulas\CelulaService;
use ChurchCRM\Sara\Consolidacao\ConsolidacaoService;
use ChurchCRM\Sara\Financeiro\ConciliacaoService;
use ChurchCRM\Sara\Financeiro\FinanceiroService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use ChurchCRM\Sara\Rede\RedeDeDiscipulado;
use ChurchCRM\Sara\Revisao\RevisaoDeVidasService;
use ChurchCRM\Service\DashboardService;
use ChurchCRM\Service\PersonService;
use ChurchCRM\Utils\CurrencyFormatter;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Volunteer\Service\VolunteerAssignmentService;
use ChurchCRM\Volunteer\Service\VolunteerAuthorizationService;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Painel de início por papel. Cada papel tem os seus cartões, e cada cartão só aparece para quem
 * tem a permissão de ver o que ele conta. As consultas pelo ORM passam pelos filtros da igreja e
 * do ramo da rede (EscopoDeRede); as poucas consultas diretas filtram a igreja e o ramo à mão.
 *
 * Um cartão é de um destes tipos:
 * - indicador: um número com uma nota (valor, nota, url, variacao);
 * - lista: itens com nome, nota e selo (itens, vazio, link);
 * - barras: um gráfico de barras simples (barras, vazio, nota, link).
 */
class PainelService
{
    public const PAPEIS = ['pastor', 'lider', 'secretaria', 'tesouraria'];

    private const DIAS_ESCALA = 14;
    private const DIAS_NOVOS = 30;
    private const DIAS_ANIVERSARIO = 7;
    private const DIAS_EVENTOS = 14;
    private const DIAS_CONTAS = 7;
    private const LIMITE_LISTA = 6;
    private const DIAS_TAXA = 90;
    private const DIAS_RECUSAS = 30;

    /** @var array<string, mixed> resultados já calculados nesta montagem */
    private array $memoria = [];

    /** @return array<string, string> papel => rótulo, só os que o usuário pode abrir */
    public static function papeisDe(User $user): array
    {
        $papeis = ['pastor' => gettext('Pastor')];
        if (self::lidera($user) || self::temEquipe($user)) {
            $papeis['lider'] = gettext('Líder');
        }
        if ($user->isAddRecordsEnabled() || $user->isEditRecordsEnabled()) {
            $papeis['secretaria'] = gettext('Secretaria');
        }
        if ($user->isFinanceEnabled()) {
            $papeis['tesouraria'] = gettext('Tesouraria');
        }

        return $papeis;
    }

    /** O papel pedido, se o usuário pode abri-lo; senão o que mais combina com as permissões dele. */
    public static function papelPara(User $user, ?string $pedido): string
    {
        $papeis = self::papeisDe($user);
        if ($pedido !== null && isset($papeis[$pedido])) {
            return $pedido;
        }
        if ($user->isAdmin()) {
            return 'pastor';
        }
        foreach (['tesouraria', 'lider', 'secretaria'] as $papel) {
            if (isset($papeis[$papel])) {
                return $papel;
            }
        }

        return 'pastor';
    }

    /**
     * Nome e tipo de cada cartão. O código de duas letras é o que fica salvo na ordem do usuário.
     *
     * @return array<string, array{id: string, tipo: string, titulo: string}>
     */
    public static function definicoes(): array
    {
        $i = static fn (string $id, string $titulo): array => ['id' => $id, 'tipo' => 'indicador', 'titulo' => $titulo];
        $l = static fn (string $id, string $titulo): array => ['id' => $id, 'tipo' => 'lista', 'titulo' => $titulo];
        $b = static fn (string $id, string $titulo): array => ['id' => $id, 'tipo' => 'barras', 'titulo' => $titulo];

        return [
            'pa' => $i('painelPessoasAtivas', gettext('Pessoas ativas')),
            'fq' => $i('painelFrequencia', gettext('Frequência')),
            'nc' => $i('painelNovosConvertidos', gettext('Novos convertidos')),
            'ce' => $i('painelCelulasAtivas', gettext('Células ativas')),
            'vg' => $i('painelVagasNasEscalas', gettext('Vagas nas escalas')),
            'nv' => $i('painelNovosCadastros', gettext('Novos cadastros')),
            'ev' => $i('painelEventosDaSemana', gettext('Eventos na semana')),
            'fs' => $b('painelFrequenciaPorSemana', gettext('Frequência por semana')),
            'cf' => $b('painelFunil', gettext('Consolidação em andamento')),
            'ln' => $l('painelPessoas', gettext('Novos cadastros')),
            'an' => $l('painelAniversarios', gettext('Aniversários da semana')),

            'eq' => $i('painelTamanhoDaEquipe', gettext('Minha equipe')),
            'tp' => $i('painelTotalDeTarefas', gettext('Tarefas pendentes')),
            'pe' => $i('painelTotalDeEventos', gettext('Próximos eventos')),
            'vi' => $i('painelVisitantes', gettext('Visitantes em acompanhamento')),
            'va' => $i('painelVagasAbertas', gettext('Vagas abertas')),
            'ar' => $i('painelAguardando', gettext('Aguardando resposta')),
            'tx' => $i('painelTaxa', gettext('Taxa de confirmação')),
            'rc' => $i('painelTotalDeRecusas', gettext('Recusas')),
            'me' => $l('painelEquipe', gettext('Minha equipe')),
            'ta' => $l('painelTarefas', gettext('Tarefas pendentes')),
            'px' => $l('painelProximosEventos', gettext('Próximos eventos')),
            'es' => $l('painelEscalas', gettext('Próximas escalas')),
            'lv' => $l('painelVagas', gettext('Vagas abertas')),
            'lr' => $l('painelRecusas', gettext('Recusas recentes')),
            'lg' => $l('painelCarga', gettext('Mais escalados no mês')),

            'rv' => $i('painelTotalARevisar', gettext('Cadastros a revisar')),
            'sl' => $i('painelSemLgpd', gettext('Sem consentimento LGPD')),
            'ab' => $i('painelTotalDeAniversarios', gettext('Aniversários na semana')),
            'pr' => $l('painelRevisar', gettext('Cadastros a revisar')),

            'en' => $i('painelEntradas', gettext('Entradas do mês')),
            'sa' => $i('painelSaidas', gettext('Saídas do mês')),
            'sd' => $i('painelSaldo', gettext('Saldo do mês')),
            'dz' => $i('painelDizimos', gettext('Dízimos do mês')),
            'cp' => $i('painelConciliacao', gettext('Conciliação pendente')),
            'cv' => $i('painelVencidas', gettext('Contas vencidas')),
            'da' => $i('painelDepositosAbertos', gettext('Depósitos abertos')),
            'fd' => $i('painelDoadores', gettext('Famílias doadoras')),
            'ld' => $l('painelDepositos', gettext('Depósitos recentes')),
            'cx' => $l('painelContas', gettext('Contas a pagar')),
            'xp' => $l('painelExtratos', gettext('Extratos a conciliar')),
            'ef' => $b('painelFundos', gettext('Entradas por fundo')),
        ];
    }

    /**
     * Os cartões do papel na ordem padrão, só os que o usuário pode ver.
     *
     * @return list<string>
     */
    public static function padrao(User $user, string $papel): array
    {
        $lidera = self::lidera($user);

        return match ($papel) {
            'lider' => array_merge(
                ['eq', 'tp', 'pe', 'vi'],
                $lidera ? ['va', 'ar', 'tx', 'rc'] : [],
                ['ta', 'me', 'px'],
                $lidera ? ['es', 'lv', 'lr', 'lg'] : []
            ),
            'secretaria' => ['rv', 'sl', 'ab', 'nv', 'pr', 'an'],
            'tesouraria' => ['en', 'sa', 'sd', 'dz', 'cp', 'cv', 'da', 'fd', 'ef', 'cx', 'ld', 'xp'],
            default => array_merge(
                ['pa', 'fq', 'nc', 'ce'],
                $lidera ? ['vg'] : [],
                ['nv', 'ev', 'fs', 'cf', 'ln', 'an'],
                $lidera ? ['es'] : []
            ),
        };
    }

    /**
     * Monta os cartões pedidos, na ordem pedida. Um cartão que não dá para montar fica de fora.
     *
     * @param list<string> $codigos
     *
     * @return list<array<string, mixed>>
     */
    public function cartoes(User $user, array $codigos): array
    {
        $definicoes = self::definicoes();
        $cartoes = [];
        foreach ($codigos as $codigo) {
            if (!isset($definicoes[$codigo])) {
                continue;
            }
            $dados = $this->cartao($user, $codigo);
            if ($dados !== null) {
                $cartoes[] = ['codigo' => $codigo] + $definicoes[$codigo] + $dados;
            }
        }

        return $cartoes;
    }

    /** @return array<string, mixed>|null */
    private function cartao(User $user, string $codigo): ?array
    {
        $raiz = SystemURLs::getRootPath();

        return match ($codigo) {
            'pa' => $this->pessoasAtivas(),
            'fq' => $this->cartaoFrequencia(),
            'nc' => $this->novosConvertidos($user),
            'ce' => $this->celulasAtivas(),
            'vg' => $this->indicador((string) $this->escalas($user)['totalVagas'], sprintf(gettext('próximos %d dias'), self::DIAS_ESCALA), $raiz . '/ministries/dashboard'),
            'nv' => $this->indicador((string) $this->novosQuery()->count(), sprintf(gettext('últimos %d dias'), self::DIAS_NOVOS), $raiz . '/people/list'),
            'ev' => $this->indicador((string) $this->eventosDaSemana(), gettext('próximos 7 dias'), $raiz . '/event/dashboard'),
            'fs' => $this->frequenciaPorSemana(),
            'cf' => $this->funilDeConsolidacao($user),
            'ln' => $this->novos(),
            'an' => $this->listaDeAniversarios(),

            'eq' => $this->tamanhoDaEquipe($user),
            'tp' => $this->totalDeTarefas($user),
            'pe' => $this->indicador((string) count($this->proximosEventos()), sprintf(gettext('próximos %d dias'), self::DIAS_EVENTOS), $raiz . '/event/dashboard'),
            'vi' => $this->visitantes($user),
            'va' => $this->indicador((string) $this->escalas($user)['totalVagas'], sprintf(gettext('próximos %d dias'), self::DIAS_ESCALA), $raiz . '/ministries/dashboard'),
            'ar' => $this->indicador((string) $this->escalas($user)['totalPendentes'], gettext('convites sem confirmação')),
            'tx' => $this->taxa($user),
            'rc' => $this->indicador((string) $this->respostas($user)['totalRecusas'], sprintf(gettext('últimos %d dias'), self::DIAS_RECUSAS)),
            'me' => $this->equipe($user),
            'ta' => $this->listaDeTarefas($user),
            'px' => $this->listaDeEventos(),
            'es' => $this->listaDeEscalas($user),
            'lv' => $this->listaDeVagas($user),
            'lr' => $this->listaDeRecusas($user),
            'lg' => $this->listaDeCarga($user),

            'rv' => $this->indicador((string) $this->totalARevisar(), gettext('vindos do autocadastro'), $raiz . '/people/self-register'),
            'sl' => $this->indicador((string) $this->semConsentimento(), gettext('pedir autorização')),
            'ab' => $this->indicador((string) count($this->aniversarios()), gettext('enviar mensagem')),
            'pr' => $this->aRevisar(),

            'en' => $this->entradas(),
            'sa' => $this->saidas(),
            'sd' => $this->saldo(),
            'dz' => $this->dizimos(),
            'cp' => $this->conciliacaoPendente(),
            'cv' => $this->vencidas(),
            'da' => $this->indicador((string) DepositQuery::create()->filterByClosed(false)->count(), gettext('conferir e fechar'), $raiz . '/finance/deposit/search'),
            'fd' => $this->indicador((string) $this->doadoresDoMes(), gettext('contribuíram este mês')),
            'ld' => $this->depositos(),
            'cx' => $this->contasAPagar(),
            'xp' => $this->extratos(),
            'ef' => $this->entradasPorFundo(),
            default => null,
        };
    }

    private static function lidera(User $user): bool
    {
        return $user->isVolunteerCoordinatorEnabled() || (new VolunteerAuthorizationService())->hasTeamAuthority($user);
    }

    /** Tem discípulos na rede ou lidera uma célula da igreja. */
    private static function temEquipe(User $user): bool
    {
        $eu = (int) $user->getPersonId();
        if ($eu <= 0) {
            return false;
        }
        try {
            return RedeDeDiscipulado::temDiscipulos($eu) || CelulaService::lideraNaIgrejaAtiva($eu);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @template T
     *
     * @param callable(): T $calculo
     *
     * @return T
     */
    private function lembrar(string $chave, callable $calculo): mixed
    {
        if (!array_key_exists($chave, $this->memoria)) {
            $this->memoria[$chave] = $calculo();
        }

        return $this->memoria[$chave];
    }

    /** @return array{valor: string, nota: string, url: ?string, variacao: ?float, alerta: bool} */
    private function indicador(string $valor, string $nota, ?string $url = null, ?float $variacao = null, bool $alerta = false): array
    {
        return ['valor' => $valor, 'nota' => $nota, 'url' => $url, 'variacao' => $variacao, 'alerta' => $alerta];
    }

    /**
     * @param list<array<string, mixed>> $itens
     *
     * @return array{itens: list<array<string, mixed>>, vazio: string, link: ?array{url: string, texto: string}}
     */
    private function lista(array $itens, string $vazio, ?string $url = null, ?string $texto = null): array
    {
        return ['itens' => $itens, 'vazio' => $vazio, 'link' => $url === null ? null : ['url' => $url, 'texto' => $texto ?? gettext('Ver todos')]];
    }

    private static function hoje(): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromInterface(DateTimeUtils::getStartOfToday());
    }

    // ------------------------------------------------------------------ pessoas

    /** Pessoas ativas, vivas e de família ativa: o mesmo recorte da contagem de pessoas do painel de Pessoas. */
    private function ativas(): PersonQuery
    {
        return PersonQuery::create()
            ->filterByActive()
            ->filterByLiving()
            ->useFamilyQuery(null, Criteria::LEFT_JOIN)
                ->filterByDateDeactivated(null, Criteria::ISNULL)
            ->endUse();
    }

    /** @return array<string, mixed> */
    private function pessoasAtivas(): array
    {
        $contagens = (new DashboardService())->getOverviewCounts();

        return $this->indicador((string) $contagens['People'], sprintf(gettext('%d famílias'), $contagens['families']), SystemURLs::getRootPath() . '/people/dashboard');
    }

    private function novosQuery(): PersonQuery
    {
        $desde = self::hoje()->modify('-' . self::DIAS_NOVOS . ' days');

        return $this->ativas()->filterByDateEntered($desde->format('Y-m-d H:i:s'), Criteria::GREATER_EQUAL);
    }

    /** @return array<string, mixed> */
    private function novos(): array
    {
        $itens = [];
        foreach ($this->novosQuery()->orderByDateEntered(Criteria::DESC)->limit(self::LIMITE_LISTA)->find() as $pessoa) {
            $itens[] = $this->itemPessoa($pessoa, sprintf(gettext('Cadastrado em %s'), $pessoa->getDateEntered('d/m')));
        }

        return $this->lista($itens, sprintf(gettext('Ninguém cadastrado nos últimos %d dias.'), self::DIAS_NOVOS), SystemURLs::getRootPath() . '/people/list');
    }

    private function totalARevisar(): int
    {
        return FamilyQuery::create()->filterByEnteredBy(Person::SELF_REGISTER)->filterByNeedsReview(true)->count()
            + PersonService::selfRegisteredPersonQuery()->filterByNeedsReview(true)->count();
    }

    /** @return array<string, mixed> */
    private function aRevisar(): array
    {
        $itens = [];
        $pessoas = PersonQuery::create()
            ->filterByNeedsReview(true)
            ->orderByDateEntered(Criteria::DESC)
            ->limit(self::LIMITE_LISTA)
            ->find();
        foreach ($pessoas as $pessoa) {
            $itens[] = $this->itemPessoa($pessoa, sprintf(gettext('Enviado em %s'), $pessoa->getDateEntered('d/m/Y')));
        }

        return $this->lista($itens, gettext('Nenhum autocadastro esperando revisão.'), SystemURLs::getRootPath() . '/people/self-register');
    }

    private function semConsentimento(): int
    {
        return $this->ativas()->filterByLgpdConsentimentoEm(null, Criteria::ISNULL)->count();
    }

    /** @return array<string, mixed> */
    private function itemPessoa(Person $pessoa, string $nota): array
    {
        return ['texto' => $pessoa->getFullName(), 'nota' => $nota, 'url' => $pessoa->getViewURI(), 'avatar' => self::iniciais($pessoa->getFullName())];
    }

    public static function iniciais(string $nome): string
    {
        $partes = preg_split('/\s+/', trim($nome)) ?: [];
        $primeira = $partes[0] ?? '';
        $ultima = count($partes) > 1 ? $partes[count($partes) - 1] : '';

        return mb_strtoupper(mb_substr($primeira, 0, 1) . mb_substr($ultima, 0, 1));
    }

    /**
     * Aniversários de hoje até daqui a uma semana, na ordem em que acontecem.
     *
     * @return list<array{nome: string, url: string, quando: string}>
     */
    private function aniversarios(): array
    {
        return $this->lembrar('aniversarios', function (): array {
            $hoje = self::hoje();
            $dias = [];
            for ($i = 0; $i < self::DIAS_ANIVERSARIO; $i++) {
                $dia = $hoje->modify('+' . $i . ' days');
                $dias[$dia->format('n-j')] = ['ordem' => $i, 'data' => $dia];
            }
            $meses = array_values(array_unique(array_map(static fn (array $d): int => (int) $d['data']->format('n'), $dias)));

            $encontrados = [];
            $pessoas = $this->ativas()
                ->filterByBirthMonth($meses, Criteria::IN)
                ->filterByBirthDay(null, Criteria::ISNOTNULL)
                ->find();
            foreach ($pessoas as $pessoa) {
                $chave = $pessoa->getBirthMonth() . '-' . $pessoa->getBirthDay();
                if (!isset($dias[$chave])) {
                    continue;
                }
                $encontrados[] = [
                    'ordem' => $dias[$chave]['ordem'],
                    'nome' => $pessoa->getFullName(),
                    'url' => $pessoa->getViewURI(),
                    'quando' => $this->quando($dias[$chave]['ordem'], $dias[$chave]['data']),
                ];
            }
            usort($encontrados, static fn (array $a, array $b): int => [$a['ordem'], $a['nome']] <=> [$b['ordem'], $b['nome']]);

            return array_map(static fn (array $a): array => ['nome' => $a['nome'], 'url' => $a['url'], 'quando' => $a['quando']], $encontrados);
        });
    }

    /** @return array<string, mixed> */
    private function listaDeAniversarios(): array
    {
        $itens = array_map(
            static fn (array $a): array => ['texto' => $a['nome'], 'url' => $a['url'], 'icone' => 'fa-cake-candles', 'valor' => $a['quando']],
            $this->aniversarios()
        );

        return $this->lista($itens, gettext('Nenhum aniversário nos próximos 7 dias.'));
    }

    private function quando(int $daquiA, \DateTimeInterface $data): string
    {
        if ($daquiA === 0) {
            return gettext('hoje');
        }
        if ($daquiA === 1) {
            return gettext('amanhã');
        }

        return $this->diaDaSemana($data) . ', ' . $data->format('d/m');
    }

    private function diaDaSemana(\DateTimeInterface $data): string
    {
        $nomes = [gettext('domingo'), gettext('segunda'), gettext('terça'), gettext('quarta'), gettext('quinta'), gettext('sexta'), gettext('sábado')];

        return $nomes[(int) $data->format('w')];
    }

    // ------------------------------------------------------------------ frequência, células e consolidação

    /**
     * Presenças nos eventos e nas células da igreja ativa nos últimos dias. É uma consulta direta
     * (o UNION não cabe no ORM): a igreja vai no WHERE e o ramo é filtrado nas contas.
     *
     * @return array{atual: int, anterior: int, variacao: ?float, semanas: list<array{inicio: \DateTimeImmutable, pessoas: int}>}
     */
    private function frequencia(): array
    {
        return $this->lembrar('frequencia', function (): array {
            $hoje = self::hoje();
            $inicio = $hoje->modify('-' . (ContasDoPainel::diasDeHistorico() - 1) . ' days')->format('Y-m-d');
            $fim = $hoje->modify('+1 day')->format('Y-m-d');
            $igreja = IgrejaContexto::id();
            $comando = Propel::getConnection()->prepare(
                'SELECT DATE(e.event_start) dia, a.person_id pessoa
                 FROM event_attend a JOIN events_event e ON e.event_id = a.event_id
                 WHERE e.event_igr_id = :igr AND e.event_start >= :ini AND e.event_start < :fim
                 UNION ALL
                 SELECT r.crl_Data, p.cpr_per_ID
                 FROM celula_presenca_cpr p
                 JOIN celula_relatorio_crl r ON r.crl_ID = p.cpr_crl_ID
                 JOIN celula_cel c ON c.cel_ID = r.crl_cel_ID
                 WHERE c.cel_igr_ID = :igr2 AND r.crl_Realizada = 1 AND r.crl_Data >= :ini2 AND r.crl_Data < :fim2'
            );
            $comando->execute(['igr' => $igreja, 'ini' => $inicio, 'fim' => $fim, 'igr2' => $igreja, 'ini2' => $inicio, 'fim2' => $fim]);
            $presencas = array_map(
                static fn (array $l): array => ['dia' => (string) $l['dia'], 'pessoa' => (int) $l['pessoa']],
                $comando->fetchAll(\PDO::FETCH_ASSOC)
            );

            return ContasDoPainel::frequencia($presencas, $hoje, EscopoDeRede::pessoas());
        });
    }

    /** @return array<string, mixed> */
    private function cartaoFrequencia(): array
    {
        $f = $this->frequencia();

        return $this->indicador(
            (string) $f['atual'],
            sprintf(gettext('pessoas em cultos, eventos e células nos últimos %d dias'), ContasDoPainel::DIAS_FREQUENCIA),
            null,
            $f['variacao']
        );
    }

    /** @return array<string, mixed> */
    private function frequenciaPorSemana(): array
    {
        $barras = array_map(
            static fn (array $s): array => ['rotulo' => $s['inicio']->format('d/m'), 'valor' => $s['pessoas'], 'texto' => (string) $s['pessoas']],
            $this->frequencia()['semanas']
        );
        $vazio = array_sum(array_column($barras, 'valor')) === 0;

        return [
            'barras' => $vazio ? [] : $barras,
            'vazio' => gettext('Nenhuma presença registrada nas últimas semanas. Marque a presença nos eventos ou envie os relatórios das células.'),
            'nota' => gettext('Pessoas diferentes em cada semana, contando eventos e células.'),
            'link' => null,
        ];
    }

    /** @return array<string, mixed> */
    private function novosConvertidos(User $user): array
    {
        $desde = self::hoje()->modify('-' . self::DIAS_NOVOS . ' days')->format('Y-m-d H:i:s');
        $consulta = fn (): AcompanhamentoQuery => AcompanhamentoQuery::create()
            ->filterByIgrejaId(IgrejaContexto::id())
            ->filterByCriadoEm($desde, Criteria::GREATER_EQUAL);
        $total = $consulta()->count();
        $integrados = $consulta()->filterByEtapa(['integracao', 'membro'], Criteria::IN)->count();

        return $this->indicador(
            (string) $total,
            sprintf(gettext('entraram na consolidação em %1$d dias · %2$d integrados'), self::DIAS_NOVOS, $integrados),
            $user->isEditRecordsEnabled() ? SystemURLs::getRootPath() . '/v2/consolidacao' : null
        );
    }

    /** @return array<string, mixed> */
    private function celulasAtivas(): array
    {
        $ids = array_map('intval', CelulaQuery::create()->filterByAtiva(true)->select(['Id'])->find()->toArray());
        $nota = gettext('nenhuma reunião relatada em 30 dias');
        if ($ids !== []) {
            $presentes = array_map('intval', RelatorioDaCelulaQuery::create()
                ->filterByCelulaId($ids, Criteria::IN)
                ->filterByRealizada(true)
                ->filterByData(self::hoje()->modify('-30 days')->format('Y-m-d'), Criteria::GREATER_EQUAL)
                ->select(['Presentes'])
                ->find()
                ->toArray());
            if ($presentes !== []) {
                $media = round(array_sum($presentes) / count($presentes), 1);
                $nota = sprintf(gettext('média de %s presentes por reunião'), str_replace('.', ',', (string) $media));
            }
        }

        return $this->indicador((string) count($ids), $nota, SystemURLs::getRootPath() . '/v2/celulas');
    }

    /** @return array<string, mixed> */
    private function funilDeConsolidacao(User $user): array
    {
        $contagem = array_fill_keys(ConsolidacaoService::ETAPAS, 0);
        $linhas = AcompanhamentoQuery::create()
            ->filterByIgrejaId(IgrejaContexto::id())
            ->filterByEncerrado(false)
            ->select(['Etapa'])
            ->find()
            ->toArray();
        foreach ($linhas as $etapa) {
            if (isset($contagem[(string) $etapa])) {
                $contagem[(string) $etapa]++;
            }
        }
        $barras = [];
        foreach ($contagem as $etapa => $total) {
            $barras[] = ['rotulo' => ConsolidacaoService::nomeDaEtapa($etapa), 'valor' => $total, 'texto' => (string) $total];
        }

        return [
            'barras' => array_sum($contagem) === 0 ? [] : $barras,
            'vazio' => gettext('Ninguém em acompanhamento agora.'),
            'nota' => gettext('Pessoas em acompanhamento, por etapa.'),
            'link' => $user->isEditRecordsEnabled() ? ['url' => SystemURLs::getRootPath() . '/v2/consolidacao', 'texto' => gettext('Abrir o quadro')] : null,
        ];
    }

    private function eventosDaSemana(): int
    {
        $hoje = self::hoje();

        return EventQuery::create()
            ->filterByInActive(0)
            ->filterByStart(['min' => $hoje->format('Y-m-d H:i:s'), 'max' => $hoje->modify('+7 days')->format('Y-m-d H:i:s')])
            ->count();
    }

    // ------------------------------------------------------------------ líder: equipe, tarefas e eventos

    /**
     * A equipe do usuário: ele e todos abaixo dele na rede.
     *
     * @return array{ramo: list<int>, filhos: array<int, list<int>>}
     */
    private function rede(User $user): array
    {
        return $this->lembrar('rede', static function () use ($user): array {
            $filhos = RedeDeDiscipulado::filhosDaIgreja(IgrejaContexto::id());
            $eu = (int) $user->getPersonId();

            return ['ramo' => array_values(array_unique(array_merge([$eu], RedeDeDiscipulado::descendentes($filhos, $eu)))), 'filhos' => $filhos];
        });
    }

    /** @return array<string, mixed> */
    private function tamanhoDaEquipe(User $user): array
    {
        $rede = $this->rede($user);
        $diretos = count($rede['filhos'][(int) $user->getPersonId()] ?? []);

        return $this->indicador(
            (string) (count($rede['ramo']) - 1),
            sprintf(ngettext('%d discípulo direto', '%d discípulos diretos', $diretos), $diretos),
            SystemURLs::getRootPath() . '/v2/rede'
        );
    }

    /** @return array<string, mixed> */
    private function equipe(User $user): array
    {
        $rede = $this->rede($user);
        $diretos = $rede['filhos'][(int) $user->getPersonId()] ?? [];
        $itens = [];
        if ($diretos !== []) {
            foreach (PersonQuery::create()->filterById($diretos, Criteria::IN)->orderByFirstName()->orderByLastName()->find() as $pessoa) {
                $abaixo = count(RedeDeDiscipulado::descendentes($rede['filhos'], (int) $pessoa->getId()));
                $itens[] = $this->itemPessoa(
                    $pessoa,
                    $abaixo === 0 ? gettext('Ainda sem discípulos') : sprintf(ngettext('%d pessoa na equipe', '%d pessoas na equipe', $abaixo), $abaixo)
                );
            }
        }

        return $this->lista(array_slice($itens, 0, self::LIMITE_LISTA * 2), gettext('Você ainda não tem discípulos na rede.'), SystemURLs::getRootPath() . '/v2/rede', gettext('Ver a rede'));
    }

    /**
     * O que está esperando o usuário: tarefas da Revisão de Vidas, contatos da consolidação que já
     * deviam ter sido feitos e relatórios de célula que ainda não foram enviados.
     *
     * @return list<array{texto: string, nota: string, url: string, vence: string, situacao: string}>
     */
    private function tarefas(User $user): array
    {
        return $this->lembrar('tarefas', function () use ($user): array {
            $eu = (int) $user->getPersonId();
            $hoje = self::hoje();
            $hojeIso = $hoje->format('Y-m-d');
            $raiz = SystemURLs::getRootPath();
            $tarefas = [];

            foreach ((new RevisaoDeVidasService())->tarefasAbertasDe($eu) as $linha) {
                $vence = $linha['tarefa']->getVenceEm('Y-m-d');
                $tarefas[] = [
                    'texto' => (string) $linha['tarefa']->getTitulo(),
                    'nota' => trim(($linha['pessoa']?->getFullName() ?? '') . ' · ' . gettext('Revisão de Vidas'), ' ·'),
                    'url' => $raiz . '/v2/revisao/candidato/' . (int) $linha['candidato']->getId(),
                    'vence' => $vence,
                    'situacao' => RevisaoDeVidasService::situacaoDaTarefa($vence, false, $hojeIso),
                ];
            }

            $contatos = AcompanhamentoQuery::create()
                ->filterByIgrejaId(IgrejaContexto::id())
                ->filterByEncerrado(false)
                ->filterByResponsavelId($eu)
                ->filterByEtapa('membro', Criteria::NOT_EQUAL)
                ->filterByProximoContato($hojeIso, Criteria::LESS_EQUAL)
                ->orderByProximoContato()
                ->limit(50)
                ->find();
            foreach ($contatos as $acompanhamento) {
                $pessoa = IgrejaContexto::semFiltro(static fn () => PersonQuery::create()->findPk((int) $acompanhamento->getPessoaId()));
                $vence = $acompanhamento->getProximoContato('Y-m-d');
                $tarefas[] = [
                    'texto' => sprintf(gettext('Falar com %s'), $pessoa?->getFullName() ?? gettext('visitante')),
                    'nota' => gettext('Consolidação') . ' · ' . ConsolidacaoService::nomeDaEtapa((string) $acompanhamento->getEtapa()),
                    'url' => $raiz . '/v2/consolidacao/' . (int) $acompanhamento->getId(),
                    'vence' => $vence,
                    'situacao' => $vence < $hojeIso ? 'atrasada' : 'hoje',
                ];
            }

            $celulas = CelulaQuery::create()->filterByIgrejaId(IgrejaContexto::id())->filterByAtiva(true)->filterByLiderId($eu)->find();
            $servico = new CelulaService();
            foreach ($celulas as $celula) {
                $ultimo = $servico->relatorios($celula, 1)[0] ?? null;
                if (CelulaService::situacaoDaSemana((int) $celula->getDiaDaSemana(), $ultimo?->getData(), $celula->getCriadaEm(), $hoje) !== 'pendente') {
                    continue;
                }
                $encontro = CelulaService::ultimoEncontro((int) $celula->getDiaDaSemana(), $hoje);
                $tarefas[] = [
                    'texto' => sprintf(gettext('Enviar o relatório da célula %s'), (string) $celula->getNome()),
                    'nota' => sprintf(gettext('Encontro de %s'), $encontro->format('d/m')),
                    'url' => $raiz . '/v2/celulas/' . (int) $celula->getId() . '/relatorio',
                    'vence' => $encontro->format('Y-m-d'),
                    'situacao' => 'atrasada',
                ];
            }

            usort($tarefas, static fn (array $a, array $b): int => [$a['vence'], $a['texto']] <=> [$b['vence'], $b['texto']]);

            return $tarefas;
        });
    }

    /** @return array<string, mixed> */
    private function totalDeTarefas(User $user): array
    {
        $tarefas = $this->tarefas($user);
        $atrasadas = count(array_filter($tarefas, static fn (array $t): bool => $t['situacao'] === 'atrasada'));

        return $this->indicador(
            (string) count($tarefas),
            sprintf(ngettext('%d atrasada', '%d atrasadas', $atrasadas), $atrasadas),
            null,
            null,
            $atrasadas > 0
        );
    }

    /** @return array<string, mixed> */
    private function listaDeTarefas(User $user): array
    {
        $selos = [
            'atrasada' => ['texto' => gettext('Atrasada'), 'cor' => 'danger'],
            'hoje' => ['texto' => gettext('Hoje'), 'cor' => 'warning'],
        ];
        $itens = [];
        foreach (array_slice($this->tarefas($user), 0, self::LIMITE_LISTA * 2) as $tarefa) {
            $vence = \DateTimeImmutable::createFromFormat('!Y-m-d', $tarefa['vence']);
            $itens[] = [
                'texto' => $tarefa['texto'],
                'nota' => $tarefa['nota'],
                'url' => $tarefa['url'],
                'icone' => 'fa-list-check',
                'selo' => $selos[$tarefa['situacao']] ?? ['texto' => $vence !== false ? $vence->format('d/m') : '', 'cor' => 'secondary'],
            ];
        }

        return $this->lista($itens, gettext('Nada pendente. Bom trabalho!'));
    }

    /** @return list<\ChurchCRM\model\ChurchCRM\Event> */
    private function proximosEventos(): array
    {
        return $this->lembrar('eventos', static function (): array {
            $hoje = self::hoje();

            return iterator_to_array(EventQuery::create()
                ->filterByInActive(0)
                ->filterByStart(['min' => $hoje->format('Y-m-d H:i:s'), 'max' => $hoje->modify('+' . self::DIAS_EVENTOS . ' days')->format('Y-m-d H:i:s')])
                ->orderByStart()
                ->limit(50)
                ->find(), false);
        });
    }

    /** @return array<string, mixed> */
    private function listaDeEventos(): array
    {
        $itens = [];
        foreach (array_slice($this->proximosEventos(), 0, self::LIMITE_LISTA) as $evento) {
            $inicio = \DateTimeImmutable::createFromInterface($evento->getStart());
            $itens[] = [
                'texto' => (string) $evento->getTitle(),
                'nota' => $inicio->format('H:i') !== '00:00' ? $inicio->format('H\hi') : '',
                'url' => $evento->getViewURI(),
                'data' => ['dia' => mb_strtoupper(mb_substr($this->diaDaSemana($inicio), 0, 3)), 'data' => $inicio->format('d/m')],
            ];
        }

        return $this->lista($itens, sprintf(gettext('Nenhum evento nos próximos %d dias.'), self::DIAS_EVENTOS), SystemURLs::getRootPath() . '/event/dashboard', gettext('Ver agenda'));
    }

    /** @return array<string, mixed> */
    private function visitantes(User $user): array
    {
        $consulta = fn (): AcompanhamentoQuery => AcompanhamentoQuery::create()
            ->filterByIgrejaId(IgrejaContexto::id())
            ->filterByEncerrado(false)
            ->filterByEtapa('membro', Criteria::NOT_EQUAL)
            ->filterByResponsavelId($this->rede($user)['ramo'], Criteria::IN);
        $atrasados = $consulta()->filterByProximoContato(self::hoje()->format('Y-m-d'), Criteria::LESS_THAN)->count();

        return $this->indicador(
            (string) $consulta()->count(),
            sprintf(ngettext('%d contato atrasado na equipe', '%d contatos atrasados na equipe', $atrasados), $atrasados),
            $user->isEditRecordsEnabled() ? SystemURLs::getRootPath() . '/v2/consolidacao' : null,
            null,
            $atrasados > 0
        );
    }

    // ------------------------------------------------------------------ líder de ministério: escalas

    /**
     * Escalas dos ministérios da igreja ativa que o usuário coordena, com as vagas de cada uma.
     *
     * @return array{
     *     totalVagas: int, totalPendentes: int,
     *     lista: list<array{data: string, dia: string, nome: string, ministerio: string, vagas: int, pendentes: int}>,
     *     vagas: list<array{data: string, escala: string, funcao: string, faltam: int}>
     * }
     */
    private function escalas(User $user): array
    {
        return $this->lembrar('escalas', function () use ($user): array {
            $resultado = ['totalVagas' => 0, 'totalPendentes' => 0, 'lista' => [], 'vagas' => []];

            $ministerios = $this->ministeriosAtivos();
            $hoje = self::hoje();
            $consulta = $this->ocorrenciasDoLider($user, $ministerios, $hoje, $hoje->modify('+' . self::DIAS_ESCALA . ' days'));
            if ($consulta === null) {
                return $resultado;
            }
            $ocorrencias = $consulta->orderByOccurrenceDate()->limit(100)->find();
            if ($ocorrencias->count() === 0) {
                return $resultado;
            }

            $ids = array_map(static fn ($o): int => (int) $o->getId(), iterator_to_array($ocorrencias));
            $lacunas = (new VolunteerAssignmentService())->getGaps($ids);

            foreach ($ocorrencias as $ocorrencia) {
                $resumo = $lacunas[(int) $ocorrencia->getId()] ?? null;
                $escala = $ocorrencia->getSchedule();
                $data = \DateTimeImmutable::createFromInterface($ocorrencia->getOccurrenceDate());
                $vagas = (int) ($resumo['gapCount'] ?? 0);
                $pendentes = (int) ($resumo['pendingCount'] ?? 0);
                $resultado['totalVagas'] += $vagas;
                $resultado['totalPendentes'] += $pendentes;
                $resultado['lista'][] = [
                    'data' => $data->format('d/m'),
                    'dia' => mb_strtoupper(mb_substr($this->diaDaSemana($data), 0, 3)),
                    'nome' => (string) $escala->getName(),
                    'ministerio' => (string) ($ministerios[$escala->getMinistryId()] ?? ''),
                    'vagas' => $vagas,
                    'pendentes' => $pendentes,
                ];
                foreach ($resumo['requirements'] ?? [] as $requisito) {
                    if ($requisito['gapCount'] > 0) {
                        $resultado['vagas'][] = [
                            'data' => $data->format('d/m'),
                            'escala' => (string) $escala->getName(),
                            'funcao' => (string) ($requisito['positionName'] ?? ''),
                            'faltam' => (int) $requisito['gapCount'],
                        ];
                    }
                }
            }
            $resultado['lista'] = array_slice($resultado['lista'], 0, self::LIMITE_LISTA * 2);
            $resultado['vagas'] = array_slice($resultado['vagas'], 0, self::LIMITE_LISTA * 2);

            return $resultado;
        });
    }

    /** @return array<string, mixed> */
    private function listaDeEscalas(User $user): array
    {
        $itens = [];
        foreach ($this->escalas($user)['lista'] as $escala) {
            $selo = match (true) {
                $escala['vagas'] > 0 => ['texto' => sprintf(ngettext('%d vaga', '%d vagas', $escala['vagas']), $escala['vagas']), 'cor' => 'warning'],
                $escala['pendentes'] > 0 => ['texto' => sprintf(ngettext('%d aguardando', '%d aguardando', $escala['pendentes']), $escala['pendentes']), 'cor' => 'info'],
                default => ['texto' => gettext('Completa'), 'cor' => 'success'],
            };
            $itens[] = ['texto' => $escala['nome'], 'nota' => $escala['ministerio'], 'data' => ['dia' => $escala['dia'], 'data' => $escala['data']], 'selo' => $selo];
        }

        return $this->lista($itens, gettext('Nenhuma escala nos próximos dias.'), SystemURLs::getRootPath() . '/ministries/dashboard', gettext('Ver ministérios'));
    }

    /** @return array<string, mixed> */
    private function listaDeVagas(User $user): array
    {
        $itens = array_map(static fn (array $v): array => [
            'texto' => $v['funcao'],
            'nota' => $v['escala'] . ' · ' . $v['data'],
            'selo' => ['texto' => sprintf(ngettext('falta %d', 'faltam %d', $v['faltam']), $v['faltam']), 'cor' => 'warning'],
        ], $this->escalas($user)['vagas']);

        return $this->lista($itens, gettext('Todas as funções estão preenchidas.'));
    }

    /** @return array<string, mixed> */
    private function taxa(User $user): array
    {
        $respostas = $this->respostas($user);

        return $this->indicador(
            $respostas['taxa'] === null ? '—' : $respostas['taxa'] . '%',
            $respostas['taxa'] === null
                ? sprintf(gettext('sem respostas nos últimos %d dias'), self::DIAS_TAXA)
                : sprintf(ngettext('%1$d resposta em %2$d dias', '%1$d respostas em %2$d dias', $respostas['respondidas']), $respostas['respondidas'], self::DIAS_TAXA)
        );
    }

    /** @return array<string, mixed> */
    private function listaDeRecusas(User $user): array
    {
        $itens = array_map(static fn (array $r): array => [
            'texto' => $r['nome'], 'nota' => $r['nota'], 'url' => $r['url'], 'avatar' => self::iniciais($r['nome']),
        ], $this->respostas($user)['recusas']);

        return $this->lista($itens, gettext('Ninguém recusou convite nos últimos 30 dias.'));
    }

    /** @return array<string, mixed> */
    private function listaDeCarga(User $user): array
    {
        $itens = array_map(static fn (array $c): array => [
            'texto' => $c['nome'],
            'url' => $c['url'],
            'avatar' => self::iniciais($c['nome']),
            'selo' => ['texto' => sprintf(ngettext('%d escala', '%d escalas', $c['escalas']), $c['escalas']), 'cor' => 'secondary'],
        ], $this->respostas($user)['carga']);

        return $this->lista($itens, gettext('Ninguém escalado neste mês.'));
    }

    /** @return array<int, string> id => nome dos ministérios ativos da igreja ativa */
    private function ministeriosAtivos(): array
    {
        return $this->lembrar('ministerios', static fn (): array => VolunteerMinistryQuery::create()->filterByActive(true)->find()->toKeyValue('Id', 'Name'));
    }

    /**
     * Ocorrências não canceladas no período, dos ministérios que o usuário coordena (ou das equipes
     * que ele lidera). Null quando ele não coordena nada.
     *
     * @param array<int, string> $ministerios
     */
    private function ocorrenciasDoLider(User $user, array $ministerios, \DateTimeInterface $de, \DateTimeInterface $ate): ?VolunteerOccurrenceQuery
    {
        if ($ministerios === []) {
            return null;
        }
        $consulta = VolunteerOccurrenceQuery::create()
            ->filterByStatus('scheduled')
            ->filterByOccurrenceDate(['min' => $de->format('Y-m-d'), 'max' => $ate->format('Y-m-d')])
            ->useScheduleQuery()
                ->filterByMinistryId(array_keys($ministerios), Criteria::IN)
            ->endUse()
            ->joinWithSchedule();

        $autorizacao = new VolunteerAuthorizationService();
        if (!$autorizacao->isGlobalManager($user)) {
            $proprios = $autorizacao->getManagedMinistryIds($user);
            $equipes = $autorizacao->getManagedTeamIds($user);
            if ($proprios === [] && $equipes === []) {
                return null;
            }
            $consulta
                ->condition('porMinisterio', 'VolunteerSchedule.MinistryId IN ?', $proprios === [] ? [0] : $proprios)
                ->condition('porEquipe', 'VolunteerSchedule.TeamId IN ?', $equipes === [] ? [0] : $equipes)
                ->where(['porMinisterio', 'porEquipe'], Criteria::LOGICAL_OR);
        }

        return $consulta;
    }

    /**
     * Como os voluntários responderam aos convites: taxa de confirmação dos últimos DIAS_TAXA dias,
     * recusas recentes e quem está mais escalado no mês.
     *
     * @return array{
     *     taxa: ?int, respondidas: int, totalRecusas: int,
     *     recusas: list<array{nome: string, url: string, nota: string}>,
     *     carga: list<array{nome: string, url: string, escalas: int}>
     * }
     */
    private function respostas(User $user): array
    {
        return $this->lembrar('respostas', function () use ($user): array {
            $resultado = ['taxa' => null, 'respondidas' => 0, 'totalRecusas' => 0, 'recusas' => [], 'carga' => []];
            $ministerios = $this->ministeriosAtivos();
            $hoje = self::hoje();
            $inicioTaxa = $hoje->modify('-' . self::DIAS_TAXA . ' days');
            $inicioMes = new \DateTimeImmutable($hoje->format('Y-m-01'));
            $fimMes = new \DateTimeImmutable($hoje->format('Y-m-t'));
            $de = $inicioTaxa < $inicioMes ? $inicioTaxa : $inicioMes;
            $ate = max($fimMes, $hoje->modify('+' . self::DIAS_TAXA . ' days'));

            $consulta = $this->ocorrenciasDoLider($user, $ministerios, $de, $ate);
            if ($consulta === null) {
                return $resultado;
            }
            $ocorrencias = [];
            foreach ($consulta->find() as $ocorrencia) {
                $ocorrencias[(int) $ocorrencia->getId()] = $ocorrencia;
            }
            if ($ocorrencias === []) {
                return $resultado;
            }

            $escalacoes = VolunteerAssignmentQuery::create()
                ->filterByOccurrenceId(array_keys($ocorrencias), Criteria::IN)
                ->filterByStatus(['pending', 'accepted', 'declined', 'completed'], Criteria::IN)
                ->joinWithPerson()
                ->joinWithPosition()
                ->find();

            $aceitas = 0;
            $recusadas = 0;
            $limiteRecusa = $hoje->modify('-' . self::DIAS_RECUSAS . ' days');
            $recusas = [];
            $carga = [];
            foreach ($escalacoes as $escalacao) {
                $ocorrencia = $ocorrencias[(int) $escalacao->getOccurrenceId()];
                $data = \DateTimeImmutable::createFromInterface($ocorrencia->getOccurrenceDate());
                $status = $escalacao->getStatus();
                $pessoa = $escalacao->getPerson();

                if ($data >= $inicioTaxa && $data <= $hoje) {
                    if ($status === 'accepted' || $status === 'completed') {
                        $aceitas++;
                    } elseif ($status === 'declined') {
                        $recusadas++;
                    }
                }

                $respondida = $escalacao->getRespondedDate();
                if ($status === 'declined' && $respondida !== null && $respondida >= $limiteRecusa) {
                    $recusas[] = [
                        'quando' => $respondida->getTimestamp(),
                        'nome' => $pessoa->getFullName(),
                        'url' => $pessoa->getViewURI(),
                        'nota' => implode(' · ', array_filter([
                            (string) $escalacao->getPosition()->getName(),
                            (string) ($ministerios[$ocorrencia->getSchedule()->getMinistryId()] ?? ''),
                            $data->format('d/m'),
                        ])),
                    ];
                }

                if ($status !== 'declined' && $data >= $inicioMes && $data <= $fimMes) {
                    $id = (int) $pessoa->getId();
                    $carga[$id] ??= ['nome' => $pessoa->getFullName(), 'url' => $pessoa->getViewURI(), 'ocorrencias' => []];
                    $carga[$id]['ocorrencias'][$ocorrencia->getId()] = true;
                }
            }

            usort($recusas, static fn (array $a, array $b): int => $b['quando'] <=> $a['quando']);
            $resultado['totalRecusas'] = count($recusas);
            $resultado['recusas'] = array_map(
                static fn (array $r): array => ['nome' => $r['nome'], 'url' => $r['url'], 'nota' => $r['nota']],
                array_slice($recusas, 0, self::LIMITE_LISTA)
            );

            $lista = array_map(
                static fn (array $c): array => ['nome' => $c['nome'], 'url' => $c['url'], 'escalas' => count($c['ocorrencias'])],
                array_values($carga)
            );
            usort($lista, static fn (array $a, array $b): int => [$b['escalas'], $a['nome']] <=> [$a['escalas'], $b['nome']]);
            $resultado['carga'] = array_slice($lista, 0, self::LIMITE_LISTA);

            $resultado['respondidas'] = $aceitas + $recusadas;
            if ($resultado['respondidas'] > 0) {
                $resultado['taxa'] = (int) round(100 * $aceitas / $resultado['respondidas']);
            }

            return $resultado;
        });
    }

    // ------------------------------------------------------------------ tesouraria

    private static function inicioDoMes(): \DateTimeImmutable
    {
        return self::hoje()->modify('first day of this month');
    }

    /** @return array{aPagar: float, aReceber: float, vencidas: int, valorVencido: float, pagas: float, recebidas: float, contribuicoes: float, saldo: float} */
    private function resumo(): array
    {
        return $this->lembrar('resumo', static fn (): array => (new FinanceiroService())->resumo(IgrejaContexto::id(), self::inicioDoMes()));
    }

    /** @return array{dizimos: float, temFundo: bool, porFundo: array<string, float>} */
    private function fundos(): array
    {
        return $this->lembrar('fundos', static function (): array {
            $mes = self::inicioDoMes();

            return ContasDoPainel::porFundo((new FinanceiroService())->contribuicoes(IgrejaContexto::id(), $mes, $mes->modify('last day of this month')));
        });
    }

    /** @return array<string, mixed> */
    private function entradas(): array
    {
        $r = $this->resumo();

        return $this->indicador(
            CurrencyFormatter::format($r['contribuicoes'] + $r['recebidas']),
            sprintf(gettext('%s em contribuições'), CurrencyFormatter::format($r['contribuicoes'])),
            SystemURLs::getRootPath() . '/v2/financeiro/contador'
        );
    }

    /** @return array<string, mixed> */
    private function saidas(): array
    {
        $r = $this->resumo();

        return $this->indicador(
            CurrencyFormatter::format($r['pagas']),
            sprintf(gettext('ainda %s a pagar no mês'), CurrencyFormatter::format($r['aPagar'])),
            SystemURLs::getRootPath() . '/v2/financeiro'
        );
    }

    /** @return array<string, mixed> */
    private function saldo(): array
    {
        $saldo = $this->resumo()['saldo'];

        return $this->indicador(CurrencyFormatter::format($saldo), gettext('entradas menos saídas'), null, null, $saldo < 0);
    }

    /** @return array<string, mixed> */
    private function dizimos(): array
    {
        $f = $this->fundos();

        return $this->indicador(
            $f['temFundo'] ? CurrencyFormatter::format($f['dizimos']) : '—',
            $f['temFundo'] ? gettext('lançados nos depósitos do mês') : gettext('nenhum fundo com "Dízimo" no nome recebeu neste mês'),
            SystemURLs::getRootPath() . '/finance/'
        );
    }

    /** @return array<string, mixed> */
    private function entradasPorFundo(): array
    {
        $barras = [];
        foreach (array_slice($this->fundos()['porFundo'], 0, 8, true) as $fundo => $valor) {
            $barras[] = ['rotulo' => (string) $fundo, 'valor' => $valor, 'texto' => CurrencyFormatter::format($valor)];
        }

        return [
            'barras' => $barras,
            'vazio' => gettext('Nenhuma contribuição lançada nos depósitos deste mês.'),
            'nota' => gettext('Contribuições do mês, por fundo.'),
            'link' => ['url' => SystemURLs::getRootPath() . '/v2/financeiro/contador', 'texto' => gettext('Relatório do período')],
        ];
    }

    /** @return array{itens: int, extratos: list<array{id: int, nome: string, periodo: string, pendentes: int}>} */
    private function pendenciasDeConciliacao(): array
    {
        return $this->lembrar('conciliacao', static function (): array {
            $extratos = [];
            $itens = 0;
            foreach ((new ConciliacaoService())->extratos(IgrejaContexto::id()) as $linha) {
                $pendentes = $linha['total'] - $linha['conciliadas'] - $linha['ignoradas'];
                if ($pendentes <= 0) {
                    continue;
                }
                $itens += $pendentes;
                $extrato = $linha['extrato'];
                $extratos[] = [
                    'id' => (int) $extrato->getId(),
                    'nome' => trim((string) $extrato->getBanco() . ' ' . (string) $extrato->getConta()) ?: (string) $extrato->getArquivo(),
                    'periodo' => $extrato->getInicio('d/m') . ' – ' . $extrato->getFim('d/m/Y'),
                    'pendentes' => $pendentes,
                ];
            }

            return ['itens' => $itens, 'extratos' => $extratos];
        });
    }

    /** @return array<string, mixed> */
    private function conciliacaoPendente(): array
    {
        $p = $this->pendenciasDeConciliacao();
        $extratos = count($p['extratos']);

        return $this->indicador(
            (string) $p['itens'],
            $extratos === 0 ? gettext('extratos em dia') : sprintf(ngettext('linhas em %d extrato', 'linhas em %d extratos', $extratos), $extratos),
            SystemURLs::getRootPath() . '/v2/financeiro/conciliacao',
            null,
            $p['itens'] > 0
        );
    }

    /** @return array<string, mixed> */
    private function extratos(): array
    {
        $raiz = SystemURLs::getRootPath();
        $itens = array_map(static fn (array $e): array => [
            'texto' => $e['nome'],
            'nota' => $e['periodo'],
            'url' => $raiz . '/v2/financeiro/conciliacao/' . $e['id'],
            'icone' => 'fa-building-columns',
            'selo' => ['texto' => sprintf(ngettext('%d pendente', '%d pendentes', $e['pendentes']), $e['pendentes']), 'cor' => 'warning'],
        ], array_slice($this->pendenciasDeConciliacao()['extratos'], 0, self::LIMITE_LISTA));

        return $this->lista($itens, gettext('Todos os extratos importados estão conciliados.'), $raiz . '/v2/financeiro/conciliacao', gettext('Importar extrato'));
    }

    /** @return array<string, mixed> */
    private function vencidas(): array
    {
        $r = $this->resumo();

        return $this->indicador(
            (string) $r['vencidas'],
            $r['vencidas'] === 0 ? gettext('nenhuma conta atrasada') : sprintf(gettext('%s em atraso'), CurrencyFormatter::format($r['valorVencido'])),
            SystemURLs::getRootPath() . '/v2/financeiro',
            null,
            $r['vencidas'] > 0
        );
    }

    /** @return array<string, mixed> */
    private function contasAPagar(): array
    {
        $hoje = self::hoje();
        $comando = Propel::getConnection()->prepare(
            "SELECT lan_ID, lan_Descricao, lan_Parte, lan_Valor, lan_Vencimento
             FROM lancamento_lan
             WHERE lan_igr_ID = :igreja AND lan_Tipo = 'pagar' AND lan_Status = 'aberto' AND lan_Vencimento <= :ate
             ORDER BY lan_Vencimento, lan_ID LIMIT " . self::LIMITE_LISTA
        );
        $comando->execute(['igreja' => IgrejaContexto::id(), 'ate' => $hoje->modify('+' . self::DIAS_CONTAS . ' days')->format('Y-m-d')]);
        $raiz = SystemURLs::getRootPath();
        $itens = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $vencimento = new \DateTimeImmutable((string) $linha['lan_Vencimento']);
            $dias = ContasDoPainel::diasAte($vencimento, $hoje);
            $itens[] = [
                'texto' => (string) $linha['lan_Descricao'],
                'nota' => trim(CurrencyFormatter::format((float) $linha['lan_Valor']) . ' · ' . (string) $linha['lan_Parte'], ' ·'),
                'url' => $raiz . '/v2/financeiro/' . (int) $linha['lan_ID'],
                'icone' => 'fa-file-invoice-dollar',
                'selo' => match (true) {
                    $dias < 0 => ['texto' => gettext('Vencida'), 'cor' => 'danger'],
                    $dias === 0 => ['texto' => gettext('Hoje'), 'cor' => 'warning'],
                    default => ['texto' => $vencimento->format('d/m'), 'cor' => 'secondary'],
                },
            ];
        }

        return $this->lista($itens, sprintf(gettext('Nenhuma conta vencendo nos próximos %d dias.'), self::DIAS_CONTAS), $raiz . '/v2/financeiro', gettext('Ver contas'));
    }

    /** @return array<string, mixed> */
    private function depositos(): array
    {
        $itens = [];
        $depositos = DepositQuery::create()
            ->orderByDate(Criteria::DESC)
            ->orderById(Criteria::DESC)
            ->limit(self::LIMITE_LISTA)
            ->find();
        foreach ($depositos as $deposito) {
            $itens[] = [
                'texto' => (string) ($deposito->getComment() ?: sprintf(gettext('Depósito %d'), $deposito->getId())),
                'nota' => (string) $deposito->getDate('d/m/Y'),
                'url' => SystemURLs::getRootPath() . '/finance/deposit/' . $deposito->getId(),
                'valor' => CurrencyFormatter::format((float) $deposito->getTotalAmount()),
                'selo' => $deposito->getClosed() ? ['texto' => gettext('Fechado'), 'cor' => 'secondary'] : ['texto' => gettext('Aberto'), 'cor' => 'warning'],
            ];
        }

        return $this->lista($itens, gettext('Nenhum depósito registrado.'), SystemURLs::getRootPath() . '/finance/deposit/search');
    }

    private function doadoresDoMes(): int
    {
        $hoje = self::hoje();
        $consulta = PledgeQuery::create()
            ->filterByPledgeOrPayment('Payment')
            ->filterByDate(['min' => $hoje->format('Y-m-01'), 'max' => $hoje->format('Y-m-t')]);
        $igrejas = IgrejaContexto::filtro();
        if ($igrejas !== null) {
            $consulta->useDepositQuery(null, Criteria::INNER_JOIN)->filterByIgrejaId($igrejas, Criteria::IN)->endUse();
        }

        return $consulta
            ->filterByFamId(null, Criteria::ISNOTNULL)
            ->select('FamId')
            ->distinct()
            ->find()
            ->count();
    }
}
