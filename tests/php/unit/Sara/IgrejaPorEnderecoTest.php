<?php

declare(strict_types=1);

use ChurchCRM\Sara\Igreja\IgrejaContexto;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same('saracabana.com.br', IgrejaContexto::normalizarEndereco('WWW.SaraCabana.com.br'));
Assert::same('saracabana.com.br', IgrejaContexto::normalizarEndereco('https://saracabana.com.br:8443/admin'));
Assert::same('emauz.com.br', IgrejaContexto::normalizarEndereco(' emauz.com.br '));
Assert::same('', IgrejaContexto::normalizarEndereco(''));

Assert::same([2], IgrejaContexto::acessoPeloEndereco([1, 2, 3], 2), 'quem tem várias igrejas vê só a do endereço');
Assert::same([2], IgrejaContexto::acessoPeloEndereco([2], 2));
Assert::same([], IgrejaContexto::acessoPeloEndereco([1], 2), 'sem acesso à igreja do endereço, nada');
Assert::same([], IgrejaContexto::acessoPeloEndereco([], 2));

Assert::same([1, 2, 3], IgrejaContexto::acessoPeloEndereco([1, 2, 3], 2, true), 'o Master continua vendo todas as igrejas');
Assert::same([], IgrejaContexto::acessoPeloEndereco([1, 3], 2, true));
