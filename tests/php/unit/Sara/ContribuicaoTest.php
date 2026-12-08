<?php

declare(strict_types=1);

use ChurchCRM\model\ChurchCRM\Contribuicao;
use ChurchCRM\model\ChurchCRM\MeioDePagamento;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Contribuicao\FalhaNoPagamento;
use ChurchCRM\Sara\Contribuicao\InfinitePay;
use ChurchCRM\Sara\Contribuicao\MercadoPago;
use ChurchCRM\Sara\Contribuicao\PixCopiaECola;
use ChurchCRM\Sara\Contribuicao\PixManual;
use ChurchCRM\Sara\Contribuicao\Situacao;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

// O exemplo do manual do BR Code do Banco Central, com o CRC que ele publica.
Assert::same(
    '00020126580014br.gov.bcb.pix0136123e4567-e12b-12d1-a456-4266554400005204000053039865802BR5913Fulano de Tal6008BRASILIA62070503***63041D3D',
    PixCopiaECola::gerar('123e4567-e12b-12d1-a456-426655440000', 'Fulano de Tal', 'BRASILIA', null, '')
);
$comValor = PixCopiaECola::gerar('igreja@exemplo.com', 'Igreja Évora São João da Conceição', 'São Paulo', 50.0, 'ABC123def');
Assert::contains('540550.00', $comValor);
Assert::contains('5924Igreja Evora Sao Joao da6009', $comValor, 'nome sem acento e cortado em 25 letras');
Assert::contains('6009Sao Paulo', $comValor);
Assert::contains('62130509ABC123def', $comValor);
Assert::match('~6304[0-9A-F]{4}$~', $comValor);

Assert::same('+5511987654321', PixCopiaECola::normalizarChave('(11) 98765-4321'));
Assert::same('+5511987654321', PixCopiaECola::normalizarChave('+55 11 98765-4321'));
Assert::same('12345678909', PixCopiaECola::normalizarChave('123.456.789-09'));
Assert::same('11222333000181', PixCopiaECola::normalizarChave('11.222.333/0001-81'));
Assert::same('igreja@exemplo.com', PixCopiaECola::normalizarChave(' Igreja@Exemplo.com '));
Assert::true(PixCopiaECola::chaveValida('123.456.789-09'));
Assert::true(PixCopiaECola::chaveValida('(11) 98765-4321'));
Assert::true(PixCopiaECola::chaveValida('123e4567-e12b-12d1-a456-426655440000'));
Assert::false(PixCopiaECola::chaveValida('igreja'));
Assert::false(PixCopiaECola::chaveValida('1234'));

Assert::same(50.0, ContribuicaoService::lerValor('50'));
Assert::same(50.5, ContribuicaoService::lerValor('50,50'));
Assert::same(1234.56, ContribuicaoService::lerValor('1.234,56'));
Assert::same(1234.56, ContribuicaoService::lerValor('R$ 1234.56'));
Assert::same(1500.0, ContribuicaoService::lerValor('1.500'));
Assert::null(ContribuicaoService::lerValor(''));
Assert::null(ContribuicaoService::lerValor('abc'));
Assert::null(ContribuicaoService::lerValor('10,123'));
Assert::match('~^[A-Za-z0-9]{25}$~', ContribuicaoService::novoCodigo());
Assert::notSame(ContribuicaoService::novoCodigo(), ContribuicaoService::novoCodigo());

$manual = (new MeioDePagamento())->setProvedor('manual')->setPixChave('igreja@exemplo.com')->setPixNome('Igreja')->setPixCidade('Recife');
Assert::true(ContribuicaoService::configurado($manual));
Assert::false(ContribuicaoService::configurado((clone $manual)->setPixCidade(null)));
Assert::false(ContribuicaoService::configurado((new MeioDePagamento())->setProvedor('mercadopago')));
Assert::true(ContribuicaoService::configurado((new MeioDePagamento())->setProvedor('infinitepay')->setInfiniteTag('$igreja')));
Assert::same('igreja', InfinitePay::tag(' $igreja '));

$contribuicao = (new Contribuicao())
    ->setCodigo('AbCdEfGhJkMnPqRsTuVwXyZ23')
    ->setNome('Ana Souza')
    ->setEmail('ana@exemplo.com')
    ->setTelefone('(11) 98765-4321')
    ->setValor('50.00');

