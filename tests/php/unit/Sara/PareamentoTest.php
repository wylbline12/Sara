<?php

declare(strict_types=1);

use ChurchCRM\Sara\Financeiro\Pareamento;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$item = static fn (string $data, float $valor, string $descricao = '', string $documento = ''): array => compact('data', 'valor', 'descricao', 'documento');
$conta = static fn (string $tipo, string $data, float $valor, string $texto = '', string $documento = ''): array => compact('tipo', 'data', 'valor', 'texto', 'documento');

Assert::null(Pareamento::pontos($item('2026-12-05', -350.0), $conta('pago', '2026-12-05', -350.01)), 'valor diferente não casa');
Assert::null(Pareamento::pontos($item('2026-12-05', 350.0), $conta('pago', '2026-12-05', -350.0)), 'sentido diferente não casa');
Assert::null(Pareamento::pontos($item('2026-12-05', -350.0), $conta('pago', '2026-10-01', -350.0)), 'longe demais');
Assert::same(100, Pareamento::pontos($item('2026-12-05', -350.0), $conta('pago', '2026-12-05', -350.0)));
Assert::same(76, Pareamento::pontos($item('2026-12-08', -350.0), $conta('pago', '2026-12-05', -350.0)));
Assert::same(78, Pareamento::pontos($item('2026-12-08', -350.0), $conta('aberto', '2026-12-05', -350.0)), 'conta em aberto tolera mais dias');
Assert::same(115, Pareamento::pontos($item('2026-12-05', -350.0, 'PAGTO ENERGISA MT'), $conta('pago', '2026-12-05', -350.0, 'Conta de luz Energisa')), 'palavra em comum soma');
Assert::same(130, Pareamento::pontos($item('2026-12-05', -350.0, 'BOLETO', '000778'), $conta('pago', '2026-12-05', -350.0, '', '000778')), 'mesmo documento soma');

$itens = [
    10 => $item('2026-12-05', -350.0, 'PAGTO ENERGISA'),
    11 => $item('2026-12-06', -350.0, 'PIX ALUGUEL'),
    12 => $item('2026-12-07', 1500.0, 'DEPOSITO'),
    13 => $item('2026-12-20', -42.0, 'TARIFA'),
];
$candidatos = [
    'lan:1' => $conta('pago', '2026-12-06', -350.0, 'Aluguel do salão'),
    'lan:2' => $conta('pago', '2026-12-05', -350.0, 'Energisa'),
    'dep:5' => $conta('deposito', '2026-12-06', 1500.0, 'deposito'),
    'lan:3' => $conta('pago', '2026-11-01', -42.0, 'Outra coisa'),
];
Assert::same([10 => 'lan:2', 11 => 'lan:1', 12 => 'dep:5'], Pareamento::sugerir($itens, $candidatos), 'cada linha com o seu, sem repetir, e sem sugestão fraca');
Assert::same(['lan:1', 'lan:2'], array_keys(Pareamento::candidatosDe($itens[11], $candidatos)), 'os candidatos da linha vêm do mais provável');

$gemeos = [1 => $item('2026-12-05', -50.0), 2 => $item('2026-12-05', -50.0)];
Assert::same([1 => 'lan:7', 2 => 'lan:8'], Pareamento::sugerir($gemeos, ['lan:7' => $conta('pago', '2026-12-05', -50.0), 'lan:8' => $conta('pago', '2026-12-05', -50.0)]), 'duas linhas iguais pegam contas diferentes');

Assert::same('pix', Pareamento::forma('PIX ENVIADO Fulano'));
Assert::same('boleto', Pareamento::forma('PAGTO TITULO BOLETO'));
Assert::same('transferencia', Pareamento::forma('TED 001 João'));
Assert::same('debito', Pareamento::forma('DEB AUT ENERGISA'));
Assert::same('outro', Pareamento::forma('TARIFA PACOTE'));
