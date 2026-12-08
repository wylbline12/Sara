<?php

declare(strict_types=1);

use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\Sara\Infantil\CheckinInfantilService;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same('A7KX', CheckinInfantilService::normalizarCodigo(' a7kx '));
Assert::same('', CheckinInfantilService::normalizarCodigo('A7K'), 'código curto');
Assert::same('', CheckinInfantilService::normalizarCodigo('ZZZZ'), 'letras fora do alfabeto');
Assert::same('', CheckinInfantilService::normalizarCodigo('A0O1'), 'sem zero, O e um, que se confundem');

$codigo = CheckinInfantilService::sortearCodigo([]);
Assert::match('~^[' . CheckinInfantilService::ALFABETO . ']{4}$~', $codigo);
$todosMenosUm = [];
$alfabeto = str_split(CheckinInfantilService::ALFABETO);
foreach ($alfabeto as $a) {
    foreach ($alfabeto as $b) {
        $todosMenosUm[] = 'AA' . $a . $b;
    }
}
Assert::notContains(CheckinInfantilService::sortearCodigo($todosMenosUm), $todosMenosUm);

Assert::same(['Maria (avó)', 'João (tio)'], CheckinInfantilService::linhas("Maria (avó)\r\n\n  João (tio)  \n"));
Assert::same([], CheckinInfantilService::linhas(null));

$anos = static function (int $idade): Person {
    $nascimento = (new DateTimeImmutable('today'))->modify("-{$idade} years -1 day");

    return (new Person())->setBirthYear((int) $nascimento->format('Y'))->setBirthMonth((int) $nascimento->format('n'))->setBirthDay((int) $nascimento->format('j'))->setFlags(0);
};
Assert::true(CheckinInfantilService::ehCrianca($anos(5)));
Assert::true(CheckinInfantilService::ehCrianca($anos(CheckinInfantilService::IDADE_MAXIMA)));
Assert::false(CheckinInfantilService::ehCrianca($anos(13)));
Assert::false(CheckinInfantilService::ehAdulto($anos(15)), 'adolescente não deixa nem busca criança');
Assert::true(CheckinInfantilService::ehAdulto($anos(18)));
