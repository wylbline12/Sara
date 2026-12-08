<?php

namespace ChurchCRM\Sara\Painel;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\DepositQuery;
use ChurchCRM\model\ChurchCRM\EventQuery;
use ChurchCRM\model\ChurchCRM\FamilyQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\PledgeQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\model\ChurchCRM\VolunteerAssignmentQuery;
use ChurchCRM\model\ChurchCRM\VolunteerMinistryQuery;
use ChurchCRM\model\ChurchCRM\VolunteerOccurrenceQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Service\DashboardService;
use ChurchCRM\Service\PersonService;
use ChurchCRM\Utils\CurrencyFormatter;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Volunteer\Service\VolunteerAssignmentService;
use ChurchCRM\Volunteer\Service\VolunteerAuthorizationService;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Painel de início por papel. Cada papel mostra só o que a permissão do usuário já
 * deixa ver, e toda contagem passa pelos filtros de igreja das consultas.
 */
class PainelService
{
    public const PAPEIS = ['pastor', 'lider', 'secretaria', 'tesouraria'];

    private const DIAS_ESCALA = 14;
    private const DIAS_NOVOS = 30;
    private const DIAS_ANIVERSARIO = 7;
    private const LIMITE_LISTA = 6;
    private const DIAS_TAXA = 90;
    private const DIAS_RECUSAS = 30;

