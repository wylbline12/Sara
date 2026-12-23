<?php

declare(strict_types=1);

use ChurchCRM\Sara\Revisao\InscricaoPeloLinkService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::null(InscricaoPeloLinkService::motivoDeFechada(false, '2027-03-12', null, null, '2027-03-11'));
Assert::notNull(InscricaoPeloLinkService::motivoDeFechada(false, '2027-03-12', null, null, '2027-03-12'));
Assert::notNull(InscricaoPeloLinkService::motivoDeFechada(true, '2027-03-12', null, null, '2027-01-01'));
Assert::null(InscricaoPeloLinkService::motivoDeFechada(false, '2027-03-12', '2027-03-01', null, '2027-03-01'));
Assert::notNull(InscricaoPeloLinkService::motivoDeFechada(false, '2027-03-12', '2027-03-01', null, '2027-03-02'));
Assert::null(InscricaoPeloLinkService::motivoDeFechada(false, '2027-03-12', '2027-03-13', null, '2027-03-12'));
Assert::notNull(InscricaoPeloLinkService::motivoDeFechada(false, '2027-03-12', null, 0, '2027-01-01'));
Assert::null(InscricaoPeloLinkService::motivoDeFechada(false, '2027-03-12', null, 3, '2027-01-01'));

Assert::same(
    ['nome' => 'Ana Souza', 'celular' => '(11) 98765-4321', 'convidou' => 'Pr. João'],
    InscricaoPeloLinkService::validarContato(['nome' => '  Ana   Souza ', 'celular' => '(11) 98765-4321', 'convidou' => ' Pr. João '])
);
Assert::exception(fn () => InscricaoPeloLinkService::validarContato(['nome' => 'Ana', 'celular' => '(11) 98765-4321']), InvalidArgumentException::class);
Assert::exception(fn () => InscricaoPeloLinkService::validarContato(['nome' => 'Ana Souza', 'celular' => '1234']), InvalidArgumentException::class);
Assert::exception(fn () => InscricaoPeloLinkService::validarContato(['nome' => ['x'], 'celular' => '(11) 98765-4321']), InvalidArgumentException::class);
