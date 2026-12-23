<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\model\ChurchCRM\Pagina;
use ChurchCRM\model\ChurchCRM\Questionario;
use ChurchCRM\model\ChurchCRM\Sermao;
use ChurchCRM\model\ChurchCRM\Site;
use ChurchCRM\Sara\Identidade\IdentidadeVisual;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Pesquisa\QuestionarioService;
use ChurchCRM\Sara\Privacidade\PoliticaPrivacidade;
use ChurchCRM\Twig\GettextExtension;
use ChurchCRM\Utils\RequestUtils;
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
        $blocos = $this->site->blocosDa($pagina);
        $dados = $this->comum($site, $igreja, $previa);
        if ($pagina->getInicial()) {
            $dados['menu'] = array_merge($dados['menu'], self::ancorasDoMenu($blocos, ''));
        }

        return $this->render('pagina.html.twig', $dados + [
            'pagina' => [
                'titulo' => (string) $pagina->getTitulo(),
                'slug' => (string) $pagina->getSlug(),
                'inicial' => (bool) $pagina->getInicial(),
                'seoTitulo' => (string) ($pagina->getSeoTitulo() ?: ''),
                'seoDescricao' => (string) ($pagina->getSeoDescricao() ?: $site->getDescricao() ?: ''),
            ],
            'blocos' => (new ConteudoDoSite($this->site))->preencher((int) $igreja->getId(), $blocos),
            'nomes' => $previa ? array_map(static fn (array $tipo): string => $tipo['nome'], Blocos::catalogo()) : [],
        ]);
    }

    /**
     * Links do menu para os blocos da página inicial que têm "Nome no menu".
     *
     * @param list<array<string, mixed>> $blocos
     *
     * @return list<array{titulo: string, url: string, slug: string, externo: bool}>
     */
    public static function ancorasDoMenu(array $blocos, string $prefixo): array
    {
        $ancoras = [];
        foreach ($blocos as $bloco) {
            if (($bloco['menu'] ?? '') !== '' && ($bloco['ancora'] ?? '') !== '' && !($bloco['oculto'] ?? false)) {
                $ancoras[] = ['titulo' => (string) $bloco['menu'], 'url' => $prefixo . '#' . $bloco['ancora'], 'slug' => '', 'externo' => false];
            }
        }

        return $ancoras;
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

        return $this->render('blog.html.twig', $this->comum($site, $igreja, false) + [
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

        return $this->render('post.html.twig', $this->comum($site, $igreja, $previa) + [
            'pagina' => [
                'titulo' => (string) $post->getTitulo(),
                'slug' => 'blog',
                'inicial' => false,
                'seoTitulo' => (string) ($post->getSeoTitulo() ?: ''),
                'seoDescricao' => (string) ($post->getSeoDescricao() ?: $post->getResumo() ?: ''),
                'imagem' => (string) ($post->getCapa() ?? ''),
                'tipoSocial' => 'article',
                'publicadoEm' => ($post->getPublicadoEm() ?? $post->getCriadoEm())?->format('c'),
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

        return $this->render('pregacoes.html.twig', $this->comum($site, $igreja, false) + [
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

        return $this->render('pregacao.html.twig', $this->comum($site, $igreja, $previa) + [
            'pagina' => [
                'titulo' => $dados['titulo'],
                'slug' => 'pregacoes',
                'inicial' => false,
                'seoTitulo' => '',
                'seoDescricao' => mb_substr(trim(preg_replace('/\s+/', ' ', $dados['resumo']) ?? ''), 0, 160),
                'imagem' => $dados['capa'],
                'tipoSocial' => $dados['player'] !== '' ? 'video.other' : 'article',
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

        return $this->render('ao-vivo.html.twig', $this->comum($site, $igreja, false) + [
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

    /**
     * Questionário para responder. Depois de um envio sem JavaScript, mostra o agradecimento ou
     * o formulário de novo, com o erro e o que a pessoa já tinha respondido.
     *
     * @param array<string, mixed> $valores respostas já dadas, por pergunta
     */
    public function questionario(Site $site, Igreja $igreja, Questionario $questionario, string $acao, ?string $erro = null, bool $enviado = false, array $valores = [], array $quem = []): string
    {
        $dados = $this->comum($site, $igreja, false);
        $descricao = (string) ($questionario->getDescricao() ?? '');
        $encerraEm = $questionario->getEncerraEm();

        return $this->render('questionario.html.twig', $dados + [
            'pagina' => [
                'titulo' => (string) $questionario->getTitulo(),
                'slug' => 'questionario',
                'inicial' => false,
                'seoTitulo' => '',
                'seoDescricao' => mb_substr(trim(preg_replace('/\s+/u', ' ', $descricao) ?? ''), 0, 160),
                'semIndice' => true,
            ],
            'blocos' => [],
            'q' => [
                'titulo' => (string) $questionario->getTitulo(),
                'descricao' => $descricao,
                'perguntas' => QuestionarioService::perguntasParaResponder($questionario),
                'identificacao' => (string) $questionario->getIdentificacao(),
                'aberto' => QuestionarioService::aceitaRespostas($questionario),
                'encerraEm' => $encerraEm === null ? '' : $encerraEm->format('d/m/Y'),
                'agradecimento' => (string) ($questionario->getAgradecimento() ?? ''),
                'acao' => $acao,
                'token' => FormularioService::token(),
                'privacidade' => SystemURLs::getRootPath() . '/privacidade',
                'portal' => SystemURLs::getRootPath() . '/portal/questionarios/' . (int) $questionario->getId(),
            ],
            'erro' => $erro,
            'enviado' => $enviado,
            'valores' => $valores,
            'quem' => $quem,
        ]);
    }

    /**
     * A página inicial completa da igreja enquanto ela não publicou a própria no editor do site:
     * os mesmos blocos que o editor oferece para começar a página inicial, com os dados do sistema.
     */
    public function inicio(Site $site, Igreja $igreja): string
    {
        $dados = $this->comum($site, $igreja, false);
        $blocos = (new InicioDaIgreja($this->site))->montar($site, (int) $igreja->getId(), (string) $site->getTitulo() ?: (string) $igreja->getNome());
        if ($dados['menu'] === []) {
            $dados['menu'] = self::ancorasDoMenu($blocos, '');
        }

        return $this->render('pagina.html.twig', $dados + [
            'pagina' => ['titulo' => (string) $site->getTitulo(), 'slug' => '', 'inicial' => true, 'seoTitulo' => '', 'seoDescricao' => (string) $site->getDescricao()],
            'blocos' => $blocos,
            'nomes' => [],
        ]);
    }

    public function naoEncontrada(Site $site, Igreja $igreja): string
    {
        $dados = $this->comum($site, $igreja, false);
        $dados['site']['descricao'] = '';

        return $this->render('nao-encontrada.html.twig', $dados + [
            'pagina' => ['titulo' => gettext('Página não encontrada'), 'slug' => '', 'inicial' => false, 'seoTitulo' => '', 'seoDescricao' => '', 'semIndice' => true],
            'blocos' => [],
        ]);
    }

    /** Resultado da busca pública; com a busca vazia mostra só o campo. */
    public function busca(Site $site, Igreja $igreja, string $busca): string
    {
        $busca = trim(mb_substr($busca, 0, 100));
        $grupos = (new BuscaDoSite($this->site))->buscar((int) $igreja->getId(), $busca);

        return $this->render('busca.html.twig', $this->comum($site, $igreja, false) + [
            'pagina' => ['titulo' => gettext('Buscar'), 'slug' => 'busca', 'inicial' => false, 'seoTitulo' => '', 'seoDescricao' => '', 'semIndice' => true],
            'blocos' => [],
            'busca' => $busca,
            'curta' => $busca !== '' && BuscaDoSite::palavras($busca) === [],
            'grupos' => $grupos,
            'total' => array_sum(array_map(static fn (array $grupo): int => count($grupo['itens']), $grupos)),
        ]);
    }

    /** A política de privacidade no visual do site, com o nome desta igreja. */
    public function privacidade(Site $site, Igreja $igreja): string
    {
        return $this->render('privacidade.html.twig', $this->comum($site, $igreja, false) + [
            'pagina' => [
                'titulo' => gettext('Política de Privacidade'),
                'slug' => 'privacidade',
                'inicial' => false,
                'seoTitulo' => '',
                'seoDescricao' => sprintf(gettext('Como %s trata os dados pessoais de quem visita o site.'), (string) $igreja->getNome()),
            ],
            'blocos' => [],
            'secoes' => PoliticaPrivacidade::secoes(null, (string) $igreja->getNome()),
        ]);
    }

    /** Resposta de um formulário enviado sem JavaScript. */
    public function formularioEnviado(Site $site, Igreja $igreja, ?string $erro, string $voltar): string
    {
        $dados = $this->comum($site, $igreja, false);
        $dados['site']['descricao'] = '';

        return $this->render('formulario-enviado.html.twig', $dados + [
            'pagina' => ['titulo' => $erro === null ? gettext('Mensagem enviada') : gettext('Não deu para enviar'), 'slug' => '', 'inicial' => false, 'seoTitulo' => '', 'seoDescricao' => '', 'semIndice' => true],
            'blocos' => [],
            'erro' => $erro,
            'voltar' => $voltar,
        ]);
    }

    /** @return array<string, mixed> o que toda página do site usa: cabeçalho, rodapé e aparência */
    /**
     * Contribuição online: o formulário, a página de pagamento ou o aviso de que não está disponível.
     *
     * @param array<string, mixed> $tela
     */
    public function contribuir(Site $site, Igreja $igreja, array $tela): string
    {
        $dados = $this->comum($site, $igreja, false);

        return $this->render('contribuir.html.twig', $dados + [
            'pagina' => ['titulo' => gettext('Contribuir'), 'slug' => 'contribuir', 'inicial' => false, 'seoTitulo' => '', 'seoDescricao' => '', 'semIndice' => ($tela['estado'] ?? '') === 'pagamento'],
            'blocos' => [],
            'tela' => $tela,
            'contribuirJs' => SystemURLs::assetVersioned('/skin/v2/site-contribuir.min.js'),
        ]);
    }

    /**
     * Inscrição em evento: o formulário ou o ingresso.
     *
     * @param array<string, mixed> $tela
     */
    public function inscricao(Site $site, Igreja $igreja, array $tela): string
    {
        $dados = $this->comum($site, $igreja, false);
        $titulo = (string) ($tela['evento']['titulo'] ?? '');

        return $this->render('inscricao.html.twig', $dados + [
            'pagina' => [
                'titulo' => ($tela['estado'] ?? '') === 'ingresso' ? gettext('Ingresso') : sprintf(gettext('Inscrição: %s'), $titulo),
                'slug' => 'inscricao',
                'inicial' => false,
                'seoTitulo' => '',
                'seoDescricao' => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($tela['descricao'] ?? '')) ?? ''), 0, 160),
                'semIndice' => ($tela['estado'] ?? '') === 'ingresso',
            ],
            'blocos' => [],
            'tela' => $tela,
            'contribuirJs' => SystemURLs::assetVersioned('/skin/v2/site-contribuir.min.js'),
        ]);
    }

    /**
     * A ficha de inscrição da Revisão de Vidas, no link do líder ou no link aberto da Revisão.
     *
     * @param array<string, mixed> $tela
     */
    public function fichaDaRevisao(Site $site, Igreja $igreja, array $tela): string
    {
        $dados = $this->comum($site, $igreja, false);

        return $this->render('ficha-revisao.html.twig', $dados + [
            'pagina' => [
                'titulo' => sprintf(($tela['aberta'] ?? false) ? gettext('Inscrição: %s') : gettext('Ficha de inscrição: %s'), (string) ($tela['revisao'] ?? '')),
                'slug' => 'revisao',
                'inicial' => false,
                'seoTitulo' => '',
                'seoDescricao' => '',
                'semIndice' => !($tela['aberta'] ?? false),
            ],
            'blocos' => [],
            'tela' => $tela,
        ]);
    }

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
                'logo' => IdentidadeVisual::logoDoSite($site),
                'marca' => IdentidadeVisual::nomeDa($igreja),
                'tema' => Aparencia::tema($site->getTema()),
            ],
            'igreja' => self::dadosDaIgreja($igreja),
            'paleta' => IdentidadeVisual::paletaDoSite($igreja),
            'menu' => $previa || $site->getPublicado() ? $this->site->menu((int) $igreja->getId()) : [],
            'redes' => $redes,
            'previa' => $previa,
            'siteAberto' => $previa || (bool) $site->getPublicado(),
            'css' => SystemURLs::assetVersioned('/skin/v2/site-publico.min.css'),
            'js' => SystemURLs::assetVersioned('/skin/v2/site-publico.min.js'),
            'ano' => (new \DateTimeImmutable())->format('Y'),
            'urlBase' => self::urlDoPedido($site, $igreja),
            'entrar' => self::entrar(),
        ];
    }

    /**
     * O link do topo e do rodapé: quem já entrou como equipe vai ao painel; os demais, à tela de entrada.
     *
     * @return array{url: string, texto: string, equipe: bool}
     */
    public static function entrar(): array
    {
        return AuthenticationManager::validateUserSessionIsActive(false)
            ? ['url' => SystemURLs::getRootPath() . '/painel', 'texto' => gettext('Painel'), 'equipe' => true]
            : ['url' => SystemURLs::getRootPath() . '/login', 'texto' => gettext('Entrar'), 'equipe' => false];
    }

    /**
     * Endereço absoluto do site: o domínio próprio da igreja ou, sem ele, o endereço do sistema
     * configurado na instalação. Não usa o Host do pedido, que vem do visitante.
     */
    /** Endereço público da igreja: o do site dela, ou o do sistema quando não tem site. */
    public static function urlDaIgreja(int $igrejaId): string
    {
        $site = (new SiteService())->site($igrejaId);

        return $site !== null ? self::urlBase($site) : SystemURLs::getURL();
    }

    /**
     * Endereço absoluto pelo qual esta página foi pedida, para o link canônico e o compartilhamento.
     * O Host do pedido só vale quando é um endereço desta instalação (o domínio do site, o da igreja
     * ou o do sistema); fora isso vale urlBase().
     */
    public static function urlDoPedido(Site $site, Igreja $igreja): string
    {
        $host = SiteService::normalizarDominio((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $conhecidos = array_filter(array_map(SiteService::normalizarDominio(...), [
            (string) ($site->getDominio() ?? ''),
            (string) ($igreja->getDominio() ?? ''),
            (string) parse_url(SystemURLs::getURL(), PHP_URL_HOST),
        ]));
        if ($host === '' || !in_array($host, $conhecidos, true)) {
            return self::urlBase($site);
        }
        $pedido = strtolower(explode(':', (string) $_SERVER['HTTP_HOST'])[0]);

        return (RequestUtils::isHttps() ? 'https://' : 'http://') . $pedido . SystemURLs::getRootPath();
    }

    public static function urlBase(Site $site): string
    {
        $dominio = (string) ($site->getDominio() ?? '');
        if ($dominio !== '') {
            return (RequestUtils::isHttps() ? 'https://' : 'http://') . $dominio . SystemURLs::getRootPath();
        }

        return SystemURLs::getURL();
    }

    private function render(string $modelo, array $dados): string
    {
        $dados['seo'] = $dados['previa'] || ($dados['pagina']['semIndice'] ?? false) ? null : $this->seo($dados);

        return $this->twig()->render($modelo, $dados);
    }

    /**
     * Endereço canônico, imagem e tipo para compartilhamento (WhatsApp, redes) e dados estruturados
     * para buscadores: a igreja na página inicial, os eventos dos blocos de agenda e o post do blog.
     *
     * @return array{canonica: string, imagem: string, tipo: string, jsonld: list<array<string, mixed>>}
     */
    private function seo(array $dados): array
    {
        $base = (string) $dados['urlBase'];
        $absoluta = static fn (string $url): string => $url === '' || preg_match('#^https?://#i', $url) === 1 ? $url : $base . '/' . ltrim(substr($url, strlen(SystemURLs::getRootPath())), '/');
        $pagina = $dados['pagina'];
        $blocos = $dados['blocos'] ?? [];

        $caminho = (string) strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '?');
        parse_str((string) ($_SERVER['QUERY_STRING'] ?? ''), $consulta);
        $consulta = array_filter(array_intersect_key($consulta, ['serie' => 1, 'p' => 1]), static fn ($v, $k): bool => is_string($v) && $v !== '' && ($k !== 'p' || (int) $v > 1), ARRAY_FILTER_USE_BOTH);
        $canonica = $absoluta($caminho) . ($consulta === [] ? '' : '?' . http_build_query($consulta));

        $imagem = (string) ($pagina['imagem'] ?? '');
        foreach ($blocos as $bloco) {
            if ($imagem === '' && is_string($bloco['imagem'] ?? null) && $bloco['imagem'] !== '') {
                $imagem = $bloco['imagem'];
            }
        }
        $imagem = $absoluta(MidiaService::paraCompartilhar($imagem !== '' ? $imagem : (string) $dados['site']['logo']));

        $igreja = $dados['igreja'];
        $jsonld = [];
        if ($pagina['inicial'] ?? false) {
            $jsonld[] = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Church',
                'name' => $igreja['nome'],
                'url' => $base . '/',
                'logo' => $dados['site']['logo'] !== '' ? $absoluta((string) $dados['site']['logo']) : null,
                'address' => $igreja['endereco'] !== '' ? $igreja['endereco'] : null,
                'telephone' => $igreja['telefone'] ?: null,
                'email' => $igreja['email'] ?: null,
                'sameAs' => array_column($dados['redes'], 'url') ?: null,
            ]);
        }
        foreach ($blocos as $bloco) {
            foreach ($bloco['tipo'] === 'eventos' ? $bloco['eventos'] ?? [] : [] as $evento) {
                $jsonld[] = array_filter([
                    '@context' => 'https://schema.org',
                    '@type' => 'Event',
                    'name' => $evento['titulo'],
                    'startDate' => $evento['iso'],
                    'description' => $evento['descricao'] ?: null,
                    'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                    'location' => ['@type' => 'Place', 'name' => $evento['local'] ?: $igreja['nome'], 'address' => $igreja['endereco'] ?: $igreja['nome']],
                    'organizer' => ['@type' => 'Organization', 'name' => $igreja['nome'], 'url' => $base . '/'],
                    'url' => $evento['link'] !== '' ? $absoluta($evento['link']) : null,
                ]);
            }
        }
        if (isset($pagina['publicadoEm'])) {
            $jsonld[] = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'BlogPosting',
                'headline' => $pagina['titulo'],
                'datePublished' => $pagina['publicadoEm'],
                'image' => $imagem ?: null,
                'mainEntityOfPage' => $canonica,
                'publisher' => ['@type' => 'Organization', 'name' => $igreja['nome']],
            ]);
        }

        return ['canonica' => $canonica, 'imagem' => $imagem, 'tipo' => $pagina['tipoSocial'] ?? 'website', 'jsonld' => $jsonld];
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
            'nome' => IdentidadeVisual::nomeDa($igreja),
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
        $twig->addFilter(new TwigFilter('jsonld', static fn (array $dados): string => (string) json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP), ['is_safe' => ['html']]));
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
