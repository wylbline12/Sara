<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\Sara\Igreja\IgrejaService;
use ChurchCRM\Sara\PrimeirosPassos\PrimeirosPassosService;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

$app->group('/igrejas', function (RouteCollectorProxy $group): void {
    $group->get('', 'listarIgrejas');
    $group->get('/nova', 'editarIgreja');
    $group->post('/nova', 'salvarIgreja')->add(new CSRFMiddleware());
    $group->get('/{id:[0-9]+}', 'editarIgreja');
    $group->post('/{id:[0-9]+}', 'salvarIgreja')->add(new CSRFMiddleware());
});

function listarIgrejas(Request $request, Response $response): Response
{
    $flash = FlashService::take();

    return (new PhpRenderer(__DIR__ . '/../views/'))->render($response, 'igrejas.php', [
        'sRootPath'           => SystemURLs::getRootPath(),
        'sPageTitle'          => gettext('Igrejas da rede'),
        'sPageSubtitle'       => gettext('Sede, congregações e filiais que usam este sistema'),
        'aBreadcrumbs'        => PageHeader::breadcrumbs([
            [gettext('Admin'), '/admin/'],
            [gettext('Igrejas')],
        ]),
        'sPageHeaderButtons'  => PageHeader::buttons([
            ['label' => gettext('Nova igreja'), 'url' => '/admin/igrejas/nova', 'icon' => 'fa-plus'],
        ]),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'linhas'              => IgrejaService::resumo(),
    ]);
}

function editarIgreja(Request $request, Response $response, array $args): Response
{
    $igreja = igrejaDaRota($request, $args);

    return renderizarEditorIgreja($response, $igreja, [], []);
}

function salvarIgreja(Request $request, Response $response, array $args): Response
{
    $igreja = igrejaDaRota($request, $args);
    $dados = (array) $request->getParsedBody();
    $erros = IgrejaService::salvar($igreja, $dados);
    if ($erros !== []) {
        return renderizarEditorIgreja($response, $igreja, $dados, $erros);
    }
    IgrejaService::definirUsuarios((int) $igreja->getId(), (array) ($dados['usuarios'] ?? []));
    FlashService::set(sprintf(gettext('Igreja "%s" salva.'), $igreja->getNome()));

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/admin/igrejas');
}

function igrejaDaRota(Request $request, array $args): Igreja
{
    if (!isset($args['id'])) {
        return new Igreja();
    }
    $igreja = IgrejaQuery::create()->findPk((int) $args['id']);
    if ($igreja === null) {
        throw new HttpNotFoundException($request, gettext('Igreja não encontrada'));
    }

    return $igreja;
}

/**
 * @param array<string, mixed> $enviado dados do formulário reenviados quando houve erro
 * @param string[]             $erros
 */
function renderizarEditorIgreja(Response $response, Igreja $igreja, array $enviado, array $erros): Response
{
    $titulo = $igreja->isNew() ? gettext('Nova igreja') : $igreja->getNome();
    $usuarios = IgrejaService::usuariosComAcesso($igreja->isNew() ? null : (int) $igreja->getId());
    if ($enviado !== []) {
        $marcados = array_map('intval', (array) ($enviado['usuarios'] ?? []));
        foreach ($usuarios as &$usuario) {
            $usuario['acessa'] = in_array($usuario['id'], $marcados, true);
        }
        unset($usuario);
    }

    return (new PhpRenderer(__DIR__ . '/../views/'))->render($response, 'igreja-editor.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => $titulo,
        'sPageSubtitle' => gettext('Dados da igreja e quem da equipe pode acessá-la'),
        'aBreadcrumbs'  => PageHeader::breadcrumbs([
            [gettext('Admin'), '/admin/'],
            [gettext('Igrejas'), '/admin/igrejas'],
            [$titulo],
        ]),
        'igreja'   => $igreja,
        'enviado'  => $enviado,
        'erros'    => $erros,
        'usuarios' => $usuarios,
    ]);
}

$app->get('/primeiros-passos', function (Request $request, Response $response): Response {
    $passos = PrimeirosPassosService::passosDaIgrejaAtiva();

    return (new PhpRenderer(__DIR__ . '/../views/'))->render($response, 'primeiros-passos.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => gettext('Primeiros passos'),
        'sPageSubtitle' => gettext('O que falta para a sua igreja começar a usar o sistema'),
        'aBreadcrumbs'  => PageHeader::breadcrumbs([
            [gettext('Admin'), '/admin/'],
            [gettext('Primeiros passos')],
        ]),
        'passos'     => $passos,
        'progresso'  => PrimeirosPassosService::progresso($passos),
    ]);
});
