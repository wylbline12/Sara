<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\model\ChurchCRM\Pagina;
use ChurchCRM\model\ChurchCRM\Sermao;
use ChurchCRM\model\ChurchCRM\Site;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Twig\GettextExtension;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/** Monta o HTML de uma página do site público com os modelos Twig desta pasta. */
final class SiteRenderer
{
    public function __construct(private readonly SiteService $site = new SiteService())
    {
    }

    public function pagina(Site $site, Igreja $igreja, Pagina $pagina, bool $previa = false): string
    {
        return $this->twig()->render('pagina.html.twig', $this->comum($site, $igreja, $previa) + [
            'pagina' => [
                'titulo' => (string) $pagina->getTitulo(),
                'slug' => (string) $pagina->getSlug(),
                'inicial' => (bool) $pagina->getInicial(),
                'seoTitulo' => (string) ($pagina->getSeoTitulo() ?: ''),
                'seoDescricao' => (string) ($pagina->getSeoDescricao() ?: $site->getDescricao() ?: ''),
            ],
            'blocos' => (new ConteudoDoSite($this->site))->preencher((int) $igreja->getId(), $this->site->blocosDa($pagina)),
        ]);
    }

    /** A lista do blog, 9 posts por vez; null quando a página pedida não existe. */
    public function blog(Site $site, Igreja $igreja, int $numero): ?string
    {
        $igrejaId = (int) $igreja->getId();
        $total = $this->site->totalDePostsPublicados($igrejaId);
        $paginas = max(1, (int) ceil($total / SiteService::POSTS_POR_PAGINA));
        if ($numero > $paginas) {
            return null;
        }
        $conteudo = new ConteudoDoSite($this->site);
        $posts = array_map(
            $conteudo->resumoDoPost(...),
            $this->site->postsPublicados($igrejaId, SiteService::POSTS_POR_PAGINA, ($numero - 1) * SiteService::POSTS_POR_PAGINA)
        );
        $endereco = SystemURLs::getRootPath() . '/blog';

        return $this->twig()->render('blog.html.twig', $this->comum($site, $igreja, false) + [
            'pagina' => [
                'titulo' => $numero > 1 ? sprintf(gettext('Blog, página %d'), $numero) : gettext('Blog'),
                'slug' => 'blog',
                'inicial' => false,
                'seoTitulo' => '',
                'seoDescricao' => sprintf(gettext('Notícias e reflexões de %s.'), (string) $igreja->getNome()),
            ],
            'posts' => $posts,
            'anterior' => $numero > 1 ? ($numero === 2 ? $endereco : $endereco . '?p=' . ($numero - 1)) : '',
            'proxima' => $numero < $paginas ? $endereco . '?p=' . ($numero + 1) : '',
            'numero' => $numero,
            'paginas' => $paginas,
        ]);
    }

    public function post(Site $site, Igreja $igreja, Pagina $post, bool $previa = false): string
    {
        $igrejaId = (int) $igreja->getId();
        $conteudo = new ConteudoDoSite($this->site);
        $outros = $post->getId() === null ? [] : $this->site->postsPublicados($igrejaId, 2, 0, (int) $post->getId());

        return $this->twig()->render('post.html.twig', $this->comum($site, $igreja, $previa) + [
            'pagina' => [
                'titulo' => (string) $post->getTitulo(),
                'slug' => 'blog',
                'inicial' => false,
                'seoTitulo' => (string) ($post->getSeoTitulo() ?: ''),
                'seoDescricao' => (string) ($post->getSeoDescricao() ?: $post->getResumo() ?: ''),
            ],
            'post' => $conteudo->resumoDoPost($post) + ['rascunho' => $post->getPublicadoEm() === null],
            'blocos' => $conteudo->preencher($igrejaId, $this->site->blocosDa($post)),
            'outros' => array_map($conteudo->resumoDoPost(...), $outros),
            'blog' => SystemURLs::getRootPath() . '/blog',
        ]);
    }

