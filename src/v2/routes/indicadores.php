<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Indicadores\Indicadores;
use ChurchCRM\Sara\Indicadores\IndicadoresService;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpForbiddenException;
use Slim\Views\PhpRenderer;

// Indicadores consolidados da rede: para quem administra a rede e enxerga todas as igrejas.
$app->get('/indicadores', function (Request $request, Response $response): Response {
    if (!IndicadoresService::podeVer(AuthenticationManager::getCurrentUser())) {
        throw new HttpForbiddenException($request, gettext('Os indicadores da rede são do administrador da rede.'));
    }
    $meses = Indicadores::periodo($request->getQueryParams()['meses'] ?? null);

    return (new PhpRenderer('templates/indicadores/'))->render($response, 'rede.php', [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => gettext('Indicadores da rede'),
        'sPageSubtitle' => gettext('Crescimento, frequência, retenção e voluntariado de cada igreja'),
        'aBreadcrumbs' => PageHeader::breadcrumbs([[gettext('Indicadores da rede')]]),
        'periodos' => Indicadores::PERIODOS,
    ] + (new IndicadoresService())->montar($meses, new \DateTimeImmutable('today')));
});
