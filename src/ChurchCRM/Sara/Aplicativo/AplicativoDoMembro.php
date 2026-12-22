<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Aplicativo;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Identidade\IdentidadeVisual;
use ChurchCRM\Sara\Site\MidiaService;
use ChurchCRM\Sara\Site\SiteService;

/**
 * O portal do membro instalado como aplicativo no celular: o manifesto, os ícones gerados a
 * partir do logo ou das iniciais da igreja e a cor da barra do sistema.
 */
class AplicativoDoMembro
{
    public const TAMANHOS = [192, 512];

    /** Artigos e preposições que não viram inicial nem terminam o nome curto. */
    private const LIGACOES = ['a', 'o', 'as', 'os', 'da', 'de', 'do', 'das', 'dos', 'e', 'em', 'na', 'no', 'the', 'of'];

    public function __construct(private readonly SiteService $sites = new SiteService())
    {
    }

    public function existe(int $igrejaId): bool
    {
        return $this->sites->igreja($igrejaId) !== null;
    }

    /** @return array<string, mixed> */
    public function manifesto(int $igrejaId): array
    {
        $raiz = SystemURLs::getRootPath();
        $daIgreja = '?igreja=' . $igrejaId;
        $nome = $this->nome($igrejaId);
        $icones = [];
        foreach (self::TAMANHOS as $tamanho) {
            $icones[] = ['src' => $raiz . '/portal/app/icone-' . $tamanho . '.png' . $daIgreja, 'sizes' => $tamanho . 'x' . $tamanho, 'type' => 'image/png', 'purpose' => 'any'];
            $icones[] = ['src' => $raiz . '/portal/app/icone-' . $tamanho . '-mascara.png' . $daIgreja, 'sizes' => $tamanho . 'x' . $tamanho, 'type' => 'image/png', 'purpose' => 'maskable'];
        }

        return [
            'id' => $raiz . '/portal/',
            'name' => $nome,
            'short_name' => self::nomeCurto($nome),
            'description' => gettext('Suas escalas, avisos e dados da igreja no celular.'),
            'lang' => 'pt-BR',
            'start_url' => $raiz . '/portal/?origem=app',
            'scope' => $raiz . '/portal/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#ffffff',
            'theme_color' => $this->cor($igrejaId),
            'icons' => $icones,
            'shortcuts' => [
                ['name' => gettext('Minhas escalas'), 'url' => $raiz . '/portal/volunteer/schedule?origem=app'],
                ['name' => gettext('Indisponibilidade'), 'url' => $raiz . '/portal/volunteer/indisponibilidade?origem=app'],
                ['name' => gettext('Carteirinha'), 'url' => $raiz . '/portal/carteirinha?origem=app'],
            ],
        ];
    }

    public function cor(int $igrejaId): string
    {
        return IdentidadeVisual::coresDa($this->sites->igreja($igrejaId))['primaria'] ?? IdentidadeVisual::PRIMARIA_PADRAO;
    }

    public function nome(int $igrejaId): string
    {
        $igreja = $this->sites->igreja($igrejaId);

        return $igreja !== null ? IdentidadeVisual::nomeDa($igreja) : gettext('Portal do membro');
    }

    /**
     * O ícone em PNG. O de máscara deixa a margem que o Android recorta em círculo ou gota.
     */
    public function icone(int $igrejaId, int $tamanho, bool $mascara): string
    {
        $tamanho = in_array($tamanho, self::TAMANHOS, true) ? $tamanho : 512;
        $imagem = imagecreatetruecolor($tamanho, $tamanho);
        imagealphablending($imagem, true);
        imagesavealpha($imagem, true);
        $logo = $this->logo($igrejaId);
        [$r, $g, $b] = self::rgb($logo !== null ? '#ffffff' : $this->cor($igrejaId));
        imagefill($imagem, 0, 0, (int) imagecolorallocate($imagem, $r, $g, $b));
        $area = (int) round($tamanho * ($mascara ? 0.6 : 0.78));

        if ($logo !== null) {
            $largura = imagesx($logo);
            $altura = imagesy($logo);
            $escala = $area / max($largura, $altura);
            $novaLargura = max(1, (int) round($largura * $escala));
            $novaAltura = max(1, (int) round($altura * $escala));
            imagecopyresampled($imagem, $logo, intdiv($tamanho - $novaLargura, 2), intdiv($tamanho - $novaAltura, 2), 0, 0, $novaLargura, $novaAltura, $largura, $altura);
        } else {
            $this->escreverIniciais($imagem, self::iniciais($this->nome($igrejaId)), $tamanho, $area);
        }

        ob_start();
        imagepng($imagem, null, 9);

        return (string) ob_get_clean();
    }

