<?php

declare(strict_types=1);

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Venda\Fornecedor;
use ChurchCRM\Sara\Venda\SiteDoProduto;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

SystemURLs::init('', [], APP_ROOT);

final class LinhaDeAjuste
{
    public function __construct(private readonly string $name, private readonly string $value)
    {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function delete(): void
    {
    }
}

$ajustar = static fn (string $noAr) => SystemConfig::init([
    new LinhaDeAjuste('sVendaDominioDoProduto', 'emauz.com.br'),
    new LinhaDeAjuste('bVendaSiteNoAr', $noAr),
], false);

$ajustar('1');
Fornecedor::definir(false);
Assert::false(SiteDoProduto::atende('emauz.com.br'), 'instalação de cliente nunca mostra o site do produto');
Assert::false(SiteDoProduto::ehDoProduto('emauz.com.br'), 'na instalação de cliente nenhum endereço é do produto');

Fornecedor::definir(true);
Assert::true(SiteDoProduto::atende('emauz.com.br'));
Assert::true(SiteDoProduto::atende('EMAUZ.com.br:443'));
Assert::false(SiteDoProduto::atende('igrejax.emauz.com.br'), 'o site da igreja continua no endereço dela');

$ajustar('0');
Assert::false(SiteDoProduto::atende('emauz.com.br'), 'o vendedor pode tirar o site do ar');
Assert::true(SiteDoProduto::ehDoProduto('www.emauz.com.br'), 'fora do ar, o endereço continua sendo do produto e o site da igreja não pode usá-lo');
Assert::false(SiteDoProduto::ehDoProduto('minhaigreja.com.br'));
Fornecedor::definir(false);

$valido = ['nome' => ' Ana ', 'igreja' => 'Igreja Viva', 'telefone' => '11 99999-0000', 'email' => '', 'consentimento' => '1'];
$contato = SiteDoProduto::validarContato($valido);
Assert::same('Ana', $contato['nome']);
Assert::same('', $contato['email']);

Assert::exception(fn () => SiteDoProduto::validarContato(['igreja' => 'X', 'telefone' => '1', 'consentimento' => '1'] + ['nome' => '']), InvalidArgumentException::class);
Assert::exception(fn () => SiteDoProduto::validarContato(['telefone' => '', 'email' => ''] + $valido), InvalidArgumentException::class, '%a%telefone ou um e-mail%a%');
Assert::exception(fn () => SiteDoProduto::validarContato(['email' => 'nao-e-email'] + $valido), InvalidArgumentException::class);
Assert::exception(fn () => SiteDoProduto::validarContato(['consentimento' => ''] + $valido), InvalidArgumentException::class);
