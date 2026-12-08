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

    /** Endereços que o site nunca pode usar, além das pastas e arquivos da raiz da instalação. */
    private const RESERVADOS = [
        'admin', 'api', 'ao-vivo', 'blog', 'external', 'formularios', 'index', 'kiosk', 'login', 'painel',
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
        $consulta = PaginaQuery::create()->filterByIgrejaId($igrejaId)->filterByStatus(self::PUBLICADA);
        $slug === '' ? $consulta->filterByInicial(true) : $consulta->filterBySlug($slug);

        return IgrejaContexto::semFiltro(fn () => $consulta->findOne());
    }

    /** @return list<array{titulo: string, url: string, slug: string}> */
    public function menu(int $igrejaId): array
    {
        $paginas = IgrejaContexto::semFiltro(fn () => PaginaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByStatus(self::PUBLICADA)
            ->filterByNoMenu(true)
            ->orderByInicial(Criteria::DESC)
            ->orderByOrdem()
            ->orderByTitulo()
            ->find());
        $menu = [];
        foreach ($paginas as $pagina) {
            $menu[] = ['titulo' => (string) $pagina->getTitulo(), 'url' => $this->urlDa($pagina), 'slug' => (string) $pagina->getSlug()];
        }

        return $menu;
    }

    public function urlDa(Pagina $pagina): string
    {
        return SystemURLs::getRootPath() . '/' . ($pagina->getInicial() ? '' : $pagina->getSlug());
    }

    /** @return list<array<string, mixed>> */
    public function blocosDa(Pagina $pagina): array
    {
        $blocos = json_decode((string) $pagina->getBlocos(), true);

        return Blocos::normalizar($blocos);
    }

    /** @return list<Pagina> */
    public function paginas(int $igrejaId): array
    {
        return iterator_to_array(IgrejaContexto::semFiltro(fn () => PaginaQuery::create()
            ->filterByIgrejaId($igrejaId)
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
     * @param array<string, mixed> $dados titulo, descricao, dominio, publicado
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

        $site = $this->site($igrejaId) ?? (new Site())->setIgrejaId($igrejaId);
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
            ->setAtualizadoEm(new \DateTimeImmutable());
        $site->save();

        return $site;
    }

    /**
     * Cria (id null) ou atualiza uma página.
     *
     * @param array<string, mixed> $dados titulo, slug, blocos, status, inicial, noMenu, ordem, seoTitulo, seoDescricao
     *
     * @throws InvalidArgumentException com a mensagem para quem edita
     */
    public function salvarPagina(int $igrejaId, ?int $id, array $dados, ?int $usuarioId): Pagina
    {
        $agora = new \DateTimeImmutable();
        if ($id === null) {
            $pagina = (new Pagina())->setIgrejaId($igrejaId)->setCriadoEm($agora);
        } else {
            $pagina = $this->pagina($igrejaId, $id) ?? throw new InvalidArgumentException(gettext('Página não encontrada.'));
        }

        $titulo = self::texto($dados['titulo'] ?? '', 150);
        if ($titulo === '') {
            throw new InvalidArgumentException(gettext('Informe o título da página.'));
        }
        $slug = self::slug(is_string($dados['slug'] ?? null) && trim($dados['slug']) !== '' ? $dados['slug'] : $titulo);
        $this->validarSlug($slug);
        $repetida = IgrejaContexto::semFiltro(fn () => PaginaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterBySlug($slug)
            ->filterById((int) $pagina->getId(), Criteria::NOT_EQUAL)
            ->findOne());
        if ($repetida !== null) {
            throw new InvalidArgumentException(sprintf(gettext('Já existe uma página com o endereço /%s.'), $slug));
        }

        $status = ($dados['status'] ?? self::RASCUNHO) === self::PUBLICADA ? self::PUBLICADA : self::RASCUNHO;
        $inicial = filter_var($dados['inicial'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $pagina->setTitulo($titulo)
            ->setSlug($slug)
            ->setBlocos((string) json_encode(Blocos::normalizar($dados['blocos'] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->setStatus($status)
            ->setInicial($inicial)
            ->setNoMenu(filter_var($dados['noMenu'] ?? true, FILTER_VALIDATE_BOOLEAN))
            ->setOrdem(max(0, min(999, (int) ($dados['ordem'] ?? 0))))
            ->setSeoTitulo(self::texto($dados['seoTitulo'] ?? '', 150) ?: null)
            ->setSeoDescricao(self::texto($dados['seoDescricao'] ?? '', 300) ?: null)
            ->setAtualizadoEm($agora)
            ->setAtualizadoPor($usuarioId);
        $pagina->save();

        if ($inicial) {
            IgrejaContexto::semFiltro(fn () => PaginaQuery::create()
                ->filterByIgrejaId($igrejaId)
                ->filterById((int) $pagina->getId(), Criteria::NOT_EQUAL)
                ->filterByInicial(true)
                ->update(['Inicial' => false]));
        }

        return $pagina;
    }

    public function excluirPagina(int $igrejaId, int $id): bool
    {
        $pagina = $this->pagina($igrejaId, $id);
        if ($pagina === null) {
            return false;
        }
        $pagina->delete();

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
