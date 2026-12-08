<?php

declare(strict_types=1);

use ChurchCRM\Sara\Aplicativo\WhatsApp\FalhaNoWhatsApp;
use ChurchCRM\Sara\Aplicativo\WhatsApp\WhatsAppCloud;
use ChurchCRM\Sara\Brasil\Telefone;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same('5511987654321', Telefone::internacional('(11) 98765-4321'));
Assert::same('5511987654321', Telefone::internacional('011 98765-4321'));
Assert::same('5511987654321', Telefone::internacional('+55 11 98765-4321'));
Assert::same('551132654321', Telefone::internacional('(11) 3265-4321'));
Assert::same('447700900123', Telefone::internacional('+44 7700 900123'));
Assert::null(Telefone::internacional(''));
Assert::null(Telefone::internacional('98765-4321'));
Assert::null(Telefone::internacional('(11) 8765-432'));
Assert::same('(11) 98765-4321', Telefone::formatar('5511987654321'));
Assert::same('(11) 3265-4321', Telefone::formatar('551132654321'));
Assert::same('+447700900123', Telefone::formatar('447700900123'));

/** @param list<array<string, mixed>> $historico os pedidos feitos, para conferir */
function whatsappCom(Response $resposta, array &$historico = []): WhatsAppCloud
{
    $pilha = HandlerStack::create(new MockHandler([$resposta]));
    $pilha->push(Middleware::history($historico));

    return new WhatsAppCloud('123456', 'tok', new Client(['handler' => $pilha]));
}

$historico = [];
$whatsapp = whatsappCom(new Response(200, [], '{"messages":[{"id":"wamid.1"}]}'), $historico);
$whatsapp->enviarModelo('5511987654321', 'aviso_escala', 'pt_BR', ["Lembrete:\nLouvor", '  ', 'https://igreja.example/portal/']);
$pedido = $historico[0]['request'];
Assert::same('https://graph.facebook.com/v21.0/123456/messages', (string) $pedido->getUri());
Assert::same('Bearer tok', $pedido->getHeaderLine('Authorization'));
$corpo = json_decode((string) $pedido->getBody(), true);
Assert::same('5511987654321', $corpo['to']);
Assert::same(['name' => 'aviso_escala', 'language' => ['code' => 'pt_BR'], 'components' => [[
    'type' => 'body',
    'parameters' => [
        ['type' => 'text', 'text' => 'Lembrete: Louvor'],
        ['type' => 'text', 'text' => '-'],
        ['type' => 'text', 'text' => 'https://igreja.example/portal/'],
    ],
]]], $corpo['template']);

// Número sem WhatsApp: a falha diz que não adianta tentar de novo.
$whatsapp = whatsappCom(new Response(400, [], '{"error":{"code":131026,"message":"Message undeliverable"}}'));
$falha = Assert::exception(fn () => $whatsapp->enviarModelo('5511987654321', 'aviso_escala', 'pt_BR', ['a', 'b', 'c']), FalhaNoWhatsApp::class);
Assert::true($falha->numeroInvalido);

// Token vencido: falha, mas o número continua valendo.
$whatsapp = whatsappCom(new Response(401, [], '{"error":{"code":190,"message":"Invalid OAuth access token"}}'));
$falha = Assert::exception(fn () => $whatsapp->enviarModelo('5511987654321', 'aviso_escala', 'pt_BR', ['a', 'b', 'c']), FalhaNoWhatsApp::class, '190: Invalid OAuth access token');
Assert::false($falha->numeroInvalido);
