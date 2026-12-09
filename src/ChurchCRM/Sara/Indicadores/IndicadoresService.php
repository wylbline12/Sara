<?php

namespace ChurchCRM\Sara\Indicadores;

use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\model\ChurchCRM\User;
use Propel\Runtime\Propel;

/**
 * Indicadores consolidados da rede: crescimento, frequência, retenção, quem serve e a carga de quem
 * serve, igreja por igreja e somados. As contagens cruzam as igrejas, por isso a consulta é direta
 * nas tabelas e não passa pelo filtro da igreja ativa.
 */
final class IndicadoresService
{
    private const ESCALACOES_VALIDAS = "('pending', 'accepted', 'completed')";

    public static function podeVer(User $usuario): bool
    {
        return $usuario->isAdmin();
    }

    /**
     * @return array{
     *     meses: int,
     *     janelas: array<string, \DateTimeImmutable>,
     *     igrejas: list<array<string, mixed>>,
     *     rede: array<string, mixed>,
     *     grafico: array{meses: string[], series: list<array{id: int, nome: string, valores: int[]}>},
     *     limite: int
     * }
     */
    public function montar(int $meses, \DateTimeImmutable $hoje): array
    {
        $janelas = Indicadores::janelas($hoje, $meses);
        $igrejas = IgrejaQuery::create()->filterByAtiva(true)->orderByOrdem()->orderById()->find();

        $ativos = $this->porIgreja(
            'SELECT per_igr_ID igr, COUNT(*) total, SUM(per_cls_ID = 1) membros, SUM(per_cls_ID IN (1, 2)) base
             FROM person_per WHERE per_DateDeactivated IS NULL GROUP BY per_igr_ID',
            []
        );
        $novos = $this->porIgreja(
            'SELECT per_igr_ID igr,
                SUM(per_DateEntered >= :ini AND per_DateEntered < :fim) atual,
                SUM(per_DateEntered >= :iniAnt AND per_DateEntered < :fimAnt) anterior,
                SUM(per_MembershipDate >= :ini AND per_MembershipDate < :fim) membros,
                SUM(per_MembershipDate >= :iniAnt AND per_MembershipDate < :fimAnt) membrosAnterior
             FROM person_per GROUP BY per_igr_ID',
            $this->parametros($janelas)
        );
        $celulas = $this->porIgreja(
            'SELECT cel_igr_ID igr, COUNT(*) reunioes, AVG(crl_Presentes) media, SUM(crl_Visitantes) visitantes
             FROM celula_relatorio_crl JOIN celula_cel ON cel_ID = crl_cel_ID
             WHERE crl_Realizada = 1 AND crl_Data >= :ini AND crl_Data < :fim GROUP BY cel_igr_ID',
            $this->parametros($janelas, false)
        );
        $consolidacao = $this->porIgreja(
            "SELECT csl_igr_ID igr, COUNT(*) entraram, SUM(csl_Etapa IN ('integracao', 'membro')) integrados
             FROM consolidacao_csl WHERE csl_CriadoEm >= :ini AND csl_CriadoEm < :fim GROUP BY csl_igr_ID",
            $this->parametros($janelas, false)
        );
        $atual = $this->presentes($janelas['inicio'], $janelas['fim']);
        $anterior = $this->presentes($janelas['inicioAnterior'], $janelas['fimAnterior']);
        $escalacoes = $this->escalacoes($janelas['inicio'], $janelas['fim']);

        $linhas = [];
        foreach ($igrejas as $igreja) {
            $id = (int) $igreja->getId();
            $linhas[] = ['id' => $id, 'nome' => $igreja->getNome()] + $this->indicadores(
                $ativos[$id] ?? [],
                $novos[$id] ?? [],
                $celulas[$id] ?? [],
                $consolidacao[$id] ?? [],
                $atual[$id] ?? [],
                $anterior[$id] ?? [],
                $escalacoes[$id] ?? [],
                $meses
            );
        }

        $rede = ['id' => 0, 'nome' => gettext('Rede toda')] + $this->indicadores(
            $this->somar($ativos),
            $this->somar($novos),
            $this->somarCelulas($celulas),
            $this->somar($consolidacao),
            array_merge(...array_values($atual ?: [[]])),
            array_merge(...array_values($anterior ?: [[]])),
            $this->somarPorPessoa($escalacoes),
            $meses
        );

        return [
            'meses' => $meses,
            'janelas' => $janelas,
            'igrejas' => $linhas,
            'rede' => $rede,
            'grafico' => $this->novosPorMes($hoje, $meses, $linhas),
            'limite' => Indicadores::limiteDeEscalacoes($meses),
        ];
    }

