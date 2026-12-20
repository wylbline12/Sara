<?php

namespace ChurchCRM\Sara\Venda;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Interessado;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Site\Aparencia;
use ChurchCRM\Sara\Site\FormularioService;
use ChurchCRM\Sara\Site\Paleta;
use ChurchCRM\Sara\Site\SitePublico;
use ChurchCRM\Twig\GettextExtension;
use ChurchCRM\Utils\LoggerUtils;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Site de divulgação do Emauz. Existe só na instalação do vendedor, só no endereço configurado
 * como domínio do produto e só enquanto o vendedor o deixa no ar; o site da igreja continua no
 * endereço dela. A igreja que compra uma instalação nunca vê este site.
 */
final class SiteDoProduto
{
    public const CONTATO = 'quero-conhecer';
    public const PRIVACIDADE = 'privacidade';

    /** Roxo do site de divulgação do Emauz. */
    private const COR = '#ae3ec9';

    public static function atende(string $host): bool
    {
        return SystemConfig::getBooleanValue('bVendaSiteNoAr') && self::ehDoProduto($host);
    }

    /** O endereço é o do site de divulgação (no ar ou não). O site da igreja nunca pode usá-lo. */
    public static function ehDoProduto(string $host): bool
    {
        if (!Fornecedor::ativo()) {
            return false;
        }
        $dominio = IgrejaContexto::normalizarEndereco((string) SystemConfig::getValue('sVendaDominioDoProduto'));

        return $dominio !== '' && IgrejaContexto::normalizarEndereco($host) === $dominio;
    }

    /** Atende a página inicial, a privacidade e o pedido de contato; o resto do endereço segue para o sistema. */
    public static function atender(string $slug, bool $raiz, string $metodo): bool
    {
        if ($slug === self::CONTATO && $metodo === 'POST') {
            self::receberContato($_POST);

            return true;
        }
        if (!in_array($metodo, ['GET', 'HEAD'], true)) {
            return false;
        }
        if ($raiz) {
            SitePublico::enviar(self::pagina(), true);

            return true;
        }
        if ($slug === self::PRIVACIDADE) {
            SitePublico::enviar(self::privacidade(), true);

            return true;
        }

        return false;
    }

