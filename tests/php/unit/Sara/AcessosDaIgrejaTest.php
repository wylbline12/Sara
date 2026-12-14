<?php

declare(strict_types=1);

use ChurchCRM\Sara\Acesso\AcessosDaIgreja;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

// Usuário que acessa só a igreja do Pastor pode ser alterado
Assert::true(AcessosDaIgreja::podeAlterar([2], [2, 3], false, false));
// Quem também acessa outra igreja que o Pastor não acessa fica fora do alcance dele
Assert::false(AcessosDaIgreja::podeAlterar([2, 9], [2, 3], false, false));
// Nunca um administrador do sistema, nunca a si mesmo
Assert::false(AcessosDaIgreja::podeAlterar([2], [2], true, false));
Assert::false(AcessosDaIgreja::podeAlterar([2], [2], false, true));