    /** A lista de pregações, 12 por vez, opcionalmente de uma série; null quando a página pedida não existe. */
    public function pregacoes(Site $site, Igreja $igreja, int $numero, string $serie): ?string
    {
        $igrejaId = (int) $igreja->getId();
        $sermoes = new SermaoService();
        $series = $sermoes->series($igrejaId);
        if ($serie !== '' && !in_array($serie, $series, true)) {
            return null;
        }
        $paginas = max(1, (int) ceil($sermoes->totalPublicadas($igrejaId, $serie) / SermaoService::POR_PAGINA));
        if ($numero > $paginas) {
            return null;
        }
        $endereco = SystemURLs::getRootPath() . '/pregacoes';
        $link = static function (int $n) use ($endereco, $serie): string {
            $query = array_filter(['serie' => $serie, 'p' => $n > 1 ? $n : null]);

            return $endereco . ($query === [] ? '' : '?' . http_build_query($query));
        };

        return $this->twig()->render('pregacoes.html.twig', $this->comum($site, $igreja, false) + [
            'pagina' => [
                'titulo' => $serie !== '' ? $serie . ' · ' . gettext('Pregações') : gettext('Pregações'),
                'slug' => 'pregacoes',
                'inicial' => false,
                'seoTitulo' => '',
                'seoDescricao' => sprintf(gettext('Pregações de %s, em vídeo e áudio.'), (string) $igreja->getNome()),
            ],
            'sermoes' => array_map(SermaoService::paraTela(...), $sermoes->publicadas($igrejaId, SermaoService::POR_PAGINA, ($numero - 1) * SermaoService::POR_PAGINA, $serie)),
            'series' => array_map(static fn (string $s): array => ['nome' => $s, 'url' => $endereco . '?' . http_build_query(['serie' => $s]), 'atual' => $s === $serie], $series),
            'todas' => $endereco,
            'serie' => $serie,
            'anterior' => $numero > 1 ? $link($numero - 1) : '',
            'proxima' => $numero < $paginas ? $link($numero + 1) : '',
            'numero' => $numero,
            'paginas' => $paginas,
        ]);
    }

    public function pregacao(Site $site, Igreja $igreja, Sermao $sermao, bool $previa = false): string
    {
        $igrejaId = (int) $igreja->getId();
        $sermoes = new SermaoService();
        $dados = SermaoService::paraTela($sermao);
        $mesmaSerie = $dados['serie'] !== '' && $sermao->getId() !== null
            ? $sermoes->publicadas($igrejaId, 3, 0, $dados['serie'], (int) $sermao->getId())
            : [];
        $outras = $mesmaSerie !== [] ? $mesmaSerie : ($sermao->getId() === null ? [] : $sermoes->publicadas($igrejaId, 3, 0, '', (int) $sermao->getId()));

        return $this->twig()->render('pregacao.html.twig', $this->comum($site, $igreja, $previa) + [
            'pagina' => [
                'titulo' => $dados['titulo'],
                'slug' => 'pregacoes',
                'inicial' => false,
                'seoTitulo' => '',
                'seoDescricao' => mb_substr(trim(preg_replace('/\s+/', ' ', $dados['resumo']) ?? ''), 0, 160),
            ],
            's' => $dados,
            'outras' => array_map(SermaoService::paraTela(...), $outras),
            'outrasTitulo' => $mesmaSerie !== [] ? sprintf(gettext('Mais da série %s'), $dados['serie']) : gettext('Outras pregações'),
            'todas' => SystemURLs::getRootPath() . '/pregacoes',
            'serieUrl' => $dados['serie'] !== '' ? SystemURLs::getRootPath() . '/pregacoes?' . http_build_query(['serie' => $dados['serie']]) : '',
        ]);
    }

    /** A página da transmissão; null quando a igreja não informou o link. */
    public function aoVivo(Site $site, Igreja $igreja): ?string
    {
        $link = (string) $site->getAoVivo();
        if ($link === '') {
            return null;
        }
        $sermoes = new SermaoService();

        return $this->twig()->render('ao-vivo.html.twig', $this->comum($site, $igreja, false) + [
            'pagina' => [
                'titulo' => gettext('Ao vivo'),
                'slug' => 'ao-vivo',
                'inicial' => false,
                'seoTitulo' => '',
                'seoDescricao' => sprintf(gettext('Assista aos cultos de %s ao vivo.'), (string) $igreja->getNome()),
            ],
            'player' => Video::aoVivo($link) ?? '',
            'link' => Blocos::url($link),
            'ultimas' => array_map(SermaoService::paraTela(...), $sermoes->publicadas((int) $igreja->getId(), 3)),
            'todas' => SystemURLs::getRootPath() . '/pregacoes',
        ]);
    }

    public function naoEncontrada(Site $site, Igreja $igreja): string
    {
        $dados = $this->comum($site, $igreja, false);
        $dados['site']['descricao'] = '';

        return $this->twig()->render('nao-encontrada.html.twig', $dados + [
            'pagina' => ['titulo' => gettext('Página não encontrada'), 'slug' => '', 'inicial' => false, 'seoTitulo' => '', 'seoDescricao' => ''],
            'blocos' => [],
        ]);
    }

