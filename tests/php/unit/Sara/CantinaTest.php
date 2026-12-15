<?php

declare(strict_types=1);

use ChurchCRM\Sara\Cantina\CantinaService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same('12.50', CantinaService::preco('12,50'));
Assert::same('7.00', CantinaService::preco('7'));
Assert::same('1250.00', CantinaService::preco('R$ 1.250,00'));
Assert::same('4.50', CantinaService::preco('4.50'));
Assert::same('4.50', CantinaService::preco(' 4,5 '));
Assert::same('1250.00', CantinaService::preco('1.250'));
Assert::null(CantinaService::preco(''));
Assert::null(CantinaService::preco('abc'));
Assert::null(CantinaService::preco('-3'));
Assert::null(CantinaService::preco('1,234'));
Assert::null(CantinaService::preco('999999999'));

Assert::same(7, count(CantinaService::dias()));
Assert::same(['1', '2', '3', '4', '5', '6', '7'], array_map('strval', array_keys(CantinaService::dias())));

use ChurchCRM\Sara\Cantina\DiaDaCantina;
use ChurchCRM\Sara\Cantina\VendaDaCantina;

Assert::same(1, DiaDaCantina::diaDaSemana(new DateTimeImmutable('2026-12-14')), 'segunda');
Assert::same(7, DiaDaCantina::diaDaSemana(new DateTimeImmutable('2026-12-20')), 'domingo');
Assert::same(3, DiaDaCantina::diaDaSemana(new DateTimeImmutable('2026-12-16')), 'quarta');

Assert::same(0, VendaDaCantina::totalEmCentavos([]));
Assert::same(2550, VendaDaCantina::totalEmCentavos([['quantidade' => 2, 'preco' => '5.50'], ['quantidade' => 1, 'preco' => '14.50']]));
Assert::same(1010, VendaDaCantina::totalEmCentavos([['quantidade' => 10, 'preco' => '1.01']]));
Assert::same('25.50', VendaDaCantina::centavos(2550));
Assert::same(['dinheiro', 'pix', 'cartao', 'fiado'], array_keys(VendaDaCantina::formas()));
Assert::same(['vendas' => 0, 'total' => 0, 'dinheiro' => 0, 'pix' => 0, 'cartao' => 0, 'fiado' => 0], VendaDaCantina::resumo([]));

use ChurchCRM\Sara\Cantina\FiadoDaCantina;

$contas = FiadoDaCantina::saldos(
    [
        ['cliente' => 'Maria Silva', 'centavos' => 1000, 'vendaId' => 1],
        ['cliente' => 'João', 'centavos' => 500, 'vendaId' => 2],
        ['cliente' => ' maria  silva ', 'centavos' => 250, 'vendaId' => 3],
    ],
    [['cliente' => 'MARIA SILVA', 'centavos' => 400]]
);
Assert::same(2, count($contas));
Assert::same(1250, $contas['maria silva']['devido']);
Assert::same(850, $contas['maria silva']['saldo']);
Assert::same(3, $contas['maria silva']['ultimaVendaId']);
Assert::same(500, $contas['joão']['saldo']);

Assert::same('5511912345678', FiadoDaCantina::normalizarTelefone('(11) 91234-5678'));
Assert::same('551132345678', FiadoDaCantina::normalizarTelefone('11 3234-5678'));
Assert::same('5511912345678', FiadoDaCantina::normalizarTelefone('+55 11 91234 5678'));
Assert::null(FiadoDaCantina::normalizarTelefone(''));
Assert::exception(static fn () => FiadoDaCantina::normalizarTelefone('1234'), InvalidArgumentException::class);

Assert::same('Olá Ana, deve R$ 10,00', FiadoDaCantina::montarMensagem('Olá {nome}, deve R$ {valor}', ['nome' => 'Ana', 'valor' => '10,00']));
Assert::same('x {desconhecido}', FiadoDaCantina::montarMensagem('x {desconhecido}', ['nome' => 'Ana']));
Assert::same('https://wa.me/5511912345678?text=Ol%C3%A1%20Ana%0ASAIR', FiadoDaCantina::linkWhatsApp('5511912345678', "Olá Ana\nSAIR"));

Assert::same('preparo', VendaDaCantina::proximoStatus('retirada', 'novo'));
Assert::same('entregue', VendaDaCantina::proximoStatus('retirada', 'pronto'));
Assert::same('saiu', VendaDaCantina::proximoStatus('entrega', 'pronto'));
Assert::same('entregue', VendaDaCantina::proximoStatus('entrega', 'saiu'));
Assert::null(VendaDaCantina::proximoStatus('entrega', 'entregue'));
Assert::null(VendaDaCantina::proximoStatus('balcao', 'entregue'));
Assert::null(VendaDaCantina::proximoStatus('retirada', 'invalido'));

use ChurchCRM\Sara\Cantina\RelatorioDaCantina;

$rel = RelatorioDaCantina::agregar([
    ['dia' => '2026-05-02', 'equipe' => 'Jovens', 'forma' => 'pix', 'totalCentavos' => 2500, 'cancelada' => false, 'itens' => [
        ['nome' => 'Pastel', 'quantidade' => 2, 'precoCentavos' => 1000], ['nome' => 'Suco', 'quantidade' => 1, 'precoCentavos' => 500],
    ]],
    ['dia' => '2026-05-02', 'equipe' => 'Jovens', 'forma' => 'fiado', 'totalCentavos' => 1000, 'cancelada' => false, 'itens' => [
        ['nome' => 'Pastel', 'quantidade' => 1, 'precoCentavos' => 1000],
    ]],
    ['dia' => '2026-05-09', 'equipe' => 'Casais', 'forma' => 'dinheiro', 'totalCentavos' => 500, 'cancelada' => false, 'itens' => [
        ['nome' => 'Suco', 'quantidade' => 1, 'precoCentavos' => 500],
    ]],
    ['dia' => '2026-05-09', 'equipe' => 'Casais', 'forma' => 'pix', 'totalCentavos' => 9900, 'cancelada' => true, 'itens' => [
        ['nome' => 'Bolo', 'quantidade' => 9, 'precoCentavos' => 1100],
    ]],
]);
Assert::same(3, $rel['vendas']);
Assert::same(4000, $rel['total']);
Assert::same(['nome' => 'Pastel', 'quantidade' => 3, 'total' => 3000], $rel['porProduto'][0]);
Assert::same(2, count($rel['porProduto']));
Assert::same('Jovens', $rel['porEquipe'][0]['equipe']);
Assert::same(3500, $rel['porEquipe'][0]['total']);
Assert::same(['pix' => 2500, 'fiado' => 1000, 'dinheiro' => 500], $rel['porForma']);
Assert::same(['2026-05-02', '2026-05-09'], array_column($rel['porDia'], 'dia'));
Assert::same(0, RelatorioDaCantina::agregar([])['vendas']);
