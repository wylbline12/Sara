<?php

declare(strict_types=1);

use ChurchCRM\Sara\Aplicativo\Carteirinha;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$segredo = 'segredo-de-teste';

$codigo = Carteirinha::codigo(123, $segredo);
Assert::match('~^3f-[0-9a-f]{20}$~', $codigo);
Assert::same(123, Carteirinha::pessoaDoCodigo($codigo, $segredo));
Assert::same(987654, Carteirinha::pessoaDoCodigo(Carteirinha::codigo(987654, $segredo), $segredo));

Assert::null(Carteirinha::pessoaDoCodigo($codigo, 'outra-instalacao'), 'código de outra instalação');
Assert::null(Carteirinha::pessoaDoCodigo('3g' . substr($codigo, 2), $segredo), 'trocar o número invalida a assinatura');
Assert::null(Carteirinha::pessoaDoCodigo('3f', $segredo), 'sem assinatura');
Assert::null(Carteirinha::pessoaDoCodigo('', $segredo));
Assert::null(Carteirinha::pessoaDoCodigo('0-' . substr($codigo, 3), $segredo), 'pessoa zero');
Assert::null(Carteirinha::pessoaDoCodigo(strtoupper($codigo), $segredo), 'só minúsculas');

Assert::same('000123', Carteirinha::numero(123));
Assert::same('1234567', Carteirinha::numero(1234567));
