<?php

declare(strict_types=1);

use ChurchCRM\Sara\Revisao\RevisaoDeVidasService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same('convidado', RevisaoDeVidasService::etapaAnterior('decidiu'), 'ordem do funil');
Assert::same('ficha', RevisaoDeVidasService::proximaEtapa('decidiu'));
Assert::null(RevisaoDeVidasService::proximaEtapa('inscrito'), 'inscrito é a última etapa');
Assert::same('contato', RevisaoDeVidasService::etapaAnterior('convidado'));
Assert::null(RevisaoDeVidasService::etapaAnterior('indicado'));
Assert::null(RevisaoDeVidasService::proximaEtapa('desconhecida'));

$hoje = '2026-12-18';
Assert::same(['chave' => 'etapa-indicado', 'titulo' => 'Fazer o primeiro contato', 'vence' => '2026-12-20'], RevisaoDeVidasService::tarefaDaEtapa('indicado', $hoje, '2027-03-10'));
Assert::same('2027-03-07', RevisaoDeVidasService::tarefaDaEtapa('inscrito', $hoje, '2027-03-10')['vence'], 'lembrar do que levar três dias antes');
Assert::same($hoje, RevisaoDeVidasService::tarefaDaEtapa('inscrito', $hoje, '2026-12-19')['vence'], 'não cria tarefa no passado');
Assert::null(RevisaoDeVidasService::tarefaDaEtapa('desconhecida', $hoje, '2027-03-10'));

$evento = ['inicio' => '2027-03-10', 'fim' => '2027-03-12'];
$parado = ['etapa' => 'convidado', 'desistiu' => false, 'atualizadoEm' => '2026-12-01'];
$chaves = array_column(RevisaoDeVidasService::lembretes($parado, $evento, $hoje), 'chave');
Assert::same(['parado-convidado-2026-12-01'], array_values(array_filter($chaves, static fn (string $c): bool => str_starts_with($c, 'parado-'))));
Assert::same([], RevisaoDeVidasService::lembretes(array_merge($parado, ['desistiu' => true]), $evento, $hoje), 'quem desistiu não recebe lembrete');

$ultima = RevisaoDeVidasService::lembretes(['etapa' => 'contato', 'desistiu' => false, 'atualizadoEm' => $hoje], $evento, '2027-02-28');
Assert::contains('ultima-chamada', array_column($ultima, 'chave'), 'última chamada nos 14 dias antes');
$longe = RevisaoDeVidasService::lembretes(['etapa' => 'contato', 'desistiu' => false, 'atualizadoEm' => $hoje], $evento, '2026-12-18');
Assert::notContains('ultima-chamada', array_column($longe, 'chave'));

$inscrito = ['etapa' => 'inscrito', 'desistiu' => false, 'atualizadoEm' => $hoje];
Assert::contains('vespera', array_column(RevisaoDeVidasService::lembretes($inscrito, $evento, '2027-03-08'), 'chave'));
Assert::contains('pos-encontro', array_column(RevisaoDeVidasService::lembretes($inscrito, $evento, '2027-03-14'), 'chave'));
Assert::notContains('ultima-chamada', array_column(RevisaoDeVidasService::lembretes($inscrito, $evento, '2027-02-28'), 'chave'), 'inscrito não recebe última chamada');

Assert::same('atrasada', RevisaoDeVidasService::situacaoDaTarefa('2026-12-17', false, $hoje));
Assert::same('hoje', RevisaoDeVidasService::situacaoDaTarefa($hoje, false, $hoje));
Assert::same('proxima', RevisaoDeVidasService::situacaoDaTarefa('2026-12-20', false, $hoje));
Assert::same('concluida', RevisaoDeVidasService::situacaoDaTarefa('2026-12-01', true, $hoje));

Assert::null(RevisaoDeVidasService::vagasRestantes(null, 40), 'sem limite de vagas');
Assert::same(3, RevisaoDeVidasService::vagasRestantes(10, 7));
Assert::same(0, RevisaoDeVidasService::vagasRestantes(5, 9), 'nunca negativo');

$resumo = RevisaoDeVidasService::resumirPorLider([
    ['lider' => 7, 'etapa' => 'contato', 'desistiu' => false, 'atrasadas' => 1],
    ['lider' => 7, 'etapa' => 'inscrito', 'desistiu' => false, 'atrasadas' => 0],
    ['lider' => 7, 'etapa' => 'convidado', 'desistiu' => true, 'atrasadas' => 2],
    ['lider' => 9, 'etapa' => 'contato', 'desistiu' => false, 'atrasadas' => 0],
    ['lider' => null, 'etapa' => 'indicado', 'desistiu' => false, 'atrasadas' => 0],
]);
Assert::same([7, 9, 0], array_keys($resumo), 'um resumo por líder, sem líder na chave 0');
Assert::same(1, $resumo[7]['etapas']['contato']);
Assert::same(1, $resumo[7]['etapas']['inscrito']);
Assert::same(0, $resumo[7]['etapas']['convidado'], 'quem desistiu não conta na etapa');
Assert::same(2, $resumo[7]['total']);
Assert::same(1, $resumo[7]['desistiram']);
Assert::same(3, $resumo[7]['atrasadas'], 'tarefas atrasadas somam também as de quem desistiu');
Assert::same(1, $resumo[0]['etapas']['indicado']);
Assert::same([], RevisaoDeVidasService::resumirPorLider([]));
