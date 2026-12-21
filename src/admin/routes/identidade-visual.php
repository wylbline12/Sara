<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\Sara\Identidade\IdentidadeVisual;
use ChurchCRM\Service\ChurchLogoService;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Service\SystemService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\UploadedFileInterface;
use Slim\Views\PhpRenderer;

// Nome de exibição, logo e cores da igreja, aplicados ao painel e ao site público.
$app->get('/identidade-visual', function (Request $request, Response $response): Response {
    return renderizarIdentidadeVisual($response, igrejaDaInstalacao(), [], [], FlashService::take() ?? []);
});

$app->post('/identidade-visual', function (Request $request, Response $response): Response {
    $igreja = igrejaDaInstalacao();
    $dados = (array) $request->getParsedBody();
    if ($igreja->isNew()) {
        return renderizarIdentidadeVisual($response, $igreja, $dados, [gettext('Cadastre os dados da igreja antes da identidade visual.')], []);
    }
    $erros = IdentidadeVisual::salvar($igreja, $dados);
    if ($erros === []) {
        $arquivos = $request->getUploadedFiles();
        $logos = [
            ['logo', 'removerLogo', IdentidadeVisual::salvarLogo(...), IdentidadeVisual::removerLogo(...)],
            ['logoEscura', 'removerLogoEscura', IdentidadeVisual::salvarLogoEscura(...), IdentidadeVisual::removerLogoEscura(...)],
        ];
        foreach ($logos as [$campo, $remover, $salvarLogo, $removerLogo]) {
            $arquivo = $arquivos[$campo] ?? null;
            if ($arquivo instanceof UploadedFileInterface && $arquivo->getError() !== UPLOAD_ERR_NO_FILE) {
                $erros[] = $salvarLogo($arquivo);
            } elseif (($dados[$remover] ?? '') === '1') {
                $erros[] = $removerLogo();
            }
        }
        $erros = array_values(array_filter($erros, fn (?string $erro): bool => $erro !== null));
    }
    if ($erros !== []) {
        return renderizarIdentidadeVisual($response, $igreja, $dados, $erros, []);
    }
    FlashService::set(gettext('Identidade visual salva.'));

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/admin/identidade-visual');
})->add(new CSRFMiddleware());

/**
 * @param array<string, mixed>  $enviado dados do formulário reenviados quando houve erro
 * @param string[]              $erros
 * @param array<string, string> $flash
 */
function renderizarIdentidadeVisual(Response $response, Igreja $igreja, array $enviado, array $erros, array $flash): Response
{
    $cores = IdentidadeVisual::coresDa($igreja);
    $valores = [
        'nomeExibicao' => (string) $igreja->getNomeExibicao(),
        'primaria'     => (string) $cores['primaria'],
        'secundaria'   => (string) $cores['secundaria'],
        'destaque'     => (string) $cores['destaque'],
    ];
    if ($enviado !== []) {
        foreach (array_keys($valores) as $campo) {
            $valores[$campo] = trim((string) ($enviado[$campo] ?? ''));
        }
    }

    return (new PhpRenderer(__DIR__ . '/../views/'))->render($response, 'identidade-visual.php', [
        'sRootPath'           => SystemURLs::getRootPath(),
        'sPageTitle'          => gettext('Identidade visual'),
        'sPageSubtitle'       => gettext('Nome, logo e cores que aparecem no painel e no site da igreja'),
        'aBreadcrumbs'        => PageHeader::breadcrumbs([
            [gettext('Admin'), '/admin/'],
            [gettext('Identidade visual')],
        ]),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'valores'             => $valores,
        'nomeDaIgreja'        => (string) $igreja->getNome(),
        'logo'                => IdentidadeVisual::logo(),
        'temLogo'             => ChurchLogoService::hasCustomLogo(),
        'logoEscura'          => IdentidadeVisual::logoEscura(),
        'limiteDeEnvio'       => SystemService::getMaxUploadFileSize(true),
        'erros'               => $erros,
    ]);
}
