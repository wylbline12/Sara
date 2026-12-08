<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\model\ChurchCRM\Pagina;
use ChurchCRM\model\ChurchCRM\PaginaQuery;
use ChurchCRM\model\ChurchCRM\Site;
use ChurchCRM\model\ChurchCRM\SiteQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use InvalidArgumentException;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * O site público de cada igreja: qual igreja um endereço abre, as páginas publicadas e a gravação
 * feita pelo editor. Toda consulta filtra pela igreja recebida; nada aqui depende da sessão.
 */
final class SiteService
{
    public const RASCUNHO = 'rascunho';
    public const PUBLICADA = 'publicada';
    public const PAGINA = 'pagina';
    public const POST = 'post';
    public const POSTS_POR_PAGINA = 9;

    private const MAX_ITENS_MENU = 20;

    /** Endereços que o site nunca pode usar, além das pastas e arquivos da raiz da instalação. */
    private const RESERVADOS = [
        'admin', 'api', 'ao-vivo', 'blog', 'contribuir', 'external', 'formularios', 'index', 'ingresso', 'inscricao', 'kiosk', 'login', 'painel',
        'portal', 'pregacoes', 'robots', 'sair', 'sermoes', 'session', 'setup', 'site', 'sitemap', 'v2',
    ];

    /** A igreja cujo site responde neste domínio: a do domínio cadastrado, senão a sede. */
    public function igrejaDoDominio(string $host): int
    {
        $dominio = self::normalizarDominio($host);
        if ($dominio !== '') {
            $site = IgrejaContexto::semFiltro(fn () => SiteQuery::create()->filterByDominio($dominio)->findOne());
            if ($site !== null) {
                return (int) $site->getIgrejaId();
            }
        }

        return IgrejaContexto::SEDE;
    }

    public function site(int $igrejaId): ?Site
    {
        return IgrejaContexto::semFiltro(fn () => SiteQuery::create()->filterByIgrejaId($igrejaId)->findOne());
    }

    public function igreja(int $igrejaId): ?Igreja
    {
        return IgrejaContexto::semFiltro(fn () => IgrejaQuery::create()->findPk($igrejaId));
    }

    /** A página publicada nesse endereço; '' é a página inicial. */
    public function paginaPublicada(int $igrejaId, string $slug): ?Pagina
    {
        $consulta = PaginaQuery::create()->filterByIgrejaId($igrejaId)->filterByTipo(self::PAGINA)->filterByStatus(self::PUBLICADA);
        $slug === '' ? $consulta->filterByInicial(true) : $consulta->filterBySlug($slug);

        return IgrejaContexto::semFiltro(fn () => $consulta->findOne());
    }

    /**
     * O menu público: as páginas publicadas marcadas para o menu e os links externos, na ordem
     * gravada pelo editor de menu. Páginas marcadas que ainda não estão nessa ordem (novas, ou de
     * antes do editor de menu existir) entram no fim.
     *
     * @return list<array{titulo: string, url: string, slug: string, externo: bool}>
     */
    public function menu(int $igrejaId): array
    {
        $menu = [];
        foreach ($this->itensDoMenu($igrejaId, true) as $item) {
            $menu[] = [
                'titulo' => $item['titulo'],
                'url' => $item['url'],
                'slug' => $item['tipo'] === 'link' ? self::secaoDoLink($item['url']) : $item['slug'],
                'externo' => $item['tipo'] === 'link' && preg_match('#^https?://#i', $item['url']) === 1,
            ];
        }

        return $menu;
    }

    /**
     * Itens do menu para o editor (com rascunhos) ou para o site (só publicadas).
     *
     * @return list<array{tipo: string, id: int, titulo: string, url: string, slug: string, publicada: bool}>
     */
    public function itensDoMenu(int $igrejaId, bool $soPublicadas = false): array
    {
        $paginas = [];
        foreach ($this->paginas($igrejaId) as $pagina) {
            if ($pagina->getNoMenu() && (!$soPublicadas || $pagina->getStatus() === self::PUBLICADA)) {
                $paginas[(int) $pagina->getId()] = $pagina;
            }
        }
        $itens = [];
        $item = fn (Pagina $p): array => [
            'tipo' => 'pagina',
            'id' => (int) $p->getId(),
            'titulo' => (string) $p->getTitulo(),
            'url' => $this->urlDa($p),
            'slug' => (string) $p->getSlug(),
            'publicada' => $p->getStatus() === self::PUBLICADA,
        ];
        foreach (self::menuGravado($this->site($igrejaId)) as $gravado) {
            if ($gravado['tipo'] === 'pagina') {
                $pagina = $paginas[$gravado['id']] ?? null;
                if ($pagina !== null) {
                    $itens[] = $item($pagina);
                    unset($paginas[$gravado['id']]);
                }
            } else {
                $itens[] = ['tipo' => 'link', 'id' => 0, 'titulo' => $gravado['titulo'], 'url' => $gravado['url'], 'slug' => '', 'publicada' => true];
            }
        }
        foreach ($paginas as $pagina) {
            $itens[] = $item($pagina);
        }

        return $itens;
    }

