<?php

use ChurchCRM\Portal\Auth\PortalContext;
use ChurchCRM\Portal\PortalNav;
use ChurchCRM\Portal\PortalTwig;
use ChurchCRM\Sara\Aplicativo\Carteirinha;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;

/**
 * A carteirinha digital no portal do membro (SARA): o cartão com foto e o QR Code que a igreja
 * lê para conferir o cadastro.
 */
$group->get('/carteirinha', function (Request $request, Response $response): Response {
    $pessoa = PortalContext::person() ?? throw new HttpNotFoundException($request);

    return PortalTwig::render($response->withHeader('Cache-Control', 'no-store'), 'carteirinha/index.html.twig', [
        'pageTitle' => gettext('Carteirinha'),
        'carteirinha' => (new Carteirinha())->daPessoa($pessoa),
    ], PortalNav::CARTEIRINHA);
});