    /**
     * @param array<string, mixed> $ativos
     * @param array<string, mixed> $novos
     * @param array<string, mixed> $celulas
     * @param array<string, mixed> $consolidacao
     * @param int[]                $presentes
     * @param int[]                $presentesAntes
     * @param array<int, int>      $escalacoes
     *
     * @return array<string, mixed>
     */
    private function indicadores(array $ativos, array $novos, array $celulas, array $consolidacao, array $presentes, array $presentesAntes, array $escalacoes, int $meses): array
    {
        $novosAtual = (int) ($novos['atual'] ?? 0);
        $novosAntes = (int) ($novos['anterior'] ?? 0);
        $frequentes = count(array_unique($presentes));
        $frequentesAntes = count(array_unique($presentesAntes));
        $base = (int) ($ativos['base'] ?? 0);
        $carga = Indicadores::carga($escalacoes, $meses);

        return [
            'pessoas' => (int) ($ativos['total'] ?? 0),
            'membros' => (int) ($ativos['membros'] ?? 0),
            'base' => $base,
            'novos' => $novosAtual,
            'novosAnterior' => $novosAntes,
            'novosVariacao' => Indicadores::variacao($novosAtual, $novosAntes),
            'novosMembros' => (int) ($novos['membros'] ?? 0),
            'novosMembrosAnterior' => (int) ($novos['membrosAnterior'] ?? 0),
            'frequentes' => $frequentes,
            'frequentesAnterior' => $frequentesAntes,
            'frequentesVariacao' => Indicadores::variacao($frequentes, $frequentesAntes),
            'reunioes' => (int) ($celulas['reunioes'] ?? 0),
            'mediaCelula' => isset($celulas['media']) && $celulas['media'] !== null ? round((float) $celulas['media'], 1) : null,
            'visitantesCelula' => (int) ($celulas['visitantes'] ?? 0),
            'retencao' => Indicadores::retencao($presentesAntes, $presentes),
            'retidos' => count(array_intersect(array_unique($presentesAntes), $presentes)),
            'consolidacaoEntraram' => (int) ($consolidacao['entraram'] ?? 0),
            'consolidacaoIntegrados' => (int) ($consolidacao['integrados'] ?? 0),
            'consolidacao' => Indicadores::percentual((int) ($consolidacao['integrados'] ?? 0), (int) ($consolidacao['entraram'] ?? 0)),
            'servindo' => Indicadores::percentual($carga['servos'], $base),
        ] + $carga;
    }

    /** @return array<string, string> */
    private function parametros(array $janelas, bool $comAnterior = true): array
    {
        $dia = static fn (\DateTimeImmutable $d): string => $d->format('Y-m-d');
        $parametros = ['ini' => $dia($janelas['inicio']), 'fim' => $dia($janelas['fim']->modify('+1 day'))];
        if ($comAnterior) {
            $parametros['iniAnt'] = $dia($janelas['inicioAnterior']);
            $parametros['fimAnt'] = $dia($janelas['fimAnterior']->modify('+1 day'));
        }

        return $parametros;
    }

    /** @return array<int, array<string, mixed>> */
    private function porIgreja(string $sql, array $parametros): array
    {
        $comando = Propel::getConnection()->prepare($sql);
        $comando->execute($parametros);
        $resultado = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $resultado[(int) $linha['igr']] = $linha;
        }

