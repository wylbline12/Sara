<?php

declare(strict_types=1);

use ChurchCRM\model\ChurchCRM\Assinatura;
use ChurchCRM\Sara\Venda\AssinaturaService;
use ChurchCRM\Sara\Venda\EmissorDeLicenca;
use ChurchCRM\Sara\Venda\Licenca;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

// Chave no formato do "licenca.js nova-chave" (PKCS#8 Ed25519): prefixo fixo + semente de 32 bytes.
$semente = random_bytes(32);
$pem = "-----BEGIN PRIVATE KEY-----\n" . chunk_split(base64_encode(hex2bin('302e020100300506032b657004220420') . $semente), 64, "\n") . "-----END PRIVATE KEY-----\n";
$publica = base64_encode(sodium_crypto_sign_publickey(sodium_crypto_sign_seed_keypair($semente)));

Assert::same($semente, EmissorDeLicenca::semente($pem));
Assert::null(EmissorDeLicenca::semente('lixo'));
Assert::null(EmissorDeLicenca::semente("-----BEGIN PRIVATE KEY-----\nAAAA\n-----END PRIVATE KEY-----"));

$token = EmissorDeLicenca::emitir($pem, 'Igreja Teste', 'completo', '2027-01-31');
$dados = Licenca::verificar($token, $publica);
Assert::same(['cliente' => 'Igreja Teste', 'plano' => 'completo', 'expira' => '2027-01-31'], $dados);
Assert::null(Licenca::verificar($token, base64_encode(sodium_crypto_sign_publickey(sodium_crypto_sign_keypair()))), 'outra chave não confere');

Assert::exception(fn () => EmissorDeLicenca::emitir('sem chave', 'X', 'completo', '2027-01-01'), InvalidArgumentException::class);
Assert::exception(fn () => EmissorDeLicenca::emitir($pem, 'X', 'ouro', '2027-01-01'), InvalidArgumentException::class);
Assert::exception(fn () => EmissorDeLicenca::emitir($pem, 'X', 'completo', 'amanhã'), InvalidArgumentException::class);

Assert::same('ativa', AssinaturaService::situacaoDoMercadoPago('authorized'));
Assert::same('suspensa', AssinaturaService::situacaoDoMercadoPago('paused'));
Assert::same('cancelada', AssinaturaService::situacaoDoMercadoPago('cancelled'));
Assert::same('pendente', AssinaturaService::situacaoDoMercadoPago('pending'));
Assert::same('pendente', AssinaturaService::situacaoDoMercadoPago('qualquer coisa'));

Assert::same('2026-07-10', AssinaturaService::novaDataPaga(null, '2026-06-10'));
Assert::same('2026-07-10', AssinaturaService::novaDataPaga('2026-07-10', '2026-06-10'), 'o mesmo aviso repetido não soma de novo');
Assert::same('2026-08-10', AssinaturaService::novaDataPaga('2026-07-10', '2026-07-10'), 'o pagamento seguinte soma um mês');
Assert::same('2026-09-02', AssinaturaService::novaDataPaga('2026-06-01', '2026-08-02'), 'pagamento atrasado conta da data em que foi pago');
Assert::same('2026-02-28', AssinaturaService::novaDataPaga(null, '2026-01-31'), 'fim de mês não pula para março');
Assert::same('2026-07-10', AssinaturaService::novaDataPaga('', '2026-06-10'));

$a = (new Assinatura())->setCliente('Igreja X')->setPlano('rede')->setPagaAte('2026-07-10');
$lic = Licenca::verificar((string) AssinaturaService::licencaDe($a, $pem), $publica);
Assert::same('2026-07-15', $lic['expira'], 'margem de 5 dias');
Assert::same('rede', $lic['plano']);
Assert::null(AssinaturaService::licencaDe((new Assinatura())->setCliente('Y')->setPlano('rede'), $pem), 'nada pago, sem licença');

Assert::same('bloqueada', AssinaturaService::prazo('bloqueada', '2027-12-31', '2026-12-18'), 'bloqueio vale mesmo com mensalidade paga');
Assert::same('sem-pagamento', AssinaturaService::prazo('pendente', null, '2026-12-18'));
Assert::same('vencida', AssinaturaService::prazo('ativa', '2026-12-17', '2026-12-18'));
Assert::same('vencendo', AssinaturaService::prazo('ativa', '2026-12-18', '2026-12-18'), 'vence hoje ainda está vencendo');
Assert::same('vencendo', AssinaturaService::prazo('ativa', '2027-01-02', '2026-12-18'));
Assert::same('em-dia', AssinaturaService::prazo('ativa', '2027-01-03', '2026-12-18'));
Assert::same(
    ['em-dia' => 2, 'vencendo' => 1, 'vencida' => 0, 'sem-pagamento' => 0, 'bloqueada' => 1],
    AssinaturaService::resumo(['em-dia', 'vencendo', 'bloqueada', 'em-dia'])
);

$bloqueada = (new Assinatura())->setCliente('Igreja Teste')->setPlano('completo')->setPagaAte('2027-01-31')->setSituacao('bloqueada');
Assert::null(AssinaturaService::licencaDe($bloqueada, $pem), 'licença bloqueada não é emitida');
Assert::type('string', AssinaturaService::licencaDe($bloqueada->setSituacao('ativa'), $pem));

Assert::same('suspensa', AssinaturaService::grupo('bloqueada', 'bloqueada'));
Assert::same('suspensa', AssinaturaService::grupo('suspensa', 'em-dia'), 'pausada no Mercado Pago conta como suspensa mesmo paga');
Assert::same('suspensa', AssinaturaService::grupo('cancelada', 'vencida'));
Assert::same('pendente', AssinaturaService::grupo('pendente', 'sem-pagamento'));
Assert::same('expirada', AssinaturaService::grupo('ativa', 'vencida'));
Assert::same('vencendo', AssinaturaService::grupo('ativa', 'vencendo'));
Assert::same('ativa', AssinaturaService::grupo('ativa', 'em-dia'));
Assert::true(AssinaturaService::noFiltro('', 'suspensa'), 'sem filtro mostra todas');
Assert::true(AssinaturaService::noFiltro('ativa', 'vencendo'), 'vencendo ainda é ativa');
Assert::false(AssinaturaService::noFiltro('vencendo', 'ativa'));
Assert::false(AssinaturaService::noFiltro('ativa', 'expirada'));

Assert::same('2026-07-15', AssinaturaService::expiraEm('2026-07-10'));
Assert::null(AssinaturaService::expiraEm(null));
Assert::null(AssinaturaService::expiraEm(''));

Assert::same(['Pr. João', '5511987654321'], AssinaturaService::contato(' Pr. João ', '(11) 98765-4321'));
Assert::same([null, null], AssinaturaService::contato('  ', ''));
Assert::exception(fn () => AssinaturaService::contato('Ana', '123'), InvalidArgumentException::class);
Assert::exception(fn () => AssinaturaService::contato(str_repeat('a', 101), ''), InvalidArgumentException::class);
