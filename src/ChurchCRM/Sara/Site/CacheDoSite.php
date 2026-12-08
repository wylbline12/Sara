<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\dto\SystemURLs;

/**
 * Cache em arquivo das páginas do site para quem visita sem login. Cada página montada fica
 * guardada por alguns minutos; qualquer gravação no editor do site da igreja apaga o cache dela,
 * e eventos e ministérios, que mudam fora do editor, aparecem no máximo depois desse tempo.
 */
final class CacheDoSite
{
    public const SEGUNDOS = 300;
    private const PASTA = '/Include/cache/site';

    public static function chave(string $caminho, array $consulta): string
    {
        $consulta = array_intersect_key($consulta, ['p' => 1, 'serie' => 1]);
        ksort($consulta);

        return sha1($caminho . '?' . http_build_query($consulta));
    }

    public static function ler(int $igrejaId, string $chave, ?int $agora = null): ?string
    {
        $arquivo = self::pasta($igrejaId) . '/' . $chave . '.html';
        $modificado = @filemtime($arquivo);
        if ($modificado === false || ($agora ?? time()) - $modificado >= self::SEGUNDOS) {
            return null;
        }
        $html = @file_get_contents($arquivo);

        return $html === false ? null : $html;
    }

    public static function guardar(int $igrejaId, string $chave, string $conteudo): void
    {
        $pasta = self::pasta($igrejaId);
        if (!is_dir($pasta) && !@mkdir($pasta, 0o775, true) && !is_dir($pasta)) {
            return;
        }
        $temporario = $pasta . '/' . $chave . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($temporario, $conteudo) !== false) {
            @rename($temporario, $pasta . '/' . $chave . '.html');
        }
    }

    public static function limpar(int $igrejaId): void
    {
        foreach (glob(self::pasta($igrejaId) . '/*.html') ?: [] as $arquivo) {
            @unlink($arquivo);
        }
    }

    private static function pasta(int $igrejaId): string
    {
        return rtrim(SystemURLs::getDocumentRoot(), '/\\') . self::PASTA . '/' . $igrejaId;
    }
}
