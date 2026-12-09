<?php

declare(strict_types=1);

use ChurchCRM\Sara\Gabinete\Agenda;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$d = static fn (string $quando): DateTimeImmutable => new DateTimeImmutable($quando);

Assert::same('2026-12-07', Agenda::inicioDaSemana($d('2026-12-09 15:30'))->format('Y-m-d'), 'quarta volta para a segunda');
Assert::same('2026-12-07', Agenda::inicioDaSemana($d('2026-12-07'))->format('Y-m-d'), 'segunda é a própria');
Assert::same('2026-12-07', Agenda::inicioDaSemana($d('2026-12-13 23:00'))->format('Y-m-d'), 'domingo fecha a semana');
Assert::same('00:00', Agenda::inicioDaSemana($d('2026-12-09 15:30'))->format('H:i'));

$dias = Agenda::diasDaSemana($d('2026-12-28'));
Assert::count(7, $dias);
Assert::same('2027-01-03', $dias[6]->format('Y-m-d'), 'a semana atravessa o ano');

Assert::true(Agenda::sobrepoe($d('2026-12-10 19:00'), 60, $d('2026-12-10 19:30'), 90));
Assert::true(Agenda::sobrepoe($d('2026-12-10 19:30'), 30, $d('2026-12-10 19:00'), 120), 'um dentro do outro');
Assert::false(Agenda::sobrepoe($d('2026-12-10 19:00'), 60, $d('2026-12-10 20:00'), 60), 'encostar não é conflito');
Assert::false(Agenda::sobrepoe($d('2026-12-10 20:00'), 60, $d('2026-12-10 19:00'), 60));

Assert::same('2026-12-10 19:00', Agenda::lerHorario('2026-12-10', '19:00')?->format('Y-m-d H:i'));
Assert::null(Agenda::lerHorario('2026-02-30', '19:00'), 'dia que não existe');
Assert::null(Agenda::lerHorario('10/12/2026', '19:00'), 'só ISO');
Assert::null(Agenda::lerHorario('2026-12-10', '24:00'));
Assert::null(Agenda::lerHorario('2026-12-10', ''));

Assert::same(60, Agenda::duracao(''));
Assert::same(60, Agenda::duracao(null));
Assert::same(15, Agenda::duracao('5'));
Assert::same(240, Agenda::duracao('600'));
Assert::same(90, Agenda::duracao('90'));
