<?php

declare(strict_types=1);

use ChurchCRM\Sara\Aplicativo\WhatsApp\FalhaNoWhatsApp;
use ChurchCRM\Sara\Aplicativo\WhatsApp\WhatsAppCloud;
use ChurchCRM\Sara\Aplicativo\WhatsApp\WhatsAppService;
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
Assert::true($falha->contaRecusada);

// Modelo aceito: devolve o id da mensagem no WhatsApp.
Assert::same('wamid.9', whatsappCom(new Response(200, [], '{"messages":[{"id":"wamid.9"}]}'))->enviarModelo('5511987654321', 'aviso_escala', 'pt_BR', ['a', 'b', 'c']));

// Texto livre: vai no corpo, com o limite de tamanho do WhatsApp.
$historico = [];
$id = whatsappCom(new Response(200, [], '{"messages":[{"id":"wamid.2"}]}'), $historico)->enviarTexto('5511987654321', '  ' . str_repeat('a', 5000));
Assert::same('wamid.2', $id);
$corpo = json_decode((string) $historico[0]['request']->getBody(), true);
Assert::same('text', $corpo['type']);
Assert::same('5511987654321', $corpo['to']);
Assert::same(4096, mb_strlen($corpo['text']['body']));

// Número sem WhatsApp não é problema da conta.
$falha = Assert::exception(fn () => whatsappCom(new Response(400, [], '{"error":{"code":131026,"message":"x"}}'))->enviarTexto('5511987654321', 'oi'), FalhaNoWhatsApp::class);
Assert::false($falha->contaRecusada);

// Fila: 5 minutos, 30 minutos, 3 horas entre as tentativas.
$agora = new DateTimeImmutable('2026-12-23 10:00:00');
Assert::same('2026-12-23 10:05:00', WhatsAppService::proximaTentativa(1, $agora)->format('Y-m-d H:i:s'));
Assert::same('2026-12-23 10:30:00', WhatsAppService::proximaTentativa(2, $agora)->format('Y-m-d H:i:s'));
Assert::same('2026-12-23 13:00:00', WhatsAppService::proximaTentativa(3, $agora)->format('Y-m-d H:i:s'));

// Volta para a fila até esgotar as tentativas; número sem WhatsApp desiste na hora.
Assert::same(WhatsAppService::PENDENTE, WhatsAppService::situacaoDepoisDaFalha(1, false));
Assert::same(WhatsAppService::PENDENTE, WhatsAppService::situacaoDepoisDaFalha(WhatsAppService::TENTATIVAS - 1, false));
Assert::same(WhatsAppService::FALHOU, WhatsAppService::situacaoDepoisDaFalha(WhatsAppService::TENTATIVAS, false));
Assert::same(WhatsAppService::FALHOU, WhatsAppService::situacaoDepoisDaFalha(1, true));

// O conteúdo guardado na fila é conferido antes de enviar.
Assert::same(['texto' => 'Olá'], WhatsAppService::conteudo(WhatsAppService::TEXTO, '{"texto":"Olá"}'));
Assert::same(
    ['modelo' => 'aviso_escala', 'idioma' => 'pt_BR', 'variaveis' => ['Título', '2', 'https://x']],
    WhatsAppService::conteudo(WhatsAppService::MODELO, '{"modelo":"aviso_escala","idioma":"","variaveis":["Título",2,"https://x"]}')
);
Assert::exception(fn () => WhatsAppService::conteudo(WhatsAppService::TEXTO, '{"modelo":"x"}'), UnexpectedValueException::class);
Assert::exception(fn () => WhatsAppService::conteudo(WhatsAppService::MODELO, 'não é json'), UnexpectedValueException::class);
