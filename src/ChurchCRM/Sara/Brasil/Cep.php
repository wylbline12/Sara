<?php

namespace ChurchCRM\Sara\Brasil;

final class Cep
{
    public static function digitos(string $cep): string
    {
        return preg_replace('/\D/', '', $cep) ?? '';
    }

    public static function valido(string $cep): bool
    {
        return strlen(self::digitos($cep)) === 8;
    }

    public static function formatar(string $cep): string
    {
        $numeros = self::digitos($cep);

        return strlen($numeros) === 8 ? substr($numeros, 0, 5) . '-' . substr($numeros, 5) : $cep;
    }
}
