<?php

namespace ChurchCRM\Sara\Brasil;

final class Cpf
{
    public static function digitos(string $cpf): string
    {
        return preg_replace('/\D/', '', $cpf) ?? '';
    }

    public static function valido(string $cpf): bool
    {
        $numeros = self::digitos($cpf);
        if (strlen($numeros) !== 11 || preg_match('/^(\d)\1{10}$/', $numeros) === 1) {
            return false;
        }

        foreach ([9, 10] as $posicao) {
            $soma = 0;
            for ($i = 0; $i < $posicao; $i++) {
                $soma += (int) $numeros[$i] * ($posicao + 1 - $i);
            }
            $digito = ($soma * 10) % 11 % 10;
            if ($digito !== (int) $numeros[$posicao]) {
                return false;
            }
        }

        return true;
    }

    public static function formatar(string $cpf): string
    {
        $numeros = self::digitos($cpf);
        if (strlen($numeros) !== 11) {
            return $cpf;
        }

        return substr($numeros, 0, 3) . '.' . substr($numeros, 3, 3) . '.' . substr($numeros, 6, 3) . '-' . substr($numeros, 9, 2);
    }
}
