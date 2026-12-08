<?php

namespace ChurchCRM\Sara\Escala;

use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\model\ChurchCRM\VolunteerAssignment;
use ChurchCRM\model\ChurchCRM\VolunteerAssignmentQuery;
use ChurchCRM\model\ChurchCRM\VolunteerOccurrence;
use ChurchCRM\model\ChurchCRM\VolunteerOccurrenceQuery;
use ChurchCRM\model\ChurchCRM\VolunteerPositionQuery;
use ChurchCRM\model\ChurchCRM\VolunteerScheduleQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Volunteer\Service\VolunteerAssignmentService;
use ChurchCRM\Volunteer\VolunteerException;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Preenche as vagas de um ministério num período. Para cada vaga, entre as pessoas do banco
 * qualificadas para a função, descarta quem teria bloqueio no motor de conflitos e escolhe
 * quem está com menos escalas (nesta simulação e nas últimas semanas), depois quem tem menos
 * alertas, depois quem serviu há mais tempo. Nada é gravado até publicar.
 */
class GeradorDeEscala
{
    /** Quantas semanas para trás contam como histórico no rodízio. */
    public const SEMANAS_DE_HISTORICO = 12;

    /** Teto de propostas gravadas numa publicação. */
    public const MAX_PUBLICAR = 500;

    private const SERVIRAM = [VolunteerAssignment::STATUS_PENDING, VolunteerAssignment::STATUS_ACCEPTED, VolunteerAssignment::STATUS_COMPLETED];

    private MotorDeConflitos $motor;

    private VolunteerAssignmentService $escalacoes;

    public function __construct(?MotorDeConflitos $motor = null, ?VolunteerAssignmentService $escalacoes = null)
    {
        $this->motor = $motor ?? new MotorDeConflitos();
        $this->escalacoes = $escalacoes ?? new VolunteerAssignmentService();
    }

    /**
     * Escolhe uma pessoa para cada vaga. Não toca o banco: as vagas já trazem os candidatos
     * em ordem de rodízio, e `$avaliar` devolve os conflitos de pôr a pessoa na ocorrência,
     * dadas as ocorrências que esta simulação já lhe deu.
     *
     * @param list<array{ocorrenciaId: int, data: string, posicaoId: int, posicao: string, quantas: int, candidatos: array<int, string>}> $vagas
     * @param callable(int $pessoaId, int $ocorrenciaId, list<int> $jaPropostas): list<Conflito> $avaliar
     * @param array<int, int> $historico escalas recentes e já marcadas no ministério, por pessoa
     *
     * @return array{propostas: list<array<string, mixed>>, lacunas: list<array<string, mixed>>, carga: array<int, int>}
     */
    public static function distribuir(array $vagas, callable $avaliar, array $historico): array
    {
        usort($vagas, static fn (array $a, array $b): int => [$a['data'], $a['ocorrenciaId'], $a['posicaoId']] <=> [$b['data'], $b['ocorrenciaId'], $b['posicaoId']]);

        $propostas = [];
        $lacunas = [];
        $carga = [];
        /** @var array<int, list<int>> $porPessoa ocorrências propostas a cada pessoa */
        $porPessoa = [];
        /** @var array<int, array<int, true>> $naOcorrencia pessoas já propostas em cada ocorrência */
        $naOcorrencia = [];

        foreach ($vagas as $vaga) {
            for ($n = 0; $n < $vaga['quantas']; $n++) {
                $melhor = null;
                $bloqueados = 0;
                $ordem = 0;
                foreach ($vaga['candidatos'] as $pessoaId => $nome) {
                    $ordem++;
                    if (isset($naOcorrencia[$vaga['ocorrenciaId']][$pessoaId])) {
                        continue;
                    }
                    $conflitos = $avaliar($pessoaId, $vaga['ocorrenciaId'], $porPessoa[$pessoaId] ?? []);
                    if (MotorDeConflitos::bloqueios($conflitos) !== []) {
                        $bloqueados++;
                        continue;
                    }
                    $nota = [($carga[$pessoaId] ?? 0) + ($historico[$pessoaId] ?? 0), count($conflitos), $ordem];
                    if ($melhor === null || $nota < $melhor['nota']) {
                        $melhor = ['pessoaId' => $pessoaId, 'nome' => $nome, 'nota' => $nota, 'conflitos' => $conflitos];
                    }
                }

                if ($melhor === null) {
                    $lacunas[] = [
                        'ocorrenciaId' => $vaga['ocorrenciaId'],
                        'data' => $vaga['data'],
                        'posicaoId' => $vaga['posicaoId'],
                        'posicao' => $vaga['posicao'],
                        'motivo' => $vaga['candidatos'] === []
                            ? gettext('Ninguém do banco de voluntários está qualificado para esta função.')
                            : ($bloqueados > 0
                                ? gettext('Todas as pessoas qualificadas têm bloqueio nesta data ou já estão neste culto.')
                                : gettext('Todas as pessoas qualificadas já estão neste culto.')),
                    ];
                    continue;
                }

                $pessoaId = $melhor['pessoaId'];
                $carga[$pessoaId] = ($carga[$pessoaId] ?? 0) + 1;
                $porPessoa[$pessoaId][] = $vaga['ocorrenciaId'];
                $naOcorrencia[$vaga['ocorrenciaId']][$pessoaId] = true;
                $propostas[] = [
                    'ocorrenciaId' => $vaga['ocorrenciaId'],
                    'data' => $vaga['data'],
                    'posicaoId' => $vaga['posicaoId'],
                    'posicao' => $vaga['posicao'],
                    'pessoaId' => $pessoaId,
                    'nome' => $melhor['nome'],
                    'conflitos' => array_map(static fn (Conflito $c): array => $c->paraArray(), $melhor['conflitos']),
                ];
            }
        }

        return ['propostas' => $propostas, 'lacunas' => $lacunas, 'carga' => $carga];
    }

