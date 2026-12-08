<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\model\ChurchCRM\Pagina;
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
    /** Tons das cores de destaque do Tabler que a igreja pode escolher. */
    private const CORES = [
        'blue' => '#066fd1', 'azure' => '#4299e1', 'indigo' => '#4263eb', 'purple' => '#ae3ec9',
        'pink' => '#d6336c', 'red' => '#d63939', 'orange' => '#f76707', 'yellow' => '#f59f00',
        'lime' => '#74b816', 'green' => '#2fb344', 'teal' => '#0ca678', 'cyan' => '#17a2b8',
    ];
    private const COR_PADRAO = '#ae3ec9';

    public function __construct(private readonly SiteService $site = new SiteService())
    {
    }

    public function pagina(Site $site, Igreja $igreja, Pagina $pagina, bool $previa = false): string
    {
        $igrejaId = (int) $igreja->getId();

        return $this->twig()->render('pagina.html.twig', [
            'raiz' => SystemURLs::getRootPath(),
            'site' => [
                'titulo' => (string) $site->getTitulo(),
                'descricao' => (string) $site->getDescricao(),
            ],
            'igreja' => self::dadosDaIgreja($igreja),
            'paleta' => Paleta::da(self::CORES[(string) $igreja->getCor()] ?? self::COR_PADRAO),
            'menu' => $this->site->menu($igrejaId),
            'pagina' => [
                'titulo' => (string) $pagina->getTitulo(),
                'slug' => (string) $pagina->getSlug(),
                'inicial' => (bool) $pagina->getInicial(),
                'seoTitulo' => (string) ($pagina->getSeoTitulo() ?: ''),
                'seoDescricao' => (string) ($pagina->getSeoDescricao() ?: $site->getDescricao() ?: ''),
            ],
            'blocos' => $this->site->blocosDa($pagina),
            'previa' => $previa,
            'css' => SystemURLs::assetVersioned('/skin/v2/site-publico.min.css'),
            'js' => SystemURLs::assetVersioned('/skin/v2/site-publico.min.js'),
            'ano' => (new \DateTimeImmutable())->format('Y'),
        ]);
    }

    public function naoEncontrada(Site $site, Igreja $igreja): string
    {
        return $this->twig()->render('nao-encontrada.html.twig', [
            'raiz' => SystemURLs::getRootPath(),
            'site' => ['titulo' => (string) $site->getTitulo(), 'descricao' => ''],
            'igreja' => self::dadosDaIgreja($igreja),
            'paleta' => Paleta::da(self::CORES[(string) $igreja->getCor()] ?? self::COR_PADRAO),
            'menu' => $this->site->menu((int) $igreja->getId()),
            'pagina' => ['titulo' => gettext('Página não encontrada'), 'slug' => '', 'inicial' => false, 'seoTitulo' => '', 'seoDescricao' => ''],
            'blocos' => [],
            'previa' => false,
            'css' => SystemURLs::assetVersioned('/skin/v2/site-publico.min.css'),
            'js' => SystemURLs::assetVersioned('/skin/v2/site-publico.min.js'),
            'ano' => (new \DateTimeImmutable())->format('Y'),
        ]);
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
