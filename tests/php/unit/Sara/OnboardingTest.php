<?php

declare(strict_types=1);

use ChurchCRM\Sara\Onboarding\CultosSemanais;
use ChurchCRM\Sara\Onboarding\Onboarding;
use ChurchCRM\Sara\Onboarding\PastorTitular;
use ChurchCRM\Sara\Onboarding\ServidorDeEmail;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

// Na entrada: só administrador, só antes de concluir, e só na primeira entrada ou sem dados básicos.
Assert::true(Onboarding::deveAbrir(true, false, 1, true), 'primeira entrada do admin');
Assert::true(Onboarding::deveAbrir(true, false, 40, false), 'igreja sem dados básicos');
Assert::false(Onboarding::deveAbrir(true, false, 40, true), 'admin antigo de igreja já cadastrada');
Assert::false(Onboarding::deveAbrir(true, true, 1, false), 'assistente concluído não abre mais');
Assert::false(Onboarding::deveAbrir(false, false, 1, false), 'quem não é admin não vê o assistente');

Assert::same('cultos', Onboarding::proximo('igreja'));
Assert::null(Onboarding::proximo('cores'));
Assert::null(Onboarding::anterior('igreja'));
Assert::same('email', Onboarding::anterior('cores'));
Assert::false(Onboarding::existe('concluir'));
Assert::same('pastor', Onboarding::primeiroPendente(['igreja' => true, 'cultos' => true, 'pastor' => false, 'email' => false, 'cores' => true]));
Assert::same('igreja', Onboarding::primeiroPendente(array_fill_keys(Onboarding::PASSOS, true)), 'tudo pronto volta ao começo');

// Cultos: linha nova vazia é ignorada, linha existente pode ser removida, dia e hora são conferidos.
$lido = CultosSemanais::ler([
    ['id' => '0', 'nome' => ' Culto da família ', 'dia' => 'Sunday', 'hora' => '18:00'],
    ['id' => '0', 'nome' => '', 'dia' => 'Sunday', 'hora' => ''],
    ['id' => '7', 'nome' => 'Church Service', 'dia' => 'Sunday', 'hora' => '10:30', 'remover' => '1'],
    ['id' => '8', 'nome' => 'Culto de oração', 'dia' => 'Wednesday', 'hora' => '20:00'],
]);
Assert::same([], $lido['erros']);
Assert::same([7], $lido['remover']);
Assert::same([
    ['id' => 0, 'nome' => 'Culto da família', 'dia' => 'Sunday', 'hora' => '18:00'],
    ['id' => 8, 'nome' => 'Culto de oração', 'dia' => 'Wednesday', 'hora' => '20:00'],
], $lido['salvar']);

$lido = CultosSemanais::ler([
    ['id' => '0', 'nome' => 'Célula', 'dia' => 'Funday', 'hora' => '19:30'],
    ['id' => '0', 'nome' => 'Jovens', 'dia' => 'Saturday', 'hora' => '25:00'],
    ['id' => '3', 'nome' => '', 'dia' => 'Sunday', 'hora' => '09:00'],
]);
Assert::count(3, $lido['erros']);
Assert::same([], $lido['salvar']);
Assert::same([], CultosSemanais::ler('não é lista')['salvar']);

// E-mail: servidor com porta, criptografia conhecida, senha exigida só sem senha gravada.
$email = ServidorDeEmail::ler(['servidor' => ' smtp.hostinger.com:465 ', 'criptografia' => 'ssl', 'usuario' => 'contato@igreja.com.br', 'senha' => ''], true);
Assert::same([], $email['erros']);
Assert::same('smtp.hostinger.com:465', $email['servidor']);
Assert::count(1, ServidorDeEmail::ler(['servidor' => 'smtp.hostinger.com:465', 'criptografia' => 'ssl', 'usuario' => 'contato@igreja.com.br'], false)['erros']);
Assert::count(2, ServidorDeEmail::ler(['servidor' => 'smtp://x y', 'criptografia' => 'starttls'], false)['erros']);
Assert::same([], ServidorDeEmail::ler(['servidor' => 'localhost:1025', 'criptografia' => ''], false)['erros'], 'sem usuário não pede senha');

// Pastor: nome e sobrenome de 2 a 50 letras; e-mail só se preenchido.
Assert::same([], PastorTitular::validar(['nome' => 'João', 'sobrenome' => 'Silva', 'email' => '', 'celular' => '']));
Assert::count(2, PastorTitular::validar(['nome' => 'J', 'sobrenome' => '', 'email' => '']));
Assert::count(1, PastorTitular::validar(['nome' => 'João', 'sobrenome' => 'Silva', 'email' => 'não é e-mail']));

// Vários pastores: linha nova vazia é ignorada, linha existente pode sair da lista, função cai em "pastor" se inválida.
$pastores = PastorTitular::ler([
    ['id' => '0', 'funcao' => 'pastor', 'nome' => 'João', 'sobrenome' => 'Silva', 'email' => '', 'celular' => ''],
    ['id' => '0', 'funcao' => 'pastora', 'nome' => 'Maria', 'sobrenome' => 'Silva', 'email' => 'maria@igreja.com.br', 'celular' => ''],
    ['id' => '0', 'funcao' => 'pastor', 'nome' => '', 'sobrenome' => '', 'email' => '', 'celular' => ''],
    ['id' => '9', 'funcao' => 'pastor', 'nome' => 'Pedro', 'sobrenome' => 'Souza', 'remover' => '1'],
    ['id' => '0', 'funcao' => 'xyz', 'nome' => 'Ana', 'sobrenome' => 'Lima'],
]);
Assert::same([], $pastores['erros']);
Assert::count(3, $pastores['salvar']);
Assert::same([9], $pastores['remover']);
Assert::same('pastora', $pastores['salvar'][1]['funcao']);
Assert::same('pastor', $pastores['salvar'][2]['funcao']);
Assert::count(1, PastorTitular::ler([['id' => '0', 'nome' => '', 'sobrenome' => '']])['erros'], 'sem nenhum pastor pede pelo menos um');
Assert::true(PastorTitular::ler([['id' => '0', 'nome' => 'A', 'sobrenome' => 'Silva']])['erros'] !== [], 'nome curto demais');
