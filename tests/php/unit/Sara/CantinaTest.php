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