    /**
     * Valida um pedido de contato. Lança InvalidArgumentException com a mensagem para o visitante.
     *
     * @return array{nome:string,igreja:string,telefone:string,email:string,cidade:string,mensagem:string}
     */
    public static function validarContato(array $dados): array
    {
        $texto = static fn (string $campo, int $limite): string => mb_substr(trim((string) ($dados[$campo] ?? '')), 0, $limite);
        $contato = [
            'nome' => $texto('nome', 100),
            'igreja' => $texto('igreja', 150),
            'telefone' => $texto('telefone', 30),
            'email' => $texto('email', 100),
            'cidade' => $texto('cidade', 100),
            'mensagem' => $texto('mensagem', 3000),
        ];
        if ($contato['nome'] === '' || $contato['igreja'] === '') {
            throw new \InvalidArgumentException(gettext('Conte o seu nome e o nome da igreja.'));
        }
        if ($contato['telefone'] === '' && $contato['email'] === '') {
            throw new \InvalidArgumentException(gettext('Deixe um telefone ou um e-mail para a gente responder.'));
        }
        if ($contato['email'] !== '' && filter_var($contato['email'], FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException(gettext('Confira o e-mail.'));
        }
        if (($dados['consentimento'] ?? '') !== '1') {
            throw new \InvalidArgumentException(gettext('Marque que concorda com o uso dos dados para o contato.'));
        }

        return $contato;
    }

    /**
     * A página inicial. Com $previa (o vendedor olhando pelo painel, antes de apontar o domínio)
     * o formulário não envia nada e os links levam aos endereços da prévia.
     *
     * @param array{inicio?:string,privacidade?:string} $previa
     */
    public static function pagina(array $previa = []): string
    {
        $preco = static fn (string $chave): string => trim((string) SystemConfig::getValue($chave));

        return self::renderizar('produto.html.twig', $previa, [
            'acao' => SystemURLs::getRootPath() . '/' . self::CONTATO,
            'token' => $previa !== [] ? '' : FormularioService::token(),
            'planos' => [
                [
                    'nome' => gettext('Essencial'),
                    'preco' => $preco('sVendaPrecoEssencial'),
                    'texto' => gettext('Para organizar a casa: pessoas, equipes e a rotina da igreja.'),
                    'itens' => [
                        gettext('Cadastro de membros e famílias'),
                        gettext('Rede de equipes no modelo dos 12'),
                        gettext('Eventos e escalas de ministérios'),
                        gettext('Dízimos, ofertas e contas a pagar'),
                        gettext('Relatórios e indicadores'),
                    ],
                ],
                [
                    'nome' => gettext('Completo'),
                    'preco' => $preco('sVendaPrecoCompleto'),
                    'texto' => gettext('Para a igreja em células que quer acompanhar cada vida até a Revisão.'),
                    'itens' => [
                        gettext('Tudo do Essencial'),
                        gettext('Células e consolidação'),
                        gettext('Revisão de Vidas com funil, ficha e PIX'),
                        gettext('Site da igreja e aplicativo do membro'),
                        gettext('Pedidos de oração, gabinete pastoral e cantina'),
                    ],
                    'destaque' => true,
                ],
            ],
        ]);
    }

    /** @param array{inicio?:string,privacidade?:string} $previa */
    public static function privacidade(array $previa = []): string
    {
        return self::renderizar('produto-privacidade.html.twig', $previa, []);
    }

    private static function receberContato(array $dados): void
    {
        $erro = null;
        $status = 200;
        try {
            if (!FormularioService::pareceRobo($dados)) {
                if (!FormularioService::dentroDoLimite()) {
                    $erro = gettext('Muitos envios em pouco tempo. Tente de novo em alguns minutos.');
                    $status = 429;
                } else {
                    $c = self::validarContato($dados);
                    (new Interessado())
                        ->setNome($c['nome'])
                        ->setIgreja($c['igreja'])
                        ->setTelefone($c['telefone'] !== '' ? $c['telefone'] : null)
                        ->setEmail($c['email'] !== '' ? $c['email'] : null)
                        ->setCidade($c['cidade'] !== '' ? $c['cidade'] : null)
                        ->setMensagem($c['mensagem'] !== '' ? $c['mensagem'] : null)
                        ->setAtendido(false)
                        ->setCriadoEm(new \DateTimeImmutable())
                        ->save();
                }
            }
        } catch (\InvalidArgumentException $invalido) {
            $erro = $invalido->getMessage();
            $status = 400;
        } catch (\Throwable $falha) {
            LoggerUtils::getAppLogger()->error('Falha ao receber contato do site do produto: ' . $falha->getMessage());
            $erro = gettext('Não foi possível enviar agora. Tente de novo mais tarde.');
            $status = 500;
        }
        SitePublico::semSessao();
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $erro === null, 'mensagem' => $erro ?? gettext('Obrigado! Vamos falar com você em breve.')], JSON_UNESCAPED_UNICODE);
    }

    private static function renderizar(string $modelo, array $previa, array $dados): string
    {
        $raiz = SystemURLs::getRootPath();
        $whatsapp = preg_replace('/\D/', '', (string) SystemConfig::getValue('sVendaWhatsApp'));
        $twig = new Environment(new FilesystemLoader(__DIR__ . '/templates'), ['autoescape' => 'html', 'cache' => false]);
        $twig->addExtension(new GettextExtension());

        return $twig->render($modelo, $dados + [
            'raiz' => $raiz,
            'inicio' => $previa['inicio'] ?? $raiz . '/',
            'privacidade' => $previa['privacidade'] ?? $raiz . '/' . self::PRIVACIDADE,
            'previa' => $previa !== [],
            'tema' => Aparencia::tema(null),
            'paleta' => Paleta::da(self::COR),
            'css' => SystemURLs::assetVersioned('/skin/v2/site-publico.min.css'),
            'js' => SystemURLs::assetVersioned('/skin/v2/site-publico.min.js'),
            'whatsapp' => $whatsapp === '' ? '' : 'https://wa.me/' . (strlen($whatsapp) <= 11 ? '55' . $whatsapp : $whatsapp),
            'ano' => (new \DateTimeImmutable())->format('Y'),
        ]);
    }
}