    /**
     * Monta as vagas do ministério no período (o que falta para o mínimo de cada função) e
     * distribui. Devolve também o histórico de cada pessoa, para a tela mostrar a carga.
     *
     * @return array<string, mixed>
     */
    public function simular(int $ministerioId, string $de, string $ate): array
    {
        return IgrejaContexto::semFiltro(function () use ($ministerioId, $de, $ate): array {
            $ocorrencias = VolunteerOccurrenceQuery::create()
                ->filterByStatus(VolunteerOccurrence::STATUS_SCHEDULED)
                ->filterByOccurrenceDate(['min' => $de, 'max' => $ate])
                ->useScheduleQuery()
                    ->filterByMinistryId($ministerioId)
                ->endUse()
                ->find();
            $porId = [];
            foreach ($ocorrencias as $ocorrencia) {
                $porId[(int) $ocorrencia->getId()] = $ocorrencia;
            }

            $vagas = [];
            $nomes = [];
            foreach ($this->escalacoes->getGaps(array_keys($porId)) as $ocorrenciaId => $lacuna) {
                foreach ($lacuna['requirements'] as $posicaoId => $requisito) {
                    if ($requisito['gapCount'] <= 0) {
                        continue;
                    }
                    $posicao = VolunteerPositionQuery::create()->findPk((int) $posicaoId);
                    if ($posicao === null) {
                        continue;
                    }
                    $candidatos = [];
                    foreach ($this->escalacoes->getEligiblePeople($porId[$ocorrenciaId], $posicao) as $pessoa) {
                        if ($pessoa['inPool']) {
                            $candidatos[(int) $pessoa['personId']] = (string) $pessoa['displayName'];
                            $nomes[(int) $pessoa['personId']] = (string) $pessoa['displayName'];
                        }
                    }
                    $vagas[] = [
                        'ocorrenciaId' => (int) $ocorrenciaId,
                        'data' => $porId[$ocorrenciaId]->getOccurrenceDate('Y-m-d'),
                        'posicaoId' => (int) $posicaoId,
                        'posicao' => (string) ($requisito['positionName'] ?? $posicao->getName()),
                        'quantas' => (int) $requisito['gapCount'],
                        'candidatos' => $candidatos,
                    ];
                }
            }

            $historico = $this->historico($ministerioId, array_keys($nomes), $de, $ate);
            $resultado = self::distribuir($vagas, $this->avaliador($porId, $de, $ate), $historico);

            $carga = [];
            foreach ($nomes as $pessoaId => $nome) {
                $carga[] = [
                    'pessoaId' => $pessoaId,
                    'nome' => $nome,
                    'historico' => $historico[$pessoaId] ?? 0,
                    'propostas' => $resultado['carga'][$pessoaId] ?? 0,
                ];
            }
            usort($carga, static fn (array $a, array $b): int => [$b['propostas'], $a['nome']] <=> [$a['propostas'], $b['nome']]);

            return [
                'propostas' => $resultado['propostas'],
                'lacunas' => $resultado['lacunas'],
                'carga' => $carga,
                'semanasDeHistorico' => self::SEMANAS_DE_HISTORICO,
            ];
        });
    }

