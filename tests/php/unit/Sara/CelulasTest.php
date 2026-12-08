<?php

declare(strict_types=1);

use ChurchCRM\Sara\Celulas\CelulaService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

// 2026-12-08 é uma terça-feira.
$terca = new DateTimeImmutable('2026-12-08 15:30');

Assert::same('2026-12-08', CelulaService::ultimoEncontro(2, $terca)->format('Y-m-d'));
Assert::same('2026-12-07', CelulaService::ultimoEncontro(1, $terca)->format('Y-m-d'));
Assert::same('2026-12-03', CelulaService::ultimoEncontro(4, $terca)->format('Y-m-d'));
Assert::same('2026-12-06', CelulaService::ultimoEncontro(7, $terca)->format('Y-m-d'));

// O encontro de hoje ainda pode não ter acontecido: o devido é o da semana passada.
Assert::same('2026-12-01', CelulaService::encontroDevido(2, $terca)->format('Y-m-d'));
Assert::same('2026-12-07', CelulaService::encontroDevido(1, $terca)->format('Y-m-d'));

$antiga = new DateTimeImmutable('2026-10-01');
Assert::same('pendente', CelulaService::situacaoDaSemana(4, null, $antiga, $terca));
Assert::same('em-dia', CelulaService::situacaoDaSemana(4, new DateTimeImmutable('2026-12-03'), $antiga, $terca));
Assert::same('em-dia', CelulaService::situacaoDaSemana(4, new DateTimeImmutable('2026-11-28'), $antiga, $terca), 'encontro remarcado na mesma semana conta');
Assert::same('pendente', CelulaService::situacaoDaSemana(4, new DateTimeImmutable('2026-11-26'), $antiga, $terca));
Assert::same('em-dia', CelulaService::situacaoDaSemana(4, null, new DateTimeImmutable('2026-12-05'), $terca), 'célula nova ainda não teve encontro');
Assert::same('em-dia', CelulaService::situacaoDaSemana(2, null, new DateTimeImmutable('2026-12-02'), $terca), 'o encontro de hoje não cobra relatório');

Assert::null(CelulaService::presencaMedia([]));
Assert::null(CelulaService::presencaMedia([[3, 0]]));
Assert::same(75, CelulaService::presencaMedia([[2, 4], [4, 4], [3, 4]]));
Assert::same(100, CelulaService::presencaMedia([[6, 4]]), 'presença acima dos participantes não passa de 100%');

Assert::true(CelulaService::horarioValido('20:00'));
Assert::true(CelulaService::horarioValido('07:30'));
Assert::false(CelulaService::horarioValido('24:00'));
Assert::false(CelulaService::horarioValido('8:00'));
Assert::false(CelulaService::horarioValido('20h'));

for ($dia = 1; $dia <= 7; $dia++) {
    Assert::notSame('', CelulaService::nomeDoDia($dia));
}
Assert::same('', CelulaService::nomeDoDia(0));

// No site a célula aparece só numa região de cerca de 1 km, nunca no endereço da casa.
Assert::same(-23.56, CelulaService::aproximar(-23.561478));
Assert::same(-46.66, CelulaService::aproximar(-46.655981));
