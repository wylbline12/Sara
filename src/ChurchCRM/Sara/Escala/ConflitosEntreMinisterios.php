<?php

namespace ChurchCRM\Sara\Escala;

use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\VolunteerAssignment;
use ChurchCRM\model\ChurchCRM\VolunteerAssignmentQuery;
use ChurchCRM\model\ChurchCRM\VolunteerOccurrence;
use ChurchCRM\model\ChurchCRM\VolunteerOccurrenceQuery;
use ChurchCRM\model\ChurchCRM\VolunteerPositionQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Pessoas já escaladas em dois ministérios ao mesmo tempo. O motor confere uma pessoa no
 * momento de escalar; isto olha as escalas que já existem, porque o conflito também nasce
 * depois: um horário que muda, um bloqueio liberado com justificativa, um alerta aceito.
 */
class ConflitosEntreMinisterios
{
    private const REGRA = 'sobreposicao';

    private MotorDeConflitos $motor;

    /** @var array<int, Configuracao> */
    private array $configuracoes = [];

    public function __construct(?MotorDeConflitos $motor = null)
    {
        $this->motor = $motor ?? new MotorDeConflitos();
    }

    /**
     * Os conflitos de quem está escalado nessas ocorrências, contra qualquer escala sua no
     * mesmo dia em outro ministério. Ao menos um dos lados está na lista.
     *
     * @param list<int> $ocorrenciaIds
     *
     * @return list<array{pessoaId: int, pessoa: string, data: string, severidade: string, mesmoHorario: bool, escalas: list<array{ocorrenciaId: int, ministerioId: int, descricao: string, posicao: string, status: string}>}>
     */
    public function nasOcorrencias(array $ocorrenciaIds): array
    {
        if ($ocorrenciaIds === []) {
            return [];
        }

        return IgrejaContexto::semFiltro(fn (): array => $this->buscar(array_values(array_unique(array_map('intval', $ocorrenciaIds)))));
    }

    /**
     * Compara os serviços de uma pessoa dois a dois. Puro: não toca o banco.
     *
     * @param list<Servico> $servicos
     * @param callable(int): Configuracao $configuracaoDe ajustes do ministério
     * @param array<int, true>|null $alvo só pares com ao menos um lado nestas ocorrências
     *
     * @return list<array{a: Servico, b: Servico, severidade: string, mesmoHorario: bool}>
     */
    public static function pares(array $servicos, callable $configuracaoDe, ?array $alvo = null): array
    {
        usort($servicos, static fn (Servico $x, Servico $y): int => [$x->data->format('Y-m-d'), $x->inicio?->getTimestamp() ?? 0, $x->ocorrenciaId]
            <=> [$y->data->format('Y-m-d'), $y->inicio?->getTimestamp() ?? 0, $y->ocorrenciaId]);

        $pares = [];
        $total = count($servicos);
        for ($i = 0; $i < $total; $i++) {
            for ($j = $i + 1; $j < $total; $j++) {
                [$a, $b] = [$servicos[$i], $servicos[$j]];
                if (!$a->mesmoDia($b)) {
                    break;
                }
                if ($a->ocorrenciaId === $b->ocorrenciaId || $a->ministerioId === $b->ministerioId) {
                    continue;
                }
                if ($alvo !== null && !isset($alvo[$a->ocorrenciaId]) && !isset($alvo[$b->ocorrenciaId])) {
                    continue;
                }
                $intervalo = $a->intervaloAte($b);
                if ($intervalo !== null && $intervalo >= 0) {
                    continue;
                }
                $severidade = self::severidade([$configuracaoDe($a->ministerioId), $configuracaoDe($b->ministerioId)], $intervalo !== null);
                if ($severidade !== null) {
                    $pares[] = ['a' => $a, 'b' => $b, 'severidade' => $severidade, 'mesmoHorario' => $intervalo !== null];
                }
            }
        }

        return $pares;
    }

    /**
     * A regra de sobreposição vale se algum dos dois ministérios a mantém ligada, com a
     * severidade mais dura entre eles. Sem horário para comparar, só alerta, como no motor.
     *
     * @param list<Configuracao> $configuracoes
     */
    private static function severidade(array $configuracoes, bool $mesmoHorario): ?string
    {
        $ativas = array_values(array_filter($configuracoes, static fn (Configuracao $c): bool => $c->ativa(self::REGRA)));
        if ($ativas === []) {
            return null;
        }
        if (!$mesmoHorario) {
            return Conflito::ALERTA;
        }
        foreach ($ativas as $config) {
            if ($config->severidade(self::REGRA) === Conflito::BLOQUEIO) {
                return Conflito::BLOQUEIO;
            }
        }

        return Conflito::ALERTA;
    }

