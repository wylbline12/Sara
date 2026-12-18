<?php

namespace ChurchCRM\Sara\Venda;

/**
 * A instalação de quem vende o Emauz. Só nela aparecem o gerenciador de licenças dos clientes e o
 * site de divulgação do produto. Liga-se no Include/Config.php ($bEmauzFornecedor = true), que a
 * igreja que comprou não altera pelo painel.
 */
final class Fornecedor
{
    private static bool $ativo = false;

    public static function definir(bool $ativo): void
    {
        self::$ativo = $ativo;
    }

    public static function ativo(): bool
    {
        return self::$ativo;
    }
}