    /** Duas letras do nome, ignorando artigos e preposições. */
    public static function iniciais(string $nome): string
    {
        $palavras = array_values(array_filter(
            preg_split('/[\s\-]+/u', trim($nome)) ?: [],
            static fn (string $p): bool => $p !== '' && !in_array(mb_strtolower($p), self::LIGACOES, true)
        ));
        if ($palavras === []) {
            return 'S';
        }
        if (count($palavras) === 1) {
            return mb_strtoupper(mb_substr($palavras[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($palavras[0], 0, 1) . mb_substr($palavras[1], 0, 1));
    }

    /** O nome que cabe embaixo do ícone na tela inicial: palavras inteiras, até 12 letras. */
    public static function nomeCurto(string $nome): string
    {
        $nome = trim($nome);
        if (mb_strlen($nome) <= 12) {
            return $nome;
        }
        $semTipo = trim((string) preg_replace('/^(igreja|comunidade|minist[ée]rio|church)\s+/iu', '', $nome));
        $base = $semTipo !== '' ? $semTipo : $nome;
        $palavras = [];
        foreach (preg_split('/\s+/u', $base) ?: [] as $palavra) {
            if (mb_strlen(implode(' ', [...$palavras, $palavra])) > 12) {
                break;
            }
            $palavras[] = $palavra;
        }
        while ($palavras !== [] && in_array(mb_strtolower((string) end($palavras)), self::LIGACOES, true)) {
            array_pop($palavras);
        }

        return $palavras !== [] ? rtrim(implode(' ', $palavras), ' ,.-') : mb_substr($base, 0, 12);
    }

    /** @return array{0: int, 1: int, 2: int} */
    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }

    private function logo(int $igrejaId): ?\GdImage
    {
        $arquivo = MidiaService::arquivo((string) $this->sites->site($igrejaId)?->getLogo());
        if ($arquivo === null) {
            return null;
        }
        $logo = @imagecreatefromstring((string) file_get_contents($arquivo));
        if (!$logo instanceof \GdImage) {
            return null;
        }
        // A wide logo with the church's name in it is unreadable at icon size: the initials are clearer.
        $proporcao = imagesx($logo) / max(1, imagesy($logo));

        return $proporcao >= 0.75 && $proporcao <= 1.34 ? $logo : null;
    }

    private function escreverIniciais(\GdImage $imagem, string $texto, int $tamanho, int $area): void
    {
        $fonte = SystemURLs::getDocumentRoot() . '/vendor/mpdf/mpdf/ttfonts/DejaVuSans-Bold.ttf';
        $branco = (int) imagecolorallocate($imagem, 255, 255, 255);
        if (!is_file($fonte)) {
            imagestring($imagem, 5, intdiv($tamanho, 2) - 8, intdiv($tamanho, 2) - 8, $texto, $branco);

            return;
        }
        $corpo = $area * (mb_strlen($texto) > 1 ? 0.42 : 0.55);
        $caixa = imagettfbbox($corpo, 0, $fonte, $texto) ?: [0, 0, 0, 0, 0, 0, 0, 0];
        $largura = $caixa[2] - $caixa[0];
        $altura = $caixa[1] - $caixa[7];
        imagettftext($imagem, $corpo, 0, (int) round(($tamanho - $largura) / 2 - $caixa[0]), (int) round(($tamanho + $altura) / 2 - $caixa[1]), $branco, $fonte, $texto);
    }
}
