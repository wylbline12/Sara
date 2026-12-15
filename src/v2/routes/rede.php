<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Rede\EquipeDaRede;
use ChurchCRM\Sara\Rede\RedeDeDiscipulado;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

$app->group('/rede', function (RouteCollectorProxy $group): void {
    $group->get('', 'verRedeDeDiscipulado');
    $group->post('/adicionar', 'adicionarNaRede')->add(new CSRFMiddleware());
    $group->post('/remover', 'removerDaRede')->add(new CSRFMiddleware());
    $group->post('/equipe', 'nomearEquipeDaRede')->add(new CSRFMiddleware());
});

function igrejaDaRede(): int
{
    $ativa = IgrejaContexto::ativaId();
    if ($ativa === null || $ativa === IgrejaContexto::TODAS) {
        throw new \RuntimeException(gettext('Escolha uma igreja no seletor do topo.'));
    }

    return $ativa;
}

function voltarParaRede(Response $response): Response
{
    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/rede');
}

function verRedeDeDiscipulado(Request $request, Response $response): Response
{
    $usuario = AuthenticationManager::getCurrentUser();
    $flash = FlashService::take();
    $erro = '';
    $equipes = [];
    $arvores = $opcoesDiscipulador = $pessoas = [];
    $veTudo = RedeDeDiscipulado::veTudo($usuario);
    try {
        $igreja = igrejaDaRede();
        $filhos = RedeDeDiscipulado::filhosDaIgreja($igreja);
        $eu = (int) $usuario->getPersonId();
        $raizes = $veTudo ? RedeDeDiscipulado::raizes($igreja) : [$eu];
        $ids = array_keys($filhos);
        foreach ($filhos as $lista) {
            $ids = array_merge($ids, $lista);
        }
        $ids[] = $eu;
        $nomes = RedeDeDiscipulado::nomes($ids);
        foreach ($raizes as $raiz) {
            $arvores[] = RedeDeDiscipulado::arvore($filhos, $nomes, $raiz);
        }
        foreach (PersonQuery::create()->filterByIgrejaId($igreja)->orderByLastName()->limit(500)->find() as $pessoa) {
            $pessoas[(int) $pessoa->getId()] = $pessoa->getFullName();
        }
        $equipes = EquipeDaRede::visiveis($igreja, $usuario);
        $opcoesDiscipulador = $veTudo ? $pessoas : array_intersect_key($pessoas, array_flip(array_merge([$eu], RedeDeDiscipulado::descendentes($filhos, $eu))));
    } catch (\RuntimeException $e) {
        $erro = $e->getMessage();
    }

    return (new PhpRenderer('templates/rede/'))->render($response, 'rede.php', [
        'sRootPath'           => SystemURLs::getRootPath(),
        'sPageTitle'          => gettext('Rede de discipulado'),
        'sPageSubtitle'       => gettext('Quem discipula quem: pastor, 12, 144…'),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'erro'                => $erro,
        'arvores'             => $arvores,
        'equipes'             => $equipes,
        'pessoas'             => $pessoas,
        'opcoesDiscipulador'  => $opcoesDiscipulador,
        'veTudo'              => $veTudo,
    ]);
}

function adicionarNaRede(Request $request, Response $response): Response
{
    try {
        $d = (array) $request->getParsedBody();
        RedeDeDiscipulado::adicionar(igrejaDaRede(), AuthenticationManager::getCurrentUser(), (int) ($d['discipulo'] ?? 0), (int) ($d['discipulador'] ?? 0), new \DateTimeImmutable());
        FlashService::set(gettext('Ligação salva na rede.'));
    } catch (\InvalidArgumentException | \RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaRede($response);
}

function removerDaRede(Request $request, Response $response): Response
{
    try {
        $d = (array) $request->getParsedBody();
        RedeDeDiscipulado::remover(igrejaDaRede(), AuthenticationManager::getCurrentUser(), (int) ($d['discipulo'] ?? 0), (int) ($d['discipulador'] ?? 0));
        FlashService::set(gettext('Ligação removida da rede.'));
    } catch (\InvalidArgumentException | \RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaRede($response);
}

function nomearEquipeDaRede(Request $request, Response $response): Response
{
    try {
        $d = (array) $request->getParsedBody();
        EquipeDaRede::salvarNome(igrejaDaRede(), AuthenticationManager::getCurrentUser(), (int) ($d['lider'] ?? 0), (string) ($d['nome'] ?? ''));
        FlashService::set(gettext('Nome da equipe salvo.'));
    } catch (\InvalidArgumentException | \RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaRede($response);
}