    /**
     * Grava as propostas escolhidas, uma a uma, como escalas pendentes de resposta. Cada uma
     * passa pelas mesmas checagens de uma escala manual (inclusive o motor de conflitos), então
     * algo que mudou desde a simulação é recusado e informado, sem desfazer as outras.
     *
     * @param list<array{ocorrenciaId: int, posicaoId: int, pessoaId: int}> $propostas
     *
     * @return array{publicadas: int, falhas: list<array{ocorrenciaId: int, posicaoId: int, pessoaId: int, mensagem: string}>}
     */
    public function publicar(int $ministerioId, array $propostas, User $quem): array
    {
        $publicadas = 0;
        $falhas = [];
        foreach ($propostas as $proposta) {
            $ocorrenciaId = (int) ($proposta['ocorrenciaId'] ?? 0);
            $posicaoId = (int) ($proposta['posicaoId'] ?? 0);
            $pessoaId = (int) ($proposta['pessoaId'] ?? 0);
            $ocorrencia = VolunteerOccurrenceQuery::create()->findPk($ocorrenciaId);
            $posicao = VolunteerPositionQuery::create()->findPk($posicaoId);
            $escala = $ocorrencia === null ? null : VolunteerScheduleQuery::create()->findPk((int) $ocorrencia->getScheduleId());
            try {
                if ($ocorrencia === null || $posicao === null || $escala === null || (int) $escala->getMinistryId() !== $ministerioId) {
                    throw VolunteerException::notFound(gettext('Culto ou função não encontrados neste ministério.'));
                }
                $this->escalacoes->assign($ocorrencia, $posicao, $pessoaId, $quem, [
                    'status' => VolunteerAssignment::STATUS_PENDING,
                ]);
                $publicadas++;
            } catch (VolunteerException $e) {
                $falhas[] = ['ocorrenciaId' => $ocorrenciaId, 'posicaoId' => $posicaoId, 'pessoaId' => $pessoaId, 'mensagem' => $e->getMessage()];
            }
        }

        return ['publicadas' => $publicadas, 'falhas' => $falhas];
    }

    /**
     * @param array<int, VolunteerOccurrence> $ocorrencias
     *
     * @return callable(int, int, list<int>): list<Conflito>
     */
    private function avaliador(array $ocorrencias, string $de, string $ate): callable
    {
        $reais = [];
        $indisponibilidades = [];
        $configuracoes = [];
        $inicio = (new \DateTimeImmutable($de))->modify('first day of this month')->modify('-8 weeks')->format('Y-m-d');
        $fim = (new \DateTimeImmutable($ate))->modify('last day of this month')->modify('+8 weeks')->format('Y-m-d');

        return function (int $pessoaId, int $ocorrenciaId, array $jaPropostas) use ($ocorrencias, &$reais, &$indisponibilidades, &$configuracoes, $inicio, $fim): array {
            $novo = $this->motor->servicoDa($ocorrencias[$ocorrenciaId]);
            if ($novo === null) {
                return [];
            }
            if (!isset($reais[$pessoaId])) {
                $reais[$pessoaId] = [];
                foreach ($this->motor->escalacoesVivas($pessoaId, $inicio, $fim) as $escalacao) {
                    $ocorrencia = $escalacao->getOccurrence();
                    $servico = $ocorrencia === null ? null : $this->motor->servicoDa($ocorrencia);
                    if ($servico !== null) {
                        $reais[$pessoaId][$servico->ocorrenciaId] = $servico;
                    }
                }
                $indisponibilidades[$pessoaId] = $this->motor->indisponibilidadesDe($pessoaId);
            }
            $outros = $reais[$pessoaId];
            foreach ($jaPropostas as $id) {
                $servico = $this->motor->servicoDa($ocorrencias[$id]);
                if ($servico !== null) {
                    $outros[$id] = $servico;
                }
            }
            unset($outros[$ocorrenciaId]);
            $configuracoes[$novo->ministerioId] ??= $this->motor->configuracao($this->motor->igrejaDoMinisterio($novo->ministerioId), $novo->ministerioId);

            return $this->motor->avaliar($novo, array_values($outros), $indisponibilidades[$pessoaId], $configuracoes[$novo->ministerioId]);
        };
    }

    /**
     * Escalas de cada pessoa neste ministério nas semanas antes do período e as que ela já
     * tem dentro dele.
     *
     * @param list<int> $pessoaIds
     *
     * @return array<int, int>
     */
    private function historico(int $ministerioId, array $pessoaIds, string $de, string $ate): array
    {
        if ($pessoaIds === []) {
            return [];
        }
        $inicio = (new \DateTimeImmutable($de))->modify('-' . self::SEMANAS_DE_HISTORICO . ' weeks')->format('Y-m-d');
        $linhas = VolunteerAssignmentQuery::create()
            ->filterByPersonId($pessoaIds, Criteria::IN)
            ->filterByStatus(self::SERVIRAM, Criteria::IN)
            ->useOccurrenceQuery()
                ->filterByOccurrenceDate(['min' => $inicio, 'max' => $ate])
                ->useScheduleQuery()
                    ->filterByMinistryId($ministerioId)
                ->endUse()
            ->endUse()
            ->select(['PersonId'])
            ->find()
            ->getData();

        $historico = [];
        foreach ($linhas as $pessoaId) {
            $historico[(int) $pessoaId] = ($historico[(int) $pessoaId] ?? 0) + 1;
        }

        return $historico;
    }
}
