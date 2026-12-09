<?php

declare(strict_types=1);

use ChurchCRM\Sara\Indicadores\Indicadores;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$d = static fn (string $dia): DateTimeImmutable => new DateTimeImmutable($dia);

Assert::same(6, Indicadores::periodo(null));
Assert::same(12, Indicadores::periodo('12'));
Assert::same(6, Indicadores::periodo('7'), 'só os períodos oferecidos');

$j = Indicadores::janelas($d('2026-12-09'), 3);
Assert::same('2026-09-10', $j['inicio']->format('Y-m-d'));
Assert::same('2026-12-09', $j['fim']->format('Y-m-d'));
Assert::same('2026-09-09', $j['fimAnterior']->format('Y-m-d'), 'o anterior acaba na véspera do atual');
Assert::same('2026-06-10', $j['inicioAnterior']->format('Y-m-d'));

Assert::same(['2026-10', '2026-11', '2026-12'], Indicadores::meses($d('2026-12-31'), 3));
Assert::same(['2025-12', '2026-01'], Indicadores::meses($d('2026-01-15'), 2), 'atravessa o ano');

Assert::same(25.0, Indicadores::percentual(1, 4));
Assert::null(Indicadores::percentual(3, 0), 'sem base não há percentual');
Assert::same(100.0, Indicadores::percentual(7, 5), 'nunca passa de 100%');

Assert::same(50.0, Indicadores::variacao(15, 10));
Assert::same(-20.0, Indicadores::variacao(8, 10));
Assert::null(Indicadores::variacao(5, 0));

Assert::same(50.0, Indicadores::retencao([1, 2, 2, 3, 4], [2, 4, 9]), 'conta cada pessoa uma vez');
Assert::null(Indicadores::retencao([], [1, 2]));

Assert::same(24, Indicadores::limiteDeEscalacoes(6));
Assert::same(
    ['servos' => 3, 'escalacoes' => 30, 'media' => 10.0, 'sobrecarregados' => 2],
    Indicadores::carga([10 => 2, 11 => 13, 12 => 15], 3)
);
Assert::same(['servos' => 0, 'escalacoes' => 0, 'media' => null, 'sobrecarregados' => 0], Indicadores::carga([], 3));
