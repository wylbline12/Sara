<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Acesso\AcessoService;
use ChurchCRM\Sara\Acesso\AcessosDaIgreja;
use ChurchCRM\Sara\Acesso\Papeis;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

$app->group('/acessos', function (RouteCollectorProxy $group): void {
    $group->get('', 'verAcessos');
    $group->post('/novo', 'criarAcesso')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}', 'mudarPapeisDoAcesso')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/revogar', 'revogarAcesso')->add(new CSRFMiddleware());
});

function verAcessos(Request $request, Response $response): Response
{
    $operador = AuthenticationManager::getCurrentUser();
    $flash = FlashService::take();
    $erro = '';
    $usuarios = $pessoas = [];
    try {
        $igrejaId = AcessosDaIgreja::igrejaDoOperador($operador);
        $usuarios = AcessosDaIgreja::usuarios($operador, $igrejaId);
        $pessoas = AcessosDaIgreja::pessoasSemUsuario();
    } catch (\RuntimeException $e) {
        $erro = $e->getMessage();
    }
    $senhaNova = $_SESSION['sara_senha_nova'] ?? null;
    unset($_SESSION['sara_senha_nova']);

    return (new PhpRenderer('templates/acessos/'))->render($response, 'acessos.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => gettext('Acessos da igreja'),
        'sPageSubtitle' => gettext('Quem usa o sistema nesta igreja e o que cada pessoa pode fazer'),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'erro'          => $erro,
        'usuarios'      => $usuarios,
        'pessoas'       => $pessoas,
        'papeis'        => Papeis::rotulos(),
        'atribuiveis'   => $operador->isAdmin() ? array_keys(Papeis::permissoes()) : Papeis::atribuiveis(AcessoService::permissoesDe($operador)),
        'senhaNova'     => $senhaNova,
    ]);
}

function criarAcesso(Request $request, Response $response): Response
{
    $dados = (array) $request->getParsedBody();
    $operador = AuthenticationManager::getCurrentUser();
    try {
        $resultado = AcessosDaIgreja::criar($operador, (int) ($dados['pessoa'] ?? 0), (string) ($dados['login'] ?? ''), array_map('strval', (array) ($dados['papeis'] ?? [])));
        $_SESSION['sara_senha_nova'] = ['login' => $resultado['usuario']->getUserName(), 'senha' => $resultado['senha']];
        FlashService::set(gettext('Usuário criado. Anote a senha provisória: ela aparece só uma vez.'));
    } catch (\RuntimeException | \InvalidArgumentException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/acessos');
}

function mudarPapeisDoAcesso(Request $request, Response $response, array $args): Response
{
    $dados = (array) $request->getParsedBody();
    try {
        AcessosDaIgreja::mudarPapeis(AuthenticationManager::getCurrentUser(), (int) $args['id'], array_map('strval', (array) ($dados['papeis'] ?? [])));
        FlashService::set(gettext('Papéis atualizados.'));
    } catch (\RuntimeException | \InvalidArgumentException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/acessos');
}

function revogarAcesso(Request $request, Response $response, array $args): Response
{
    try {
        AcessosDaIgreja::revogar(AuthenticationManager::getCurrentUser(), (int) $args['id']);
        FlashService::set(gettext('Acesso retirado desta igreja.'));
    } catch (\RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/acessos');
}
