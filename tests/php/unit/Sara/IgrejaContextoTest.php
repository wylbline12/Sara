<?php

declare(strict_types=1);

use ChurchCRM\Sara\Igreja\IgrejaContexto;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

// Uma instalação, uma igreja: sem banco disponível, a igreja da instalação é a sede.
Assert::same(IgrejaContexto::SEDE, IgrejaContexto::id());
Assert::same(IgrejaContexto::SEDE, IgrejaContexto::igrejaParaNovoRegistro(), 'registro novo nasce na igreja da instalação');
Assert::null(IgrejaContexto::filtro(), 'sem usuário logado nada é filtrado');
Assert::null(IgrejaContexto::ativaId());

Assert::same('saracabana.com.br', IgrejaContexto::normalizarEndereco('WWW.SaraCabana.com.br'));
Assert::same('saracabana.com.br', IgrejaContexto::normalizarEndereco('https://saracabana.com.br:8443/admin'));
Assert::same('emauz.com.br', IgrejaContexto::normalizarEndereco(' emauz.com.br '));
Assert::same('', IgrejaContexto::normalizarEndereco(''));
