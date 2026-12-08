<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\ContribuicaoQuery;
use ChurchCRM\Portal\Auth\PortalContext;
use ChurchCRM\Portal\PortalNav;
use ChurchCRM\Portal\PortalTwig;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Contribuicao\FalhaNoPagamento;
use ChurchCRM\Sara\Site\SiteRenderer;
use ChurchCRM\Sara\Site\SiteService;
use ChurchCRM\Utils\CurrencyFormatter;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\LoggerUtils;
use Propel\Runtime\ActiveQuery\Criteria;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

/**
 * "Contribuir" no portal do membro (SARA): o membro escolhe o destino e o valor e vai para a
 * página de pagamento; a contribuição fica no nome dele e entra no financeiro com ele como doador.
 */
$group->group('/contribuir', function (RouteCollectorProxy $contribuir): void {
    $contribuir->get('', fn (Request $request, Response $response): Response => portalContribuir($request, $response));

    $contribuir->post('', function (Request $request, Response $response): Response {
        $pessoa = PortalContext::person() ?? throw new HttpNotFoundException($request);
        $dados = (array) $request->getParsedBody();
        $igrejaId = (int) $pessoa->getIgrejaId();
        try {
            $site = (new SiteService())->site($igrejaId);
            $contribuicao = (new ContribuicaoService())->iniciar($igrejaId, $dados, $pessoa, 'portal', $site !== null ? SiteRenderer::urlBase($site) : SystemURLs::getURL());

            return $response->withStatus(303)->withHeader('Location', SystemURLs::getRootPath() . '/contribuir/' . $contribuicao->getCodigo());
        } catch (InvalidArgumentException $invalido) {
            return portalContribuir($request, $response->withStatus(400), $invalido->getMessage(), $dados);
        } catch (FalhaNoPagamento $falha) {
            LoggerUtils::getAppLogger()->warning('Provedor recusou a cobrança', ['igreja' => $igrejaId, 'erro' => $falha->getMessage()]);

            return portalContribuir($request, $response->withStatus(502), gettext('O serviço de pagamento não respondeu agora. Tente de novo em alguns minutos.'), $dados);
        }
    });
});

/** @param array<string, mixed> $dados */
function portalContribuir(Request $request, Response $response, ?string $erro = null, array $dados = []): Response
{
    $pessoa = PortalContext::person() ?? throw new HttpNotFoundException($request);
    $servico = new ContribuicaoService();
    $meio = $servico->meioAtivo((int) $pessoa->getIgrejaId());
    if ($meio === null) {
        throw new HttpNotFoundException($request);
    }
    $fundos = $servico->fundos($meio);
    $recentes = [];
    foreach (ContribuicaoQuery::create()->filterByPessoaId((int) $pessoa->getId())->filterByStatus(['paga', 'pendente'], Criteria::IN)->orderByCriadaEm(Criteria::DESC)->limit(5)->find() as $c) {
        $recentes[] = [
            'valor' => CurrencyFormatter::format((string) $c->getValor()),
            'fundo' => $fundos[(int) $c->getFundoId()] ?? '',
            'data' => DateTimeUtils::formatWithMonthNames($c->getPagaEm() ?? $c->getCriadaEm(), 'j M Y'),
            'status' => (string) $c->getStatus(),
            'rotulo' => ContribuicaoService::nomeDoStatus((string) $c->getStatus()),
            'url' => SystemURLs::getRootPath() . '/contribuir/' . $c->getCodigo(),
        ];
    }

    return PortalTwig::render($response, 'contribuir/index.html.twig', [
        'pageTitle' => gettext('Contribuir'),
        'fundos' => $fundos,
        'sugestoes' => [20, 50, 100, 200],
        'pedirEmail' => trim((string) $pessoa->getEmail()) === '',
        'provedor' => (string) $meio->getProvedor(),
        'erro' => $erro,
        'valores' => ['fundo' => (int) ($dados['fundo'] ?? 0), 'valor' => is_string($dados['valor'] ?? null) ? mb_substr($dados['valor'], 0, 12) : '', 'email' => is_string($dados['email'] ?? null) ? mb_substr($dados['email'], 0, 150) : ''],
        'recentes' => $recentes,
        'js' => SystemURLs::assetVersioned('/skin/v2/site-contribuir.min.js'),
    ], PortalNav::CONTRIBUIR);
}