    /**
     * Grava a ordem do menu. Páginas da lista passam a aparecer no menu; as que ficaram de fora
     * saem dele (continuam publicadas, só não aparecem no menu).
     *
     * @param mixed $itens lista de {tipo: 'pagina', id} ou {tipo: 'link', titulo, url}
     *
     * @throws InvalidArgumentException com a mensagem para quem edita
     */
    public function salvarMenu(int $igrejaId, mixed $itens): void
    {
        $site = $this->site($igrejaId) ?? throw new InvalidArgumentException(gettext('Salve a configuração do site antes de montar o menu.'));
        $paginas = [];
        foreach ($this->paginas($igrejaId) as $pagina) {
            $paginas[(int) $pagina->getId()] = $pagina;
        }
        $gravar = [];
        $noMenu = [];
        foreach (is_array($itens) ? array_values($itens) : [] as $item) {
            if (!is_array($item) || count($gravar) >= self::MAX_ITENS_MENU) {
                continue;
            }
            if (($item['tipo'] ?? '') === 'pagina') {
                $id = (int) ($item['id'] ?? 0);
                if (isset($paginas[$id]) && !isset($noMenu[$id])) {
                    $gravar[] = ['tipo' => 'pagina', 'id' => $id];
                    $noMenu[$id] = true;
                }
            } elseif (($item['tipo'] ?? '') === 'link') {
                $titulo = self::texto($item['titulo'] ?? '', 60);
                $url = Blocos::url($item['url'] ?? '');
                if ($titulo === '' || $url === '') {
                    throw new InvalidArgumentException(gettext('Cada link do menu precisa de um nome e de um endereço que comece com https://, / ou mailto:.'));
                }
                $gravar[] = ['tipo' => 'link', 'titulo' => $titulo, 'url' => $url];
            }
        }
        foreach ($paginas as $id => $pagina) {
            $pagina->setNoMenu(isset($noMenu[$id]));
            if ($pagina->isModified()) {
                $pagina->save();
            }
        }
        $site->setMenu((string) json_encode($gravar, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->setAtualizadoEm(new \DateTimeImmutable())
            ->save();
        CacheDoSite::limpar($igrejaId);
    }

    /**
     * Aplica estilo, cor e logo ao site sem gravar, para a pré-visualização; salvarAparencia grava.
     *
     * @param array<string, mixed> $dados tema, cor, logo
     */
    public static function aplicarAparencia(Site $site, array $dados): Site
    {
        $logo = Blocos::url($dados['logo'] ?? '');

        return $site->setTema(Aparencia::tema($dados['tema'] ?? null))
            ->setCor(Aparencia::cor($dados['cor'] ?? null))
            ->setLogo($logo !== '' ? $logo : null);
    }

    /**
     * @param array<string, mixed> $dados tema, cor, logo
     *
     * @throws InvalidArgumentException quando o site ainda não existe
     */
    public function salvarAparencia(int $igrejaId, array $dados): Site
    {
        $site = $this->site($igrejaId) ?? throw new InvalidArgumentException(gettext('Salve a configuração do site antes de mudar a aparência.'));
        self::aplicarAparencia($site, $dados)->setAtualizadoEm(new \DateTimeImmutable())->save();
        CacheDoSite::limpar($igrejaId);

        return $site;
    }

    /**
     * @return list<array{tipo: 'pagina', id: int}|array{tipo: 'link', titulo: string, url: string}>
     */
    private static function menuGravado(?Site $site): array
    {
        $lista = json_decode((string) $site?->getMenu(), true);
        $itens = [];
        foreach (is_array($lista) ? $lista : [] as $item) {
            if (($item['tipo'] ?? '') === 'pagina' && (int) ($item['id'] ?? 0) > 0) {
                $itens[] = ['tipo' => 'pagina', 'id' => (int) $item['id']];
            } elseif (($item['tipo'] ?? '') === 'link' && is_string($item['titulo'] ?? null) && Blocos::url($item['url'] ?? '') !== '') {
                $itens[] = ['tipo' => 'link', 'titulo' => $item['titulo'], 'url' => Blocos::url($item['url'])];
            }
        }

        return $itens;
    }

    /** Links do menu para /blog, /pregacoes e /ao-vivo ficam marcados como página atual nessas seções. */
    private static function secaoDoLink(string $url): string
    {
        foreach (['blog', 'pregacoes', 'ao-vivo'] as $secao) {
            if ($url === SystemURLs::getRootPath() . '/' . $secao) {
                return $secao;
            }
        }

        return '';
    }

    /** @return array<string, string> */
    public static function redesDo(?Site $site): array
    {
        return Aparencia::redes(json_decode((string) $site?->getRedes(), true));
    }

    public function urlDa(Pagina $pagina): string
    {
        if ($pagina->getTipo() === self::POST) {
            return SystemURLs::getRootPath() . '/blog/' . $pagina->getSlug();
        }

        return SystemURLs::getRootPath() . '/' . ($pagina->getInicial() ? '' : $pagina->getSlug());
    }

    /** @return list<array<string, mixed>> */
    public function blocosDa(Pagina $pagina): array
    {
        $blocos = json_decode((string) $pagina->getBlocos(), true);

        return Blocos::normalizar($blocos);
    }

    /** O post publicado nesse endereço de /blog. */
    public function postPublicado(int $igrejaId, string $slug): ?Pagina
    {
        return IgrejaContexto::semFiltro(fn () => PaginaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByTipo(self::POST)
            ->filterByStatus(self::PUBLICADA)
            ->filterBySlug($slug)
            ->findOne());
    }

    /**
     * Posts publicados, do mais recente ao mais antigo.
     *
     * @return list<Pagina>
     */
    public function postsPublicados(int $igrejaId, int $limite, int $pular = 0, ?int $exceto = null): array
    {
        $consulta = PaginaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByTipo(self::POST)
            ->filterByStatus(self::PUBLICADA);
        if ($exceto !== null) {
            $consulta->filterById($exceto, Criteria::NOT_EQUAL);
        }

        return iterator_to_array(IgrejaContexto::semFiltro(fn () => $consulta
            ->orderByPublicadoEm(Criteria::DESC)
            ->orderById(Criteria::DESC)
            ->offset($pular)
            ->limit($limite)
            ->find()));
    }

    public function totalDePostsPublicados(int $igrejaId): int
    {
        return IgrejaContexto::semFiltro(fn () => PaginaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByTipo(self::POST)
            ->filterByStatus(self::PUBLICADA)
            ->count());
    }

    /**
     * Todos os posts, para o painel: rascunhos primeiro, depois os publicados do mais novo ao mais antigo.
     *
     * @return list<Pagina>
     */
    public function posts(int $igrejaId): array
    {
        return iterator_to_array(IgrejaContexto::semFiltro(fn () => PaginaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByTipo(self::POST)
            ->orderByStatus()
            ->orderByPublicadoEm(Criteria::DESC)
            ->orderByAtualizadoEm(Criteria::DESC)
            ->find()));
    }

    /** @return list<Pagina> */
    public function paginas(int $igrejaId): array
    {
        return iterator_to_array(IgrejaContexto::semFiltro(fn () => PaginaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByTipo(self::PAGINA)
            ->orderByInicial(Criteria::DESC)
            ->orderByOrdem()
            ->orderByTitulo()
            ->find()));
    }

    public function pagina(int $igrejaId, int $id): ?Pagina
    {
        $pagina = IgrejaContexto::semFiltro(fn () => PaginaQuery::create()->findPk($id));

        return $pagina !== null && (int) $pagina->getIgrejaId() === $igrejaId ? $pagina : null;
    }

    /**
     * @param array<string, mixed> $dados titulo, descricao, dominio, publicado, redes, aoVivo
     *
     * @throws InvalidArgumentException com a mensagem para quem edita
     */
    public function salvarSite(int $igrejaId, array $dados): Site
    {
        $titulo = self::texto($dados['titulo'] ?? '', 150);
        if ($titulo === '') {
            throw new InvalidArgumentException(gettext('Informe o nome do site.'));
        }
        $dominio = self::normalizarDominio((string) ($dados['dominio'] ?? ''));
        if ($dominio !== '' && preg_match('/^(?=.{3,190}$)([a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/', $dominio) !== 1) {
            throw new InvalidArgumentException(gettext('Domínio inválido. Use só o endereço, como minhaigreja.com.br.'));
        }

        $redes = Aparencia::redes($dados['redes'] ?? []);
        foreach (is_array($dados['redes'] ?? null) ? $dados['redes'] : [] as $rede => $valor) {
            if (is_string($valor) && trim($valor) !== '' && in_array($rede, Aparencia::redesConhecidas(), true) && !isset($redes[$rede])) {
                throw new InvalidArgumentException(sprintf(gettext('O endereço do %s não parece válido. Cole o link completo, começando com https://.'), Aparencia::nomeDaRede((string) $rede)));
            }
        }
        $aoVivo = trim((string) ($dados['aoVivo'] ?? ''));
        if ($aoVivo !== '' && preg_match('#^https://#i', $aoVivo) !== 1) {
            throw new InvalidArgumentException(gettext('O link da transmissão precisa começar com https://.'));
        }
        $site = $this->site($igrejaId) ?? (new Site())->setIgrejaId($igrejaId)->setTema(Aparencia::TEMA_PADRAO);
        if ($dominio !== '') {
            $outro = IgrejaContexto::semFiltro(fn () => SiteQuery::create()->filterByDominio($dominio)->findOne());
            if ($outro !== null && (int) $outro->getIgrejaId() !== $igrejaId) {
                throw new InvalidArgumentException(gettext('Esse domínio já é usado pelo site de outra igreja.'));
            }
        }
        $site->setTitulo($titulo)
            ->setDescricao(self::texto($dados['descricao'] ?? '', 300) ?: null)
            ->setDominio($dominio ?: null)
            ->setPublicado(filter_var($dados['publicado'] ?? false, FILTER_VALIDATE_BOOLEAN))
            ->setAoVivo($aoVivo !== '' ? Blocos::url($aoVivo) : null)
            ->setRedes($redes === [] ? null : (string) json_encode($redes, JSON_UNESCAPED_SLASHES))
            ->setAtualizadoEm(new \DateTimeImmutable());
        $site->save();
        CacheDoSite::limpar($igrejaId);

        return $site;
    }

    /**
     * Cria (id null) ou atualiza uma página ou um post. O tipo vem de $dados['tipo'] na criação e
     * não muda depois. O post ganha a data de publicação na primeira vez que é publicado.
     *
     * @param array<string, mixed> $dados tipo, titulo, slug, blocos, status, inicial, noMenu, resumo, capa, seoTitulo, seoDescricao
     *
     * @throws InvalidArgumentException com a mensagem para quem edita
     */
    public function salvarPagina(int $igrejaId, ?int $id, array $dados, ?int $usuarioId): Pagina
    {
        $agora = new \DateTimeImmutable();
        if ($id === null) {
            $pagina = (new Pagina())
                ->setIgrejaId($igrejaId)
                ->setTipo(($dados['tipo'] ?? '') === self::POST ? self::POST : self::PAGINA)
                ->setCriadoEm($agora);
        } else {
            $pagina = $this->pagina($igrejaId, $id) ?? throw new InvalidArgumentException(gettext('Página não encontrada.'));
        }

        $post = $pagina->getTipo() === self::POST;
        $titulo = self::texto($dados['titulo'] ?? '', 150);
        if ($titulo === '') {
            throw new InvalidArgumentException($post ? gettext('Informe o título do post.') : gettext('Informe o título da página.'));
        }
        $slug = self::slug(is_string($dados['slug'] ?? null) && trim($dados['slug']) !== '' ? $dados['slug'] : $titulo);
        if ($post) {
            if ($slug === '') {
                throw new InvalidArgumentException(gettext('Endereço inválido. Use letras, números e hífens.'));
            }
        } else {
            $this->validarSlug($slug);
        }
        $repetida = IgrejaContexto::semFiltro(fn () => PaginaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByTipo($pagina->getTipo())
            ->filterBySlug($slug)
            ->filterById((int) $pagina->getId(), Criteria::NOT_EQUAL)
            ->findOne());
        if ($repetida !== null) {
            throw new InvalidArgumentException($post
                ? sprintf(gettext('Já existe um post com o endereço /blog/%s.'), $slug)
                : sprintf(gettext('Já existe uma página com o endereço /%s.'), $slug));
        }

        $status = ($dados['status'] ?? self::RASCUNHO) === self::PUBLICADA ? self::PUBLICADA : self::RASCUNHO;
        $inicial = !$post && filter_var($dados['inicial'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($post) {
            $capa = Blocos::url($dados['capa'] ?? '');
            $pagina->setResumo(self::texto($dados['resumo'] ?? '', 300) ?: null)
                ->setCapa($capa !== '' ? $capa : null);
            if ($status === self::PUBLICADA && $pagina->getPublicadoEm() === null) {
                $pagina->setPublicadoEm($agora);
            }
        }
        $pagina->setTitulo($titulo)
            ->setSlug($slug)
            ->setBlocos((string) json_encode(Blocos::normalizar($dados['blocos'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->setStatus($status)
            ->setInicial($inicial)
            ->setNoMenu(!$post && filter_var($dados['noMenu'] ?? true, FILTER_VALIDATE_BOOLEAN))
            ->setSeoTitulo(self::texto($dados['seoTitulo'] ?? '', 150) ?: null)
            ->setSeoDescricao(self::texto($dados['seoDescricao'] ?? '', 300) ?: null)
            ->setAtualizadoEm($agora)
            ->setAtualizadoPor($usuarioId);
        $pagina->save();
        (new VersoesDaPagina())->registrar($pagina, $usuarioId);

        if ($inicial) {
            IgrejaContexto::semFiltro(fn () => PaginaQuery::create()
                ->filterByIgrejaId($igrejaId)
                ->filterByTipo(self::PAGINA)
                ->filterById((int) $pagina->getId(), Criteria::NOT_EQUAL)
                ->filterByInicial(true)
                ->update(['Inicial' => false]));
        }
        CacheDoSite::limpar($igrejaId);

        return $pagina;
    }

    public function excluirPagina(int $igrejaId, int $id): bool
    {
        $pagina = $this->pagina($igrejaId, $id);
        if ($pagina === null) {
            return false;
        }
        (new VersoesDaPagina())->excluirDa((int) $pagina->getId());
        $pagina->delete();
        CacheDoSite::limpar($igrejaId);

        return true;
    }

    /** Endereço de página em minúsculas, sem acento, com hífens. */
    public static function slug(string $texto): string
    {
        $texto = mb_strtolower(trim($texto));
        $semAcento = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        $texto = preg_replace('/[^a-z0-9]+/', '-', $semAcento === false ? $texto : $semAcento) ?? '';

        return substr(trim($texto, '-'), 0, 100);
    }

    /** @throws InvalidArgumentException quando o endereço não pode ser usado */
    public function validarSlug(string $slug): void
    {
        if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            throw new InvalidArgumentException(gettext('Endereço inválido. Use letras, números e hífens.'));
        }
        if (self::reservado($slug)) {
            throw new InvalidArgumentException(sprintf(gettext('O endereço /%s é usado pelo sistema. Escolha outro.'), $slug));
        }
    }

    public static function reservado(string $slug, ?string $raiz = null): bool
    {
        if (in_array($slug, self::RESERVADOS, true)) {
            return true;
        }
        $raiz ??= SystemURLs::getDocumentRoot();
        foreach (scandir($raiz) ?: [] as $entrada) {
            if (strcasecmp(pathinfo($entrada, PATHINFO_FILENAME), $slug) === 0) {
                return true;
            }
        }

        return false;
    }

    public static function normalizarDominio(string $host): string
    {
        $host = strtolower(trim($host));
        $host = preg_replace('#^https?://#', '', $host) ?? '';
        $host = explode('/', $host)[0];
        $host = preg_replace('/:\d+$/', '', $host) ?? '';
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        return rtrim($host, '.');
    }

    private static function texto(mixed $valor, int $max): string
    {
        if (!is_scalar($valor)) {
            return '';
        }

        return mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $valor) ?? ''), 0, $max);
    }
}
