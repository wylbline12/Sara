<?php

namespace ChurchCRM\Sara\Busca;

/** O que a pessoa digitou na busca, separado em palavras e em dígitos. */
final class TermosDeBusca
{
    public const MINIMO_DE_DIGITOS = 4;

    /** @return list<string> palavras distintas, no máximo cinco */
    public static function palavras(string $busca): array
    {
        $palavras = preg_split('/\s+/u', trim($busca), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice(array_values(array_unique($palavras)), 0, 5);
    }

    /**
     * Os dígitos de uma busca que parece telefone ou CPF ("(11) 91234-5678", "529.982.247-25");
     * vazio quando há letras ou poucos dígitos.
     */
    public static function digitos(string $busca): string
    {
        if (preg_match('/^[\d\s().+\-\/]+$/', trim($busca)) !== 1) {
            return '';
        }
        $digitos = preg_replace('/\D/', '', $busca) ?? '';

        return strlen($digitos) >= self::MINIMO_DE_DIGITOS ? $digitos : '';
    }

    /** Expressão SQL da coluna só com dígitos, para comparar com o que foi digitado. */
    public static function soDigitos(string $coluna): string
    {
        foreach (['(', ')', '-', ' ', '.', '+', '/'] as $sinal) {
            $coluna = "REPLACE({$coluna}, '{$sinal}', '')";
        }

        return $coluna;
    }

    public static function like(string $texto): string
    {
        return '%' . addcslashes($texto, '\\%_') . '%';
    }
}
