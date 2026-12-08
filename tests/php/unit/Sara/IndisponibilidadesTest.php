<?php

declare(strict_types=1);

use ChurchCRM\Sara\Escala\Indisponibilidades;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

const HOJE = '2026-12-08';

$erro = static fn (array $dados): string => Assert::exception(
    static fn () => Indisponibilidades::validar($dados, HOJE),
    \InvalidArgumentException::class
)->getMessage();

// Semanal: só o dia da semana; datas e ordem ficam de fora.
$v = Indisponibilidades::validar(['tipo' => 'semanal', 'diaSemana' => '3', 'ordem' => '2', 'motivo' => '  Faculdade  ']);
Assert::same('semanal', $v['tipo']);
Assert::same(3, $v['diaSemana']);
Assert::null($v['ordem']);
Assert::null($v['dataInicio']);
Assert::same('Faculdade', $v['motivo']);

// Mensal precisa da semana; 5 é a última.
Assert::same(5, Indisponibilidades::validar(['tipo' => 'mensal', 'diaSemana' => 0, 'ordem' => 5])['ordem']);
Assert::same('Escolha a semana do mês.', $erro(['tipo' => 'mensal', 'diaSemana' => 0]));
Assert::same('Escolha a semana do mês.', $erro(['tipo' => 'mensal', 'diaSemana' => 0, 'ordem' => 6]));
Assert::same('Escolha o dia da semana.', $erro(['tipo' => 'semanal', 'diaSemana' => 7]));
Assert::same('Escolha o dia da semana.', $erro(['tipo' => 'semanal']));
Assert::same('Escolha se é um período, toda semana ou uma semana do mês.', $erro(['tipo' => 'sempre']));

// Horas: as duas ou nenhuma, a final depois da inicial, gravadas com segundos.
$v = Indisponibilidades::validar(['tipo' => 'semanal', 'diaSemana' => 0, 'horaInicio' => '18:00', 'horaFim' => '21:30']);
Assert::same(['18:00:00', '21:30:00'], [$v['horaInicio'], $v['horaFim']]);
Assert::same('Informe as duas horas, ou nenhuma para o dia todo.', $erro(['tipo' => 'semanal', 'diaSemana' => 0, 'horaInicio' => '18:00']));
Assert::same('A hora final precisa ser depois da inicial.', $erro(['tipo' => 'semanal', 'diaSemana' => 0, 'horaInicio' => '21:00', 'horaFim' => '18:00']));
Assert::same('Hora inválida.', $erro(['tipo' => 'semanal', 'diaSemana' => 0, 'horaInicio' => '25:00', 'horaFim' => '26:00']));

// Período: início obrigatório, fim igual ao início quando falta, nada no passado.
$v = Indisponibilidades::validar(['tipo' => 'periodo', 'dataInicio' => '2099-03-01'], HOJE);
Assert::same(['2099-03-01', '2099-03-01'], [$v['dataInicio'], $v['dataFim']]);
Assert::null($v['diaSemana']);
Assert::same('Informe a data de início.', $erro(['tipo' => 'periodo']));
Assert::same('Esse período já passou.', $erro(['tipo' => 'periodo', 'dataInicio' => '2001-01-01', 'dataFim' => '2001-01-05']));
Assert::same('A data final vem antes da inicial.', $erro(['tipo' => 'periodo', 'dataInicio' => '2099-03-10', 'dataFim' => '2099-03-01']));
Assert::same('Data inválida.', $erro(['tipo' => 'periodo', 'dataInicio' => '10/03/2099']));

// Motivo longo é cortado, não recusado.
Assert::same(255, mb_strlen(Indisponibilidades::validar(['tipo' => 'semanal', 'diaSemana' => 1, 'motivo' => str_repeat('é', 300)])['motivo']));