$pix = (new PixManual())->cobrar($contribuicao, $manual, 'Dízimo', '', '');
Assert::contains('0525AbCdEfGhJkMnPqRsTuVwXyZ23', (string) $pix->pixCopiaCola, 'o código da contribuição vai como txid');
Assert::same(Situacao::PENDENTE, (new PixManual())->consultar($contribuicao, $manual)->status);

/** @param list<Response> $respostas */
function clienteCom(array $respostas, array &$historico = []): Client
{
    $pilha = HandlerStack::create(new MockHandler($respostas));
    $pilha->push(Middleware::history($historico));

    return new Client(['handler' => $pilha]);
}

// Mercado Pago: abre o PIX com o token da igreja e a referência da contribuição.
$mp = (new MeioDePagamento())->setProvedor('mercadopago')->setMpToken('APP_USR-token');
$historico = [];
$mercado = new MercadoPago(clienteCom([new Response(201, [], json_encode([
    'id' => 123456789,
    'status' => 'pending',
    'point_of_interaction' => ['transaction_data' => ['qr_code' => '00020126...6304ABCD', 'qr_code_base64' => 'iVBOR', 'ticket_url' => 'https://www.mercadopago.com.br/payments/123456789/ticket']],
]))], $historico));
$cobranca = $mercado->cobrar($contribuicao, $mp, 'Contribuição: Dízimo', 'https://igreja.example/contribuir/x/retorno', 'https://igreja.example/contribuir/aviso/mercadopago');
Assert::same('123456789', $cobranca->externoId);
Assert::same('00020126...6304ABCD', $cobranca->pixCopiaCola);
$pedido = $historico[0]['request'];
Assert::same('https://api.mercadopago.com/v1/payments', (string) $pedido->getUri());
Assert::same('Bearer APP_USR-token', $pedido->getHeaderLine('Authorization'));
Assert::same('AbCdEfGhJkMnPqRsTuVwXyZ23', $pedido->getHeaderLine('X-Idempotency-Key'));
$corpo = json_decode((string) $pedido->getBody(), true);
Assert::same(50, $corpo['transaction_amount']);
Assert::same('pix', $corpo['payment_method_id']);
Assert::same('AbCdEfGhJkMnPqRsTuVwXyZ23', $corpo['external_reference']);
Assert::same('https://igreja.example/contribuir/aviso/mercadopago', $corpo['notification_url']);
Assert::same(['email' => 'ana@exemplo.com', 'first_name' => 'Ana'], $corpo['payer']);

$contribuicao->setExternoId('123456789');
$consulta = static fn (array $pagamento): string => (new MercadoPago(clienteCom([new Response(200, [], json_encode($pagamento))])))->consultar($contribuicao, $mp)->status;
Assert::same(Situacao::PAGA, $consulta(['status' => 'approved', 'external_reference' => 'AbCdEfGhJkMnPqRsTuVwXyZ23', 'transaction_amount' => 50, 'payment_method_id' => 'pix']));
Assert::same(Situacao::PENDENTE, $consulta(['status' => 'pending', 'external_reference' => 'AbCdEfGhJkMnPqRsTuVwXyZ23', 'transaction_amount' => 50]));
Assert::same(Situacao::CANCELADA, $consulta(['status' => 'cancelled', 'external_reference' => 'AbCdEfGhJkMnPqRsTuVwXyZ23', 'transaction_amount' => 50]));
Assert::same(Situacao::PENDENTE, $consulta(['status' => 'approved', 'external_reference' => 'outra', 'transaction_amount' => 50]), 'pagamento de outra contribuição não conta');
Assert::same(Situacao::PENDENTE, $consulta(['status' => 'approved', 'external_reference' => 'AbCdEfGhJkMnPqRsTuVwXyZ23', 'transaction_amount' => 5]), 'valor menor não conta');

$falha = Assert::exception(fn () => (new MercadoPago(clienteCom([new Response(401, [], '{"message":"invalid access token"}')])))->cobrar($contribuicao, $mp, 'x', '', ''), FalhaNoPagamento::class);
Assert::contains('Access Token', $falha->getMessage());

