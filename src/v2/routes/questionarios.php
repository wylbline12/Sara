<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Pesquisa\QuestionarioService;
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
    $group->get('/{id:[0-9]+}/resultados', 'verResultadosDoQuestionario');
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
    $ativa = IgrejaContexto::ativaId();

    return (new PhpRenderer('templates/questionarios/'))->render($response, 'editor.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => $id === null ? gettext('Novo questionário') : gettext('Editar questionário'),
        'aBreadcrumbs'  => PageHeader::breadcrumbs([[gettext('Questionários'), '/v2/questionarios'], [$id === null ? gettext('Novo') : gettext('Editar')]]),
        'semIgreja'     => $ativa === IgrejaContexto::TODAS,
        'questionarioId' => $id,
        'ministerios'   => $ativa === null || $ativa === IgrejaContexto::TODAS ? [] : (new QuestionarioService())->ministeriosDaIgreja($ativa),
    ]);
}

function verResultadosDoQuestionario(Request $request, Response $response, array $args): Response
{
    $ativa = IgrejaContexto::ativaId();
    $questionario = $ativa === null || $ativa === IgrejaContexto::TODAS ? null : (new QuestionarioService())->questionario($ativa, (int) $args['id']);

    return (new PhpRenderer('templates/questionarios/'))->render($response, 'resultados.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => $questionario === null ? gettext('Resultados') : (string) $questionario->getTitulo(),
        'sPageSubtitle' => gettext('Resultados do questionário'),
        'aBreadcrumbs'  => PageHeader::breadcrumbs([[gettext('Questionários'), '/v2/questionarios'], [gettext('Resultados')]]),
        'semIgreja'     => $ativa === IgrejaContexto::TODAS,
        'questionarioId' => $questionario === null ? null : (int) $questionario->getId(),
    ]);
}
