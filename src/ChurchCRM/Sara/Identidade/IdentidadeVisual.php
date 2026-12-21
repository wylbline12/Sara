<?php

namespace ChurchCRM\Sara\Identidade;

use ChurchCRM\dto\ChurchMetaData;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Exceptions\PhotoSizeException;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\model\ChurchCRM\Site;
use ChurchCRM\model\ChurchCRM\SiteQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Site\CacheDoSite;
use ChurchCRM\Sara\Site\Paleta;
use ChurchCRM\Service\ChurchLogoService;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Identidade visual da igreja: o nome que aparece no topo, a logo e três cores. A primária pinta
 * botões, links e faixas; a secundária, o menu do painel e as chamadas e o rodapé do site; a de
 * destaque, o item ativo do menu e os sublinhados. Cor vazia segue a primária (ou o padrão).
 * Nomes e cores ficam em igreja_igr; a logo é o arquivo único de ChurchLogoService e a versão
 * para fundo escuro, o de LogoParaFundoEscuro.
 */
final class IdentidadeVisual
{
    public const CAMPOS_DE_COR = ['primaria', 'secundaria', 'destaque'];

    /** Verde da marca Emauz, usado quando a igreja não escolheu a cor primária. */
    public const PRIMARIA_PADRAO = '#2fb344';

    private static ?Igreja $igreja = null;
    private static bool $carregada = false;

    /** Nome de exibição: o escolhido, senão o nome da igreja, senão o da configuração. */
    public static function nome(): string
    {
        return self::nomeDa(self::igreja());
    }

    public static function nomeDa(?Igreja $igreja): string
    {
        foreach ([$igreja?->getNomeExibicao(), $igreja?->getNome()] as $nome) {
            $nome = trim((string) $nome);
            if ($nome !== '') {
                return $nome;
            }
        }

        return ChurchMetaData::getChurchName() ?: 'Emauz';
    }

    /** @return array{primaria: ?string, secundaria: ?string, destaque: ?string} */
    public static function cores(): array
    {
        return self::coresDa(self::igreja());
    }

    /** @return array{primaria: ?string, secundaria: ?string, destaque: ?string} */
    public static function coresDa(?Igreja $igreja): array
    {
        return [
            'primaria'   => self::cor($igreja?->getCorPrimaria()),
            'secundaria' => self::cor($igreja?->getCorSecundaria()),
            'destaque'   => self::cor($igreja?->getCorDestaque()),
        ];
    }

    /** A cor no formato #rrggbb (aceita #rgb e sem #), ou null quando vazia ou inválida. */
    public static function cor(mixed $valor): ?string
    {
        $hex = ltrim(trim(is_string($valor) ? $valor : ''), '#');
        if (preg_match('/^[0-9a-f]{3}$/i', $hex) === 1) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        return preg_match('/^[0-9a-f]{6}$/i', $hex) === 1 ? '#' . strtolower($hex) : null;
    }

    /** Endereço da logo enviada, com a raiz do sistema; null sem logo. */
    public static function logo(): ?string
    {
        $caminho = ChurchLogoService::getUrlPath();

        return $caminho === null ? null : SystemURLs::getRootPath() . $caminho;
    }

    /** Endereço da logo para fundo escuro, com a raiz do sistema; null quando não foi enviada. */
    public static function logoEscura(): ?string
    {
        $caminho = LogoParaFundoEscuro::url();

        return $caminho === null ? null : SystemURLs::getRootPath() . $caminho;
    }

    /** A logo do site: a da identidade ou, sem ela, a escolhida antes na aparência do site. */
    public static function logoDoSite(?Site $site): string
    {
        return self::logo() ?? (string) $site?->getLogo();
    }

    /**
     * Valida e grava nome e cores. Devolve as mensagens de erro, ou [] quando gravou.
     *
     * @param array<string, mixed> $dados nomeExibicao, primaria, secundaria, destaque
     *
     * @return string[]
     */
    public static function salvar(Igreja $igreja, array $dados): array
    {
        $nome = trim((string) ($dados['nomeExibicao'] ?? ''));
        $erros = [];
        if (mb_strlen($nome) > 100) {
            $erros[] = gettext('O nome de exibição pode ter até 100 caracteres.');
        }
        $cores = [];
        foreach (self::CAMPOS_DE_COR as $campo) {
            $bruto = trim((string) ($dados[$campo] ?? ''));
            $cores[$campo] = self::cor($bruto);
            if ($bruto !== '' && $cores[$campo] === null) {
                $erros[] = sprintf(gettext('%s: use uma cor no formato #RRGGBB.'), self::rotulo($campo));
            }
        }
        if ($erros !== []) {
            return $erros;
        }

        $igreja->setNomeExibicao($nome !== '' ? $nome : null)
            ->setCorPrimaria($cores['primaria'])
            ->setCorSecundaria($cores['secundaria'])
            ->setCorDestaque($cores['destaque'])
            ->save();
        self::esquecer();
        CacheDoSite::limpar((int) $igreja->getId());

        return [];
    }

    /** Grava a logo enviada pelo formulário. Devolve a mensagem de erro, ou null quando gravou. */
    public static function salvarLogo(UploadedFileInterface $arquivo): ?string
    {
        $erro = self::gravarImagem($arquivo, ChurchLogoService::setImageFromBase64(...));
        if ($erro === null) {
            CacheDoSite::limpar(IgrejaContexto::id());
        }

        return $erro;
    }

