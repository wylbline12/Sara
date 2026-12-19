<?php

declare(strict_types=1);

use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\Sara\Identidade\IdentidadeVisual;
use ChurchCRM\Sara\Site\Paleta;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

// Cores: #rgb vira #rrggbb, sem # também vale, e o que não é cor some.
Assert::same('#aabbcc', IdentidadeVisual::cor('#ABC'));
Assert::same('#1a2b3c', IdentidadeVisual::cor(' 1A2B3C '));
Assert::null(IdentidadeVisual::cor(''));
Assert::null(IdentidadeVisual::cor('red'));
Assert::null(IdentidadeVisual::cor('#12345'));
Assert::null(IdentidadeVisual::cor('#123456; } body { color: red'));
Assert::null(IdentidadeVisual::cor(null));

// Nome de exibição: o escolhido, senão o nome da igreja.
$igreja = (new Igreja())->setNome('Igreja Vila Nova');
Assert::same('Igreja Vila Nova', IdentidadeVisual::nomeDa($igreja));
$igreja->setNomeExibicao('  Vila Nova  ');
Assert::same('Vila Nova', IdentidadeVisual::nomeDa($igreja));

// Painel: a primária só entra quando a pessoa não escolheu cor própria; secundária e destaque sempre.
$cores = ['primaria' => '#d63939', 'secundaria' => '#066fd1', 'destaque' => '#f59f00'];
$css = IdentidadeVisual::css($cores, true);
Assert::contains('--tblr-primary: #d63939', $css);
Assert::contains('--tblr-primary-rgb: 214, 57, 57', $css);
Assert::contains('color-mix(in oklab, #066fd1 10%', $css);
Assert::contains('--tblr-navbar-active-border-color: #f59f00', $css);
Assert::notContains('--tblr-primary:', IdentidadeVisual::css($cores, false));
Assert::same('', IdentidadeVisual::css(['primaria' => null, 'secundaria' => null, 'destaque' => null], true));

// Site: sem escolha, secundária e destaque seguem a primária; a primária vazia usa o verde da marca.
$paleta = IdentidadeVisual::paletaDoSite((new Igreja())->setCorPrimaria('#f59f00'));
Assert::same('#f59f00', $paleta['cor']);
Assert::same('#f59f00', $paleta['secundaria']);
Assert::same('#f59f00', $paleta['destaque']);
Assert::true(Paleta::contraste($paleta['secundariaForte'], '#ffffff') >= 4.5, 'texto branco legível na chamada');
$padrao = IdentidadeVisual::paletaDoSite((new Igreja())->setCorSecundaria('#066fd1'));
Assert::same(IdentidadeVisual::PRIMARIA_PADRAO, $padrao['cor']);
Assert::same('#066fd1', $padrao['secundaria']);
