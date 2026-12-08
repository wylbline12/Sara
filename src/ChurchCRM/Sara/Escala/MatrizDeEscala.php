<?php

namespace ChurchCRM\Sara\Escala;

use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\VolunteerAssignment;
use ChurchCRM\model\ChurchCRM\VolunteerAssignmentQuery;
use ChurchCRM\model\ChurchCRM\VolunteerOccurrence;
use ChurchCRM\model\ChurchCRM\VolunteerOccurrenceQuery;
use ChurchCRM\model\ChurchCRM\VolunteerPositionQuery;
use ChurchCRM\model\ChurchCRM\VolunteerScheduleQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Volunteer\Service\VolunteerMinistryService;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Pessoa × data para um ministério: as datas em que ele serve, as pessoas do banco (e quem
 * mais estiver escalado nele), e em cada célula tudo o que a pessoa tem naquele dia, em
 * qualquer ministério ou igreja, com os conflitos que o motor encontra em cada escala.
 */
class MatrizDeEscala
{
    public const MAX_SEMANAS = 26;

    private MotorDeConflitos $motor;

    /** @var array<int, Configuracao> */
    private array $configuracoes = [];

    public function __construct(?MotorDeConflitos $motor = null)
    {
        $this->motor = $motor ?? new MotorDeConflitos();
    }

    /** @return array<string, mixed> */
    public function montar(int $ministerioId, string $de, string $ate): array
    {
        return IgrejaContexto::semFiltro(fn (): array => $this->montarSemFiltro($ministerioId, $de, $ate));
    }

    /** @return array<string, mixed> */
    private function montarSemFiltro(int $ministerioId, string $de, string $ate): array
    {
        $ocorrencias = VolunteerOccurrenceQuery::create()
            ->filterByStatus(VolunteerOccurrence::STATUS_SCHEDULED)
            ->filterByOccurrenceDate(['min' => $de, 'max' => $ate])
            ->useScheduleQuery()
                ->filterByMinistryId($ministerioId)
            ->endUse()
            ->orderByOccurrenceDate()
            ->find();

        $datas = [];
        foreach ($ocorrencias as $ocorrencia) {
            $servico = $this->motor->servicoDa($ocorrencia);
            $dia = $ocorrencia->getOccurrenceDate('Y-m-d');
            $datas[$dia]['data'] = $dia;
            $datas[$dia]['ocorrencias'][] = [
                'id' => (int) $ocorrencia->getId(),
                'nome' => (string) VolunteerScheduleQuery::create()->findPk((int) $ocorrencia->getScheduleId())?->getName(),
                'inicio' => $servico?->inicio?->format('H:i'),
            ];
        }

        $pessoaIds = (new VolunteerMinistryService())->getPoolPersonIds($ministerioId);
        if ($ocorrencias->count() > 0) {
            $escalados = VolunteerAssignmentQuery::create()
                ->filterByOccurrenceId($ocorrencias->getPrimaryKeys(), Criteria::IN)
                ->filterByStatus([VolunteerAssignment::STATUS_PENDING, VolunteerAssignment::STATUS_ACCEPTED], Criteria::IN)
                ->select(['PersonId'])
                ->find()
                ->getData();
            $pessoaIds = array_values(array_unique(array_merge($pessoaIds, array_map('intval', $escalados))));
        }

        $pessoas = [];
        $resumo = ['bloqueios' => 0, 'alertas' => 0, 'indisponiveis' => 0];
        if ($pessoaIds !== []) {
            foreach (PersonQuery::create()->filterById($pessoaIds, Criteria::IN)->orderByFirstName()->orderByLastName()->find() as $pessoa) {
                $linha = $this->linha((int) $pessoa->getId(), $ministerioId, array_keys($datas), $de, $ate, $resumo);
                $pessoas[] = ['id' => (int) $pessoa->getId(), 'nome' => $pessoa->getFullName()] + $linha;
            }
        }

        return ['datas' => array_values($datas), 'pessoas' => $pessoas, 'resumo' => $resumo];
    }

    /**
     * @param list<string> $dias
     * @param array{bloqueios: int, alertas: int, indisponiveis: int} $resumo
     *
     * @return array{dias: array<string, array<string, mixed>>, total: int}
     */
    private function linha(int $pessoaId, int $ministerioId, array $dias, string $de, string $ate, array &$resumo): array
    {
        // As regras olham o mês inteiro e as semanas seguidas, então a busca vai além da janela.
        $semanas = max(6, ($this->configuracaoDe($ministerioId)->valor('consecutivas') ?? 0) + 1);
        $inicio = (new \DateTimeImmutable($de))->modify('first day of this month')->modify('-' . $semanas . ' weeks');
        $fim = (new \DateTimeImmutable($ate))->modify('last day of this month')->modify('+' . $semanas . ' weeks');

        $servicos = [];
        $escalacoesPorOcorrencia = [];
        foreach ($this->motor->escalacoesVivas($pessoaId, $inicio->format('Y-m-d'), $fim->format('Y-m-d')) as $escalacao) {
            $ocorrencia = $escalacao->getOccurrence();
            $servico = $ocorrencia === null ? null : $this->motor->servicoDa($ocorrencia);
            if ($servico === null) {
                continue;
            }
            $servicos[$servico->ocorrenciaId] = $servico;
            $escalacoesPorOcorrencia[$servico->ocorrenciaId][] = $escalacao;
        }
        $indisponibilidades = $this->motor->indisponibilidadesDe($pessoaId);

        $celulas = [];
        $total = 0;
        foreach ($servicos as $ocorrenciaId => $servico) {
            $dia = $servico->data->format('Y-m-d');
            if ($dia < $de || $dia > $ate) {
                continue;
            }
            $outros = array_values(array_filter($servicos, static fn (Servico $s): bool => $s->ocorrenciaId !== $ocorrenciaId));
            $conflitos = $this->motor->avaliar($servico, $outros, $indisponibilidades, $this->configuracaoDe($servico->ministerioId));
            foreach ($conflitos as $conflito) {
                $conflito->bloqueia() ? $resumo['bloqueios']++ : $resumo['alertas']++;
            }
            foreach ($escalacoesPorOcorrencia[$ocorrenciaId] as $escalacao) {
                $doMinisterio = $servico->ministerioId === $ministerioId;
                $total += $doMinisterio ? 1 : 0;
                $celulas[$dia]['escalas'][] = [
                    'ocorrenciaId' => $ocorrenciaId,
                    'descricao' => $servico->descricao,
                    'posicao' => (string) VolunteerPositionQuery::create()->findPk((int) $escalacao->getPositionId())?->getName(),
                    'status' => (string) $escalacao->getStatus(),
                    'doMinisterio' => $doMinisterio,
                    'conflitos' => array_map(static fn (Conflito $c): array => $c->paraArray(), $conflitos),
                ];
            }
        }

        foreach ($dias as $dia) {
            $diaTodo = new Servico(new \DateTimeImmutable($dia), null, null, 0, '', null, 0);
            foreach ($indisponibilidades as $periodo) {
                if ($periodo->vale($diaTodo)) {
                    $celulas[$dia]['indisponivel'] = $periodo->descricao();
                    $resumo['indisponiveis']++;
                    break;
                }
            }
        }

        return ['dias' => $celulas, 'total' => $total];
    }

    private function configuracaoDe(int $ministerioId): Configuracao
    {
        return $this->configuracoes[$ministerioId] ??= $this->motor->configuracao($this->motor->igrejaDoMinisterio($ministerioId), $ministerioId);
    }
}
