<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Slim\Middleware\Request\Auth\EditarSiteRoleAuthMiddleware;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

$app->group('/site', function (RouteCollectorProxy $group): void {
    $group->get('', 'verSiteDaIgreja');
    $group->get('/paginas/nova', 'editarPaginaDoSite');
    $group->get('/paginas/{id:[0-9]+}', 'editarPaginaDoSite');
    $group->get('/midia', 'verMidiaDoSite');
    $group->get('/aparencia', 'verAparenciaDoSite');
    $group->get('/blog', 'verBlogDoSite');
    $group->get('/pregacoes', 'verPregacoesDoSite');
    $group->get('/pregacoes/nova', 'editarPregacaoDoSite');
    $group->get('/pregacoes/{id:[0-9]+}', 'editarPregacaoDoSite');
    $group->get('/mensagens', 'verMensagensDoSite');
    $group->get('/posts/novo', 'editarPostDoSite');
    $group->get('/posts/{id:[0-9]+}', 'editarPostDoSite');
})->add(EditarSiteRoleAuthMiddleware::class);

function verSiteDaIgreja(Request $request, Response $response): Response
{
    return (new PhpRenderer('templates/site/'))->render($response, 'site.php', [
        'sRootPath'  => SystemURLs::getRootPath(),
        'sPageTitle' => gettext('Site da igreja'),
        'sPageSubtitle' => gettext('Páginas, endereço e publicação do site público'),
        'aBreadcrumbs' => PageHeader::breadcrumbs([[gettext('Site da igreja')]]),
        'semIgreja'  => IgrejaContexto::ativaId() === IgrejaContexto::TODAS,
    ]);
}

function editarPaginaDoSite(Request $request, Response $response, array $args): Response
{
    $id = isset($args['id']) ? (int) $args['id'] : null;

    return (new PhpRenderer('templates/site/'))->render($response, 'pagina.php', [
        'sRootPath'  => SystemURLs::getRootPath(),
        'sPageTitle' => $id === null ? gettext('Nova página') : gettext('Editar página'),
        'aBreadcrumbs' => PageHeader::breadcrumbs([[gettext('Site da igreja'), '/v2/site'], [$id === null ? gettext('Nova página') : gettext('Editar página')]]),
        'paginaId'   => $id,
        'semIgreja'  => IgrejaContexto::ativaId() === IgrejaContexto::TODAS,
    ]);
}

function verMidiaDoSite(Request $request, Response $response): Response
{
    return (new PhpRenderer('templates/site/'))->render($response, 'midia.php', [
        'sRootPath'  => SystemURLs::getRootPath(),
        'sPageTitle' => gettext('Biblioteca de mídia'),
        'sPageSubtitle' => gettext('Fotos para usar nas páginas do site'),
        'aBreadcrumbs' => PageHeader::breadcrumbs([[gettext('Site da igreja'), '/v2/site'], [gettext('Biblioteca de mídia')]]),
        'semIgreja'  => IgrejaContexto::ativaId() === IgrejaContexto::TODAS,
    ]);
}

function verAparenciaDoSite(Request $request, Response $response): Response
{
    return (new PhpRenderer('templates/site/'))->render($response, 'aparencia.php', [
        'sRootPath'  => SystemURLs::getRootPath(),
        'sPageTitle' => gettext('Aparência do site'),
        'sPageSubtitle' => gettext('Estilo, cor e logo do site público'),
        'aBreadcrumbs' => PageHeader::breadcrumbs([[gettext('Site da igreja'), '/v2/site'], [gettext('Aparência')]]),
        'semIgreja'  => IgrejaContexto::ativaId() === IgrejaContexto::TODAS,
    ]);
}

function verBlogDoSite(Request $request, Response $response): Response
{
    return (new PhpRenderer('templates/site/'))->render($response, 'blog.php', [
        'sRootPath'  => SystemURLs::getRootPath(),
        'sPageTitle' => gettext('Blog'),
        'sPageSubtitle' => gettext('Notícias e reflexões publicadas em /blog'),
        'aBreadcrumbs' => PageHeader::breadcrumbs([[gettext('Site da igreja'), '/v2/site'], [gettext('Blog')]]),
        'semIgreja'  => IgrejaContexto::ativaId() === IgrejaContexto::TODAS,
    ]);
}

function editarPostDoSite(Request $request, Response $response, array $args): Response
{
    $id = isset($args['id']) ? (int) $args['id'] : null;
    $titulo = $id === null ? gettext('Novo post') : gettext('Editar post');

    return (new PhpRenderer('templates/site/'))->render($response, 'pagina.php', [
        'sRootPath'  => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs([[gettext('Site da igreja'), '/v2/site'], [gettext('Blog'), '/v2/site/blog'], [$titulo]]),
        'paginaId'   => $id,
        'tipo'       => 'post',
        'semIgreja'  => IgrejaContexto::ativaId() === IgrejaContexto::TODAS,
    ]);
}

function verPregacoesDoSite(Request $request, Response $response): Response
{
    return (new PhpRenderer('templates/site/'))->render($response, 'pregacoes.php', [
        'sRootPath'  => SystemURLs::getRootPath(),
        'sPageTitle' => gettext('Pregações'),
        'sPageSubtitle' => gettext('Vídeos e áudios publicados em /pregacoes'),
        'aBreadcrumbs' => PageHeader::breadcrumbs([[gettext('Site da igreja'), '/v2/site'], [gettext('Pregações')]]),
        'semIgreja'  => IgrejaContexto::ativaId() === IgrejaContexto::TODAS,
    ]);
}

function editarPregacaoDoSite(Request $request, Response $response, array $args): Response
{
    $id = isset($args['id']) ? (int) $args['id'] : null;
    $titulo = $id === null ? gettext('Nova pregação') : gettext('Editar pregação');

    return (new PhpRenderer('templates/site/'))->render($response, 'pregacao.php', [
        'sRootPath'  => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs([[gettext('Site da igreja'), '/v2/site'], [gettext('Pregações'), '/v2/site/pregacoes'], [$titulo]]),
        'sermaoId'   => $id,
        'semIgreja'  => IgrejaContexto::ativaId() === IgrejaContexto::TODAS,
    ]);
}

function verMensagensDoSite(Request $request, Response $response): Response
{
    return (new PhpRenderer('templates/site/'))->render($response, 'mensagens.php', [
        'sRootPath'  => SystemURLs::getRootPath(),
        'sPageTitle' => gettext('Mensagens do site'),
        'sPageSubtitle' => gettext('O que chegou pelos formulários: visitantes, pedidos de oração, contato e quem quer servir'),
        'aBreadcrumbs' => PageHeader::breadcrumbs([[gettext('Site da igreja'), '/v2/site'], [gettext('Mensagens')]]),
        'semIgreja'  => IgrejaContexto::ativaId() === IgrejaContexto::TODAS,
    ]);
}