    /** Resposta de um formulário enviado sem JavaScript. */
    public function formularioEnviado(Site $site, Igreja $igreja, ?string $erro, string $voltar): string
    {
        $dados = $this->comum($site, $igreja, false);
        $dados['site']['descricao'] = '';

        return $this->twig()->render('formulario-enviado.html.twig', $dados + [
            'pagina' => ['titulo' => $erro === null ? gettext('Mensagem enviada') : gettext('Não deu para enviar'), 'slug' => '', 'inicial' => false, 'seoTitulo' => '', 'seoDescricao' => ''],
            'blocos' => [],
            'erro' => $erro,
            'voltar' => $voltar,
        ]);
    }

    /** @return array<string, mixed> o que toda página do site usa: cabeçalho, rodapé e aparência */
    private function comum(Site $site, Igreja $igreja, bool $previa): array
    {
        $redes = [];
        foreach (SiteService::redesDo($site) as $rede => $url) {
            $redes[] = ['nome' => Aparencia::nomeDaRede($rede), 'url' => $url];
        }

        return [
            'raiz' => SystemURLs::getRootPath(),
            'site' => [
                'titulo' => (string) $site->getTitulo(),
                'descricao' => (string) $site->getDescricao(),
                'logo' => (string) $site->getLogo(),
                'tema' => Aparencia::tema($site->getTema()),
            ],
            'igreja' => self::dadosDaIgreja($igreja),
            'paleta' => Paleta::da(Aparencia::hex($site->getCor(), $igreja->getCor())),
            'menu' => $this->site->menu((int) $igreja->getId()),
            'redes' => $redes,
            'previa' => $previa,
            'css' => SystemURLs::assetVersioned('/skin/v2/site-publico.min.css'),
            'js' => SystemURLs::assetVersioned('/skin/v2/site-publico.min.js'),
            'ano' => (new \DateTimeImmutable())->format('Y'),
        ];
    }

    /**
     * Endereço e contatos da igreja. A sede sem esses dados no cadastro usa os de Admin > Dados da igreja.
     *
     * @return array{nome: string, endereco: string, telefone: string, email: string, mapa: string}
     */
    private static function dadosDaIgreja(Igreja $igreja): array
    {
        $sede = (int) $igreja->getId() === IgrejaContexto::SEDE;
        $config = static fn (string $nome): string => $sede ? trim((string) SystemConfig::getValue($nome)) : '';
        $cidade = (string) $igreja->getCidade() ?: $config('sChurchCity');
        $uf = (string) $igreja->getUf() ?: $config('sChurchState');
        $partes = array_filter([
            (string) $igreja->getEndereco() ?: $config('sChurchAddress'),
            trim($cidade . ($uf !== '' ? ' - ' . $uf : ''), ' -'),
            (string) $igreja->getCep() ?: $config('sChurchZip'),
        ]);
        $endereco = implode(', ', $partes);

        return [
            'nome' => (string) $igreja->getNome(),
            'endereco' => $endereco,
            'telefone' => (string) $igreja->getTelefone() ?: $config('sChurchPhone'),
            'email' => (string) $igreja->getEmail() ?: $config('sChurchEmail'),
            'mapa' => $endereco === '' ? '' : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($igreja->getNome() . ', ' . $endereco),
        ];
    }

    private function twig(): Environment
    {
        $twig = new Environment(new FilesystemLoader(__DIR__ . '/templates'), [
            'autoescape' => 'html',
            'strict_variables' => false,
            'cache' => false,
        ]);
        $twig->addExtension(new GettextExtension());
        $twig->addFilter(new TwigFilter('paragrafos', static function (string $texto): string {
            $html = [];
            foreach (preg_split("/\n\s*\n/", trim($texto)) ?: [] as $paragrafo) {
                if (trim($paragrafo) !== '') {
                    $html[] = '<p>' . nl2br(htmlspecialchars(trim($paragrafo), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false) . '</p>';
                }
            }

            return implode("\n", $html);
        }, ['is_safe' => ['html']]));
        $twig->addFunction(new TwigFunction('srcset', MidiaService::srcset(...)));
        $twig->addFilter(new TwigFilter('tel', static fn (string $telefone): string => 'tel:' . preg_replace('/[^0-9+]/', '', $telefone)));

        return $twig;
    }
}
