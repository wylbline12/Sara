<?php

namespace ChurchCRM\Sara\Financeiro;

/**
 * Contas das contas a pagar e a receber que não dependem do banco: as datas de uma conta que se
 * repete, a divisão de um total em parcelas e a situação de uma conta num dia.
 */
final class Vencimentos
{
    public const MAXIMO_DE_PARCELAS = 60;

    public const VENCIDA = 'vencida';
    public const HOJE = 'hoje';
    public const A_VENCER = 'a_vencer';
    public const PAGA = 'pago';
    public const CANCELADA = 'cancelado';

    /**
     * Uma data por mês, no mesmo dia do primeiro vencimento; num mês mais curto, o último dia
     * (vencimento no dia 31 cai em 28 ou 29 de fevereiro e volta ao 31 em março).
     *
     * @return list<\DateTimeImmutable>
     */
    public static function mensais(\DateTimeImmutable $primeiro, int $quantas): array
    {
        $quantas = max(1, min(self::MAXIMO_DE_PARCELAS, $quantas));
        $dia = (int) $primeiro->format('j');
        $inicioDoMes = $primeiro->modify('first day of this month')->setTime(0, 0);
        $datas = [];
        for ($i = 0; $i < $quantas; $i++) {
            $mes = $inicioDoMes->modify('+' . $i . ' months');
            $datas[] = $mes->setDate((int) $mes->format('Y'), (int) $mes->format('n'), min($dia, (int) $mes->format('t')));
        }

        return $datas;
    }

    /**
     * Divide um total em parcelas iguais, em centavos; os centavos que sobram vão na primeira.
     *
     * @return list<float>
     */
    public static function parcelas(float $total, int $quantas): array
    {
        $quantas = max(1, min(self::MAXIMO_DE_PARCELAS, $quantas));
        $centavos = (int) round($total * 100);
        $base = intdiv($centavos, $quantas);
        $sobra = $centavos - $base * $quantas;
        $valores = array_fill(0, $quantas, $base / 100.0);
        $valores[0] = ($base + $sobra) / 100.0;

        return $valores;
    }

    public static function situacao(string $status, \DateTimeInterface $vencimento, \DateTimeImmutable $hoje): string
    {
        if ($status === self::PAGA || $status === self::CANCELADA) {
            return $status;
        }
        $dia = $vencimento->format('Y-m-d');
        $hojeIso = $hoje->format('Y-m-d');

        return $dia < $hojeIso ? self::VENCIDA : ($dia === $hojeIso ? self::HOJE : self::A_VENCER);
    }
}
