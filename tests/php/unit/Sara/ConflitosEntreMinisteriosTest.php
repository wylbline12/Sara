<?php

declare(strict_types=1);

use ChurchCRM\Sara\Escala\Configuracao;
use ChurchCRM\Sara\Escala\Conflito;
use ChurchCRM\Sara\Escala\ConflitosEntreMinisterios;
use ChurchCRM\Sara\Escala\Servico;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

function escala(int $ocorrencia, int $ministerio, string $inicio, ?string $fim = null): Servico
{
    return new Servico(
        new DateTimeImmutable(substr($inicio, 0, 10)),
        $fim === null ? null : new DateTimeImmutable($inicio),
        $fim === null ? null : new DateTimeImmutable($fim),
        $ministerio,
        "M$ministerio $inicio",
        null,
        $ocorrencia,
    );
}

/** @param list<array{a: Servico, b: Servico, severidade: string, mesmoHorario: bool}> $pares */
function resumo(array $pares): array
{
    return array_map(static fn (array $p): string => $p['a']->ocorrenciaId . '-' . $p['b']->ocorrenciaId . ':' . $p['severidade'] . ($p['mesmoHorario'] ? ':hora' : ':dia'), $pares);
}

$padrao = static fn (int $ministerio): Configuracao => new Configuracao();

$louvor = escala(1, 10, '2026-12-27 18:00', '2026-12-27 20:00');
$infantil = escala(2, 20, '2026-12-27 19:00', '2026-12-27 21:00');
$recepcaoDepois = escala(3, 30, '2026-12-27 20:30', '2026-12-27 22:00');
$louvorDeManha = escala(4, 10, '2026-12-27 09:00', '2026-12-27 11:00');

// Horários que se cruzam em ministérios diferentes: conflito com a severidade da regra.
Assert::same(['1-2:bloqueio:hora'], resumo(ConflitosEntreMinisterios::pares([$infantil, $louvor], $padrao)));

// Um depois do outro, ou no mesmo ministério, não é conflito entre ministérios.
Assert::same([], resumo(ConflitosEntreMinisterios::pares([$louvor, $recepcaoDepois, $louvorDeManha], $padrao)));
Assert::same([], resumo(ConflitosEntreMinisterios::pares([$louvor, escala(5, 10, '2026-12-27 19:00', '2026-12-27 20:00')], $padrao)));

// Mesmo dia sem horário para comparar: só alerta.
Assert::same(['6-7:alerta:dia'], resumo(ConflitosEntreMinisterios::pares([escala(6, 10, '2026-12-27'), escala(7, 20, '2026-12-27')], $padrao)));
Assert::same(['8-4:alerta:dia'], resumo(ConflitosEntreMinisterios::pares([$louvorDeManha, escala(8, 20, '2026-12-27')], $padrao)));

// Dias diferentes nunca conflitam.
Assert::same([], resumo(ConflitosEntreMinisterios::pares([escala(9, 10, '2026-12-27'), escala(10, 20, '2026-12-28')], $padrao)));

// Com alvo, só pares que tocam as ocorrências pedidas.
$tres = [$louvor, $infantil, escala(11, 30, '2026-12-27 19:30', '2026-12-27 20:30')];
Assert::same(['1-2:bloqueio:hora', '1-11:bloqueio:hora', '2-11:bloqueio:hora'], resumo(ConflitosEntreMinisterios::pares($tres, $padrao)));
Assert::same(['1-11:bloqueio:hora', '2-11:bloqueio:hora'], resumo(ConflitosEntreMinisterios::pares($tres, $padrao, [11 => true])));

// Ajustes da igreja: desligada nos dois ministérios some; ligada em um basta; a mais dura vale.
$regras = Configuracao::PADRAO;
$desligada = new Configuracao(['sobreposicao' => ['ativa' => false, 'severidade' => Conflito::BLOQUEIO, 'valor' => null]] + $regras);
$soAlerta = new Configuracao(['sobreposicao' => ['ativa' => true, 'severidade' => Conflito::ALERTA, 'valor' => null]] + $regras);
Assert::same([], resumo(ConflitosEntreMinisterios::pares([$louvor, $infantil], static fn (): Configuracao => $desligada)));
Assert::same(['1-2:alerta:hora'], resumo(ConflitosEntreMinisterios::pares([$louvor, $infantil], static fn (int $m): Configuracao => $m === 10 ? $soAlerta : $desligada)));
Assert::same(['1-2:bloqueio:hora'], resumo(ConflitosEntreMinisterios::pares([$louvor, $infantil], static fn (int $m): Configuracao => $m === 10 ? $soAlerta : new Configuracao())));
