<?php

use ChurchCRM\Sara\Aplicativo\WhatsApp\WhatsAppService;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/**
 * WhatsApp da igreja (SARA): a fila de mensagens que a rotina envia fora do pedido de quem as criou.
 * Como POST /background/timerjobs, qualquer usuário autenticado pode disparar uma rodada: ela só
 * envia o que o sistema já pôs na fila, e mais rodadas não mandam nada duas vezes.
 */
$app->group('/whatsapp', function (RouteCollectorProxy $group): void {
    $group->post('/processar', 'whatsappProcessarFila');
});

/**
 * @OA\Post(
 *     path="/whatsapp/processar",
 *     operationId="whatsappProcessarFila",
 *     summary="Envia as mensagens do WhatsApp que estão na fila",
 *     description="Uma rodada curta (até 50 mensagens ou cerca de 20 segundos). Feito para o cron da hospedagem, com a chave de API de um usuário no cabeçalho x-api-key; qualquer usuário autenticado pode chamar, porque a rodada só envia o que já está na fila. As rotinas em segundo plano (cli/timerjobs.php) também rodam a fila. Com o WhatsApp desligado, nada é enviado e as mensagens esperam.",
 *     tags={"System"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\Response(response=200, description="O que a rodada fez",
 *         @OA\JsonContent(
 *             @OA\Property(property="enviadas", type="integer", description="Saíram nesta rodada"),
 *             @OA\Property(property="falharam", type="integer", description="Desistidas: número sem WhatsApp ou tentativas esgotadas"),
 *             @OA\Property(property="adiadas", type="integer", description="Falharam agora e voltam para a fila mais tarde"),
 *             @OA\Property(property="pendentes", type="integer", description="Ainda na fila depois da rodada")
 *         )
 *     ),
 *     @OA\Response(response=401, description="Sem usuário autenticado")
 * )
 */
function whatsappProcessarFila(Request $request, Response $response): Response
{
    // O envio pode levar alguns segundos; sem a trava da sessão, as outras abas de quem chamou não esperam.
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    return SlimUtils::renderJSON($response, (new WhatsAppService())->processar());
}
