<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Midia;
use ChurchCRM\model\ChurchCRM\MidiaQuery;
use ChurchCRM\model\ChurchCRM\PaginaQuery;
use ChurchCRM\model\ChurchCRM\SermaoQuery;
use ChurchCRM\model\ChurchCRM\SiteQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use GdImage;
use InvalidArgumentException;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Biblioteca de mídia do site: cada imagem enviada vira arquivos WebP em algumas larguras, para o
 * site servir a menor que preencha a tela. O original não é guardado. Os arquivos ficam em
 * Images/Site/{igreja}/{arquivo}-{largura}.webp.
 */
final class MidiaService
{
    /** Larguras geradas; a imagem nunca é ampliada. */
    public const LARGURAS = [480, 960, 1600, 2400];

    public const MAX_BYTES = 15 * 1024 * 1024;

    private const MAX_PIXELS = 40_000_000;
    private const QUALIDADE = 80;
    private const PADRAO_URL = '#/Images/Site/(\d+)/([a-f0-9]{16})-(\d+)\.webp$#';

    /** @return list<Midia> */
    public function lista(int $igrejaId): array
    {
        return IgrejaContexto::semFiltro(fn () => MidiaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->orderByCriadoEm(Criteria::DESC)
            ->orderById(Criteria::DESC)
            ->find())->getData();
    }

    public function midia(int $igrejaId, int $id): ?Midia
    {
        return IgrejaContexto::semFiltro(fn () => MidiaQuery::create()->filterByIgrejaId($igrejaId)->findPk($id));
    }

    /** O endereço da maior versão, que é o que os blocos guardam. */
    public function url(Midia $midia, ?int $largura = null): string
    {
        $larguras = self::larguras($midia);
        $largura ??= end($larguras);

        return SystemURLs::getRootPath() . '/Images/Site/' . (int) $midia->getIgrejaId() . '/' . $midia->getArquivo() . '-' . $largura . '.webp';
    }

    /**
     * Recebe um arquivo enviado e grava as versões WebP.
     *
     * @throws InvalidArgumentException quando o arquivo não é uma imagem aceita
     */
    public function enviar(int $igrejaId, string $caminho, string $nomeOriginal, ?int $usuarioId): Midia
    {
        $tamanho = (int) @filesize($caminho);
        if ($tamanho <= 0) {
            throw new InvalidArgumentException(gettext('O arquivo chegou vazio. Tente enviar de novo.'));
        }
        if ($tamanho > self::MAX_BYTES) {
            throw new InvalidArgumentException(sprintf(gettext('A imagem tem mais de %d MB. Reduza o tamanho e envie de novo.'), self::MAX_BYTES / 1024 / 1024));
        }
        $info = @getimagesize($caminho);
        $tipos = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];
        if ($info === false || !in_array($info[2], $tipos, true)) {
            throw new InvalidArgumentException(gettext('Envie uma imagem JPG, PNG, WebP ou GIF.'));
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new InvalidArgumentException(gettext('A imagem tem resolução grande demais. Reduza para no máximo 40 megapixels.'));
        }

        $imagem = self::abrir($caminho, $info[2]);
        if ($imagem === null) {
            throw new InvalidArgumentException(gettext('Não foi possível ler a imagem. O arquivo pode estar corrompido.'));
        }
        $largura = imagesx($imagem);
        $altura = imagesy($imagem);

        $pasta = self::pasta($igrejaId);
        if (!is_dir($pasta) && !@mkdir($pasta, 0755, true) && !is_dir($pasta)) {
            throw new \RuntimeException('Não foi possível criar a pasta ' . $pasta);
        }

        $arquivo = bin2hex(random_bytes(8));
        $geradas = [];
        $bytes = 0;
        foreach (self::larguraDasVersoes($largura) as $alvo) {
            $versao = $alvo === $largura ? $imagem : imagescale($imagem, $alvo, (int) round($altura * $alvo / $largura), IMG_BICUBIC);
            if ($versao === false) {
                continue;
            }
            imagealphablending($versao, false);
            imagesavealpha($versao, true);
            $destino = $pasta . '/' . $arquivo . '-' . $alvo . '.webp';
            if (imagewebp($versao, $destino, self::QUALIDADE)) {
                $geradas[] = $alvo;
                $bytes += (int) filesize($destino);
            }
            if ($versao !== $imagem) {
                imagedestroy($versao);
            }
        }
        imagedestroy($imagem);
        if ($geradas === []) {
            throw new \RuntimeException('Nenhuma versão WebP foi gravada em ' . $pasta);
        }

