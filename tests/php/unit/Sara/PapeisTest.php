<?php

declare(strict_types=1);

use ChurchCRM\Sara\Acesso\Papeis;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

// Qualquer combinação soma as permissões, sem repetir
$soma = Papeis::combinar(['secretaria', 'tesouraria', 'lider_equipe']);
Assert::contains('financas', $soma);
Assert::contains('add', $soma);
Assert::contains('meus_ministerios', $soma);
Assert::same(count($soma), count(array_unique($soma)));
Assert::same([], Papeis::combinar(['lider_celula']));
Assert::same([Papeis::CANTINA], Papeis::combinar(['cantina']));
Assert::contains(Papeis::CANTINA, Papeis::combinar(['pastor']));
Assert::notContains(Papeis::CANTINA, Papeis::combinar(['secretaria']));
Assert::same([], Papeis::combinar(['inexistente']));

// O pastor tem tudo, inclusive gerir usuários, e pode dar qualquer papel
$pastor = Papeis::combinar(['pastor']);
Assert::contains(Papeis::GERIR_USUARIOS, $pastor);
Assert::true(Papeis::podeAtribuir($pastor, array_keys(Papeis::permissoes())));

// Quem é só secretaria não dá tesouraria nem pastor, mas dá papéis sem permissão extra
$secretaria = Papeis::combinar(['secretaria']);
Assert::false(Papeis::podeAtribuir($secretaria, ['tesouraria']));
Assert::false(Papeis::podeAtribuir($secretaria, ['pastor']));
Assert::true(Papeis::podeAtribuir($secretaria, ['secretaria', 'lider_celula']));
Assert::false(Papeis::podeAtribuir($secretaria, ['cantina']));

// Papel inexistente nunca é aceito
Assert::false(Papeis::podeAtribuir($pastor, ['admin']));

// Quem soma papéis passa a poder dar a soma
$duplo = Papeis::combinar(['secretaria', 'tesouraria']);
Assert::true(Papeis::podeAtribuir($duplo, ['secretaria', 'tesouraria']));
Assert::false(Papeis::podeAtribuir($duplo, ['pastor']));