    /** @return array<string, string> papel => rótulo, só os que o usuário pode abrir */
    public static function papeisDe(User $user): array
    {
        $papeis = ['pastor' => gettext('Pastor')];
        if (self::lidera($user)) {
            $papeis['lider'] = gettext('Líder de ministério');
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
     * @return array{
     *     indicadores: list<array{rotulo: string, valor: string, nota: string, url: ?string}>,
     *     escalas: ?list<array{data: string, dia: string, nome: string, ministerio: string, vagas: int, pendentes: int}>,
     *     vagas: ?list<array{data: string, escala: string, funcao: string, faltam: int}>,
     *     recusas: ?list<array{nome: string, url: string, nota: string}>,
     *     carga: ?list<array{nome: string, url: string, escalas: int}>,
     *     pessoas: ?array{titulo: string, vazio: string, url: string, itens: list<array{nome: string, url: string, nota: string}>},
     *     aniversarios: ?list<array{nome: string, url: string, quando: string}>,
     *     depositos: ?list<array{id: int, data: string, nome: string, total: string, aberto: bool, url: string}>
     * }
     */
    public function montar(User $user, string $papel): array
    {
        $painel = ['indicadores' => [], 'escalas' => null, 'vagas' => null, 'recusas' => null, 'carga' => null, 'pessoas' => null, 'aniversarios' => null, 'depositos' => null];
        $raiz = SystemURLs::getRootPath();

        switch ($papel) {
            case 'lider':
                $escalas = $this->escalas($user);
                $respostas = $this->respostas($user);
                $painel['escalas'] = $escalas['lista'];
                $painel['vagas'] = $escalas['vagas'];
                $painel['recusas'] = $respostas['recusas'];
                $painel['carga'] = $respostas['carga'];
                $painel['indicadores'] = [
                    $this->indicador(gettext('Vagas abertas'), (string) $escalas['totalVagas'], sprintf(gettext('próximos %d dias'), self::DIAS_ESCALA), $raiz . '/ministries/dashboard'),
                    $this->indicador(gettext('Aguardando resposta'), (string) $escalas['totalPendentes'], gettext('convites sem confirmação')),
                    $this->indicador(
                        gettext('Taxa de confirmação'),
                        $respostas['taxa'] === null ? '—' : $respostas['taxa'] . '%',
                        $respostas['taxa'] === null
                            ? sprintf(gettext('sem respostas nos últimos %d dias'), self::DIAS_TAXA)
                            : sprintf(ngettext('%1$d resposta em %2$d dias', '%1$d respostas em %2$d dias', $respostas['respondidas']), $respostas['respondidas'], self::DIAS_TAXA)
                    ),
                    $this->indicador(gettext('Recusas'), (string) $respostas['totalRecusas'], sprintf(gettext('últimos %d dias'), self::DIAS_RECUSAS)),
                ];
                break;

            case 'secretaria':
                $aniversarios = $this->aniversarios();
                $painel['aniversarios'] = $aniversarios;
                $painel['pessoas'] = $this->aRevisar();
                $painel['indicadores'] = [
                    $this->indicador(gettext('Cadastros a revisar'), (string) $this->totalARevisar(), gettext('vindos do autocadastro'), $raiz . '/people/self-register'),
                    $this->indicador(gettext('Sem consentimento LGPD'), (string) $this->semConsentimento(), gettext('pedir autorização')),
                    $this->indicador(gettext('Aniversários na semana'), (string) count($aniversarios), gettext('enviar mensagem')),
                    $this->indicador(gettext('Novos cadastros'), (string) $this->novosQuery()->count(), sprintf(gettext('últimos %d dias'), self::DIAS_NOVOS)),
                ];
                break;

            case 'tesouraria':
                $painel['depositos'] = $this->depositos();
                $painel['indicadores'] = [
                    $this->indicador(gettext('Entradas do mês'), CurrencyFormatter::format($this->entradasDoMes()), gettext('pagamentos lançados'), $raiz . '/finance/'),
                    $this->indicador(gettext('Depósitos abertos'), (string) DepositQuery::create()->filterByClosed(false)->count(), gettext('conferir e fechar'), $raiz . '/finance/deposit/search'),
                    $this->indicador(gettext('Depósitos no mês'), (string) $this->depositosDoMes(), gettext('abertos e fechados')),
                    $this->indicador(gettext('Famílias doadoras'), (string) $this->doadoresDoMes(), gettext('contribuíram este mês')),
                ];
                break;

            default:
                $contagens = (new DashboardService())->getOverviewCounts();
                $painel['pessoas'] = $this->novos();
                $painel['aniversarios'] = $this->aniversarios();
                $painel['indicadores'] = [
                    $this->indicador(gettext('Pessoas ativas'), (string) $contagens['People'], sprintf(gettext('%d famílias'), $contagens['families']), $raiz . '/people/dashboard'),
                    $this->indicador(gettext('Novos cadastros'), (string) $this->novosQuery()->count(), sprintf(gettext('últimos %d dias'), self::DIAS_NOVOS)),
                    $this->indicador(gettext('Eventos na semana'), (string) $this->eventosDaSemana(), gettext('próximos 7 dias'), $raiz . '/event/dashboard'),
                    $this->indicador(gettext('Grupos'), (string) $contagens['Groups'], gettext('células e ministérios'), $raiz . '/groups/dashboard'),
                ];
                if (self::lidera($user)) {
                    $escalas = $this->escalas($user);
                    $painel['escalas'] = $escalas['lista'];
                    $painel['indicadores'][3] = $this->indicador(gettext('Vagas nas escalas'), (string) $escalas['totalVagas'], sprintf(gettext('próximos %d dias'), self::DIAS_ESCALA), $raiz . '/ministries/dashboard');
                }
        }

        return $painel;
    }

    private static function lidera(User $user): bool
    {
        return $user->isVolunteerCoordinatorEnabled() || (new VolunteerAuthorizationService())->hasTeamAuthority($user);
    }

    /** @return array{rotulo: string, valor: string, nota: string, url: ?string} */
    private function indicador(string $rotulo, string $valor, string $nota, ?string $url = null): array
    {
        return ['rotulo' => $rotulo, 'valor' => $valor, 'nota' => $nota, 'url' => $url];
    }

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

    private function novosQuery(): PersonQuery
    {
        $desde = DateTimeUtils::getStartOfToday()->modify('-' . self::DIAS_NOVOS . ' days');

        return $this->ativas()->filterByDateEntered($desde->format('Y-m-d H:i:s'), Criteria::GREATER_EQUAL);
    }

    /** @return array{titulo: string, vazio: string, url: string, itens: list<array{nome: string, url: string, nota: string}>} */
    private function novos(): array
    {
        $itens = [];
        foreach ($this->novosQuery()->orderByDateEntered(Criteria::DESC)->limit(self::LIMITE_LISTA)->find() as $pessoa) {
            $itens[] = $this->itemPessoa($pessoa, sprintf(gettext('Cadastrado em %s'), $pessoa->getDateEntered('d/m')));
        }

        return [
            'titulo' => gettext('Novos cadastros'),
            'vazio' => sprintf(gettext('Ninguém cadastrado nos últimos %d dias.'), self::DIAS_NOVOS),
            'url' => SystemURLs::getRootPath() . '/people/list',
            'itens' => $itens,
        ];
    }

    private function totalARevisar(): int
    {
        return FamilyQuery::create()->filterByEnteredBy(Person::SELF_REGISTER)->filterByNeedsReview(true)->count()
            + PersonService::selfRegisteredPersonQuery()->filterByNeedsReview(true)->count();
    }

    /** @return array{titulo: string, vazio: string, url: string, itens: list<array{nome: string, url: string, nota: string}>} */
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

        return [
            'titulo' => gettext('Cadastros a revisar'),
            'vazio' => gettext('Nenhum autocadastro esperando revisão.'),
            'url' => SystemURLs::getRootPath() . '/people/self-register',
            'itens' => $itens,
        ];
    }

    private function semConsentimento(): int
    {
        return $this->ativas()->filterByLgpdConsentimentoEm(null, Criteria::ISNULL)->count();
    }

    /** @return array{nome: string, url: string, nota: string} */
    private function itemPessoa(Person $pessoa, string $nota): array
    {
        return ['nome' => $pessoa->getFullName(), 'url' => $pessoa->getViewURI(), 'nota' => $nota];
    }

    /**
     * Aniversários de hoje até daqui a uma semana, na ordem em que acontecem.
     *
     * @return list<array{nome: string, url: string, quando: string}>
     */
    private function aniversarios(): array
    {
        $hoje = DateTimeUtils::getStartOfToday();
        $dias = [];
        for ($i = 0; $i < self::DIAS_ANIVERSARIO; $i++) {
            $dia = (clone $hoje)->modify('+' . $i . ' days');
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

    private function eventosDaSemana(): int
    {
        $hoje = DateTimeUtils::getStartOfToday();

        return EventQuery::create()
            ->filterByInActive(0)
            ->filterByStart(['min' => $hoje->format('Y-m-d H:i:s'), 'max' => (clone $hoje)->modify('+7 days')->format('Y-m-d H:i:s')])
            ->count();
    }

    /**
     * Escalas dos ministérios da igreja ativa que o usuário coordena, com as vagas de cada uma.
     *
     * @return array{
     *     ministerios: int, totalVagas: int, totalPendentes: int,
     *     lista: list<array{data: string, dia: string, nome: string, ministerio: string, vagas: int, pendentes: int}>,
     *     vagas: list<array{data: string, escala: string, funcao: string, faltam: int}>
     * }
     */
    private function escalas(User $user): array
    {
        $vazio = ['ministerios' => 0, 'totalVagas' => 0, 'totalPendentes' => 0, 'lista' => [], 'vagas' => []];

        $ministerios = $this->ministeriosAtivos();
        $vazio['ministerios'] = count($ministerios);

        $hoje = DateTimeUtils::getStartOfToday();
        $consulta = $this->ocorrenciasDoLider($user, $ministerios, $hoje, (clone $hoje)->modify('+' . self::DIAS_ESCALA . ' days'));
        if ($consulta === null) {
            return $vazio;
        }
        $ocorrencias = $consulta->orderByOccurrenceDate()->limit(100)->find();
        if ($ocorrencias->count() === 0) {
            return $vazio;
        }

        $servico = new VolunteerAssignmentService();
        $ids = array_map(static fn ($o): int => (int) $o->getId(), iterator_to_array($ocorrencias));
        $lacunas = $servico->getGaps($ids);

        $resultado = $vazio;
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
    }

    /** @return array<int, string> id => nome dos ministérios ativos da igreja ativa */
    private function ministeriosAtivos(): array
    {
        return VolunteerMinistryQuery::create()->filterByActive(true)->find()->toKeyValue('Id', 'Name');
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
        $resultado = ['taxa' => null, 'respondidas' => 0, 'totalRecusas' => 0, 'recusas' => [], 'carga' => []];
        $ministerios = $this->ministeriosAtivos();
        $hoje = DateTimeUtils::getStartOfToday();
        $inicioTaxa = (clone $hoje)->modify('-' . self::DIAS_TAXA . ' days');
        $inicioMes = new \DateTimeImmutable($hoje->format('Y-m-01'));
        $fimMes = new \DateTimeImmutable($hoje->format('Y-m-t'));
        $de = $inicioTaxa < $inicioMes ? $inicioTaxa : $inicioMes;
        $ate = max($fimMes, (clone $hoje)->modify('+' . self::DIAS_TAXA . ' days'));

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
        $limiteRecusa = (clone $hoje)->modify('-' . self::DIAS_RECUSAS . ' days');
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
    }

    /** @return list<array{id: int, data: string, nome: string, total: string, aberto: bool, url: string}> */
    private function depositos(): array
    {
        $lista = [];
        $depositos = DepositQuery::create()
            ->orderByDate(Criteria::DESC)
            ->orderById(Criteria::DESC)
            ->limit(self::LIMITE_LISTA)
            ->find();
        foreach ($depositos as $deposito) {
            $lista[] = [
                'id' => (int) $deposito->getId(),
                'data' => (string) $deposito->getDate('d/m/Y'),
                'nome' => (string) ($deposito->getComment() ?: sprintf(gettext('Depósito %d'), $deposito->getId())),
                'total' => CurrencyFormatter::format((float) $deposito->getTotalAmount()),
                'aberto' => !$deposito->getClosed(),
                'url' => SystemURLs::getRootPath() . '/finance/deposit/' . $deposito->getId(),
            ];
        }

        return $lista;
    }

    /** @return array{min: string, max: string} */
    private function mesAtual(): array
    {
        $hoje = DateTimeUtils::getStartOfToday();

        return ['min' => $hoje->format('Y-m-01'), 'max' => $hoje->format('Y-m-t')];
    }

    private function pagamentosDoMes(): PledgeQuery
    {
        $consulta = PledgeQuery::create()
            ->filterByPledgeOrPayment('Payment')
            ->filterByDate($this->mesAtual());
        $igrejas = IgrejaContexto::filtro();
        if ($igrejas !== null) {
            $consulta->useDepositQuery(null, Criteria::INNER_JOIN)->filterByIgrejaId($igrejas, Criteria::IN)->endUse();
        }

        return $consulta;
    }

    private function entradasDoMes(): float
    {
        $total = 0.0;
        foreach ($this->pagamentosDoMes()->select('Amount')->find() as $valor) {
            $total += (float) $valor;
        }

        return $total;
    }

    private function doadoresDoMes(): int
    {
        return $this->pagamentosDoMes()
            ->filterByFamId(null, Criteria::ISNOTNULL)
            ->select('FamId')
            ->distinct()
            ->find()
            ->count();
    }

    private function depositosDoMes(): int
    {
        return DepositQuery::create()->filterByDate($this->mesAtual())->count();
    }
}
