<?php

declare(strict_types=1);

use ChurchCRM\Sara\Escala\Conflito;
use ChurchCRM\Sara\Escala\GeradorDeEscala;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

function vaga(int $ocorrencia, string $data, int $posicao = 1, int $quantas = 1, array $candidatos = [10 => 'Ana', 20 => 'Bruno', 30 => 'Carla']): array
{
    return ['ocorrenciaId' => $ocorrencia, 'data' => $data, 'posicaoId' => $posicao, 'posicao' => "P$posicao", 'quantas' => $quantas, 'candidatos' => $candidatos];
}

$semConflito = static fn (int $p, int $o, array $ja): array => [];
$quem = static fn (array $r): array => array_map(static fn (array $x): int => $x['pessoaId'], $r['propostas']);

// Rodízio: com todos iguais, segue a ordem dada e reparte as datas.
$r = GeradorDeEscala::distribuir([vaga(3, '2099-01-18'), vaga(1, '2099-01-04'), vaga(2, '2099-01-11')], $semConflito, []);
Assert::same([10, 20, 30], $quem($r));
Assert::same('2099-01-04', $r['propostas'][0]['data']);
Assert::same([10 => 1, 20 => 1, 30 => 1], $r['carga']);

// O histórico pesa: quem serviu mais recentemente fica por último.
$r = GeradorDeEscala::distribuir([vaga(1, '2099-01-04'), vaga(2, '2099-01-11')], $semConflito, [10 => 3, 20 => 1]);
Assert::same([30, 20], $quem($r));

// Uma pessoa não ocupa duas vagas do mesmo culto.
$r = GeradorDeEscala::distribuir([vaga(1, '2099-01-04', 1, 2, [10 => 'Ana']), vaga(1, '2099-01-04', 2, 1, [10 => 'Ana', 20 => 'Bruno'])], $semConflito, []);
Assert::same([10, 20], $quem($r));
Assert::count(1, $r['lacunas']);
Assert::same('Todas as pessoas qualificadas já estão neste culto.', $r['lacunas'][0]['motivo']);

// Bloqueio tira a pessoa; alerta só a deixa para depois.
$motor = static function (int $p, int $o, array $ja): array {
    if ($p === 10) {
        return [new Conflito('indisponibilidade', Conflito::BLOQUEIO, 'Férias')];
    }
    if ($p === 20) {
        return [new Conflito('intervalo_minimo', Conflito::ALERTA, 'Pouco intervalo')];
    }

    return [];
};
$r = GeradorDeEscala::distribuir([vaga(1, '2099-01-04')], $motor, []);
Assert::same([30], $quem($r));
$r = GeradorDeEscala::distribuir([vaga(1, '2099-01-04', 1, 1, [10 => 'Ana', 20 => 'Bruno'])], $motor, []);
Assert::same([20], $quem($r));
Assert::same('alerta', $r['propostas'][0]['conflitos'][0]['severidade']);

// Só bloqueados: lacuna explicada.
$r = GeradorDeEscala::distribuir([vaga(1, '2099-01-04', 1, 1, [10 => 'Ana'])], $motor, []);
Assert::same([], $r['propostas']);
Assert::same('Todas as pessoas qualificadas têm bloqueio nesta data ou já estão neste culto.', $r['lacunas'][0]['motivo']);
Assert::same('Ninguém do banco de voluntários está qualificado para esta função.', GeradorDeEscala::distribuir([vaga(1, '2099-01-04', 1, 1, [])], $motor, [])['lacunas'][0]['motivo']);

// O avaliador recebe o que a simulação já deu à pessoa: aqui, a segunda semana seguida bloqueia.
$seguidas = static fn (int $p, int $o, array $ja): array => $ja === [] ? [] : [new Conflito('consecutivas', Conflito::BLOQUEIO, 'Seguidas')];
$r = GeradorDeEscala::distribuir([vaga(1, '2099-01-04', 1, 1, [10 => 'Ana']), vaga(2, '2099-01-11', 1, 1, [10 => 'Ana'])], $seguidas, []);
Assert::same([10], $quem($r));
Assert::same(2, $r['lacunas'][0]['ocorrenciaId']);