    /**
     * @param list<int> $ocorrenciaIds
     *
     * @return list<array<string, mixed>>
     */
    private function buscar(array $ocorrenciaIds): array
    {
        $datas = VolunteerOccurrenceQuery::create()
            ->filterById($ocorrenciaIds, Criteria::IN)
            ->filterByStatus(VolunteerOccurrence::STATUS_SCHEDULED)
            ->select(['OccurrenceDate'])
            ->find()
            ->getData();
        if ($datas === []) {
            return [];
        }
        $datas = array_map(static fn ($d): string => $d instanceof \DateTimeInterface ? $d->format('Y-m-d') : substr((string) $d, 0, 10), $datas);

        $pessoaIds = array_values(array_unique(array_map('intval', VolunteerAssignmentQuery::create()
            ->filterByOccurrenceId($ocorrenciaIds, Criteria::IN)
            ->filterByStatus([VolunteerAssignment::STATUS_PENDING, VolunteerAssignment::STATUS_ACCEPTED], Criteria::IN)
            ->select(['PersonId'])
            ->find()
            ->getData())));
        if ($pessoaIds === []) {
            return [];
        }

        $escalacoes = VolunteerAssignmentQuery::create()
            ->filterByPersonId($pessoaIds, Criteria::IN)
            ->filterByStatus([VolunteerAssignment::STATUS_PENDING, VolunteerAssignment::STATUS_ACCEPTED], Criteria::IN)
            ->useOccurrenceQuery()
                ->filterByStatus(VolunteerOccurrence::STATUS_SCHEDULED)
                ->filterByOccurrenceDate(['min' => min($datas), 'max' => max($datas)])
            ->endUse()
            ->find();

        $servicos = [];
        $detalhes = [];
        $posicaoIds = [];
        foreach ($escalacoes as $escalacao) {
            $ocorrencia = $escalacao->getOccurrence();
            $servico = $ocorrencia === null ? null : $this->motor->servicoDa($ocorrencia);
            if ($servico === null) {
                continue;
            }
            $pessoaId = (int) $escalacao->getPersonId();
            $servicos[$pessoaId][$servico->ocorrenciaId] = $servico;
            $detalhes[$pessoaId][$servico->ocorrenciaId][] = $escalacao;
            $posicaoIds[] = (int) $escalacao->getPositionId();
        }

        $posicoes = [];
        foreach (VolunteerPositionQuery::create()->filterById(array_values(array_unique($posicaoIds)), Criteria::IN)->find() as $posicao) {
            $posicoes[(int) $posicao->getId()] = (string) $posicao->getName();
        }

        $alvo = array_fill_keys($ocorrenciaIds, true);
        $encontrados = [];
        foreach ($servicos as $pessoaId => $daPessoa) {
            foreach (self::pares(array_values($daPessoa), $this->configuracaoDe(...), $alvo) as $par) {
                $encontrados[] = [$pessoaId, $par];
            }
        }
        if ($encontrados === []) {
            return [];
        }

        $nomes = [];
        foreach (PersonQuery::create()->filterById(array_values(array_unique(array_column($encontrados, 0))), Criteria::IN)->find() as $pessoa) {
            $nomes[(int) $pessoa->getId()] = $pessoa->getFullName();
        }

        $lado = static function (Servico $servico, array $escalacoesDaOcorrencia) use ($posicoes): array {
            $nomesDePosicao = array_unique(array_filter(array_map(
                static fn (VolunteerAssignment $e): string => $posicoes[(int) $e->getPositionId()] ?? '',
                $escalacoesDaOcorrencia
            )));
            $status = array_map(static fn (VolunteerAssignment $e): string => (string) $e->getStatus(), $escalacoesDaOcorrencia);

            return [
                'ocorrenciaId' => $servico->ocorrenciaId,
                'ministerioId' => $servico->ministerioId,
                'descricao' => $servico->descricao,
                'posicao' => implode(', ', $nomesDePosicao),
                'status' => in_array(VolunteerAssignment::STATUS_ACCEPTED, $status, true) ? VolunteerAssignment::STATUS_ACCEPTED : VolunteerAssignment::STATUS_PENDING,
            ];
        };

        $linhas = [];
        foreach ($encontrados as [$pessoaId, $par]) {
            $linhas[] = [
                'pessoaId' => $pessoaId,
                'pessoa' => $nomes[$pessoaId] ?? (string) $pessoaId,
                'data' => $par['a']->data->format('Y-m-d'),
                'severidade' => $par['severidade'],
                'mesmoHorario' => $par['mesmoHorario'],
                'escalas' => [
                    $lado($par['a'], $detalhes[$pessoaId][$par['a']->ocorrenciaId]),
                    $lado($par['b'], $detalhes[$pessoaId][$par['b']->ocorrenciaId]),
                ],
            ];
        }
        usort($linhas, static fn (array $x, array $y): int => [$x['data'], $x['severidade'] === Conflito::BLOQUEIO ? 0 : 1, $x['pessoa']]
            <=> [$y['data'], $y['severidade'] === Conflito::BLOQUEIO ? 0 : 1, $y['pessoa']]);

        return $linhas;
    }

    private function configuracaoDe(int $ministerioId): Configuracao
    {
        return $this->configuracoes[$ministerioId] ??= $this->motor->configuracao($this->motor->igrejaDoMinisterio($ministerioId), $ministerioId);
    }
}
