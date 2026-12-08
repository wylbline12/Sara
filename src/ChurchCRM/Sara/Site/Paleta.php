<?php

namespace ChurchCRM\Sara\Site;

/**
 * Tons do site tirados da cor da igreja. A cor escolhida pode ser clara demais para texto branco
 * (amarelo, lima, ciano), então o site usa uma versão "forte", escurecida até ter contraste AA
 * com o branco, para botões, faixas e links; e uma versão "clara" para links no tema escuro.
 */
final class Paleta
{
    /** Fundo do tema escuro do site; precisa ser o mesmo de site-publico.scss. */
    public const FUNDO_ESCURO = '#16141b';

    private const CONTRASTE_MINIMO = 4.5;

    /** @return array{cor: string, forte: string, clara: string} */
    public static function da(string $hex): array
    {
        $rgb = self::rgb($hex);

        return [
            'cor' => self::hex($rgb),
            'forte' => self::hex(self::ate($rgb, [0, 0, 0], [255, 255, 255])),
            'clara' => self::hex(self::ate($rgb, [255, 255, 255], self::rgb(self::FUNDO_ESCURO))),
        ];
    }

    public static function contraste(string $a, string $b): float
    {
        $la = self::luminancia(self::rgb($a));
        $lb = self::luminancia(self::rgb($b));

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * Mistura a cor com $alvo, aos poucos, até ela ter contraste suficiente com $fundo.
     *
     * @param array{int, int, int} $rgb
     * @param array{int, int, int} $alvo
     * @param array{int, int, int} $fundo
     *
     * @return array{int, int, int}
     */
    private static function ate(array $rgb, array $alvo, array $fundo): array
    {
        $atual = $rgb;
        for ($passo = 0; $passo <= 20; $passo++) {
            $peso = $passo / 20;
            $atual = [
                (int) round($rgb[0] + ($alvo[0] - $rgb[0]) * $peso),
                (int) round($rgb[1] + ($alvo[1] - $rgb[1]) * $peso),
                (int) round($rgb[2] + ($alvo[2] - $rgb[2]) * $peso),
            ];
            if (self::contraste(self::hex($atual), self::hex($fundo)) >= self::CONTRASTE_MINIMO) {
                break;
            }
        }

        return $atual;
    }

    /** @param array{int, int, int} $rgb */
    private static function luminancia(array $rgb): float
    {
        $canal = static function (int $v): float {
            $c = $v / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $canal($rgb[0]) + 0.7152 * $canal($rgb[1]) + 0.0722 * $canal($rgb[2]);
    }

    /** @return array{int, int, int} */
    private static function rgb(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');
        if (preg_match('/^[0-9a-f]{3}$/i', $hex) === 1) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (preg_match('/^[0-9a-f]{6}$/i', $hex) !== 1) {
            $hex = '000000';
        }

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }

    /** @param array{int, int, int} $rgb */
    private static function hex(array $rgb): string
    {
        return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
    }
}
