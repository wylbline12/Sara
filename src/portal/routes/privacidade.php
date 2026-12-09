<?php

use ChurchCRM\Portal\PortalTwig;
use ChurchCRM\Sara\Privacidade\BaseLegal;
use ChurchCRM\Sara\Privacidade\Inventario;
use ChurchCRM\Sara\Privacidade\PoliticaPrivacidade;
use ChurchCRM\Utils\LoggerUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

$app->get('/privacidade', function (Request $request, Response $response): Response {
    PortalTwig::preparePage();
    $usos = [];
    try {
        foreach ((new Inventario())->linhas() as $linha) {
            $usos[] = $linha + ['baseNome' => BaseLegal::nome($linha['base'])];
        }
    } catch (\Throwable $erro) {
        LoggerUtils::getAppLogger()->warning('Inventário fora da política: ' . $erro->getMessage());
    }

    return PortalTwig::render($response, 'privacidade/index.html.twig', [
        'pageTitle' => gettext('Política de Privacidade'),
        'guestPage' => 'privacidade',
        'secoes' => PoliticaPrivacidade::secoes(),
        'usos' => $usos,
    ]);
});
