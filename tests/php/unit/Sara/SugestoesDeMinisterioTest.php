<?php

declare(strict_types=1);

use ChurchCRM\Sara\Pesquisa\QuestionarioService;
use ChurchCRM\Sara\Pesquisa\SugestoesDeMinisterio;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$perguntas = QuestionarioService::normalizarPerguntas([
    ['id' => 'serve', 'tipo' => 'unica', 'titulo' => 'Quer servir?', 'opcoes' => ['Sim', 'Não'], 'ministerios' => ['Sim' => '5', 'Talvez' => 6]],
    ['id' => 'areas', 'tipo' => 'multipla', 'titulo' => 'Onde?', 'opcoes' => ['Louvor', 'Infantil', 'Mídia'], 'ministerios' => ['Louvor' => 7, 'Infantil' => 8, 'Mídia' => 0]],
    ['id' => 'obs', 'tipo' => 'texto', 'titulo' => 'Algo mais?', 'ministerios' => ['x' => 9]],
]);
Assert::same(['Sim' => 5], $perguntas[0]['ministerios']);
Assert::same(['Louvor' => 7, 'Infantil' => 8], $perguntas[1]['ministerios']);
Assert::same([], $perguntas[2]['ministerios']);

Assert::same([5, 7, 8], SugestoesDeMinisterio::ministeriosMarcados($perguntas, ['serve' => 'Sim', 'areas' => ['Louvor', 'Infantil', 'Mídia'], 'obs' => 'x']));
Assert::same([7], SugestoesDeMinisterio::ministeriosMarcados($perguntas, ['serve' => 'Não', 'areas' => ['Louvor']]));
Assert::same([], SugestoesDeMinisterio::ministeriosMarcados($perguntas, []));
Assert::same([5], SugestoesDeMinisterio::ministeriosMarcados(
    [['id' => 'a', 'ministerios' => ['Sim' => 5]], ['id' => 'b', 'ministerios' => ['Sim' => 5]]],
    ['a' => 'Sim', 'b' => ['Sim']]
));
