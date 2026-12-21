<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Acesso\AcessoService;
use ChurchCRM\Sara\Acesso\AcessosDaIgreja;
use ChurchCRM\Sara\Acesso\Papeis;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Service\UserService;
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
        $usuarios = AcessosDaIgreja::usuarios($operador);
        $pessoas = AcessosDaIgreja::pessoasSemUsuario();
    } catch (\RuntimeException $e) {
        $erro = $e->getMessage();
    }
    $senhaNova = $_SESSION['sara_senha_nova'] ?? null;
    unset($_SESSION['sara_senha_nova']);

    return (new PhpRenderer('templates/acessos/'))->render($response, 'acessos.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => gettext('Acessos da igreja'),
        'sPageSubtitle' => gettext('Quem usa o sistema e o que cada pessoa pode fazer'),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'erro'          => $erro,
        'usuarios'      => $usuarios,
        'pessoas'       => $pessoas,
        'papeis'        => Papeis::rotulos(),
        'atribuiveis'   => $operador->isAdmin() ? array_keys(Papeis::permissoes()) : Papeis::atribuiveis(AcessoService::permissoesDe($operador)),
        'senhaNova'     => $senhaNova,
        'senhaMinima'   => SystemConfig::getIntValue('iMinPasswordLength'),
    ]);
}

function criarAcesso(Request $request, Response $response): Response
{
    $dados = (array) $request->getParsedBody();
    $operador = AuthenticationManager::getCurrentUser();
    try {
        $resultado = AcessosDaIgreja::criar(
            $operador,
            (int) ($dados['pessoa'] ?? 0),
            (string) ($dados['login'] ?? ''),
            array_map('strval', (array) ($dados['papeis'] ?? [])),
            (string) ($dados['senha'] ?? ''),
        );
        $_SESSION['sara_senha_nova'] = [
            'login' => $resultado['usuario']->getUserName(),
            'senha' => $resultado['senha'],
            'email' => match ($resultado['email']) {
                UserService::EMAIL_SENT       => sprintf(gettext('A senha também foi enviada para %s.'), (string) $resultado['usuario']->getEmail()),
                UserService::EMAIL_NO_ADDRESS => gettext('O email não foi enviado: a pessoa não tem email no cadastro.'),
                UserService::EMAIL_DISABLED   => gettext('O email não foi enviado: o envio de emails do sistema não está configurado.'),
                default                       => gettext('O email não foi enviado: o servidor de email recusou a mensagem.'),
            },
        ];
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
        FlashService::set(gettext('Acesso ao sistema removido.'));
    } catch (\RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/acessos');
}
