<?php

declare(strict_types=1);

use ChurchCRM\Sara\Financeiro\FinanceiroService;
use ChurchCRM\Sara\Financeiro\Vencimentos;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$d = static fn (string $dia): DateTimeImmutable => new DateTimeImmutable($dia);
$iso = static fn (array $datas): array => array_map(static fn (DateTimeImmutable $x): string => $x->format('Y-m-d'), $datas);

Assert::same(['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30'], $iso(Vencimentos::mensais($d('2026-01-31'), 4)), 'dia 31 cai no último dia do mês curto e volta');
Assert::same(['2027-12-10', '2028-01-10'], $iso(Vencimentos::mensais($d('2027-12-10'), 2)), 'atravessa o ano');
Assert::same(['2028-01-29', '2028-02-29'], $iso(Vencimentos::mensais($d('2028-01-29'), 2)), 'ano bissexto');
Assert::count(1, Vencimentos::mensais($d('2026-05-05'), 0));
Assert::count(Vencimentos::MAXIMO_DE_PARCELAS, Vencimentos::mensais($d('2026-05-05'), 500));

Assert::same([333.34, 333.33, 333.33], Vencimentos::parcelas(1000.0, 3), 'os centavos que sobram vão na primeira');
Assert::same([50.0, 50.0], Vencimentos::parcelas(100.0, 2));
Assert::same(100.01, round(array_sum(Vencimentos::parcelas(100.01, 7)), 2), 'a soma fecha com o total');

$hoje = $d('2026-12-08');
Assert::same('vencida', Vencimentos::situacao('aberto', $d('2026-12-07'), $hoje));
Assert::same('hoje', Vencimentos::situacao('aberto', $d('2026-12-08 15:00'), $hoje));
Assert::same('a_vencer', Vencimentos::situacao('aberto', $d('2026-12-09'), $hoje));
Assert::same('pago', Vencimentos::situacao('pago', $d('2026-01-01'), $hoje), 'paga não fica vencida');
Assert::same('cancelado', Vencimentos::situacao('cancelado', $d('2026-01-01'), $hoje));

Assert::same('2026-02-28', FinanceiroService::data('2026-02-28')?->format('Y-m-d'));
Assert::null(FinanceiroService::data('2026-02-30'));
Assert::null(FinanceiroService::data('28/02/2026'));
