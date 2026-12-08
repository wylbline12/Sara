<?php

declare(strict_types=1);

use ChurchCRM\Sara\Escala\Configuracao;
use ChurchCRM\Sara\Escala\Conflito;
use ChurchCRM\Sara\Escala\MotorDeConflitos;
use ChurchCRM\Sara\Escala\PeriodoIndisponivel;
use ChurchCRM\Sara\Escala\Servico;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$motor = new MotorDeConflitos([]);
$todas = new MotorDeConflitos(null, null);

function servico(string $inicio, ?string $fim, int $ministerio = 1, int $ocorrencia = 0, ?int $evento = null): Servico
{
    $data = new DateTimeImmutable(substr($inicio, 0, 10));
    static $seq = 100;

    return new Servico(
        $data,
        $fim === null ? null : new DateTimeImmutable($inicio),
        $fim === null ? null : new DateTimeImmutable($fim),
        $ministerio,
        "M$ministerio $inicio",
        $evento,
        $ocorrencia ?: $seq++,
    );
}

function regras(array $conflitos): array
{
    return array_map(static fn (Conflito $c): string => $c->regra . ':' . $c->severidade, $conflitos);
}

$config = new Configuracao();

// Sobreposição de horário entre ministérios bloqueia; sem horário é só alerta no mesmo dia.
$louvor = servico('2026-12-13 18:00', '2026-12-13 20:00', 1);
$infantil = servico('2026-12-13 19:00', '2026-12-13 21:00', 2);
Assert::same(['sobreposicao:bloqueio'], regras($todas->avaliar($infantil, [$louvor], [], $config)));
Assert::same(['sobreposicao:alerta'], regras($todas->avaliar(servico('2026-12-13', null, 2), [servico('2026-12-13', null, 1)], [], $config)));
Assert::same([], regras($todas->avaliar(servico('2026-12-13 20:30', '2026-12-13 22:00', 2), [$louvor], [], $config)), 'sem sobreposição e intervalo acima de 30 min');

// A mesma ocorrência em outra posição não é conflito (já permitido pelo módulo).
Assert::same([], regras($todas->avaliar(servico('2026-12-13 18:00', '2026-12-13 20:00', 1, 7), [servico('2026-12-13 18:00', '2026-12-13 20:00', 1, 7)], [], $config)));

// Intervalo mínimo.
Assert::same(['intervalo_minimo:alerta'], regras($todas->avaliar(servico('2026-12-13 20:10', '2026-12-13 21:00', 2), [$louvor], [], $config)));

// Indisponibilidade: período, semanal, mensal, e com horas.
$domingo = servico('2026-12-13 09:00', '2026-12-13 11:00');
Assert::same(['indisponibilidade:bloqueio'], regras($todas->avaliar($domingo, [], [new PeriodoIndisponivel('periodo', '2026-12-10', '2026-12-20', motivo: 'viagem')], $config)));
Assert::same([], regras($todas->avaliar($domingo, [], [new PeriodoIndisponivel('periodo', '2026-12-14', '2026-12-20')], $config)));
Assert::same(['indisponibilidade:bloqueio'], regras($todas->avaliar($domingo, [], [new PeriodoIndisponivel('semanal', diaSemana: 0)], $config)));
Assert::same(['indisponibilidade:bloqueio'], regras($todas->avaliar($domingo, [], [new PeriodoIndisponivel('mensal', diaSemana: 0, ordem: 2)], $config)), '13/12/2026 é o 2º domingo');
Assert::same([], regras($todas->avaliar($domingo, [], [new PeriodoIndisponivel('mensal', diaSemana: 0, ordem: 1)], $config)));
Assert::true((new PeriodoIndisponivel('mensal', diaSemana: 0, ordem: 5))->vale(servico('2026-12-27', null)), 'último domingo');
Assert::same([], regras($todas->avaliar($domingo, [], [new PeriodoIndisponivel('semanal', diaSemana: 0, horaInicio: '18:00:00', horaFim: '22:00:00')], $config)), 'só à noite');
Assert::same('toda quarta-feira, das 19:00 às 22:00 (faculdade)', (new PeriodoIndisponivel('semanal', diaSemana: 3, horaInicio: '19:00:00', horaFim: '22:00:00', motivo: 'faculdade'))->descricao());
Assert::same('no 1º domingo do mês', (new PeriodoIndisponivel('mensal', diaSemana: 0, ordem: 1))->descricao());

// Limite mensal, global ou só do ministério.
$mes = [servico('2026-12-06', null, 2), servico('2026-12-13', null, 3), servico('2026-12-20', null, 1), servico('2026-12-27', null, 1)];
Assert::contains('limite_mensal:alerta', regras($todas->avaliar(servico('2026-12-30', null, 1), $mes, [], $config)));
$doMinisterio = new Configuracao(['limite_mensal' => ['ativa' => true, 'severidade' => 'alerta', 'valor' => 2, 'doMinisterio' => true]]);
Assert::same(['limite_mensal:alerta'], regras($todas->avaliar(servico('2026-12-30', null, 1), $mes, [], $doMinisterio)));
Assert::same([], regras($todas->avaliar(servico('2026-12-30', null, 4), $mes, [], $doMinisterio)), 'outro ministério não conta');

// Semanas seguidas, contando para trás e para frente.
$seguidas = [servico('2026-11-22', null), servico('2026-11-29', null), servico('2026-12-06', null), servico('2026-12-20', null)];
$soConsecutivas = new Configuracao(['consecutivas' => ['ativa' => true, 'severidade' => 'alerta', 'valor' => 4]]);
$c = $todas->avaliar(servico('2026-12-13', null), $seguidas, [], $soConsecutivas);
Assert::same(['consecutivas:alerta'], regras($c));
Assert::contains('5 semanas', $c[0]->mensagem);

// Exclusividade entre ministérios no mesmo culto.
$exclusivos = new Configuracao(['exclusividade' => ['ativa' => true, 'severidade' => 'bloqueio', 'valor' => null]], [[1, 5]]);
Assert::same(['exclusividade:bloqueio'], regras($todas->avaliar(servico('2026-12-13 18:00', '2026-12-13 20:00', 5, 0, 9), [servico('2026-12-13 17:00', '2026-12-13 21:00', 1, 0, 9)], [], $exclusivos)));
Assert::same([], regras($todas->avaliar(servico('2026-12-13 09:00', '2026-12-13 11:00', 5, 0, 8), [servico('2026-12-13 18:00', '2026-12-13 20:00', 1, 0, 9)], [], $exclusivos)), 'cultos diferentes');

// Regra desligada e severidade ajustada.
$desligada = new Configuracao(['sobreposicao' => ['ativa' => false, 'severidade' => 'bloqueio', 'valor' => null]]);
Assert::same([], regras($todas->avaliar($infantil, [$louvor], [], $desligada)));
$branda = new Configuracao(['sobreposicao' => ['ativa' => true, 'severidade' => 'alerta', 'valor' => null]]);
Assert::same(['sobreposicao:alerta'], regras($todas->avaliar($infantil, [$louvor], [], $branda)));

// Só os bloqueios recusam a escalação.
$misto = [new Conflito('a', 'alerta', 'x'), new Conflito('b', 'bloqueio', 'y')];
Assert::same(['b'], array_map(static fn (Conflito $c): string => $c->regra, MotorDeConflitos::bloqueios($misto)));
Assert::same([], $motor->avaliar($infantil, [$louvor], [], $config), 'motor sem regras não acusa nada');
