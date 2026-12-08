<?php

use ChurchCRM\Portal\PortalTwig;
use ChurchCRM\Sara\Privacidade\PoliticaPrivacidade;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

$app->get('/privacidade', function (Request $request, Response $response): Response {
    PortalTwig::preparePage();

    return PortalTwig::render($response, 'privacidade/index.html.twig', [
        'pageTitle' => gettext('Política de Privacidade'),
        'guestPage' => 'privacidade',
        'secoes' => PoliticaPrivacidade::secoes(),
    ]);
});
