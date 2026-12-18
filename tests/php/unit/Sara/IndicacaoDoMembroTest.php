<?php

declare(strict_types=1);

use ChurchCRM\Sara\Revisao\IndicacaoDoMembroService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same([], IndicacaoDoMembroService::validar(['nome' => 'Ana Souza', 'telefone' => '(11) 98765-4321']));
Assert::same(['nome', 'telefone'], array_keys(IndicacaoDoMembroService::validar(['nome' => 'A', 'telefone' => '123'])));
Assert::same(['telefone'], array_keys(IndicacaoDoMembroService::validar(['nome' => 'Ana', 'telefone' => ''])));
Assert::same([], IndicacaoDoMembroService::validar(['nome' => 'John Smith', 'telefone' => '+44 7700 900123']));
