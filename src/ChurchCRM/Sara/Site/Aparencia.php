<?php

namespace ChurchCRM\Sara\Site;

/**
 * Escolhas de aparência do site: estilo (par de fontes) e redes sociais do rodapé. O que vem
 * do editor passa por aqui antes de ser gravado; valores desconhecidos voltam ao padrão.
 */
final class Aparencia
{
    public const TEMA_PADRAO = 'contemporaneo';

    /** Redes na ordem em que aparecem no rodapé. */
    private const REDES = ['instagram', 'youtube', 'facebook', 'tiktok', 'spotify', 'whatsapp'];

    /** @return array<string, array{nome: string, descricao: string}> */
    public static function temas(): array
    {
        return [
            'contemporaneo' => [
                'nome' => gettext('Contemporâneo'),
                'descricao' => gettext('Títulos fortes e texto em serifa, confortável para ler.'),
            ],
            'classico' => [
                'nome' => gettext('Clássico'),
                'descricao' => gettext('Títulos e texto em serifa, mais sóbrio e tradicional.'),
            ],
            'geometrico' => [
                'nome' => gettext('Geométrico'),
                'descricao' => gettext('Títulos geométricos e texto sem serifa, leve e direto.'),
            ],
        ];
    }

    public static function tema(mixed $valor): string
    {
        return is_string($valor) && isset(self::temas()[$valor]) ? $valor : self::TEMA_PADRAO;
    }

    /** @return list<string> */
    public static function redesConhecidas(): array
    {
        return self::REDES;
    }

    public static function nomeDaRede(string $rede): string
    {
        return match ($rede) {
            'instagram' => 'Instagram',
            'youtube' => 'YouTube',
            'facebook' => 'Facebook',
            'tiktok' => 'TikTok',
            'spotify' => 'Spotify',
            'whatsapp' => 'WhatsApp',
            default => $rede,
        };
    }

    /**
     * Endereços das redes, prontos para link. Instagram e TikTok aceitam @perfil; WhatsApp aceita
     * o número com DDD (o 55 do Brasil entra sozinho). O que não vira endereço seguro é descartado.
     *
     * @return array<string, string>
     */
    public static function redes(mixed $valor): array
    {
        if (!is_array($valor)) {
            return [];
        }
        $redes = [];
        foreach (self::REDES as $rede) {
            $bruto = is_string($valor[$rede] ?? null) ? trim($valor[$rede]) : '';
            if ($bruto === '') {
                continue;
            }
            $url = match (true) {
                $rede === 'whatsapp' => self::whatsapp($bruto),
                ($rede === 'instagram' || $rede === 'tiktok') && preg_match('/^@?[A-Za-z0-9._]{1,30}$/', $bruto) === 1
                    => ($rede === 'instagram' ? 'https://www.instagram.com/' : 'https://www.tiktok.com/@') . ltrim($bruto, '@'),
                default => preg_match('#^https?://[^\s/]+\.[^\s/]+#i', $bruto) === 1 ? Blocos::url($bruto) : '',
            };
            if ($url !== '') {
                $redes[$rede] = $url;
            }
        }

        return $redes;
    }

    private static function whatsapp(string $valor): string
    {
        if (preg_match('#^https://(wa\.me|api\.whatsapp\.com)/#i', $valor) === 1) {
            return Blocos::url($valor);
        }
        $digitos = preg_replace('/\D+/', '', $valor) ?? '';
        if (strlen($digitos) === 10 || strlen($digitos) === 11) {
            $digitos = '55' . $digitos;
        }

        return strlen($digitos) >= 12 && strlen($digitos) <= 13 ? 'https://wa.me/' . $digitos : '';
    }
}
