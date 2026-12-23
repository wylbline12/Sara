<?php

namespace ChurchCRM\Sara\Painel;

use ChurchCRM\Sara\Indicadores\Indicadores;

/**
 * Contas dos cartões do painel que não dependem do banco: frequência por janela e por semana,
 * qual fundo é o do dízimo e quanto falta para uma conta vencer.
 */
final class ContasDoPainel
{
    public const DIAS_FREQUENCIA = 30;
    public const SEMANAS = 8;

    /** Dias de presença que o painel precisa ler: as duas janelas de frequência ou as semanas do gráfico. */
    public static function diasDeHistorico(): int
    {
        return max(2 * self::DIAS_FREQUENCIA, 7 * self::SEMANAS);
    }

    /**
     * Quem esteve num evento ou numa célula nos últimos 30 dias (cada pessoa uma vez), contra os 30
     * dias anteriores, e quantas pessoas diferentes vieram em cada uma das últimas semanas.
     *
     * @param list<array{dia: string, pessoa: int}> $presencas dia em Y-m-d
     * @param list<int>|null                         $visiveis  null quando o usuário vê a igreja toda
     *
     * @return array{atual: int, anterior: int, variacao: ?float, semanas: list<array{inicio: \DateTimeImmutable, pessoas: int}>}
     */
    public static function frequencia(array $presencas, \DateTimeImmutable $hoje, ?array $visiveis = null): array
    {
        $hoje = $hoje->setTime(0, 0);
        $inicioAtual = $hoje->modify('-' . (self::DIAS_FREQUENCIA - 1) . ' days')->format('Y-m-d');
        $inicioAnterior = $hoje->modify('-' . (2 * self::DIAS_FREQUENCIA - 1) . ' days')->format('Y-m-d');
        $fim = $hoje->format('Y-m-d');

        $semanas = [];
        for ($i = self::SEMANAS - 1; $i >= 0; $i--) {
            $semanas[] = ['inicio' => $hoje->modify('-' . (7 * $i + 6) . ' days'), 'pessoas' => []];
        }

        $atual = [];
        $anterior = [];
        foreach ($presencas as $presenca) {
            $dia = $presenca['dia'];
            $pessoa = $presenca['pessoa'];
            if ($dia > $fim || ($visiveis !== null && !in_array($pessoa, $visiveis, true))) {
                continue;
            }
            if ($dia >= $inicioAtual) {
                $atual[$pessoa] = true;
            } elseif ($dia >= $inicioAnterior) {
                $anterior[$pessoa] = true;
            }
            foreach ($semanas as $i => $semana) {
                $inicio = $semana['inicio']->format('Y-m-d');
                if ($dia >= $inicio && $dia <= $semana['inicio']->modify('+6 days')->format('Y-m-d')) {
                    $semanas[$i]['pessoas'][$pessoa] = true;
                    break;
                }
            }
        }

        return [
            'atual' => count($atual),
            'anterior' => count($anterior),
            'variacao' => Indicadores::variacao(count($atual), count($anterior)),
            'semanas' => array_map(static fn (array $s): array => ['inicio' => $s['inicio'], 'pessoas' => count($s['pessoas'])], $semanas),
        ];
    }

    /** O fundo do dízimo é o que tem "dízimo" no nome, com ou sem acento, em qualquer caixa. */
    public static function ehDizimo(string $fundo): bool
    {
        $nome = mb_strtolower($fundo);
        $nome = strtr($nome, ['í' => 'i', 'ì' => 'i', 'î' => 'i']);

        return str_contains($nome, 'dizimo');
    }

    /**
     * @param list<array{fundo: string, valor: float}> $contribuicoes
     *
     * @return array{dizimos: float, temFundo: bool, porFundo: array<string, float>}
     */
    public static function porFundo(array $contribuicoes): array
    {
        $porFundo = [];
        $dizimos = 0.0;
        $temFundo = false;
        foreach ($contribuicoes as $c) {
            $fundo = $c['fundo'] !== '' ? $c['fundo'] : gettext('Sem fundo');
            $porFundo[$fundo] = round(($porFundo[$fundo] ?? 0.0) + $c['valor'], 2);
            if (self::ehDizimo($c['fundo'])) {
                $temFundo = true;
                $dizimos += $c['valor'];
            }
        }
        arsort($porFundo);

        return ['dizimos' => round($dizimos, 2), 'temFundo' => $temFundo, 'porFundo' => $porFundo];
    }

    /** Dias até o vencimento: negativo quando já venceu. */
    public static function diasAte(\DateTimeInterface $vencimento, \DateTimeImmutable $hoje): int
    {
        return (int) $hoje->setTime(0, 0)->diff(\DateTimeImmutable::createFromInterface($vencimento)->setTime(0, 0))->format('%r%a');
    }
}