// Assinatura dos avisos: HMAC-SHA256 de "id:...;request-id:...;ts:...;" com a assinatura secreta.
$ts = '1742505638683';
$v1 = hash_hmac('sha256', 'id:123456789;request-id:bb56a2f1-6aae-46ac-982e-9dcd3581d08e;ts:' . $ts . ';', 'segredo');
Assert::true(MercadoPago::assinaturaValida('ts=' . $ts . ',v1=' . $v1, 'bb56a2f1-6aae-46ac-982e-9dcd3581d08e', '123456789', 'segredo'));
Assert::false(MercadoPago::assinaturaValida('ts=' . $ts . ',v1=' . $v1, 'bb56a2f1-6aae-46ac-982e-9dcd3581d08e', '123456789', 'outro'));
Assert::false(MercadoPago::assinaturaValida('ts=' . $ts . ',v1=' . $v1, 'bb56a2f1-6aae-46ac-982e-9dcd3581d08e', '987654321', 'segredo'));
Assert::false(MercadoPago::assinaturaValida('', '', '123456789', 'segredo'));
$semRequest = hash_hmac('sha256', 'id:abc123;ts:' . $ts . ';', 'segredo');
Assert::true(MercadoPago::assinaturaValida('ts=' . $ts . ', v1=' . $semRequest, '', 'ABC123', 'segredo'), 'id em minúsculas e sem request-id');

// InfinitePay: link com o preço em centavos e o código da contribuição como pedido.
$ip = (new MeioDePagamento())->setProvedor('infinitepay')->setInfiniteTag('$igreja-exemplo');
$historico = [];
$infinite = new InfinitePay(clienteCom([new Response(200, [], '{"url":"https://checkout.infinitepay.io/igreja-exemplo?lenc=abc"}')], $historico));
$cobranca = $infinite->cobrar($contribuicao, $ip, 'Contribuição: Dízimo', 'https://igreja.example/contribuir/AbC/retorno', '');
Assert::same('https://checkout.infinitepay.io/igreja-exemplo?lenc=abc', $cobranca->link);
$corpo = json_decode((string) $historico[0]['request']->getBody(), true);
Assert::same('https://api.checkout.infinitepay.io/links', (string) $historico[0]['request']->getUri());
Assert::same('igreja-exemplo', $corpo['handle']);
Assert::same('AbCdEfGhJkMnPqRsTuVwXyZ23', $corpo['order_nsu']);
Assert::same([['quantity' => 1, 'price' => 5000, 'description' => 'Contribuição: Dízimo']], $corpo['items']);
Assert::false(isset($corpo['webhook_url']), 'sem endereço https público, sem aviso');
Assert::same('+5511987654321', $corpo['customer']['phone_number']);

$semFatura = (clone $contribuicao)->setExternoId(null);
Assert::same(Situacao::PENDENTE, (new InfinitePay(clienteCom([])))->consultar($semFatura, $ip)->status, 'sem a fatura e a transação ainda não há o que consultar');
$comFatura = (clone $contribuicao)->setExternoId('fatura-1')->setTransacao('nsu-1');
$historico = [];
$situacao = (new InfinitePay(clienteCom([new Response(200, [], '{"success":true,"paid":true,"amount":5000,"paid_amount":5000,"capture_method":"pix"}')], $historico)))->consultar($comFatura, $ip);
Assert::same(Situacao::PAGA, $situacao->status);
Assert::same('pix', $situacao->forma);
Assert::same(['handle' => 'igreja-exemplo', 'order_nsu' => 'AbCdEfGhJkMnPqRsTuVwXyZ23', 'transaction_nsu' => 'nsu-1', 'slug' => 'fatura-1'], json_decode((string) $historico[0]['request']->getBody(), true));
Assert::same(Situacao::PENDENTE, (new InfinitePay(clienteCom([new Response(200, [], '{"success":true,"paid":false}')])))->consultar($comFatura, $ip)->status);
Assert::same(Situacao::PENDENTE, (new InfinitePay(clienteCom([new Response(200, [], '{"success":true,"paid":true,"paid_amount":100}')])))->consultar($comFatura, $ip)->status, 'valor menor não conta');
Assert::same('cartao', (new InfinitePay(clienteCom([new Response(200, [], '{"paid":true,"paid_amount":5000,"capture_method":"credit_card"}')])))->consultar($comFatura, $ip)->forma);

// QR Code do PIX como imagem SVG embutida.
Assert::match('data:image/svg+xml;base64,%a%', PixCopiaECola::qrCode(PixCopiaECola::gerar('+5561999998888', 'Igreja', 'Brasilia', 10.0, 'ABC')));

// O endereço /contribuir é do sistema: nenhuma página do site pode usá-lo.
Assert::true(\ChurchCRM\Sara\Site\SiteService::reservado('contribuir'));
