<?php

declare(strict_types=1);

use ChurchCRM\model\ChurchCRM\CentroDeCusto;
use ChurchCRM\model\ChurchCRM\Contribuicao;
use ChurchCRM\model\ChurchCRM\Deposit;
use ChurchCRM\model\ChurchCRM\DonationFund;
use ChurchCRM\model\ChurchCRM\Extrato;
use ChurchCRM\model\ChurchCRM\ExtratoItem;
use ChurchCRM\model\ChurchCRM\Lancamento;
use ChurchCRM\model\ChurchCRM\Orcamento;
use ChurchCRM\model\ChurchCRM\PagamentoDaRevisao;
use ChurchCRM\Sara\Privacidade\AuditaAlteracaoFinanceira;
use ChurchCRM\Sara\Privacidade\RegistroDeAcesso;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same('Planilha de pessoas: 12 linhas', RegistroDeAcesso::resumir("  Planilha de pessoas:\n 12   linhas "));
$longo = RegistroDeAcesso::resumir(str_repeat('á', 300));
Assert::same(255, mb_strlen($longo), 'cabe na coluna de 255');
Assert::true(str_ends_with($longo, '…'));
Assert::same('', RegistroDeAcesso::resumir('   '));

$tipos = RegistroDeAcesso::tipos();
foreach ([RegistroDeAcesso::TIPO_FICHA_DA_REVISAO, RegistroDeAcesso::TIPO_FINANCEIRO, RegistroDeAcesso::TIPO_EXPORTACAO, RegistroDeAcesso::TIPO_ENTRAR_COMO, 'anotacao_pastoral', 'dados_titular'] as $tipo) {
    Assert::true(isset($tipos[$tipo]), "o filtro oferece o tipo {$tipo}");
    Assert::true(mb_strlen($tipo) <= 30, "{$tipo} cabe em acs_Tipo");
}
foreach (array_keys(RegistroDeAcesso::acoes()) as $acao) {
    Assert::true(mb_strlen($acao) <= 20, "{$acao} cabe em acs_Acao");
}
Assert::true(isset(RegistroDeAcesso::acoes()[RegistroDeAcesso::ENTRAR], RegistroDeAcesso::acoes()[RegistroDeAcesso::SAIR]));

foreach ([Lancamento::class, CentroDeCusto::class, Orcamento::class, Extrato::class, ExtratoItem::class, Contribuicao::class, PagamentoDaRevisao::class, Deposit::class, DonationFund::class] as $modelo) {
    Assert::true(in_array(AuditaAlteracaoFinanceira::class, class_uses($modelo), true), "{$modelo} vai para a auditoria");
}

$camposMudados = static function (object $modelo): array {
    $modelo->preUpdate();

    return (fn (): array => $this->camposMudadosNaAuditoria)->call($modelo);
};
$conta = new Lancamento();
$conta->setNew(false);
$conta->setValor('150.00')->setDescricao('Energia');
Assert::same(['Descricao', 'Valor'], (static function (array $campos): array {
    sort($campos);

    return $campos;
})($camposMudados($conta)), 'o detalhe traz o nome dos campos, não o da coluna');
