<?php

declare(strict_types=1);

use ChurchCRM\Sara\Revisao\LogisticaDaRevisaoService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$quartos = [
    10 => ['publico' => 'masculino', 'livres' => 1],
    20 => ['publico' => 'feminino', 'livres' => 2],
    30 => ['publico' => 'misto', 'livres' => 1],
];

Assert::same([1 => 10, 2 => 20, 3 => 20], LogisticaDaRevisaoService::distribuir([1 => 'masculino', 2 => 'feminino', 3 => 'feminino'], $quartos), 'cada um no quarto do seu público');
Assert::same([1 => 10, 2 => 30], LogisticaDaRevisaoService::distribuir([1 => 'masculino', 2 => 'masculino'], $quartos), 'quarto de homens cheio, vai para o misto');
Assert::same([1 => 30], LogisticaDaRevisaoService::distribuir([1 => ''], $quartos), 'sem sexo informado, só no misto');
Assert::same([1 => 10, 2 => 30], LogisticaDaRevisaoService::distribuir([1 => 'masculino', 2 => 'masculino', 3 => 'masculino'], $quartos), 'quem não cabe fica de fora');
Assert::same([], LogisticaDaRevisaoService::distribuir([1 => 'feminino'], [10 => ['publico' => 'masculino', 'livres' => 5]]), 'mulher não vai para quarto de homens');
Assert::same([], LogisticaDaRevisaoService::distribuir([1 => 'masculino'], [30 => ['publico' => 'misto', 'livres' => 0]]));

Assert::same('', LogisticaDaRevisaoService::sexoDa(null));
Assert::same('Carona', LogisticaDaRevisaoService::nomeDoTransporte('carona'));
Assert::same('Não definido', LogisticaDaRevisaoService::nomeDoTransporte(''));
