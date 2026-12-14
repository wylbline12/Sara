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

Assert::same(1, DiaDaCantina::diaDaSemana(new DateTimeImmutable('2026-12-14')), 'segunda');
Assert::same(7, DiaDaCantina::diaDaSemana(new DateTimeImmutable('2026-12-20')), 'domingo');
Assert::same(3, DiaDaCantina::diaDaSemana(new DateTimeImmutable('2026-12-16')), 'quarta');
