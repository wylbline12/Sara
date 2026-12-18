<?php

declare(strict_types=1);

use ChurchCRM\Sara\Revisao\IndicadoresDaRevisaoService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same(
    ['indicado' => 4, 'contato' => 3, 'convidado' => 2, 'decidiu' => 1, 'ficha' => 1, 'inscrito' => 1],
    IndicadoresDaRevisaoService::alcancados(['indicado', 'contato', 'convidado', 'inscrito', 'desconhecida']),
    'quem está numa etapa passou pelas anteriores'
);
Assert::same(array_fill_keys(['indicado', 'contato', 'convidado', 'decidiu', 'ficha', 'inscrito'], 0), IndicadoresDaRevisaoService::alcancados([]));

Assert::same(25, IndicadoresDaRevisaoService::taxa(1, 4));
Assert::same(67, IndicadoresDaRevisaoService::taxa(2, 3));
Assert::null(IndicadoresDaRevisaoService::taxa(0, 0), 'sem base, sem taxa');

// pastor 1 com os líderes 2 e 3; 2 tem 4, que tem 5; 3 tem 6.
$filhos = [1 => [2, 3], 2 => [4], 4 => [5], 3 => [6]];
Assert::same([2 => 2, 4 => 2, 5 => 2, 3 => 3, 6 => 3], IndicadoresDaRevisaoService::redePorPessoa($filhos, [2, 3]), 'cada um na rede de quem a encabeça');
Assert::same([2, 3], IndicadoresDaRevisaoService::cabecas($filhos, [1], 1), 'o pastor vê as redes dos seus discípulos');
Assert::same([4], IndicadoresDaRevisaoService::cabecas($filhos, [1], 2), 'o líder vê as redes abaixo dele');
Assert::same([2, 3], IndicadoresDaRevisaoService::cabecas($filhos, [1], 99), 'quem não tem discípulos vê as redes do topo');
Assert::same([], IndicadoresDaRevisaoService::cabecas([], [], 99));
