<?php

namespace ChurchCRM\Sara\Painel;

use ChurchCRM\model\ChurchCRM\User;

/**
 * A ordem e os cartões ocultos que cada usuário escolheu para cada papel do painel. Fica em
 * user_settings, cujo valor tem no máximo 50 caracteres: cada cartão tem um código de duas letras
 * e a lista vai separada por vírgula.
 */
final class LayoutDoPainel
{
    private const MAX_VALOR = 50;

    /**
     * Os cartões que aparecem, na ordem do usuário, e os que ele escondeu. Cartão salvo que não
     * existe mais (ou que o usuário perdeu a permissão de ver) some; cartão novo, que ele ainda não
     * ordenou, entra no fim, na ordem padrão.
     *
     * @param list<string> $padrao  códigos disponíveis, na ordem padrão do papel
     * @param list<string> $salva   ordem salva pelo usuário
     * @param list<string> $ocultos códigos escondidos pelo usuário
     *
     * @return array{visiveis: list<string>, ocultos: list<string>}
     */
    public static function aplicar(array $padrao, array $salva, array $ocultos): array
    {
        $ordem = [];
        foreach ($salva as $codigo) {
            if (in_array($codigo, $padrao, true) && !in_array($codigo, $ordem, true)) {
                $ordem[] = $codigo;
            }
        }
        foreach ($padrao as $codigo) {
            if (!in_array($codigo, $ordem, true)) {
                $ordem[] = $codigo;
            }
        }
        $escondidos = array_values(array_filter($ordem, static fn (string $c): bool => in_array($c, $ocultos, true)));

        return [
            'visiveis' => array_values(array_diff($ordem, $escondidos)),
            'ocultos' => $escondidos,
        ];
    }

    /**
     * O que veio do navegador, só com códigos válidos para o papel e sem repetir.
     *
     * @param list<string> $padrao
     *
     * @return list<string>
     */
    public static function normalizar(mixed $pedido, array $padrao): array
    {
        if (!is_array($pedido)) {
            return [];
        }
        $lista = [];
        foreach ($pedido as $codigo) {
            if (is_string($codigo) && in_array($codigo, $padrao, true) && !in_array($codigo, $lista, true)) {
                $lista[] = $codigo;
            }
        }

        return $lista;
    }

    /** @param list<string> $codigos */
    public static function empacotar(array $codigos): string
    {
        $valor = '';
        foreach ($codigos as $codigo) {
            $proximo = $valor === '' ? $codigo : $valor . ',' . $codigo;
            if (strlen($proximo) > self::MAX_VALOR) {
                break;
            }
            $valor = $proximo;
        }

        return $valor;
    }

    /** @return list<string> */
    public static function desempacotar(string $valor): array
    {
        return array_values(array_filter(explode(',', $valor), static fn (string $c): bool => preg_match('/^[a-z]{2}$/', $c) === 1));
    }

    /** @return array{ordem: list<string>, ocultos: list<string>} */
    public static function doUsuario(User $usuario, string $papel): array
    {
        return [
            'ordem' => self::desempacotar((string) $usuario->getSettingValue(self::nome('ordem', $papel))),
            'ocultos' => self::desempacotar((string) $usuario->getSettingValue(self::nome('ocultos', $papel))),
        ];
    }

    /**
     * @param list<string> $ordem
     * @param list<string> $ocultos
     */
    public static function salvar(User $usuario, string $papel, array $ordem, array $ocultos): void
    {
        $usuario->setSetting(self::nome('ordem', $papel), self::empacotar($ordem));
        $usuario->setSetting(self::nome('ocultos', $papel), self::empacotar($ocultos));
    }

    public static function restaurar(User $usuario, string $papel): void
    {
        foreach (['ordem', 'ocultos'] as $parte) {
            if ($usuario->getSetting(self::nome($parte, $papel)) !== null) {
                $usuario->setSetting(self::nome($parte, $papel), '');
            }
        }
    }

    private static function nome(string $parte, string $papel): string
    {
        return 'painel.' . $parte . '.' . $papel;
    }
}
