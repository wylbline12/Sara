<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\Portal\Auth\PortalContext;
use ChurchCRM\Portal\PortalNav;
use ChurchCRM\Portal\PortalTwig;
use ChurchCRM\Sara\Oracao\OracaoService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

/**
 * "Oração" no portal do membro (SARA): qualquer membro faz um pedido e acompanha os seus; quem
 * está na equipe de intercessão vê os pedidos abertos à equipe e marca quando orou.
 */
$group->group('/oracao', function (RouteCollectorProxy $oracao): void {
    $oracao->get('', fn (Request $request, Response $response): Response => portalOracaoPagina($request, $response));

    $oracao->post('', function (Request $request, Response $response): Response {
        $pessoa = portalOracaoPessoa($request);
        $dados = (array) $request->getParsedBody();
        $resultado = (new OracaoService())->registrar((int) $pessoa->getIgrejaId(), $dados, OracaoService::PORTAL, null, (int) $pessoa->getId());
        if ($resultado['erros'] !== []) {
            return portalOracaoPagina($request, $response->withStatus(400), $dados, $resultado['erros']);
        }

        return portalOracaoVoltar($response, 'enviado');
    });

    $oracao->post('/{id:[0-9]+}/orei', function (Request $request, Response $response, array $args): Response {
        $pessoa = portalOracaoPessoa($request);
        $igreja = (int) $pessoa->getIgrejaId();
        $servico = new OracaoService();
        $pedido = $servico->pedido($igreja, (int) $args['id']);
        if (!OracaoService::eIntercessor($igreja, (int) $pessoa->getId()) || $pedido === null
            || $pedido->getPrivacidade() !== OracaoService::EQUIPE || $pedido->getStatus() !== OracaoService::ABERTO) {
            throw new HttpNotFoundException($request);
        }
        $servico->orar($pedido, (int) $pessoa->getId());

        return portalOracaoVoltar($response, 'orei', '#pedido-' . (int) $pedido->getId());
    });

    $oracao->post('/{id:[0-9]+}/{acao:responder|renovar|encerrar}', function (Request $request, Response $response, array $args): Response {
        $pessoa = portalOracaoPessoa($request);
        $servico = new OracaoService();
        $pedido = $servico->pedido((int) $pessoa->getIgrejaId(), (int) $args['id']);
        if ($pedido === null || (int) $pedido->getPessoaId() !== (int) $pessoa->getId()) {
            throw new HttpNotFoundException($request);
        }
        match ($args['acao']) {
            'responder' => $servico->responder($pedido, (string) (((array) $request->getParsedBody())['testemunho'] ?? '')),
            'renovar' => $servico->renovar($pedido),
            default => $servico->encerrar($pedido),
        };

        return portalOracaoVoltar($response, $args['acao']);
    });
});

function portalOracaoPessoa(Request $request): Person
{
    return PortalContext::person() ?? throw new HttpNotFoundException($request);
}

function portalOracaoVoltar(Response $response, string $aviso, string $ancora = ''): Response
{
    return $response->withStatus(303)->withHeader('Location', SystemURLs::getRootPath() . '/portal/oracao?feito=' . $aviso . $ancora);
}

function portalOracaoPagina(Request $request, Response $response, array $dados = [], array $erros = []): Response
{
    $pessoa = portalOracaoPessoa($request);
    $igreja = (int) $pessoa->getIgrejaId();
    $servico = new OracaoService();
    $categorias = OracaoService::categorias();
    $hoje = new DateTimeImmutable('today');
    $meus = [];
    foreach ($servico->daPessoa($igreja, (int) $pessoa->getId()) as ['pedido' => $pedido, 'oracoes' => $oracoes]) {
        $meus[] = [
            'id' => (int) $pedido->getId(),
            'categoria' => $categorias[(string) $pedido->getCategoria()] ?? '',
            'texto' => (string) $pedido->getTexto(),
            'data' => $pedido->getCriadoEm()->format('d/m/Y'),
            'status' => (string) $pedido->getStatus(),
            'pastoral' => $pedido->getPrivacidade() === OracaoService::PASTORAL,
            'vencido' => $pedido->getStatus() === OracaoService::ABERTO && $pedido->getValidoAte() < $hoje,
            'validoAte' => $pedido->getValidoAte()->format('d/m/Y'),
            'oracoes' => $oracoes,
            'testemunho' => (string) $pedido->getTestemunho(),
        ];
    }
    $intercessor = OracaoService::eIntercessor($igreja, (int) $pessoa->getId());
    $equipe = [];
    if ($intercessor) {
        foreach ($servico->paraAEquipe($igreja, (int) $pessoa->getId()) as ['pedido' => $pedido, 'nome' => $nome, 'oracoes' => $oracoes, 'oreiHoje' => $oreiHoje]) {
            $equipe[] = [
                'id' => (int) $pedido->getId(),
                'nome' => $nome,
                'meu' => (int) $pedido->getPessoaId() === (int) $pessoa->getId(),
                'categoria' => $categorias[(string) $pedido->getCategoria()] ?? '',
                'texto' => (string) $pedido->getTexto(),
                'data' => $pedido->getCriadoEm()->format('d/m/Y'),
                'oracoes' => $oracoes,
                'oreiHoje' => $oreiHoje,
            ];
        }
    }

    return PortalTwig::render($response, 'oracao/index.html.twig', [
        'pageTitle' => gettext('Oração'),
        'categorias' => $categorias,
        'meus' => $meus,
        'intercessor' => $intercessor,
        'equipe' => $equipe,
        'dados' => $dados,
        'erros' => $erros,
        'feito' => (string) ($request->getQueryParams()['feito'] ?? ''),
        'validade' => OracaoService::VALIDADE_DIAS,
    ], PortalNav::ORACAO);
}
