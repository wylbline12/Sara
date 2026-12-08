<?php

namespace ChurchCRM\Sara\Site;

/**
 * Transforma links de vídeo e áudio colados pela igreja no endereço que vai num iframe. Só
 * provedores conhecidos viram player; qualquer outro link fica como link comum.
 */
final class Video
{
    /**
     * Player de um vídeo do YouTube ou do Vimeo.
     *
     * @return array{player: string, miniatura: string}|null
     */
    public static function player(string $url): ?array
    {
        $url = trim($url);
        if (preg_match('#^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|live/|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})#', $url, $m) === 1) {
            return [
                'player' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0',
                'miniatura' => 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg',
            ];
        }
        if (preg_match('#^https?://(?:www\.)?vimeo\.com/(\d{5,12})#', $url, $m) === 1) {
            return ['player' => 'https://player.vimeo.com/video/' . $m[1], 'miniatura' => ''];
        }

        return null;
    }

    /**
     * Player da transmissão ao vivo: um vídeo, ou o "ao vivo agora" de um canal do YouTube quando
     * o link é do canal (youtube.com/channel/UC...). Um link de @perfil não tem player embutido.
     */
    public static function aoVivo(string $url): ?string
    {
        if (preg_match('#^https?://(?:www\.)?youtube\.com/channel/(UC[A-Za-z0-9_-]{22})#', trim($url), $m) === 1) {
            return 'https://www.youtube-nocookie.com/embed/live_stream?channel=' . $m[1];
        }

        return self::player($url)['player'] ?? null;
    }

    /**
     * Como tocar o áudio: arquivo de áudio direto, episódio do Spotify, ou só o link.
     *
     * @return array{tipo: 'arquivo'|'spotify'|'link', url: string}|null
     */
    public static function audio(string $url): ?array
    {
        $url = Blocos::url($url);
        if ($url === '' || preg_match('#^(https?://|/)#', $url) !== 1) {
            return null;
        }
        if (preg_match('#^https://open\.spotify\.com/(?:intl-[a-z-]+/)?(episode|show)/([A-Za-z0-9]{22})#', $url, $m) === 1) {
            return ['tipo' => 'spotify', 'url' => 'https://open.spotify.com/embed/' . $m[1] . '/' . $m[2]];
        }
        if (preg_match('#\.(mp3|m4a|ogg|oga|wav|aac)(?:\?.*)?$#i', $url) === 1) {
            return ['tipo' => 'arquivo', 'url' => $url];
        }

        return ['tipo' => 'link', 'url' => $url];
    }
}
