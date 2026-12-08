<?php

declare(strict_types=1);

use ChurchCRM\model\ChurchCRM\Musica;
use ChurchCRM\Sara\Louvor\Cifra;
use ChurchCRM\Sara\Louvor\RepertorioService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same('G', Cifra::normalizarTom(' g '));
Assert::same('Bb', Cifra::normalizarTom('bb'));
Assert::same('F#m', Cifra::normalizarTom('f#m'));
Assert::same('', Cifra::normalizarTom('H'));
Assert::same('', Cifra::normalizarTom('Gmaj7'), 'tom não é acorde');
Assert::true(Cifra::ehMenor('Am'));
Assert::false(Cifra::ehMenor('A'));

Assert::same(['C', 'Db', 'D', 'Eb', 'E', 'F', 'F#', 'G', 'Ab', 'A', 'Bb', 'B'], Cifra::tons('G'));
Assert::same(['Cm', 'C#m', 'Dm', 'Ebm', 'Em', 'Fm', 'F#m', 'Gm', 'G#m', 'Am', 'Bbm', 'Bm'], Cifra::tons('Em'));

Assert::same(2, Cifra::distancia('G', 'A'));
Assert::same(10, Cifra::distancia('G', 'F'));
Assert::same(0, Cifra::distancia('Bb', 'A#'), 'mesmo som, nome diferente');
Assert::null(Cifra::distancia('G', 'X'));

Assert::true(Cifra::ehAcorde('C#m7'));
Assert::true(Cifra::ehAcorde('D/F#'));
Assert::true(Cifra::ehAcorde('Gsus4'));
Assert::false(Cifra::ehAcorde('Deus'));
Assert::true(Cifra::ehLinhaDeAcordes('  G   D/F#   Em  '));
Assert::true(Cifra::ehLinhaDeAcordes('Intro: G  D  | Em  C'), 'rótulo antes dos acordes');
Assert::false(Cifra::ehLinhaDeAcordes('A minha alma engrandece'));
Assert::false(Cifra::ehLinhaDeAcordes(''));

Assert::same('A', Cifra::transporAcorde('G', 2));
Assert::same('Bb/D', Cifra::transporAcorde('G/B', 3, true));
Assert::same('F#m7', Cifra::transporAcorde('Em7', 2));

// Cada acorde fica na coluna da sílaba; um nome mais comprido empurra só o vizinho.
Assert::same("A       E/G#  F#m\nGrande é o Senhor", Cifra::transpor("G       D/F#  Em\nGrande é o Senhor", 'G', 'A'));
Assert::same('F C/E  Dm Bb', Cifra::transpor('G D/F# Em C', 'G', 'F'), 'tom com bemol escreve bemol; o Dm fica na coluna do Em');
Assert::same('Intro: A  E', Cifra::transpor('Intro: G  D', 'G', 'A'));
Assert::same('[A]Grande é o [E]Senhor [refrão]', Cifra::transpor('[G]Grande é o [D]Senhor [refrão]', 'G', 'A'));
Assert::same('A minha alma', Cifra::transpor('A minha alma', 'G', 'A'), 'letra que começa com nota não muda');
Assert::same('G D', Cifra::transpor('G D', 'G', 'G'));

$linhas = Cifra::linhas("G  D\n[G]Santo [x]");
Assert::true($linhas[0]['acordes']);
Assert::same([['acorde' => true, 'texto' => 'G'], ['acorde' => false, 'texto' => 'Santo '], ['acorde' => false, 'texto' => '[x]']], $linhas[1]['partes']);

Assert::same('adoração, Ceia, rápida', RepertorioService::etiquetas(' adoração ,ceia, Ceia,, rápida '));

$musica = (new Musica())->setTom('G');
Assert::true(RepertorioService::tomServe($musica, ''));
Assert::true(RepertorioService::tomServe($musica, 'Bb'));
Assert::false(RepertorioService::tomServe($musica, 'Em'), 'música em tom maior não vai para tom menor');
Assert::true(RepertorioService::tomServe((new Musica())->setTom(''), 'Em'));
