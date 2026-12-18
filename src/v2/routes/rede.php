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
    $group->get('/equipe/{id:[0-9]+}', 'verEquipeDaRede');
});

function igrejaDaRede(): int
{
    return IgrejaContexto::id();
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
    $arvores = $opcoesDiscipulador = $pessoas = $diretos = [];
    $semEquipe = null;
    $discipuladorPedido = 0;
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
        $pessoas = RedeDeDiscipulado::candidatos($igreja, $usuario);
        $equipes = EquipeDaRede::visiveis($igreja, $usuario);
        $opcoesDiscipulador = $veTudo ? $pessoas : array_intersect_key($nomes + $pessoas, array_flip(array_merge([$eu], RedeDeDiscipulado::descendentes($filhos, $eu))));
        $semEquipe = $veTudo ? count(array_filter(array_keys($pessoas), static fn (int $id): bool => RedeDeDiscipulado::podeReceber($filhos, false, 0, $id))) : null;
        $diretos = array_map('count', $filhos);
        $discipuladorPedido = (int) ($request->getQueryParams()['discipulador'] ?? 0);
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
        'master'              => $usuario->isAdmin(),
        'diretos'             => $diretos,
        'semEquipe'           => $semEquipe,
        'discipuladorPedido'  => $discipuladorPedido,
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

function verEquipeDaRede(Request $request, Response $response, array $args): Response
{
    $usuario = AuthenticationManager::getCurrentUser();
    $erro = '';
    $equipe = null;
    $indicadores = null;
    $membros = $grupos = $eventos = [];
    try {
        $igreja = igrejaDaRede();
        $lider = (int) $args['id'];
        foreach (EquipeDaRede::visiveis($igreja, $usuario) as $candidata) {
            if ($candidata['lider'] === $lider) {
                $equipe = $candidata;
            }
        }
        if ($equipe === null) {
            throw new \RuntimeException(gettext('Equipe não encontrada na sua rede.'));
        }
        $hoje = new \DateTimeImmutable();
        $indicadores = EquipeDaRede::indicadores($igreja, $lider, $hoje->format('Y-m-01'), $hoje->format('Y-m-d'));
        $ids = array_merge([$lider], RedeDeDiscipulado::ramo($igreja, $lider));
        foreach (PersonQuery::create()->filterByIgrejaId($igreja)->filterById($ids)->orderByLastName()->orderByFirstName()->find() as $pessoa) {
            $membros[] = [
                'id'       => (int) $pessoa->getId(),
                'nome'     => $pessoa->getFullName(),
                'telefone' => (string) ($pessoa->getCellPhone() ?: $pessoa->getHomePhone()),
                'lider'    => (int) $pessoa->getId() === $lider,
            ];
        }
        $grupos = EquipeDaRede::grupos($ids);
        $eventos = EquipeDaRede::proximosEventos($ids, array_column($grupos, 'id'), $hoje);
    } catch (\RuntimeException $e) {
        $erro = $e->getMessage();
    }

    return (new PhpRenderer('templates/rede/'))->render($response, 'equipe.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => $equipe !== null ? $equipe['nome'] : gettext('Equipe'),
        'sPageSubtitle' => gettext('Líder e todos os que estão abaixo dele na rede'),
        'erro'          => $erro,
        'indicadores'   => $indicadores,
        'membros'       => $membros,
        'grupos'        => $grupos,
        'eventos'       => $eventos,
    ]);
}
