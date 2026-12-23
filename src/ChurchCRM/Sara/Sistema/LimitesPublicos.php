<?php

namespace ChurchCRM\Sara\Sistema;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Service\RateLimiter;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\Utils\LoggerUtils;
use ChurchCRM\Utils\RequestUtils;

/**
 * Limite de pedidos por endereço nas rotas que qualquer pessoa alcança sem entrar:
 * entrada da equipe e do portal, inscrições e formulários do site, a API pública e as
 * páginas do site. Roda no início do Bootstrapper, antes da sessão e do banco, e
 * responde 429 com Retry-After a quem passa do limite.
 *
 * Cada pedido conta num balde só, o da primeira regra que casa. As travas que já
 * existiam (conta bloqueada, envios por hora de cada formulário) continuam valendo.
 * Os limites são por endereço: numa rede compartilhada (Wi-Fi da igreja, internet
 * móvel com CGNAT) as pessoas dividem o mesmo limite. Endereços internos não contam.
 */
final class LimitesPublicos
{
    public const BALDE_LOGIN = 'login';
    public const BALDE_PORTAL = 'portal-login';
    public const BALDE_INSCRICAO = 'inscricao';
    public const BALDE_API = 'api';
    public const BALDE_SITE = 'site';

    /** balde => [pedidos, segundos] */
    public const LIMITES = [
        self::BALDE_LOGIN => [5, 60],
        // Uma entrada no portal são dois envios (email e código, ou opções e chave de acesso).
        self::BALDE_PORTAL => [10, 60],
        self::BALDE_INSCRICAO => [10, 60],
        self::BALDE_API => [60, 60],
        self::BALDE_SITE => [120, 60],
    ];

    private const ENVIO_DE_LOGIN = '#^(session/(begin|two-factor|forgot-password(/.*)?)|api/public/user/.+)$#';
    private const ENVIO_DO_PORTAL = '#^portal/login(/.*)?$#';
    private const ENVIO_DE_INSCRICAO = '#^(revisao/(inscricao|ficha)/.+|inscricao/.+|formulario|questionario/.+|contribuir(/.*)?|portal/register(/.*)?|api/public/register(/.*)?)$#';
    // Avisos dos provedores de pagamento vêm dos servidores deles; o relatório de CSP já tem limite próprio.
    private const SEM_LIMITE = '#^(contribuir/aviso/.+|assinaturas/aviso|api/public/csp-report)$#';

    /**
     * O balde de um pedido, ou null quando a rota não tem limite.
     *
     * @param string $caminho caminho a partir da raiz da instalação, sem a barra inicial
     * @param bool   $doSite  o pedido chegou ao index.php da raiz, que serve o site
     */
    public static function balde(string $metodo, string $caminho, bool $doSite): ?string
    {
        $metodo = strtoupper($metodo);
        $caminho = self::normalizar($caminho);
        if (preg_match(self::SEM_LIMITE, $caminho) === 1) {
            return null;
        }
        if ($metodo === 'POST') {
            if (preg_match(self::ENVIO_DE_LOGIN, $caminho) === 1) {
                return self::BALDE_LOGIN;
            }
            if (preg_match(self::ENVIO_DO_PORTAL, $caminho) === 1) {
                return self::BALDE_PORTAL;
            }
            if (preg_match(self::ENVIO_DE_INSCRICAO, $caminho) === 1) {
                return self::BALDE_INSCRICAO;
            }
        }
        if (str_starts_with($caminho, 'api/public/')) {
            return self::BALDE_API;
        }
        if ($doSite && in_array($metodo, ['GET', 'HEAD'], true)) {
            return self::BALDE_SITE;
        }

        return null;
    }

