<?php

namespace ChurchCRM\Sara\Gabinete;

/**
 * Contas da agenda do gabinete que não dependem do banco: a semana de uma data, se dois
 * atendimentos se sobrepõem e a leitura da data e hora que vêm do formulário.
 */
final class Agenda
{
    public const DURACAO_MINIMA = 15;
    public const DURACAO_MAXIMA = 240;

    /** Segunda-feira da semana que contém a data. */
    public static function inicioDaSemana(\DateTimeImmutable $dia): \DateTimeImmutable
    {
        $dia = $dia->setTime(0, 0);
        $diaDaSemana = (int) $dia->format('N');

        return $dia->modify('-' . ($diaDaSemana - 1) . ' days');
    }

    /** @return list<\DateTimeImmutable> os sete dias, de segunda a domingo */
    public static function diasDaSemana(\DateTimeImmutable $segunda): array
    {
        $dias = [];
        for ($i = 0; $i < 7; $i++) {
            $dias[] = $segunda->modify('+' . $i . ' days');
        }

        return $dias;
    }

    /** Dois horários se sobrepõem quando um começa antes de o outro terminar; encostar não conta. */
    public static function sobrepoe(\DateTimeImmutable $inicioA, int $minutosA, \DateTimeImmutable $inicioB, int $minutosB): bool
    {
        $fimA = $inicioA->modify('+' . $minutosA . ' minutes');
        $fimB = $inicioB->modify('+' . $minutosB . ' minutes');

        return $inicioA < $fimB && $inicioB < $fimA;
    }

    /** Data ISO (Y-m-d) e hora (H:i) do formulário; null quando não formam um horário válido. */
    public static function lerHorario(string $data, string $hora): ?\DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora)) {
            return null;
        }
        $horario = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $data . ' ' . $hora);
        if ($horario === false || $horario->format('Y-m-d H:i') !== $data . ' ' . $hora) {
            return null;
        }

        return $horario;
    }

    public static function duracao(mixed $minutos): int
    {
        return max(self::DURACAO_MINIMA, min(self::DURACAO_MAXIMA, (int) $minutos ?: 60));
    }
}
