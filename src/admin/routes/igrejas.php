<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Igreja\IgrejaService;
use ChurchCRM\Sara\PrimeirosPassos\PrimeirosPassosService;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\PhpRenderer;

// Os dados da igreja desta instalação (cada venda do Emauz é uma igreja com banco próprio).
$app->get('/igreja', 'editarIgreja');
$app->post('/igreja', 'salvarIgreja')->add(new CSRFMiddleware());

function igrejaDaInstalacao(): Igreja
{
    return IgrejaContexto::semFiltro(fn () => IgrejaQuery::create()->findPk(IgrejaContexto::id())) ?? new Igreja();
}

function editarIgreja(Request $request, Response $response): Response
{
    $flash = FlashService::take() ?? [];

    return renderizarEditorIgreja($response, igrejaDaInstalacao(), [], [], $flash);
}

function salvarIgreja(Request $request, Response $response): Response
{
    $igreja = igrejaDaInstalacao();
    $dados = (array) $request->getParsedBody();
    $erros = IgrejaService::salvar($igreja, $dados);
    if ($erros !== []) {
        return renderizarEditorIgreja($response, $igreja, $dados, $erros, []);
    }
    FlashService::set(gettext('Dados da igreja salvos.'));

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/admin/igreja');
}

/**
 * @param array<string, mixed> $enviado dados do formulário reenviados quando houve erro
 * @param string[]             $erros
 * @param array<string, string> $flash
 */
function renderizarEditorIgreja(Response $response, Igreja $igreja, array $enviado, array $erros, array $flash): Response
{
    return (new PhpRenderer(__DIR__ . '/../views/'))->render($response, 'igreja-editor.php', [
        'sRootPath'           => SystemURLs::getRootPath(),
        'sPageTitle'          => gettext('Dados da igreja'),
        'sPageSubtitle'       => gettext('Nome, endereço e contato da igreja que usa este sistema'),
        'aBreadcrumbs'        => PageHeader::breadcrumbs([
            [gettext('Admin'), '/admin/'],
            [gettext('Dados da igreja')],
        ]),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'igreja'              => $igreja,
        'enviado'             => $enviado,
        'erros'               => $erros,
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