    /** Conta o pedido atual e, acima do limite, responde 429 e encerra. */
    public static function aplicar(): void
    {
        if (PHP_SAPI === 'cli' || !isset($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'])) {
            return;
        }
        $raiz = SystemURLs::getRootPath();
        $caminho = (string) strtok((string) $_SERVER['REQUEST_URI'], '?');
        if ($raiz !== '' && str_starts_with($caminho, $raiz . '/')) {
            $caminho = substr($caminho, strlen($raiz));
        }
        $doSite = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')) === $raiz . '/index.php';
        $balde = self::balde((string) $_SERVER['REQUEST_METHOD'], $caminho, $doSite);
        if ($balde === null) {
            return;
        }
        if (!self::enderecoPublico(RequestUtils::clientAddress())) {
            return;
        }
        $pasta = self::pasta();
        $chave = RateLimiter::clientIpKey();
        if ($pasta === null) {
            return;
        }
        [$limite, $janela] = self::LIMITES[$balde];
        $resultado = (new LimiteDePedidos($pasta))->contar($balde, $chave, $limite, $janela);
        if ($resultado['espera'] === 0) {
            return;
        }
        if ($resultado['primeiraRecusa']) {
            LoggerUtils::getAppLogger()->warning('Limite de pedidos atingido: respondendo 429', ['balde' => $balde, 'caminho' => '/' . self::normalizar($caminho)]);
        }
        self::recusar($resultado['espera'], str_starts_with(self::normalizar($caminho), 'api/'), $raiz . '/' . ltrim($caminho, '/'));
        exit;
    }

    /**
     * Endereços da rede interna e de loopback não são contados: são o próprio servidor, a
     * rede de teste ou um proxy que não está em CHURCHCRM_TRUSTED_PROXIES. Neste último
     * caso todos os visitantes chegariam com o mesmo endereço e dividiriam um limite só.
     */
    public static function enderecoPublico(string $endereco): bool
    {
        return filter_var($endereco, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    private static function normalizar(string $caminho): string
    {
        return strtolower(trim((string) preg_replace('#/+#', '/', rawurldecode($caminho)), '/'));
    }

    private static function recusar(int $espera, bool $daApi, string $endereco): void
    {
        $mensagem = sprintf(gettext('Muitas tentativas em pouco tempo. Aguarde %d segundos e tente de novo.'), $espera);
        http_response_code(429);
        header('Retry-After: ' . $espera);
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        if ($daApi || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(SlimUtils::buildErrorPayload($mensagem, 429, ['ok' => false, 'mensagem' => $mensagem, 'retryAfter' => $espera]), JSON_UNESCAPED_UNICODE);

            return;
        }
        header('Content-Type: text/html; charset=utf-8');
        require_once SystemURLs::getDocumentRoot() . '/errors/template.php';
        $raiz = SystemURLs::getRootPath();
        $titulo = gettext('Muitas tentativas');
        renderStandaloneHeader($raiz, $titulo);
        echo '<main id="main-content" class="page page-center"><div class="container container-tight py-4">';
        renderStandaloneBrand($raiz);
        echo '<div class="card card-md" id="muitas-tentativas"><div class="card-status-top bg-warning"></div>'
            . '<div class="card-body text-center py-4" role="alert">'
            . '<h1 class="h2">' . standaloneEscape($titulo) . '</h1>'
            . '<p class="text-secondary">' . standaloneEscape($mensagem) . '</p>'
            . '<a class="btn btn-primary" href="' . standaloneEscape($endereco) . '">' . standaloneEscape(gettext('Tentar de novo')) . '</a>'
            . '</div></div></div></main>';
        renderStandaloneFooter();
    }

    /** Ao lado do cache de configurações, fora do site; sem permissão ali, na pasta temporária. */
    private static function pasta(): ?string
    {
        $documentos = rtrim(SystemURLs::getDocumentRoot(), '/');
        $candidatas = [
            dirname($documentos) . '/emauz-cache/limites',
            rtrim(sys_get_temp_dir(), '/') . '/emauz-limites-' . substr(hash('sha256', $documentos), 0, 16),
        ];
        foreach ($candidatas as $pasta) {
            if ((is_dir($pasta) || @mkdir($pasta, 0700, true) || is_dir($pasta)) && is_writable($pasta)) {
                return $pasta;
            }
        }

        return null;
    }
}
