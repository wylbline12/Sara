<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\Portal\Auth\PortalContext;
use ChurchCRM\Portal\PortalNav;
use ChurchCRM\Portal\PortalTwig;
use ChurchCRM\Sara\Revisao\IndicacaoDoMembroService;
use ChurchCRM\Sara\Venda\Licenca;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

/**
 * "Indicar para a Revisão" no portal do membro (SARA): o membro indica um amigo para a próxima
 * Revisão de Vidas e acompanha em que etapa estão as pessoas que indicou.
 */
$group->group('/revisao', function (RouteCollectorProxy $revisao): void {
    $revisao->get('', fn (Request $request, Response $response): Response => portalRevisaoPagina($request, $response));

    $revisao->post('', function (Request $request, Response $response): Response {
        $pessoa = portalRevisaoPessoa($request);
        $dados = (array) $request->getParsedBody();
        $hoje = (new DateTimeImmutable('today'))->format('Y-m-d');
        $servico = new IndicacaoDoMembroService();
        $evento = null;
        foreach ($servico->abertas($hoje) as $aberta) {
            if ((int) $aberta->getId() === (int) ($dados['revisao'] ?? 0)) {
                $evento = $aberta;
            }
        }
        if ($evento === null) {
            return portalRevisaoPagina($request, $response->withStatus(400), $dados, ['revisao' => gettext('Escolha uma das Revisões abertas.')]);
        }
        $resultado = $servico->indicar($evento, $pessoa, $dados, $hoje);
        if ($resultado['erros'] !== []) {
            return portalRevisaoPagina($request, $response->withStatus(400), $dados, $resultado['erros']);
        }

        return $response->withStatus(303)->withHeader('Location', SystemURLs::getRootPath() . '/portal/revisao?feito=indicado');
    });
});

function portalRevisaoPessoa(Request $request): Person
{
    if (!Licenca::tem('revisao')) {
        throw new HttpNotFoundException($request);
    }

    return PortalContext::person() ?? throw new HttpNotFoundException($request);
}

function portalRevisaoPagina(Request $request, Response $response, array $dados = [], array $erros = []): Response
{
    $pessoa = portalRevisaoPessoa($request);
    $servico = new IndicacaoDoMembroService();
    $abertas = [];
    foreach ($servico->abertas((new DateTimeImmutable('today'))->format('Y-m-d')) as $evento) {
        $abertas[] = [
            'id' => (int) $evento->getId(),
            'nome' => (string) $evento->getNome(),
            'quando' => $evento->getInicio('d/m/Y') . ($evento->getFim('Y-m-d') !== $evento->getInicio('Y-m-d') ? ' a ' . $evento->getFim('d/m/Y') : ''),
            'local' => (string) $evento->getLocal(),
        ];
    }

    return PortalTwig::render($response, 'revisao/index.html.twig', [
        'pageTitle' => gettext('Indicar para a Revisão'),
        'abertas' => $abertas,
        'minhas' => $servico->minhas((int) $pessoa->getId()),
        'temLider' => $servico->liderDe((int) $pessoa->getId()) !== null,
        'dados' => $dados,
        'erros' => $erros,
        'feito' => (string) ($request->getQueryParams()['feito'] ?? ''),
    ], PortalNav::REVISAO);
}
