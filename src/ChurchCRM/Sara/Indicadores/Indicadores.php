<?php

namespace ChurchCRM\Sara\Indicadores;

/**
 * Contas dos indicadores da rede: janelas de tempo, percentuais, retenção e carga de quem serve.
 */
final class Indicadores
{
    public const PERIODOS = [3, 6, 12];
    public const PERIODO_PADRAO = 6;

    /** Mais de uma escalação por semana, em média, já pesa para um voluntário. */
    public const ESCALACOES_POR_MES = 4;

    public static function periodo(mixed $pedido): int
    {
        $meses = (int) $pedido;

        return in_array($meses, self::PERIODOS, true) ? $meses : self::PERIODO_PADRAO;
    }

    /**
     * O período atual termina hoje; o anterior tem o mesmo tamanho e acaba na véspera do atual.
     *
     * @return array{inicio: \DateTimeImmutable, fim: \DateTimeImmutable, inicioAnterior: \DateTimeImmutable, fimAnterior: \DateTimeImmutable}
     */
    public static function janelas(\DateTimeImmutable $hoje, int $meses): array
    {
        $fim = $hoje->setTime(0, 0);
        $inicio = $fim->modify('-' . $meses . ' months')->modify('+1 day');
        $fimAnterior = $inicio->modify('-1 day');

        return [
            'inicio' => $inicio,
            'fim' => $fim,
            'inicioAnterior' => $fimAnterior->modify('-' . $meses . ' months')->modify('+1 day'),
            'fimAnterior' => $fimAnterior,
        ];
    }

    /**
     * Os meses do gráfico, do mais antigo ao atual, em 'Y-m'.
     *
     * @return string[]
     */
    public static function meses(\DateTimeImmutable $hoje, int $quantos): array
    {
        $primeiro = $hoje->modify('first day of this month')->setTime(0, 0);
        $meses = [];
        for ($i = $quantos - 1; $i >= 0; $i--) {
            $meses[] = $primeiro->modify('-' . $i . ' months')->format('Y-m');
        }

        return $meses;
    }

    public static function percentual(int $parte, int $todo): ?float
    {
        if ($todo <= 0) {
            return null;
        }

        return round(min(100.0, 100.0 * $parte / $todo), 1);
    }

    /** Variação em % do período anterior para o atual; null quando não havia base para comparar. */
    public static function variacao(int $atual, int $anterior): ?float
    {
        if ($anterior <= 0) {
            return null;
        }

        return round(100.0 * ($atual - $anterior) / $anterior, 1);
    }

    /**
     * Quantos dos que frequentaram no período anterior voltaram a frequentar no atual.
     *
     * @param int[] $anterior
     * @param int[] $atual
     */
    public static function retencao(array $anterior, array $atual): ?float
    {
        $antes = array_unique($anterior);
        $voltaram = array_intersect($antes, array_unique($atual));

        return self::percentual(count($voltaram), count($antes));
    }

    public static function limiteDeEscalacoes(int $meses): int
    {
        return self::ESCALACOES_POR_MES * max(1, $meses);
    }

    /**
     * Média de escalações por voluntário e quantos passaram do limite do período.
     *
     * @param array<int, int> $porPessoa escalações de cada voluntário
     *
     * @return array{servos: int, escalacoes: int, media: ?float, sobrecarregados: int}
     */
    public static function carga(array $porPessoa, int $meses): array
    {
        $limite = self::limiteDeEscalacoes($meses);
        $total = array_sum($porPessoa);
        $servos = count($porPessoa);

        return [
            'servos' => $servos,
            'escalacoes' => $total,
            'media' => $servos > 0 ? round($total / $servos, 1) : null,
            'sobrecarregados' => count(array_filter($porPessoa, static fn (int $n): bool => $n > $limite)),
        ];
    }
}
