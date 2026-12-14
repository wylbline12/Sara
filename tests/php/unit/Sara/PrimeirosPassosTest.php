<?php

declare(strict_types=1);

use ChurchCRM\Sara\PrimeirosPassos\PrimeirosPassosService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$vazio = ['igrejaId' => 3, 'cidade' => '', 'logo' => false, 'igrejas' => 1, 'usuarios' => 1, 'ministerios' => 0, 'pessoas' => 1];
$passos = PrimeirosPassosService::montar($vazio);
Assert::same(0, PrimeirosPassosService::progresso($passos));
Assert::same('/admin/igrejas/3', $passos[0]['url']);
Assert::true($passos[2]['opcional']);

$completo = ['igrejaId' => 3, 'cidade' => 'Goiânia', 'logo' => true, 'igrejas' => 2, 'usuarios' => 4, 'ministerios' => 2, 'pessoas' => 80];
Assert::same(100, PrimeirosPassosService::progresso(PrimeirosPassosService::montar($completo)));

$metade = ['igrejaId' => 3, 'cidade' => 'Goiânia', 'logo' => true, 'igrejas' => 1, 'usuarios' => 1, 'ministerios' => 0, 'pessoas' => 1];
Assert::same(40, PrimeirosPassosService::progresso(PrimeirosPassosService::montar($metade)));
