<?php

declare(strict_types=1);

use ChurchCRM\Sara\Pesquisa\ResultadosDoQuestionario as R;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same(['de' => '2026-01-01', 'ate' => '2026-02-01', 'quem' => R::IDENTIFICADAS], R::normalizarFiltro(['de' => '2026-02-01', 'ate' => '2026-01-01', 'quem' => 'identificadas']));
Assert::same(['de' => '', 'ate' => '', 'quem' => R::TODAS], R::normalizarFiltro(['de' => '01/02/2026', 'quem' => 'outra']));

$perguntas = [
    ['id' => 'u', 'tipo' => 'unica', 'titulo' => 'Tempo', 'opcoes' => ['Pouco', 'Muito']],
    ['id' => 'm', 'tipo' => 'multipla', 'titulo' => 'Áreas', 'opcoes' => ['Louvor', 'Mídia']],
    ['id' => 'e', 'tipo' => 'escala', 'titulo' => 'Acolhimento', 'opcoes' => []],
    ['id' => 'n', 'tipo' => 'nps', 'titulo' => 'Recomenda', 'opcoes' => []],
    ['id' => 't', 'tipo' => 'texto', 'titulo' => 'Profissão', 'opcoes' => []],
    ['id' => 'p', 'tipo' => 'paragrafo', 'titulo' => 'Comentário', 'opcoes' => []],
    ['id' => 'd', 'tipo' => 'data', 'titulo' => 'Batismo', 'opcoes' => []],
];
$respostas = [
    ['em' => '2026-03-01 10:00:00', 'respostas' => ['u' => 'Pouco', 'm' => ['Louvor', 'Teatro'], 'e' => 5, 'n' => 10, 't' => 'Professora', 'p' => 'Primeiro', 'd' => '2015-03-08']],
    ['em' => '2026-03-02 11:30:00', 'respostas' => ['u' => 'Muito', 'm' => ['Louvor'], 'e' => 3, 'n' => 9, 't' => ' professora ', 'p' => 'Segundo']],
    ['em' => '2026-03-03 09:00:00', 'respostas' => ['u' => 'Muito', 'm' => [], 'e' => 4, 'n' => 5, 't' => 'Motorista']],
    ['em' => '2026-03-04 09:00:00', 'respostas' => ['n' => 7, 't' => '']],
];
$resumo = array_column(R::resumir($perguntas, $respostas), null, 'id');

Assert::same(3, $resumo['u']['respondentes']);
Assert::same([['texto' => 'Pouco', 'total' => 1, 'pct' => 33, 'removida' => false], ['texto' => 'Muito', 'total' => 2, 'pct' => 67, 'removida' => false]], $resumo['u']['opcoes']);

Assert::same(2, $resumo['m']['respondentes']);
Assert::same(['Louvor', 'Mídia', 'Teatro'], array_column($resumo['m']['opcoes'], 'texto'));
Assert::same([100, 0, 50], array_column($resumo['m']['opcoes'], 'pct'));
Assert::same([false, false, true], array_column($resumo['m']['opcoes'], 'removida'));

Assert::same(4.0, $resumo['e']['media']);
Assert::same(['1', '2', '3', '4', '5'], array_column($resumo['e']['opcoes'], 'texto'));

Assert::same(4, $resumo['n']['respondentes']);
Assert::same(25, $resumo['n']['indice']);
Assert::same(['total' => 2, 'pct' => 50], $resumo['n']['grupos']['promotores']);
Assert::same(['total' => 1, 'pct' => 25], $resumo['n']['grupos']['neutros']);
Assert::same(['total' => 1, 'pct' => 25], $resumo['n']['grupos']['detratores']);
Assert::count(11, $resumo['n']['opcoes']);
Assert::same(7.8, $resumo['n']['media']);

Assert::same([['texto' => 'Professora', 'total' => 2, 'pct' => 67, 'removida' => false], ['texto' => 'Motorista', 'total' => 1, 'pct' => 33, 'removida' => false]], $resumo['t']['opcoes']);
Assert::same(0, $resumo['t']['outras']);

Assert::same([['texto' => 'Segundo', 'em' => '02/03/2026 11:30:00'], ['texto' => 'Primeiro', 'em' => '01/03/2026 10:00:00']], $resumo['p']['textos']);
Assert::same('08/03/2015', $resumo['d']['textos'][0]['texto']);

$muitas = [];
for ($i = 1; $i <= 13; $i++) {
    $muitas[] = ['em' => '2026-03-01', 'respostas' => ['t' => 'Profissão ' . $i]];
}
$texto = R::resumir([$perguntas[4]], $muitas)[0];
Assert::count(R::MAIS_COMUNS, $texto['opcoes']);
Assert::same(3, $texto['outras']);

$linhas = R::linhas($perguntas, [['em' => '01/03/2026 10:00', 'nome' => 'Ana', 'email' => '', 'telefone' => '', 'respostas' => $respostas[0]['respostas']]]);
Assert::same(['Enviada em', 'Nome', 'E-mail', 'Telefone', 'Tempo', 'Áreas', 'Acolhimento', 'Recomenda', 'Profissão', 'Comentário', 'Batismo'], $linhas[0]);
Assert::same(['01/03/2026 10:00', 'Ana', '', '', 'Pouco', 'Louvor | Teatro', '5', '10', 'Professora', 'Primeiro', '08/03/2015'], $linhas[1]);

$csv = R::csv([['a', '=SOMA(1)', '+1', '-2', '@x', "linha\r\num", 'diz "oi"']]);
Assert::same("\u{FEFF}\"a\";\"'=SOMA(1)\";\"'+1\";\"'-2\";\"'@x\";\"linha\num\";\"diz \"\"oi\"\"\"\r\n", $csv);
