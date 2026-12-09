<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\Portal\Auth\PortalContext;
use ChurchCRM\Portal\PortalNav;
use ChurchCRM\Portal\PortalTwig;
use ChurchCRM\Sara\Gabinete\GabineteService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

/**
 * "Falar com um pastor" no portal do membro (SARA): pedir um atendimento, ver quando foi marcado
 * e desistir. A pessoa nunca vê as anotações do gabinete.
 */
$group->group('/gabinete', function (RouteCollectorProxy $gabinete): void {
    $gabinete->get('', fn (Request $request, Response $response): Response => portalGabinetePagina($request, $response));

    $gabinete->post('', function (Request $request, Response $response): Response {
        $pessoa = portalGabinetePessoa($request);
        $dados = (array) $request->getParsedBody();
        $resultado = (new GabineteService())->solicitar((int) $pessoa->getIgrejaId(), (int) $pessoa->getId(), $dados);
        if ($resultado['erros'] !== []) {
            return portalGabinetePagina($request, $response->withStatus(400), $dados, $resultado['erros']);
        }

        return portalGabineteVoltar($response, 'pedido');
    });

    $gabinete->post('/{id:[0-9]+}/cancelar', function (Request $request, Response $response, array $args): Response {
        $pessoa = portalGabinetePessoa($request);
        $servico = new GabineteService();
        $atendimento = $servico->atendimento((int) $pessoa->getIgrejaId(), (int) $args['id']);
        if ($atendimento === null || (int) $atendimento->getPessoaId() !== (int) $pessoa->getId()) {
            throw new HttpNotFoundException($request);
        }
        $servico->cancelarPelaPessoa($atendimento);

        return portalGabineteVoltar($response, 'cancelado');
    });
});

function portalGabinetePessoa(Request $request): Person
{
    return PortalContext::person() ?? throw new HttpNotFoundException($request);
}

function portalGabineteVoltar(Response $response, string $aviso): Response
{
    return $response->withStatus(303)->withHeader('Location', SystemURLs::getRootPath() . '/portal/gabinete?feito=' . $aviso);
}

function portalGabinetePagina(Request $request, Response $response, array $dados = [], array $erros = []): Response
{
    $pessoa = portalGabinetePessoa($request);
    $tipos = GabineteService::tipos();
    $agora = new DateTimeImmutable();
    $meus = [];
    foreach ((new GabineteService())->daPessoa((int) $pessoa->getIgrejaId(), (int) $pessoa->getId()) as ['atendimento' => $a, 'pastor' => $pastor]) {
        $inicio = $a->getInicio();
        $status = (string) $a->getStatus();
        if ($status === GabineteService::AGENDADO && $inicio !== null && $inicio < $agora->modify('-1 day')) {
            $status = GabineteService::REALIZADO;
        }
        $meus[] = [
            'id' => (int) $a->getId(),
            'tipo' => $tipos[(string) $a->getTipo()] ?? '',
            'status' => $status,
            'quando' => $inicio !== null ? $inicio->format('d/m/Y') . ' ' . gettext('às') . ' ' . $inicio->format('H:i') : '',
            'futuro' => $inicio === null || $inicio > $agora,
            'pastor' => $pastor,
            'local' => (string) $a->getLocal(),
            'preferencia' => (string) $a->getPreferencia(),
            'pedidoEm' => $a->getCriadoEm()->format('d/m/Y'),
        ];
    }

    return PortalTwig::render($response, 'gabinete/index.html.twig', [
        'pageTitle' => gettext('Falar com um pastor'),
        'tipos' => $tipos,
        'meus' => $meus,
        'dados' => $dados,
        'erros' => $erros,
        'feito' => (string) ($request->getQueryParams()['feito'] ?? ''),
    ], PortalNav::GABINETE);
}
