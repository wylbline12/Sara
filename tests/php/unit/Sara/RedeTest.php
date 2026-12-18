<?php

declare(strict_types=1);

use ChurchCRM\Sara\Rede\RedeDeDiscipulado;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

// pastor(1) -> 2, 3 ; 2 -> 4, 5 ; 3 -> 5 (5 tem dois discipuladores) ; 4 -> 6
$filhos = [1 => [2, 3], 2 => [4, 5], 3 => [5], 4 => [6]];

Assert::same([2, 3, 4, 5, 6], RedeDeDiscipulado::descendentes($filhos, 1));
Assert::same([4, 5, 6], RedeDeDiscipulado::descendentes($filhos, 2));
Assert::same([5], RedeDeDiscipulado::descendentes($filhos, 3));
Assert::same([], RedeDeDiscipulado::descendentes($filhos, 6));
Assert::same([], RedeDeDiscipulado::descendentes([], 1));

// um laço nos dados não trava nem repete ninguém
Assert::same(2, RedeDeDiscipulado::descendentes([1 => [2], 2 => [1]], 1)[0]);
Assert::same(1, count(RedeDeDiscipulado::descendentes([1 => [2], 2 => [1]], 1)));

Assert::true(RedeDeDiscipulado::formariaLaco($filhos, 1, 1));
Assert::true(RedeDeDiscipulado::formariaLaco($filhos, 6, 1));
Assert::true(RedeDeDiscipulado::formariaLaco($filhos, 5, 2));
Assert::false(RedeDeDiscipulado::formariaLaco($filhos, 1, 6));
Assert::false(RedeDeDiscipulado::formariaLaco($filhos, 3, 4));

$nomes = [1 => 'Pastor', 2 => 'Ana', 3 => 'Bia', 4 => 'Caio', 5 => 'Davi', 6 => 'Eva'];
$arvore = RedeDeDiscipulado::arvore($filhos, $nomes, 1);
Assert::same('Pastor', $arvore['nome']);
Assert::same(2, count($arvore['filhos']));
Assert::same('Ana', $arvore['filhos'][0]['nome']);
Assert::same('Davi', $arvore['filhos'][1]['filhos'][0]['nome']);
Assert::same('Davi', $arvore['filhos'][0]['filhos'][1]['nome']);
Assert::same([], RedeDeDiscipulado::arvore($filhos, $nomes, 1, 0)['filhos']);
Assert::same([], RedeDeDiscipulado::arvore([1 => [2], 2 => [1]], $nomes, 1)['filhos'][0]['filhos']);

use ChurchCRM\Sara\Rede\EscopoDeRede;

Assert::true(EscopoDeRede::papeisRestringem(['lider_celula']));
Assert::true(EscopoDeRede::papeisRestringem(['lider_equipe', 'lider_ministerio']));
Assert::true(EscopoDeRede::papeisRestringem([]), 'sem papel, a pessoa vê só a própria equipe');
Assert::true(EscopoDeRede::papeisRestringem(['cantina']));
Assert::false(EscopoDeRede::papeisRestringem(['pastor']));
Assert::false(EscopoDeRede::papeisRestringem(['lider_celula', 'secretaria']));
Assert::false(EscopoDeRede::papeisRestringem(['tesouraria']));

use ChurchCRM\Sara\Rede\EquipeDaRede;

$filhosEq = [1 => [2, 3], 2 => [4], 3 => [4]];
Assert::same([1, 2, 3], EquipeDaRede::lideresDe($filhosEq, 4));
Assert::same([1], EquipeDaRede::lideresDe($filhosEq, 2));
Assert::same([], EquipeDaRede::lideresDe($filhosEq, 1));
Assert::same('Equipe de Ana', EquipeDaRede::nomePadrao('Ana Souza'));
