<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\PhpRenderer;

$app->get('/pessoas/filtros', function (Request $request, Response $response): Response {
    return (new PhpRenderer('templates/pessoas/'))->render($response, 'filtros.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => gettext('Filtros de pessoas'),
        'sPageSubtitle' => gettext('Encontre quem você precisa por idade, ministério, grupo e frequência, e salve o filtro para usar de novo'),
        'aBreadcrumbs'  => PageHeader::breadcrumbs([[gettext('People'), '/people/dashboard'], [gettext('Filtros de pessoas')]]),
        'semIgreja'     => IgrejaContexto::ativaId() === IgrejaContexto::TODAS,
    ]);
});
