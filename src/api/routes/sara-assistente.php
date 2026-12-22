<?php

use ChurchCRM\Sara\Assistente\AssistenteService;
use ChurchCRM\Sara\Assistente\FalhaNoAssistente;
use ChurchCRM\Slim\Middleware\Request\Auth\EditarSiteRoleAuthMiddleware;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/** Assistente com IA (SARA): textos para o site e as redes. Só escreve; quem usa revisa e grava. */
$app->group('/assistente', function (RouteCollectorProxy $group): void {
    $group->post('/pregacao', 'assistenteResumoDePregacao');
    $group->post('/legendas', 'assistenteLegendas');
})->add(EditarSiteRoleAuthMiddleware::class);

/**
 * @OA\Post(
 *     path="/assistente/pregacao",
 *     operationId="assistenteResumoDePregacao",
 *     summary="Resumo de uma pregação para o site e um post de blog",
 *     tags={"Site"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\RequestBody(required=true, @OA\JsonContent(
 *         required={"anotacoes"},
 *         @OA\Property(property="anotacoes", type="string"),
 *         @OA\Property(property="titulo", type="string"),
 *         @OA\Property(property="pregador", type="string"),
 *         @OA\Property(property="passagem", type="string"),
 *         @OA\Property(property="serie", type="string"),
 *         @OA\Property(property="data", type="string", format="date")
 *     )),
 *     @OA\Response(response=200, description="{resumo, post: {titulo, resumo, texto}}"),
 *     @OA\Response(response=400, description="Anotações curtas demais"),
 *     @OA\Response(response=503, description="Assistente desligado ou indisponível")
 * )
 */
function assistenteResumoDePregacao(Request $request, Response $response): Response
{
    return assistenteResponder($response, fn (AssistenteService $assistente): array => $assistente->resumoDePregacao((array) $request->getParsedBody()));
}

/**
 * @OA\Post(
 *     path="/assistente/legendas",
 *     operationId="assistenteLegendas",
 *     summary="Três opções de legenda para uma publicação",
 *     tags={"Site"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\RequestBody(required=true, @OA\JsonContent(
 *         required={"assunto"},
 *         @OA\Property(property="assunto", type="string"),
 *         @OA\Property(property="rede", type="string", enum={"instagram", "facebook", "whatsapp"}),
 *         @OA\Property(property="tom", type="string", enum={"acolhedor", "animado", "solene", "informativo"})
 *     )),
 *     @OA\Response(response=200, description="{opcoes: [{texto, hashtags}]}"),
 *     @OA\Response(response=400, description="Assunto curto demais"),
 *     @OA\Response(response=503, description="Assistente desligado ou indisponível")
 * )
 */
function assistenteLegendas(Request $request, Response $response): Response
{
    return assistenteResponder($response, fn (AssistenteService $assistente): array => ['opcoes' => $assistente->legendas((array) $request->getParsedBody())]);
}

/** @param callable(AssistenteService): array<string, mixed> $pedido */
function assistenteResponder(Response $response, callable $pedido): Response
{
    try {
        return SlimUtils::renderJSON($response, $pedido(new AssistenteService()));
    } catch (\InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    } catch (FalhaNoAssistente $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 503);
    }
}
