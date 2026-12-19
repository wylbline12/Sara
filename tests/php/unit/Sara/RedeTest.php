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

// eventos: o da igreja toda é de todos; o voltado a grupos de outra equipe sai, salvo se o contato é do ramo
$publico = [10 => [1, 2], 11 => [3], 12 => [], 13 => [2, 3]];
Assert::same([11], EscopoDeRede::eventosForaDosGrupos($publico, [2]));
Assert::same([10, 11, 13], EscopoDeRede::eventosForaDosGrupos($publico, []));
Assert::same([], EscopoDeRede::eventosForaDosGrupos($publico, [1, 3]));
Assert::same([], EscopoDeRede::eventosForaDosGrupos($publico, [2], [11]), 'evento do ministério que o líder coordena');
Assert::same([10, 13], EscopoDeRede::eventosForaDosGrupos($publico, [], [11, 12]));

// outra função do líder (ministério, equipe de escala, célula) soma as pessoas dela ao ramo
Assert::same([1, 4, 5, 9], EscopoDeRede::unir([1, 4, 5], [5, 9]));
Assert::same([1], EscopoDeRede::unir([1], []));

Assert::true(EscopoDeRede::eventoVisivel(null, [11], 11, 0, 0), 'sem restrição vê tudo');
Assert::true(EscopoDeRede::eventoVisivel([4, 5], [11], 10, 0, 0));
Assert::false(EscopoDeRede::eventoVisivel([4, 5], [11], 11, 7, 0));
Assert::true(EscopoDeRede::eventoVisivel([4, 5], [11], 11, 7, 5), 'contato secundário do ramo');
Assert::true(EscopoDeRede::eventoVisivel([4, 5], [11], 11, 4, 0));

Assert::same(5, EscopoDeRede::semEscopo(static fn (): int => 5));

Assert::same('Topo da rede', RedeDeDiscipulado::rotuloDaGeracao(0));
Assert::same('Geração dos 12', RedeDeDiscipulado::rotuloDaGeracao(1));
Assert::same('Geração dos 144', RedeDeDiscipulado::rotuloDaGeracao(2));
Assert::same('Geração dos 1.728', RedeDeDiscipulado::rotuloDaGeracao(3));

// quem o líder pode trazer para a equipe: o próprio ramo ou quem não está em equipe nenhuma
// pastor(1) -> 2, 3 ; 2 -> 4, 5 ; 3 -> 5 ; 4 -> 6 ; 7 está fora da rede ; 8 lidera 9 sem ninguém acima
$filhosG = $filhos + [8 => [9]];
Assert::true(RedeDeDiscipulado::podeReceber($filhosG, false, 2, 6), 'alguém do próprio ramo');
Assert::true(RedeDeDiscipulado::podeReceber($filhosG, false, 2, 7), 'quem está fora da rede');
Assert::false(RedeDeDiscipulado::podeReceber($filhosG, false, 2, 3), 'quem é de outra equipe');
Assert::false(RedeDeDiscipulado::podeReceber($filhosG, false, 2, 8), 'outro líder com equipe própria');
Assert::false(RedeDeDiscipulado::podeReceber($filhosG, false, 2, 2), 'a si mesmo');
Assert::true(RedeDeDiscipulado::podeReceber($filhosG, true, 2, 3), 'quem vê tudo move qualquer um');