        return $resultado;
    }

    /**
     * Quem esteve num evento ou numa célula da igreja no período (cada pessoa uma vez por igreja).
     *
     * @return array<int, int[]>
     */
    private function presentes(\DateTimeImmutable $de, \DateTimeImmutable $ate): array
    {
        $comando = Propel::getConnection()->prepare(
            'SELECT e.event_igr_id igr, a.person_id per
             FROM event_attend a JOIN events_event e ON e.event_id = a.event_id
             WHERE e.event_start >= :ini AND e.event_start < :fim
             UNION
             SELECT c.cel_igr_ID, p.cpr_per_ID
             FROM celula_presenca_cpr p
             JOIN celula_relatorio_crl r ON r.crl_ID = p.cpr_crl_ID
             JOIN celula_cel c ON c.cel_ID = r.crl_cel_ID
             WHERE r.crl_Realizada = 1 AND r.crl_Data >= :ini2 AND r.crl_Data < :fim2'
        );
        $ini = $de->format('Y-m-d');
        $fim = $ate->modify('+1 day')->format('Y-m-d');
        $comando->execute(['ini' => $ini, 'fim' => $fim, 'ini2' => $ini, 'fim2' => $fim]);
        $porIgreja = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $porIgreja[(int) $linha['igr']][] = (int) $linha['per'];
        }

        return $porIgreja;
    }

    /**
     * Escalações de cada voluntário no período, pela igreja do ministério.
     *
     * @return array<int, array<int, int>>
     */
    private function escalacoes(\DateTimeImmutable $de, \DateTimeImmutable $ate): array
    {
        $comando = Propel::getConnection()->prepare(
            'SELECT m.vmin_igr_ID igr, g.vasg_per_ID per, COUNT(*) total
             FROM volunteer_assignment_vasg g
             JOIN volunteer_occurrence_vocc o ON o.vocc_ID = g.vasg_vocc_ID
             JOIN volunteer_schedule_vsch s ON s.vsch_ID = o.vocc_vsch_ID
             JOIN volunteer_ministry_vmin m ON m.vmin_ID = s.vsch_vmin_ID
             WHERE g.vasg_Status IN ' . self::ESCALACOES_VALIDAS . "
               AND o.vocc_Status = 'scheduled'
               AND o.vocc_OccurrenceDate >= :ini AND o.vocc_OccurrenceDate < :fim
             GROUP BY m.vmin_igr_ID, g.vasg_per_ID"
        );
        $comando->execute(['ini' => $de->format('Y-m-d'), 'fim' => $ate->modify('+1 day')->format('Y-m-d')]);
        $porIgreja = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $porIgreja[(int) $linha['igr']][(int) $linha['per']] = (int) $linha['total'];
        }

        return $porIgreja;
    }

    /**
     * @param array<int, array<string, mixed>> $porIgreja
     *
     * @return array<string, int>
     */
    private function somar(array $porIgreja): array
    {
        $soma = [];
        foreach ($porIgreja as $linha) {
            foreach ($linha as $chave => $valor) {
                if ($chave !== 'igr') {
                    $soma[$chave] = ($soma[$chave] ?? 0) + (int) $valor;
                }
            }
        }

        return $soma;
    }

    /**
     * A média de presentes da rede pesa cada igreja pelo número de reuniões.
     *
     * @param array<int, array<string, mixed>> $porIgreja
     *
     * @return array<string, mixed>
     */
    private function somarCelulas(array $porIgreja): array
    {
        $reunioes = 0;
        $presencas = 0.0;
        $visitantes = 0;
        foreach ($porIgreja as $linha) {
            $reunioes += (int) $linha['reunioes'];
            $presencas += (float) $linha['media'] * (int) $linha['reunioes'];
            $visitantes += (int) $linha['visitantes'];
        }

        return $reunioes === 0 ? [] : ['reunioes' => $reunioes, 'media' => $presencas / $reunioes, 'visitantes' => $visitantes];
    }

    /**
     * Quem serve em mais de uma igreja conta uma vez na rede, com as escalações somadas.
     *
     * @param array<int, array<int, int>> $porIgreja
     *
     * @return array<int, int>
     */
    private function somarPorPessoa(array $porIgreja): array
    {
        $porPessoa = [];
        foreach ($porIgreja as $pessoas) {
            foreach ($pessoas as $pessoa => $total) {
                $porPessoa[$pessoa] = ($porPessoa[$pessoa] ?? 0) + $total;
            }
        }

        return $porPessoa;
    }

    /**
     * Pessoas cadastradas em cada mês, por igreja.
     *
     * @param list<array<string, mixed>> $igrejas
     *
     * @return array{meses: string[], series: list<array{id: int, nome: string, valores: int[]}>}
     */
    private function novosPorMes(\DateTimeImmutable $hoje, int $quantos, array $igrejas): array
    {
        $meses = Indicadores::meses($hoje, $quantos);
        $comando = Propel::getConnection()->prepare(
            "SELECT per_igr_ID igr, DATE_FORMAT(per_DateEntered, '%Y-%m') mes, COUNT(*) total
             FROM person_per WHERE per_DateEntered >= :ini GROUP BY per_igr_ID, mes"
        );
        $comando->execute(['ini' => $meses[0] . '-01']);
        $contagem = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $contagem[(int) $linha['igr']][$linha['mes']] = (int) $linha['total'];
        }

        $series = [];
        foreach ($igrejas as $igreja) {
            $series[] = [
                'id' => $igreja['id'],
                'nome' => $igreja['nome'],
                'valores' => array_map(static fn (string $mes): int => $contagem[$igreja['id']][$mes] ?? 0, $meses),
            ];
        }

        return ['meses' => $meses, 'series' => $series];
    }
}