    /** Grava a logo para fundo escuro. Devolve a mensagem de erro, ou null quando gravou. */
    public static function salvarLogoEscura(UploadedFileInterface $arquivo): ?string
    {
        return self::gravarImagem($arquivo, LogoParaFundoEscuro::gravar(...));
    }

    public static function removerLogoEscura(): ?string
    {
        return LogoParaFundoEscuro::remover() ? null : gettext('Não foi possível remover a logo para fundo escuro.');
    }

    /** @param \Closure(string): void $gravar recebe a imagem como data URI */
    private static function gravarImagem(UploadedFileInterface $arquivo, \Closure $gravar): ?string
    {
        if ($arquivo->getError() === UPLOAD_ERR_INI_SIZE || $arquivo->getError() === UPLOAD_ERR_FORM_SIZE) {
            return gettext('A imagem é maior do que o servidor aceita.');
        }
        if ($arquivo->getError() !== UPLOAD_ERR_OK) {
            return gettext('Não foi possível receber a imagem. Tente de novo.');
        }
        $bytes = (string) $arquivo->getStream();
        $tipo = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: '';
        try {
            $gravar('data:' . $tipo . ';base64,' . base64_encode($bytes));
        } catch (PhotoSizeException $erro) {
            return $erro->getMessage();
        } catch (\Throwable) {
            return gettext('Envie a logo em PNG, JPG, GIF ou WebP.');
        }

        return null;
    }

    public static function removerLogo(): ?string
    {
        if (!ChurchLogoService::delete()) {
            return gettext('Não foi possível remover a logo.');
        }
        $igrejaId = IgrejaContexto::id();
        IgrejaContexto::semFiltro(fn () => SiteQuery::create()->filterByIgrejaId($igrejaId)->update(['Logo' => null]));
        CacheDoSite::limpar($igrejaId);

        return null;
    }

    public static function rotulo(string $campo): string
    {
        return match ($campo) {
            'primaria'   => gettext('Cor primária'),
            'secundaria' => gettext('Cor secundária'),
            default      => gettext('Cor de destaque'),
        };
    }

    /**
     * CSS do painel para o <html data-sara-identidade>. A primária só entra quando a pessoa não
     * escolheu uma cor própria na conta; secundária e destaque valem sempre.
     */
    public static function cssDoPainel(bool $comPrimaria): string
    {
        return self::css(self::cores(), $comPrimaria);
    }

    /** @param array{primaria: ?string, secundaria: ?string, destaque: ?string} $cores já validadas por cor() */
    public static function css(array $cores, bool $comPrimaria): string
    {
        $raiz = [];
        if ($comPrimaria && $cores['primaria'] !== null) {
            $raiz[] = '--tblr-primary: ' . $cores['primaria'];
            $raiz[] = '--tblr-primary-rgb: ' . implode(', ', self::rgb($cores['primaria']));
        }
        $menu = [];
        if ($cores['secundaria'] !== null) {
            $menu[] = '--tblr-navbar-bg: color-mix(in oklab, ' . $cores['secundaria'] . ' 10%, var(--tblr-bg-surface))';
        }
        if ($cores['destaque'] !== null) {
            $menu[] = '--tblr-navbar-active-border-color: ' . $cores['destaque'];
        }

        $css = '';
        if ($raiz !== []) {
            $css .= 'html[data-sara-identidade] { ' . implode('; ', $raiz) . '; }';
        }
        if ($menu !== []) {
            $css .= 'html[data-sara-identidade] .navbar { ' . implode('; ', $menu) . '; }';
        }

        return $css;
    }

    /**
     * Tons do site: a primária e suas versões de contraste (Paleta), a secundária forte para as
     * faixas com texto branco e a de destaque para sublinhados. Sem escolha, seguem a primária.
     *
     * @return array{cor: string, forte: string, clara: string, secundaria: string, secundariaForte: string, destaque: string}
     */
    public static function paletaDoSite(?Igreja $igreja): array
    {
        $cores = self::coresDa($igreja);
        $primaria = $cores['primaria'] ?? self::PRIMARIA_PADRAO;
        $paleta = Paleta::da($primaria);
        $secundaria = $cores['secundaria'] ?? $primaria;

        return $paleta + [
            'secundaria'      => $secundaria,
            'secundariaForte' => Paleta::da($secundaria)['forte'],
            'destaque'        => $cores['destaque'] ?? $primaria,
        ];
    }

    /** Esquece a igreja lida neste pedido, depois de gravar. */
    public static function esquecer(): void
    {
        self::$igreja = null;
        self::$carregada = false;
    }

    private static function igreja(): ?Igreja
    {
        if (!self::$carregada) {
            try {
                self::$igreja = IgrejaContexto::semFiltro(fn () => IgrejaQuery::create()->findPk(IgrejaContexto::id()));
            } catch (\Throwable) {
                // Banco ainda sem as colunas da identidade (atualização pendente).
                self::$igreja = null;
            }
            self::$carregada = true;
        }

        return self::$igreja;
    }

    /** @return array{int, int, int} */
    private static function rgb(string $hex): array
    {
        return [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
    }
}
