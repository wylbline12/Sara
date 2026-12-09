<?php

declare(strict_types=1);

use ChurchCRM\Sara\Privacidade\BaseLegal;
use ChurchCRM\Sara\Privacidade\DireitosDoTitular;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

$d = static fn (string $dia): DateTimeImmutable => new DateTimeImmutable($dia);

Assert::same('2026-12-24', DireitosDoTitular::prazo($d('2026-12-09 22:40'))->format('Y-m-d'), '15 dias corridos a partir do dia do pedido');
Assert::same('2027-01-05', DireitosDoTitular::prazo($d('2026-12-21'))->format('Y-m-d'), 'atravessa o ano');

$prazo = $d('2026-12-24');
Assert::same(15, DireitosDoTitular::diasRestantes($prazo, $d('2026-12-09')));
Assert::same(0, DireitosDoTitular::diasRestantes($prazo, $d('2026-12-24 18:00')));
Assert::same(-2, DireitosDoTitular::diasRestantes($prazo, $d('2026-12-26')));
Assert::same('no_prazo', DireitosDoTitular::situacaoDoPrazo($prazo, $d('2026-12-20')));
Assert::same('vence_logo', DireitosDoTitular::situacaoDoPrazo($prazo, $d('2026-12-21')), 'faltando 3 dias');
Assert::same('vence_logo', DireitosDoTitular::situacaoDoPrazo($prazo, $d('2026-12-24')), 'no dia do prazo');
Assert::same('atrasado', DireitosDoTitular::situacaoDoPrazo($prazo, $d('2026-12-25')));

Assert::true(BaseLegal::valeParaSensivel(BaseLegal::CONSENTIMENTO));
Assert::true(BaseLegal::valeParaSensivel(BaseLegal::OBRIGACAO_LEGAL));
Assert::false(BaseLegal::valeParaSensivel(BaseLegal::INTERESSE_LEGITIMO), 'interesse legítimo não vale para dado sensível');
Assert::false(BaseLegal::valeParaSensivel(BaseLegal::CONTRATO));
Assert::false(BaseLegal::valeParaSensivel('inventada'));

$ok = BaseLegal::validar(['finalidade' => '  Avisos  ', 'base' => BaseLegal::INTERESSE_LEGITIMO]);
Assert::same([], $ok['erros']);
Assert::same('Avisos', $ok['valores']['finalidade']);
Assert::false($ok['valores']['sensivel']);

$sensivel = BaseLegal::validar(['finalidade' => 'Células', 'base' => BaseLegal::INTERESSE_LEGITIMO, 'sensivel' => '1']);
Assert::true(isset($sensivel['erros']['base']), 'dado sensível com base do art. 7 só é recusado');

$vazio = BaseLegal::validar([]);
Assert::true(isset($vazio['erros']['finalidade'], $vazio['erros']['base']));

foreach (BaseLegal::modelo() as $linha) {
    Assert::same([], BaseLegal::validar($linha)['erros'], 'o modelo passa na própria validação: ' . $linha['finalidade']);
}
