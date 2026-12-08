<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Site;

/** sitemap.xml e robots.txt do site publicado de uma igreja. */
final class MapaDoSite
{
    private const MAX_ITENS = 2000;

    public function __construct(private readonly SiteService $site = new SiteService())
    {
    }

    /** @return list<array{url: string, data: string}> endereços públicos, com a data da última mudança */
    public function enderecos(Site $site, int $igrejaId): array
    {
        $base = SiteRenderer::urlBase($site);
        $raiz = SystemURLs::getRootPath();
        $absoluta = static fn (string $url): string => $base . '/' . ltrim(substr($url, strlen($raiz)), '/');
        $data = static fn (?\DateTimeInterface $d): string => $d?->format('Y-m-d') ?? '';
        $itens = [];
        foreach ($this->site->paginas($igrejaId) as $pagina) {
            if ($pagina->getStatus() === SiteService::PUBLICADA) {
                $itens[] = ['url' => $absoluta($this->site->urlDa($pagina)), 'data' => $data($pagina->getAtualizadoEm())];
            }
        }
        $posts = $this->site->postsPublicados($igrejaId, self::MAX_ITENS);
        if ($posts !== []) {
            $itens[] = ['url' => $base . '/blog', 'data' => $data($posts[0]->getAtualizadoEm())];
            foreach ($posts as $post) {
                $itens[] = ['url' => $absoluta($this->site->urlDa($post)), 'data' => $data($post->getAtualizadoEm())];
            }
        }
        $sermoes = (new SermaoService())->publicadas($igrejaId, self::MAX_ITENS);
        if ($sermoes !== []) {
            $itens[] = ['url' => $base . '/pregacoes', 'data' => $data($sermoes[0]->getAtualizadoEm())];
            foreach ($sermoes as $sermao) {
                $itens[] = ['url' => $absoluta(SermaoService::url($sermao)), 'data' => $data($sermao->getAtualizadoEm())];
            }
        }
        if ((string) $site->getAoVivo() !== '') {
            $itens[] = ['url' => $base . '/ao-vivo', 'data' => ''];
        }

        return $itens;
    }

    public function xml(Site $site, int $igrejaId): string
    {
        $linhas = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
        foreach ($this->enderecos($site, $igrejaId) as $item) {
            $linhas[] = '  <url><loc>' . htmlspecialchars($item['url'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>'
                . ($item['data'] !== '' ? '<lastmod>' . $item['data'] . '</lastmod>' : '') . '</url>';
        }
        $linhas[] = '</urlset>';

        return implode("\n", $linhas) . "\n";
    }

    /** Libera o site e fecha as áreas do sistema, que pedem login e não interessam a buscadores. */
    public static function robots(Site $site): string
    {
        $raiz = SystemURLs::getRootPath();
        $fechadas = ['/api/', '/v2/', '/session/', '/portal/', '/external/', '/formulario', '/busca'];

        return "User-agent: *\n"
            . implode('', array_map(static fn (string $p): string => 'Disallow: ' . $raiz . $p . "\n", $fechadas))
            . "\nSitemap: " . SiteRenderer::urlBase($site) . "/sitemap.xml\n";
    }
}
