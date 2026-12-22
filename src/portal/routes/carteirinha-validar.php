<?php

use ChurchCRM\Portal\PortalTwig;
use ChurchCRM\Sara\Aplicativo\Carteirinha;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Página que o QR Code da carteirinha abre. É pública porque quem confere (porteiro, recepção de
 * outra igreja) pode não ter login; mostra só nome, classificação e situação do cadastro.
 */
$app->get('/carteirinha/validar/{codigo}', function (Request $request, Response $response, array $args): Response {
    PortalTwig::preparePage();
    $membro = (new Carteirinha())->conferir((string) $args['codigo']);

    return PortalTwig::render(
        $response->withStatus($membro === null ? 404 : 200)->withHeader('Cache-Control', 'no-store')->withHeader('X-Robots-Tag', 'noindex'),
        'carteirinha/validar.html.twig',
        [
            'pageTitle' => gettext('Conferir carteirinha'),
            'guestPage' => 'carteirinha',
            'membro' => $membro,
        ]
    );
});
