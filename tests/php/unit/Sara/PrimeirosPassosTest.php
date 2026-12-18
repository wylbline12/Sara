<?php

declare(strict_types=1);

use ChurchCRM\Sara\PrimeirosPassos\PrimeirosPassosService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$vazio = ['cidade' => '', 'logo' => false, 'rede' => 0, 'usuarios' => 1, 'ministerios' => 0, 'pessoas' => 1];
$passos = PrimeirosPassosService::montar($vazio);
Assert::same(0, PrimeirosPassosService::progresso($passos));
Assert::same('/admin/igreja', $passos[0]['url']);
Assert::same('/v2/rede', $passos[2]['url'], 'montar a rede de equipes é um passo do começo');
Assert::false($passos[2]['opcional']);

$completo = ['cidade' => 'Goiânia', 'logo' => true, 'rede' => 12, 'usuarios' => 4, 'ministerios' => 2, 'pessoas' => 80];
Assert::same(100, PrimeirosPassosService::progresso(PrimeirosPassosService::montar($completo)));

$metade = ['cidade' => 'Goiânia', 'logo' => true, 'rede' => 3, 'usuarios' => 1, 'ministerios' => 0, 'pessoas' => 1];
Assert::same(50, PrimeirosPassosService::progresso(PrimeirosPassosService::montar($metade)));
