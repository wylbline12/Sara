<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Painel\PainelService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\PhpRenderer;

$app->get('/painel', 'verPainel');

function verPainel(Request $request, Response $response): Response
{
    $usuario = AuthenticationManager::getCurrentUser();
    $pedido = $request->getQueryParams()['papel'] ?? null;
    $papel = PainelService::papelPara($usuario, is_string($pedido) ? $pedido : null);

    return (new PhpRenderer('templates/painel/'))->render($response, 'painel.php', [
        'sRootPath'  => SystemURLs::getRootPath(),
        'sPageTitle' => gettext('Início'),
        'papeis'     => PainelService::papeisDe($usuario),
        'papel'      => $papel,
        'painel'     => (new PainelService())->montar($usuario, $papel),
    ]);
}
