<?php

declare(strict_types=1);

use ChurchCRM\model\ChurchCRM\Recurso;
use ChurchCRM\Sara\Escala\Conflito;
use ChurchCRM\Sara\Recursos\ConflitosDeRecurso;
use ChurchCRM\Sara\Recursos\Ocupacao;
use ChurchCRM\Sara\Recursos\RecursosService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$h = static fn (string $quando): DateTimeImmutable => new DateTimeImmutable('2026-12-10 ' . $quando);
$sala = static fn (int $folga = 0, ?int $capacidade = null): Recurso => (new Recurso())->setAtivo(true)->setReservavel(true)->setEmprestavel(false)->setFolga($folga)->setCapacidade($capacidade);
$regras = static fn (array $conflitos): array => array_map(static fn (Conflito $c): string => $c->regra . ':' . $c->severidade, $conflitos);
$ensaio = new Ocupacao(Ocupacao::RESERVA, 1, $h('19:00'), $h('21:00'), 'Ensaio');

Assert::same([], ConflitosDeRecurso::avaliar($sala(), $h('17:00'), $h('19:00'), [$ensaio]), 'encostar no início de outra reserva não é choque');
Assert::same([], ConflitosDeRecurso::avaliar($sala(), $h('21:00'), $h('22:00'), [$ensaio]), 'começar quando a outra termina não é choque');
Assert::same(['choque:bloqueio'], $regras(ConflitosDeRecurso::avaliar($sala(), $h('20:00'), $h('22:00'), [$ensaio])));
Assert::same(['choque:bloqueio'], $regras(ConflitosDeRecurso::avaliar($sala(), $h('18:00'), $h('23:00'), [$ensaio])), 'período que engloba a outra reserva');

Assert::same(['folga:alerta'], $regras(ConflitosDeRecurso::avaliar($sala(30), $h('21:10'), $h('22:00'), [$ensaio])), 'só 10 min depois, folga de 30');
Assert::same([], ConflitosDeRecurso::avaliar($sala(30), $h('21:30'), $h('22:00'), [$ensaio]), 'exatamente a folga');
Assert::same(['folga:alerta'], $regras(ConflitosDeRecurso::avaliar($sala(30), $h('18:00'), $h('18:45'), [$ensaio])), 'folga também antes da outra');

Assert::same(['capacidade:alerta'], $regras(ConflitosDeRecurso::avaliar($sala(0, 20), $h('08:00'), $h('09:00'), [], 35)));
Assert::same([], ConflitosDeRecurso::avaliar($sala(0, 20), $h('08:00'), $h('09:00'), [], 20));

$parada = new Ocupacao(Ocupacao::MANUTENCAO, 2, $h('00:00'), null, 'Pintura');
Assert::same(['manutencao:bloqueio'], $regras(ConflitosDeRecurso::avaliar($sala(), $h('08:00')->modify('+30 days'), $h('09:00')->modify('+30 days'), [$parada])), 'manutenção sem fim segue bloqueando');
$emprestado = new Ocupacao(Ocupacao::EMPRESTIMO, 3, $h('10:00'), $h('10:00')->modify('+2 days'), 'Ana');
Assert::same(['emprestado:bloqueio'], $regras(ConflitosDeRecurso::avaliar($sala(), $h('19:00'), $h('21:00'), [$emprestado])));

Assert::same(['inativo:bloqueio', 'nao_reservavel:bloqueio'], $regras(ConflitosDeRecurso::avaliar($sala()->setAtivo(false)->setReservavel(false), $h('08:00'), $h('09:00'), [])));
Assert::same(['nao_emprestavel:bloqueio'], $regras(ConflitosDeRecurso::avaliar($sala(), $h('08:00'), $h('09:00'), [], null, true)));
Assert::same([], ConflitosDeRecurso::avaliar($sala()->setReservavel(false)->setEmprestavel(true), $h('08:00'), $h('09:00'), [], null, true), 'empréstimo não exige aceitar reserva');

$choque = ConflitosDeRecurso::avaliar($sala(), $h('20:00'), $h('22:00'), [$ensaio]);
$naoLiberavel = ConflitosDeRecurso::avaliar($sala(), $h('20:00'), $h('22:00'), [$ensaio, $parada]);
Assert::true(ConflitosDeRecurso::liberavel($choque));
Assert::false(ConflitosDeRecurso::liberavel($naoLiberavel), 'manutenção não se libera');
Assert::false(ConflitosDeRecurso::liberavel([]));

$alerta = ConflitosDeRecurso::avaliar($sala(0, 20), $h('08:00'), $h('09:00'), [], 35);
Assert::same(['pode' => true, 'liberando' => false, 'erro' => null], RecursosService::decidir([], false, false, ''));
Assert::false(RecursosService::decidir($alerta, false, false, '')['pode'], 'alerta pede confirmação');
Assert::true(RecursosService::decidir($alerta, true, false, '')['pode']);
Assert::false(RecursosService::decidir($choque, true, false, 'Combinado com o líder')['pode'], 'sem permissão não libera');
Assert::notNull(RecursosService::decidir($choque, true, true, 'curta')['erro']);
Assert::same(['pode' => true, 'liberando' => true, 'erro' => null], RecursosService::decidir($choque, true, true, 'Combinado com o líder'));
Assert::false(RecursosService::decidir($naoLiberavel, true, true, 'Combinado com o líder')['pode']);

Assert::same('1250.00', RecursosService::valor('1.250,00'));
Assert::same('3499.90', RecursosService::valor('R$ 3.499,9'));
Assert::same('10.50', RecursosService::valor('10.50'));
Assert::null(RecursosService::valor(''));
Assert::null(RecursosService::valor('abc'));

Assert::same('2026-12-10 19:30', RecursosService::momento('2026-12-10', '19:30')?->format('Y-m-d H:i'));
Assert::null(RecursosService::momento('10/12/2026', '19:30'));
Assert::null(RecursosService::momento('2026-12-10', '25:00'));