        $maior = end($geradas);
        $midia = new Midia();
        $midia->setIgrejaId($igrejaId)
            ->setArquivo($arquivo)
            ->setNome(mb_substr(self::nomeLimpo($nomeOriginal), 0, 150))
            ->setAlt('')
            ->setLargura($maior)
            ->setAltura((int) round($altura * $maior / $largura))
            ->setLarguras(implode(',', $geradas))
            ->setBytes($bytes)
            ->setCriadoEm(new \DateTimeImmutable())
            ->setCriadoPor($usuarioId);
        IgrejaContexto::semFiltro(fn () => $midia->save());

        return $midia;
    }

    public function salvarDescricao(Midia $midia, string $alt): void
    {
        $alt = trim(preg_replace('/\s+/u', ' ', $alt) ?? '');
        $midia->setAlt(mb_substr($alt, 0, 150));
        IgrejaContexto::semFiltro(fn () => $midia->save());
    }

    /**
     * Páginas que usam a imagem em algum bloco.
     *
     * @return list<string> títulos
     */
    public function usos(Midia $midia): array
    {
        $trecho = '%/' . $midia->getArquivo() . '-%';
        $paginas = IgrejaContexto::semFiltro(fn () => PaginaQuery::create()
            ->filterByIgrejaId((int) $midia->getIgrejaId())
            ->filterByBlocos($trecho, Criteria::LIKE)
            ->_or()
            ->filterByIgrejaId((int) $midia->getIgrejaId())
            ->filterByCapa($trecho, Criteria::LIKE)
            ->orderByTitulo()
            ->find());
        $titulos = [];
        foreach ($paginas as $pagina) {
            $titulos[] = (string) $pagina->getTitulo();
        }
        $sermoes = IgrejaContexto::semFiltro(fn () => SermaoQuery::create()
            ->filterByIgrejaId((int) $midia->getIgrejaId())
            ->filterByCapa($trecho, Criteria::LIKE)
            ->orderByTitulo()
            ->find());
        foreach ($sermoes as $sermao) {
            $titulos[] = (string) $sermao->getTitulo();
        }
        $site = IgrejaContexto::semFiltro(fn () => SiteQuery::create()
            ->filterByIgrejaId((int) $midia->getIgrejaId())
            ->filterByLogo($trecho, Criteria::LIKE)
            ->findOne());
        if ($site !== null) {
            $titulos[] = gettext('Logo do site');
        }

        return $titulos;
    }

    /** @throws InvalidArgumentException quando alguma página ainda usa a imagem */
    public function excluir(Midia $midia): void
    {
        $usos = $this->usos($midia);
        if ($usos !== []) {
            throw new InvalidArgumentException(sprintf(gettext('Esta imagem está em uso em: %s. Troque a imagem nessas páginas antes de excluir.'), implode(', ', $usos)));
        }
        $pasta = self::pasta((int) $midia->getIgrejaId());
        foreach (self::larguras($midia) as $largura) {
            @unlink($pasta . '/' . $midia->getArquivo() . '-' . $largura . '.webp');
        }
        IgrejaContexto::semFiltro(fn () => $midia->delete());
    }

    /**
     * O srcset de uma imagem da biblioteca, a partir do endereço guardado no bloco. Endereços de
     * fora da biblioteca, ou cujos arquivos sumiram, devolvem ''.
     */
    public static function srcset(string $url): string
    {
        if (preg_match(self::PADRAO_URL, $url, $partes) !== 1) {
            return '';
        }
        $pasta = self::pasta((int) $partes[1]);
        $prefixo = substr($url, 0, -strlen($partes[3] . '.webp'));
        $itens = [];
        foreach (self::LARGURAS as $largura) {
            if (is_file($pasta . '/' . $partes[2] . '-' . $largura . '.webp')) {
                $itens[$largura] = $prefixo . $largura . '.webp ' . $largura . 'w';
            }
        }
        $original = (int) $partes[3];
        if (!isset($itens[$original]) && is_file($pasta . '/' . $partes[2] . '-' . $original . '.webp')) {
            $itens[$original] = $url . ' ' . $original . 'w';
        }
        ksort($itens);

        return count($itens) > 1 ? implode(', ', $itens) : '';
    }

    /**
     * A versão de até 1600 px de uma imagem da biblioteca, para prévias de link (WhatsApp, redes),
     * que recusam arquivos grandes. Outro endereço volta como veio.
     */
    public static function paraCompartilhar(string $url): string
    {
        if (preg_match(self::PADRAO_URL, $url, $partes) !== 1 || (int) $partes[3] <= 1600) {
            return $url;
        }
        $versao = self::pasta((int) $partes[1]) . '/' . $partes[2] . '-1600.webp';

        return is_file($versao) ? substr($url, 0, -strlen($partes[3] . '.webp')) . '1600.webp' : $url;
    }

    /**
     * Larguras das versões de uma imagem com esta largura: as padrão menores que ela, mais a
     * própria largura quando ela é menor que a maior padrão.
     *
     * @return list<int>
     */
    public static function larguraDasVersoes(int $largura): array
    {
        $larguras = array_values(array_filter(self::LARGURAS, static fn (int $l): bool => $l < $largura));
        $maior = min($largura, max(self::LARGURAS));
        if (!in_array($maior, $larguras, true)) {
            $larguras[] = $maior;
        }

        return $larguras;
    }

    /** O maior arquivo que o servidor aceita: o menor entre o limite do SARA e os do PHP. */
    public static function limiteDeEnvio(): int
    {
        $limites = [self::MAX_BYTES];
        foreach (['upload_max_filesize', 'post_max_size'] as $chave) {
            $valor = self::emBytes((string) ini_get($chave));
            if ($valor > 0) {
                $limites[] = $valor;
            }
        }

        return min($limites);
    }

    /** O arquivo no servidor de uma imagem da biblioteca, ou null para endereços de fora dela. */
    public static function arquivo(string $url): ?string
    {
        if (preg_match(self::PADRAO_URL, $url, $partes) !== 1) {
            return null;
        }
        $arquivo = self::pasta((int) $partes[1]) . '/' . $partes[2] . '-' . $partes[3] . '.webp';

        return is_file($arquivo) ? $arquivo : null;
    }

    public static function pasta(int $igrejaId): string
    {
        return SystemURLs::getDocumentRoot() . '/Images/Site/' . $igrejaId;
    }

    /** @return list<int> */
    private static function larguras(Midia $midia): array
    {
        return array_map('intval', array_filter(explode(',', (string) $midia->getLarguras())));
    }

    private static function nomeLimpo(string $nome): string
    {
        $nome = basename(str_replace('\\', '/', $nome));
        $nome = preg_replace('/[^\p{L}\p{N} ._()-]+/u', '', $nome) ?? '';

        return trim($nome) !== '' ? trim($nome) : 'imagem';
    }

    /** Abre a imagem já girada conforme o EXIF da câmera e com transparência preservada. */
    private static function abrir(string $caminho, int $tipo): ?GdImage
    {
        $memoria = ini_get('memory_limit');
        if ($memoria !== false && $memoria !== '-1' && self::emBytes($memoria) < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }
        $imagem = match ($tipo) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($caminho),
            IMAGETYPE_PNG => @imagecreatefrompng($caminho),
            IMAGETYPE_WEBP => @imagecreatefromwebp($caminho),
            IMAGETYPE_GIF => @imagecreatefromgif($caminho),
            default => false,
        };
        if (!$imagem instanceof GdImage) {
            return null;
        }
        if (!imageistruecolor($imagem)) {
            imagepalettetotruecolor($imagem);
        }
        if ($tipo === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($caminho);
            $girada = match ((int) ($exif['Orientation'] ?? 1)) {
                3 => imagerotate($imagem, 180, 0),
                6 => imagerotate($imagem, -90, 0),
                8 => imagerotate($imagem, 90, 0),
                default => null,
            };
            if ($girada instanceof GdImage) {
                imagedestroy($imagem);
                $imagem = $girada;
            }
        }

        return $imagem;
    }

    private static function emBytes(string $valor): int
    {
        $numero = (int) $valor;

        return match (strtolower(substr(trim($valor), -1))) {
            'g' => $numero * 1024 ** 3,
            'm' => $numero * 1024 ** 2,
            'k' => $numero * 1024,
            default => $numero,
        };
    }
}
