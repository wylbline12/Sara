<?php

declare(strict_types=1);

use ChurchCRM\Sara\Venda\Fornecedor;
use ChurchCRM\Sara\Venda\SiteDoProduto;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Fornecedor::definir(false);
Assert::false(SiteDoProduto::atende('emauz.com.br'), 'instalação de cliente nunca mostra o site do produto');

$valido = ['nome' => ' Ana ', 'igreja' => 'Igreja Viva', 'telefone' => '11 99999-0000', 'email' => '', 'consentimento' => '1'];
$contato = SiteDoProduto::validarContato($valido);
Assert::same('Ana', $contato['nome']);
Assert::same('', $contato['email']);

Assert::exception(fn () => SiteDoProduto::validarContato(['igreja' => 'X', 'telefone' => '1', 'consentimento' => '1'] + ['nome' => '']), InvalidArgumentException::class);
Assert::exception(fn () => SiteDoProduto::validarContato(['telefone' => '', 'email' => ''] + $valido), InvalidArgumentException::class, '%a%telefone ou um e-mail%a%');
Assert::exception(fn () => SiteDoProduto::validarContato(['email' => 'nao-e-email'] + $valido), InvalidArgumentException::class);
Assert::exception(fn () => SiteDoProduto::validarContato(['consentimento' => ''] + $valido), InvalidArgumentException::class);
