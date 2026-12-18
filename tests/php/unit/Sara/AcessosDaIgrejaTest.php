<?php

declare(strict_types=1);

use ChurchCRM\Sara\Acesso\AcessosDaIgreja;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::true(AcessosDaIgreja::podeAlterar(false, false), 'o Pastor altera os demais usuários');
Assert::false(AcessosDaIgreja::podeAlterar(true, false), 'nunca o Master');
Assert::false(AcessosDaIgreja::podeAlterar(false, true), 'nunca a si mesmo');
