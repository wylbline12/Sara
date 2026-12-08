<?php

declare(strict_types=1);

use ChurchCRM\Sara\Busca\ProvedoresDeBusca;
use ChurchCRM\Sara\Busca\TermosDeBusca;
use ChurchCRM\Sara\Site\BuscaDoSite;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same(['ana', 'souza'], TermosDeBusca::palavras("  ana \t souza ana "));
Assert::same([], TermosDeBusca::palavras('   '));
Assert::count(5, TermosDeBusca::palavras('a b c d e f g'));

Assert::same('11912345678', TermosDeBusca::digitos('(11) 91234-5678'));
Assert::same('52998224725', TermosDeBusca::digitos('529.982.247-25'));
Assert::same('', TermosDeBusca::digitos('123'));
Assert::same('', TermosDeBusca::digitos('rua 1234'));

Assert::same('%50\%\_off%', TermosDeBusca::like('50%_off'));
Assert::same("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(c, '(', ''), ')', ''), '-', ''), ' ', ''), '.', ''), '+', ''), '/', '')", TermosDeBusca::soDigitos('c'));

$chaves = array_map(static function ($provedor): string {
    $propriedade = new ReflectionProperty($provedor, 'pluralNoun');

    return $propriedade->getValue($provedor);
}, ProvedoresDeBusca::todos());
Assert::same([], array_values(array_diff($chaves, array_keys(ProvedoresDeBusca::ICONES))));
Assert::same('fa-magnifying-glass', ProvedoresDeBusca::icone('Outro'));

Assert::same(['culto', 'de', 'natal'], BuscaDoSite::palavras('culto de natal'));
Assert::same(['culto'], BuscaDoSite::palavras('o culto a'));
Assert::same([], BuscaDoSite::palavras('x'));
