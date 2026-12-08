<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Aplicativo\AplicativoDoMembro;
use ChurchCRM\Utils\InputUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

// Public: what a phone needs to install the portal as an app. Nothing here
// carries personal data, so the browser can fetch it without a session.
$app->group('/app', function (RouteCollectorProxy $app): void {
    $igrejaDoPedido = static function (Request $request, AplicativoDoMembro $aplicativo): int {
        $igreja = InputUtils::filterInt($request->getQueryParams()['igreja'] ?? 0);

        return $igreja > 0 && $aplicativo->existe($igreja)
            ? $igreja
            : $aplicativo->igrejaDoEndereco((string) ($_SERVER['HTTP_HOST'] ?? ''));
    };

    $app->get('/manifest.webmanifest', function (Request $request, Response $response) use ($igrejaDoPedido): Response {
        $aplicativo = new AplicativoDoMembro();
        $response->getBody()->write((string) json_encode($aplicativo->manifesto($igrejaDoPedido($request, $aplicativo)), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $response
            ->withHeader('Content-Type', 'application/manifest+json; charset=utf-8')
            ->withHeader('Cache-Control', 'public, max-age=3600');
    });

    $app->get('/icone-{tamanho:192|512}{mascara:(?:-mascara)?}.png', function (Request $request, Response $response, array $args) use ($igrejaDoPedido): Response {
        $aplicativo = new AplicativoDoMembro();
        $response->getBody()->write($aplicativo->icone($igrejaDoPedido($request, $aplicativo), (int) $args['tamanho'], $args['mascara'] !== ''));

        return $response
            ->withHeader('Content-Type', 'image/png')
            ->withHeader('Cache-Control', 'public, max-age=86400');
    });

    $app->get('/sw.js', function (Request $request, Response $response): Response {
        $arquivo = SystemURLs::getDocumentRoot() . '/skin/v2/portal-sw.min.js';
        $response->getBody()->write(is_file($arquivo) ? (string) file_get_contents($arquivo) : '');

        // The worker lives under /portal/app/ but serves the whole portal.
        return $response
            ->withHeader('Content-Type', 'text/javascript; charset=utf-8')
            ->withHeader('Service-Worker-Allowed', SystemURLs::getRootPath() . '/portal/')
            ->withHeader('Cache-Control', 'no-cache');
    });

    $app->get('/offline', function (Request $request, Response $response) use ($igrejaDoPedido): Response {
        $aplicativo = new AplicativoDoMembro();
        $igreja = $igrejaDoPedido($request, $aplicativo);

        return (new PhpRenderer(SystemURLs::getDocumentRoot() . '/v2/templates/aplicativo/'))->render($response, 'offline.php', [
            'cor' => $aplicativo->cor($igreja),
            'nome' => $aplicativo->nome($igreja),
        ]);
    });
});
