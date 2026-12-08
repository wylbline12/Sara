<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Slim\Middleware\Request\Auth\PesquisasRoleAuthMiddleware;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

$app->group('/questionarios', function (RouteCollectorProxy $group): void {
    $group->get('', 'verQuestionarios');
    $group->get('/novo', 'editarQuestionario');
    $group->get('/{id:[0-9]+}', 'editarQuestionario');
})->add(PesquisasRoleAuthMiddleware::class);

function verQuestionarios(Request $request, Response $response): Response
{
    return (new PhpRenderer('templates/questionarios/'))->render($response, 'lista.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => gettext('Questionários'),
        'sPageSubtitle' => gettext('Censo, avaliação de evento, pesquisa de dons: monte as perguntas e divulgue o link'),
        'aBreadcrumbs'  => PageHeader::breadcrumbs([[gettext('Questionários')]]),
        'semIgreja'     => IgrejaContexto::ativaId() === IgrejaContexto::TODAS,
    ]);
}

function editarQuestionario(Request $request, Response $response, array $args): Response
{
    $id = isset($args['id']) ? (int) $args['id'] : null;

    return (new PhpRenderer('templates/questionarios/'))->render($response, 'editor.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => $id === null ? gettext('Novo questionário') : gettext('Editar questionário'),
        'aBreadcrumbs'  => PageHeader::breadcrumbs([[gettext('Questionários'), '/v2/questionarios'], [$id === null ? gettext('Novo') : gettext('Editar')]]),
        'semIgreja'     => IgrejaContexto::ativaId() === IgrejaContexto::TODAS,
        'questionarioId' => $id,
    ]);
}
