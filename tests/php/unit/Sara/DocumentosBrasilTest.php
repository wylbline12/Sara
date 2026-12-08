<?php

declare(strict_types=1);

use ChurchCRM\Sara\Brasil\Cep;
use ChurchCRM\Sara\Brasil\Cpf;
use ChurchCRM\Sara\Pessoa\DataDeNascimento;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::true(Cpf::valido('529.982.247-25'));
Assert::true(Cpf::valido('52998224725'), 'sem pontuação');
Assert::true(Cpf::valido('111.444.777-35'));
Assert::false(Cpf::valido('529.982.247-24'), 'segundo dígito errado');
Assert::false(Cpf::valido('529.982.247-15'), 'primeiro dígito errado');
Assert::false(Cpf::valido('111.111.111-11'), 'todos os dígitos iguais');
Assert::false(Cpf::valido('5299822472'), 'dígitos de menos');
Assert::false(Cpf::valido(''));
Assert::same('529.982.247-25', Cpf::formatar('52998224725'));
Assert::same('529.982.247-25', Cpf::formatar(' 529982247-25 '));
Assert::same('123', Cpf::formatar('123'), 'incompleto fica como veio');

Assert::true(Cep::valido('30140-071'));
Assert::true(Cep::valido('30140071'));
Assert::false(Cep::valido('3014007'));
Assert::same('30140-071', Cep::formatar('30140071'));
Assert::same('SW1A 1AA', Cep::formatar('SW1A 1AA'), 'código postal estrangeiro fica como veio');

Assert::same('1985-10-02', DataDeNascimento::paraIso('1985-10-02'));
Assert::same('1985-10-02', DataDeNascimento::paraIso('10/02/1985'), 'formato antigo MM/DD/AAAA');
Assert::same('', DataDeNascimento::paraIso('1985-02-30'), 'dia que não existe');
Assert::same('', DataDeNascimento::paraIso('02/10'));
Assert::same('', DataDeNascimento::paraIso(''));
