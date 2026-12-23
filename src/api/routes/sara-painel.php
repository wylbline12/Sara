<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\Sara\Painel\LayoutDoPainel;
use ChurchCRM\Sara\Painel\PainelService;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

/**
 * Ordem e cartões ocultos do painel de início (SARA), de cada usuário e de cada papel.
 */
$app->group('/painel/{papel:[a-z]+}/layout', function (RouteCollectorProxy $group): void {
    $group->put('', 'painelSalvarLayout');
    $group->delete('', 'painelRestaurarLayout');
});

function painelPapelDoPedido(Request $request, array $args): string
{
    $papel = (string) $args['papel'];
    if (!isset(PainelService::papeisDe(AuthenticationManager::getCurrentUser())[$papel])) {
        throw new HttpNotFoundException($request);
    }

    return $papel;
}

function painelSalvarLayout(Request $request, Response $response, array $args): Response
{
    $papel = painelPapelDoPedido($request, $args);
    $usuario = AuthenticationManager::getCurrentUser();
    $padrao = PainelService::padrao($usuario, $papel);
    $dados = (array) $request->getParsedBody();
    $ordem = LayoutDoPainel::normalizar($dados['ordem'] ?? [], $padrao);
    $ocultos = LayoutDoPainel::normalizar($dados['ocultos'] ?? [], $padrao);
    LayoutDoPainel::salvar($usuario, $papel, $ordem, $ocultos);

    return SlimUtils::renderJSON($response, LayoutDoPainel::aplicar($padrao, $ordem, $ocultos));
}

function painelRestaurarLayout(Request $request, Response $response, array $args): Response
{
    $papel = painelPapelDoPedido($request, $args);
    $usuario = AuthenticationManager::getCurrentUser();
    LayoutDoPainel::restaurar($usuario, $papel);

    return SlimUtils::renderJSON($response, LayoutDoPainel::aplicar(PainelService::padrao($usuario, $papel), [], []));
}
