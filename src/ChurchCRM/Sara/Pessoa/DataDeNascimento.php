<?php

namespace ChurchCRM\Sara\Pessoa;

use ChurchCRM\Utils\DateTimeUtils;

final class DataDeNascimento
{
    /**
     * Data de nascimento enviada pela API pública em AAAA-MM-DD, ou '' quando inválida.
     * Clientes antigos ainda mandam MM/DD/AAAA; esse formato continua aceito.
     */
    public static function paraIso(mixed $valor): string
    {
        $texto = is_scalar($valor) ? trim((string) $valor) : '';
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $texto, $m) === 1) {
            $texto = "{$m[3]}-{$m[1]}-{$m[2]}";
        }

        return DateTimeUtils::parseIsoDate($texto);
    }
}
