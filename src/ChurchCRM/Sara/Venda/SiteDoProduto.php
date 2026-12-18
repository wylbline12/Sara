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
 * Site de divulgação do Emauz. Existe só na instalação do vendedor e só no endereço configurado
 * como domínio do produto; o site da igreja continua no endereço dela. A igreja que compra uma
 * instalação nunca vê este site.
 */
final class SiteDoProduto
{
    public const CONTATO = 'quero-conhecer';

    public static function atende(string $host): bool
    {
        if (!Fornecedor::ativo()) {
            return false;
        }
        $dominio = IgrejaContexto::normalizarEndereco((string) SystemConfig::getValue('sVendaDominioDoProduto'));

        return $dominio !== '' && IgrejaContexto::normalizarEndereco($host) === $dominio;
    }

    /** Atende a página inicial e o pedido de contato; o resto do endereço segue para o sistema. */
    public static function atender(string $slug, bool $raiz, string $metodo): bool
    {
        if ($slug === self::CONTATO && $metodo === 'POST') {
            self::receberContato($_POST);

            return true;
        }
        if (!$raiz || !in_array($metodo, ['GET', 'HEAD'], true)) {
            return false;
        }
        SitePublico::enviar(self::pagina(), true);

        return true;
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

    private static function pagina(): string
    {
        $preco = static fn (string $chave): string => trim((string) SystemConfig::getValue($chave));
        $whatsapp = preg_replace('/\D/', '', (string) SystemConfig::getValue('sVendaWhatsApp'));
        $twig = new Environment(new FilesystemLoader(__DIR__ . '/templates'), ['autoescape' => 'html', 'cache' => false]);
        $twig->addExtension(new GettextExtension());

        return $twig->render('produto.html.twig', [
            'raiz' => SystemURLs::getRootPath(),
            'tema' => Aparencia::tema(null),
            'paleta' => Paleta::da(Aparencia::hex('purple', null)),
            'css' => SystemURLs::assetVersioned('/skin/v2/site-publico.min.css'),
            'js' => SystemURLs::assetVersioned('/skin/v2/site-publico.min.js'),
            'acao' => SystemURLs::getRootPath() . '/' . self::CONTATO,
            'token' => FormularioService::token(),
            'whatsapp' => $whatsapp === '' ? '' : 'https://wa.me/' . (strlen($whatsapp) <= 11 ? '55' . $whatsapp : $whatsapp),
            'planos' => [
                ['nome' => gettext('Essencial'), 'preco' => $preco('sVendaPrecoEssencial'), 'texto' => gettext('Cadastro de membros e famílias, rede de equipes no modelo dos 12, eventos, escalas de ministérios, finanças e relatórios.')],
                ['nome' => gettext('Completo'), 'preco' => $preco('sVendaPrecoCompleto'), 'texto' => gettext('Tudo do Essencial, mais células e consolidação, Revisão de Vidas, discipulado, site da igreja, pedidos de oração, gabinete pastoral, cantina e questionários.')],
            ],
            'ano' => (new \DateTimeImmutable())->format('Y'),
        ]);
    }
}
