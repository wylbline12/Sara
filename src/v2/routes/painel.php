<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Onboarding\Onboarding;
use ChurchCRM\Sara\Painel\LayoutDoPainel;
use ChurchCRM\Sara\Painel\PainelService;
use ChurchCRM\Sara\PrimeirosPassos\PrimeirosPassosService;
use ChurchCRM\Service\FlashService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\PhpRenderer;

$app->get('/painel', 'verPainel');

function verPainel(Request $request, Response $response): Response
{
    $usuario = AuthenticationManager::getCurrentUser();
    $pedido = $request->getQueryParams()['papel'] ?? null;
    $papel = PainelService::papelPara($usuario, is_string($pedido) ? $pedido : null);

    $primeirosPassos = null;
    if ($usuario->isAdmin()) {
        $passos = PrimeirosPassosService::passosDaIgrejaAtiva();
        $progresso = PrimeirosPassosService::progresso($passos);
        if ($progresso < 100) {
            $proximo = array_values(array_filter($passos, static fn (array $p): bool => !$p["feito"] && !$p["opcional"]))[0] ?? null;
            $primeirosPassos = ["progresso" => $progresso, "proximo" => $proximo];
        }
    }

    $salvo = LayoutDoPainel::doUsuario($usuario, $papel);
    $layout = LayoutDoPainel::aplicar(PainelService::padrao($usuario, $papel), $salvo['ordem'], $salvo['ocultos']);
    $definicoes = PainelService::definicoes();
    $flash = FlashService::take() ?? [];

    return (new PhpRenderer('templates/painel/'))->render($response, 'painel.php', [
        'sRootPath'  => SystemURLs::getRootPath(),
        'sPageTitle' => gettext('Início'),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'papeis'     => PainelService::papeisDe($usuario),
        'papel'      => $papel,
        'primeirosPassos' => $primeirosPassos,
        'onboardingPendente' => $usuario->isAdmin() && !Onboarding::concluido(),
        'cartoes'    => (new PainelService())->cartoes($usuario, $layout['visiveis']),
        'ocultos'    => array_map(static fn (string $c): array => ['codigo' => $c, 'titulo' => $definicoes[$c]['titulo']], $layout['ocultos']),
        'personalizado' => $salvo['ordem'] !== [] || $salvo['ocultos'] !== [],
    ]);
}
