<?php

declare(strict_types=1);

use ChurchCRM\Sara\Revisao\PosEncontroDaRevisaoService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::true(PosEncontroDaRevisaoService::podeEncaminhar('inscrito', false, false, '2027-03-10', '2027-03-10'), 'o encontro começou');
Assert::true(PosEncontroDaRevisaoService::podeEncaminhar('inscrito', false, true, '2027-03-10', '2027-03-01'), 'chegou antes da data, no check-in');
Assert::false(PosEncontroDaRevisaoService::podeEncaminhar('inscrito', false, false, '2027-03-10', '2027-03-09'), 'antes do encontro');
Assert::false(PosEncontroDaRevisaoService::podeEncaminhar('ficha', false, false, '2027-03-10', '2027-03-20'), 'não foi inscrito');
Assert::false(PosEncontroDaRevisaoService::podeEncaminhar('inscrito', true, true, '2027-03-10', '2027-03-20'), 'desistiu');
