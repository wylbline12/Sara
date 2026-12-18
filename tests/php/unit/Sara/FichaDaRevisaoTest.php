<?php

declare(strict_types=1);

use ChurchCRM\Sara\Revisao\FichaDaRevisaoService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$hoje = '2026-12-18';
$minima = ['emergenciaNome' => '  Maria  ', 'emergenciaTelefone' => '(11) 98765-4321', 'aceite' => '1'];

$ficha = FichaDaRevisaoService::validar($minima, $hoje);
Assert::same('Maria', $ficha['emergenciaNome'], 'tira espaços');
Assert::null($ficha['saude'], 'campo vazio fica null');
Assert::null($ficha['nascimento']);
Assert::null($ficha['camiseta']);

Assert::exception(static fn () => FichaDaRevisaoService::validar(['aceite' => '1'], $hoje), InvalidArgumentException::class);
Assert::exception(static fn () => FichaDaRevisaoService::validar(array_merge($minima, ['emergenciaTelefone' => '1234']), $hoje), InvalidArgumentException::class);
Assert::exception(static fn () => FichaDaRevisaoService::validar(array_diff_key($minima, ['aceite' => '']), $hoje), InvalidArgumentException::class);
Assert::exception(static fn () => FichaDaRevisaoService::validar(array_merge($minima, ['email' => 'nao-e-email']), $hoje), InvalidArgumentException::class);
Assert::exception(static fn () => FichaDaRevisaoService::validar(array_merge($minima, ['nascimento' => '2027-01-01']), $hoje), InvalidArgumentException::class);
Assert::exception(static fn () => FichaDaRevisaoService::validar(array_merge($minima, ['nascimento' => '18/12/1990']), $hoje), InvalidArgumentException::class);

$completa = FichaDaRevisaoService::validar(array_merge($minima, ['nascimento' => '1990-05-10', 'camiseta' => 'GG', 'alergias' => str_repeat('a', 3000), 'saude' => ['lista']]), $hoje);
Assert::same('1990-05-10', $completa['nascimento']);
Assert::same('GG', $completa['camiseta']);
Assert::same(2000, mb_strlen($completa['alergias']), 'corta texto longo');
Assert::null($completa['saude'], 'ignora o que não é texto');
Assert::null(FichaDaRevisaoService::validar(array_merge($minima, ['camiseta' => 'XXL']), $hoje)['camiseta'], 'tamanho fora da lista é ignorado');

Assert::true(FichaDaRevisaoService::antesDaFicha('indicado'));
Assert::true(FichaDaRevisaoService::antesDaFicha('decidiu'));
Assert::false(FichaDaRevisaoService::antesDaFicha('ficha'));
Assert::false(FichaDaRevisaoService::antesDaFicha('inscrito'), 'quem já está inscrito não volta para ficha');
Assert::false(FichaDaRevisaoService::antesDaFicha('desconhecida'));
