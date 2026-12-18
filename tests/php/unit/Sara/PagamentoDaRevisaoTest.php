<?php

declare(strict_types=1);

use ChurchCRM\Sara\Revisao\PagamentoDaRevisaoService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same(['valor' => 0.0, 'pago' => 0.0, 'falta' => 0.0, 'quitado' => true], PagamentoDaRevisaoService::situacao(null, []), 'grátis já está quitado');
Assert::same(['valor' => 350.0, 'pago' => 0.0, 'falta' => 350.0, 'quitado' => false], PagamentoDaRevisaoService::situacao(350.0, []));
Assert::same(['valor' => 350.0, 'pago' => 150.1, 'falta' => 199.9, 'quitado' => false], PagamentoDaRevisaoService::situacao(350.0, [100.0, 50.1]), 'sinal e parcela somam');
Assert::same(['valor' => 350.0, 'pago' => 400.0, 'falta' => 0.0, 'quitado' => true], PagamentoDaRevisaoService::situacao(350.0, [400.0]), 'pagar a mais quita e não fica negativo');

Assert::same(200.0, PagamentoDaRevisaoService::valorAPagar('', 200.0), 'em branco paga tudo');
Assert::same(50.0, PagamentoDaRevisaoService::valorAPagar('50', 200.0));
Assert::same(75.5, PagamentoDaRevisaoService::valorAPagar('75,50', 200.0), 'aceita vírgula');
Assert::same(0.5, PagamentoDaRevisaoService::valorAPagar('0,50', 0.5), 'quando falta menos que o mínimo, paga o que falta');
Assert::exception(static fn () => PagamentoDaRevisaoService::valorAPagar('250', 200.0), InvalidArgumentException::class);
Assert::exception(static fn () => PagamentoDaRevisaoService::valorAPagar('0,50', 200.0), InvalidArgumentException::class);
Assert::exception(static fn () => PagamentoDaRevisaoService::valorAPagar('abc', 200.0), InvalidArgumentException::class);
Assert::exception(static fn () => PagamentoDaRevisaoService::valorAPagar('', 0.0), InvalidArgumentException::class);

Assert::same('1.234,50', PagamentoDaRevisaoService::reais(1234.5));
Assert::same('Transferência', PagamentoDaRevisaoService::nomeDaForma('transferencia'));
