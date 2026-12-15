<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Venda\Licenca;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

$app->group('/licenca', function (RouteCollectorProxy $group): void {
    $group->get('', 'verLicenca');
    $group->post('', 'salvarLicenca')->add(new CSRFMiddleware());
});

function verLicenca(Request $request, Response $response): Response
{
    $flash = FlashService::take();

    return (new PhpRenderer('templates/licenca/'))->render($response, 'licenca.php', [
        'sRootPath'           => SystemURLs::getRootPath(),
        'sPageTitle'          => gettext('Licença e plano'),
        'sPageSubtitle'       => gettext('O plano da igreja e os módulos que ele inclui'),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'estado'              => Licenca::estado(),
        'ehAdmin'             => AuthenticationManager::getCurrentUser()->isAdmin(),
        'planos'              => Licenca::MODULOS_DO_PLANO,
    ]);
}

function salvarLicenca(Request $request, Response $response): Response
{
    if (!AuthenticationManager::getCurrentUser()->isAdmin()) {
        FlashService::set(gettext('Só o administrador principal troca a licença.'), 'danger');
    } else {
        $token = trim((string) (((array) $request->getParsedBody())['licenca'] ?? ''));
        if ($token !== '' && Licenca::verificar($token, Licenca::CHAVE_PUBLICA) === null) {
            FlashService::set(gettext('Esta licença não é válida. Confira se copiou o texto inteiro.'), 'danger');
        } else {
            SystemConfig::setValue('sLicenca', $token);
            FlashService::set($token === '' ? gettext('Licença removida.') : gettext('Licença salva.'));
        }
    }

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/licenca');
}
