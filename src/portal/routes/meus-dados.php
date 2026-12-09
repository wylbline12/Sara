<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\Portal\Auth\PortalContext;
use ChurchCRM\Portal\PortalNav;
use ChurchCRM\Portal\PortalTwig;
use ChurchCRM\Sara\Pessoa\DadosPessoaisService;
use ChurchCRM\Sara\Privacidade\DadosDoTitular;
use ChurchCRM\Sara\Privacidade\DireitosDoTitular;
use ChurchCRM\Sara\Privacidade\PedidosDoTitular;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

/**
 * "Meus dados" no portal do membro (LGPD, art. 18): baixar os próprios dados, pedir correção ou
 * exclusão, retirar ou dar a autorização e acompanhar a resposta.
 */
$group->group('/meus-dados', function (RouteCollectorProxy $meus): void {
    $meus->get('', fn (Request $request, Response $response): Response => portalMeusDadosPagina($request, $response));

    $meus->post('', function (Request $request, Response $response): Response {
        $pessoa = portalMeusDadosPessoa($request);
        $dados = (array) $request->getParsedBody();
        if (($dados['tipo'] ?? '') === DireitosDoTitular::REVOGACAO) {
            $dados['tipo'] = '';
        }
        $resultado = (new PedidosDoTitular())->registrar($pessoa, $dados, PedidosDoTitular::PORTAL);
        if ($resultado['erros'] !== []) {
            return portalMeusDadosPagina($request, $response->withStatus(400), $dados, $resultado['erros']);
        }

        return portalMeusDadosVoltar($response, 'pedido');
    });

    $meus->get('/baixar', function (Request $request, Response $response): Response {
        $pessoa = portalMeusDadosPessoa($request);
        $json = json_encode((new DadosDoTitular())->exportar($pessoa, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        $response->getBody()->write((string) $json);

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="meus-dados.json"')
            ->withHeader('Cache-Control', 'no-store');
    });

    $meus->post('/revogar', function (Request $request, Response $response): Response {
        $pessoa = portalMeusDadosPessoa($request);
        if ($pessoa->getLgpdConsentimentoEm() !== null) {
            (new PedidosDoTitular())->revogarConsentimento($pessoa);
        }

        return portalMeusDadosVoltar($response, 'revogado');
    });

    $meus->post('/autorizar', function (Request $request, Response $response): Response {
        $pessoa = portalMeusDadosPessoa($request);
        DadosPessoaisService::registrarConsentimento($pessoa, true, DadosPessoaisService::ORIGEM_PORTAL);
        $pessoa->save();

        return portalMeusDadosVoltar($response, 'autorizado');
    });
});

function portalMeusDadosPessoa(Request $request): Person
{
    return PortalContext::person() ?? throw new HttpNotFoundException($request);
}

function portalMeusDadosVoltar(Response $response, string $aviso): Response
{
    return $response->withStatus(303)->withHeader('Location', SystemURLs::getRootPath() . '/portal/meus-dados?feito=' . $aviso);
}

function portalMeusDadosPagina(Request $request, Response $response, array $dados = [], array $erros = []): Response
{
    $pessoa = portalMeusDadosPessoa($request);
    $tipos = DireitosDoTitular::tipos();
    $situacoes = DireitosDoTitular::situacoes();
    $pedidos = [];
    foreach ((new PedidosDoTitular())->daPessoa((int) $pessoa->getId()) as $pedido) {
        $pedidos[] = [
            'tipo' => $tipos[(string) $pedido->getTipo()] ?? '',
            'status' => (string) $pedido->getStatus(),
            'situacao' => $situacoes[(string) $pedido->getStatus()] ?? '',
            'feitoEm' => $pedido->getCriadoEm()->format('d/m/Y'),
            'prazo' => $pedido->getPrazo()->format('d/m/Y'),
            'detalhe' => (string) $pedido->getDetalhe(),
            'resposta' => (string) $pedido->getResposta(),
        ];
    }
    unset($tipos[DireitosDoTitular::REVOGACAO]);

    return PortalTwig::render($response, 'meus-dados/index.html.twig', [
        'pageTitle' => gettext('Meus dados'),
        'consentimento' => DadosPessoaisService::resumoDoConsentimento($pessoa),
        'tipos' => $tipos,
        'pedidos' => $pedidos,
        'prazo' => DireitosDoTitular::PRAZO_EM_DIAS,
        'dados' => $dados,
        'erros' => $erros,
        'feito' => (string) ($request->getQueryParams()['feito'] ?? ''),
    ], PortalNav::MEUS_DADOS);
}
