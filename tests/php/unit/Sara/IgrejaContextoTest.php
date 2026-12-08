<?php

declare(strict_types=1);

use ChurchCRM\Sara\Igreja\IgrejaContexto;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

// Igreja ativa
Assert::same(2, IgrejaContexto::escolherAtiva(2, [1, 2]), 'mantém a igreja da sessão quando acessível');
Assert::same(1, IgrejaContexto::escolherAtiva(3, [1, 2]), 'igreja sem acesso cai na primeira acessível');
Assert::same(5, IgrejaContexto::escolherAtiva(null, [5, 7]), 'sem escolha na sessão usa a primeira acessível');
Assert::same(IgrejaContexto::TODAS, IgrejaContexto::escolherAtiva(IgrejaContexto::TODAS, [1, 2]), '"todas" para quem acessa mais de uma');
Assert::same(4, IgrejaContexto::escolherAtiva(IgrejaContexto::TODAS, [4]), '"todas" não vale para quem acessa uma só');

// Retorno depois de trocar de igreja
Assert::same('/people/dashboard', IgrejaContexto::caminhoDeRetorno('/people/dashboard', ''));
Assert::same('/v2/x?a=1&b=2', IgrejaContexto::caminhoDeRetorno('/v2/x?a=1&b=2', ''));
Assert::same('/crm/admin/', IgrejaContexto::caminhoDeRetorno('/crm/admin/', '/crm'));
Assert::same('/', IgrejaContexto::caminhoDeRetorno('https://mal.example/people', ''), 'outro domínio');
Assert::same('/', IgrejaContexto::caminhoDeRetorno('//mal.example/people', ''), 'URL sem esquema');
Assert::same('/crm/', IgrejaContexto::caminhoDeRetorno('/outro/app', '/crm'), 'fora da pasta do sistema');
Assert::same('/', IgrejaContexto::caminhoDeRetorno('', ''), 'vazio');
Assert::same('/', IgrejaContexto::caminhoDeRetorno('/\\mal.example', ''), 'barra invertida');
Assert::same('/', IgrejaContexto::caminhoDeRetorno('javascript:alert(1)', ''), 'esquema perigoso');
