<?php

declare(strict_types=1);

use ChurchCRM\Sara\Financeiro\LeitorDeExtrato;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

Assert::same(1234.56, LeitorDeExtrato::valor('1.234,56'));
Assert::same(-1234.56, LeitorDeExtrato::valor('-1.234,56'));
Assert::same(-1234.56, LeitorDeExtrato::valor('-1234.56'));
Assert::same(-50.0, LeitorDeExtrato::valor('R$ 50,00 D'));
Assert::same(50.0, LeitorDeExtrato::valor('50,00 C'));
Assert::same(-89.9, LeitorDeExtrato::valor('(89,90)'));
Assert::same(-10.0, LeitorDeExtrato::valor('10,00-'));
Assert::same(1500.0, LeitorDeExtrato::valor('1.500'), 'três casas depois do ponto é milhar');
Assert::same(1234567.89, LeitorDeExtrato::valor('1,234,567.89'));
Assert::null(LeitorDeExtrato::valor('PIX'));
Assert::null(LeitorDeExtrato::valor(''));

Assert::same('2026-12-05', LeitorDeExtrato::data('05/12/2026'));
Assert::same('2026-12-05', LeitorDeExtrato::data('5/12/26'));
Assert::same('2026-12-05', LeitorDeExtrato::data('2026-12-05 10:30'));
Assert::same('2026-12-05', LeitorDeExtrato::data('05.12.2026'));
Assert::null(LeitorDeExtrato::data('31/02/2026'));
Assert::null(LeitorDeExtrato::data('Saldo'));

// OFX 1.x (SGML, sem fechar as tags), em Windows-1252, como os bancos brasileiros exportam.
$ofx = "OFXHEADER:100\r\nDATA:OFXSGML\r\nVERSION:102\r\nCHARSET:1252\r\n\r\n<OFX><SIGNONMSGSRSV1><SONRS><FI><ORG>Banco do Brasil<FID>001</FI></SONRS></SIGNONMSGSRSV1>"
    . "<BANKMSGSRSV1><STMTTRNRS><STMTRS><CURDEF>BRL<BANKACCTFROM><BANKID>001<ACCTID>12345-6<ACCTTYPE>CHECKING</BANKACCTFROM>"
    . "<BANKTRANLIST><DTSTART>20261201000000[-3:BRT]<DTEND>20261231000000[-3:BRT]"
    . "<STMTTRN><TRNTYPE>DEBIT<DTPOSTED>20261205120000[-3:BRT]<TRNAMT>-350.00<FITID>A1<CHECKNUM>778<MEMO>" . mb_convert_encoding('Pagto conta luz Energisa', 'Windows-1252', 'UTF-8') . "</STMTTRN>"
    . "<STMTTRN><TRNTYPE>CREDIT<DTPOSTED>20261207<TRNAMT>1250,40<FITID>A2<NAME>" . mb_convert_encoding('PIX RECEBIDO JOÃO', 'Windows-1252', 'UTF-8') . "<MEMO>PIX RECEBIDO</STMTTRN>"
    . "<STMTTRN><TRNTYPE>OTHER<DTPOSTED>20261208<TRNAMT>0.00<FITID>A3<MEMO>zerado</STMTTRN>"
    . "</BANKTRANLIST><LEDGERBAL><BALAMT>9876.54<DTASOF>20261231</LEDGERBAL></STMTRS></STMTTRNRS></BANKMSGSRSV1></OFX>";
$lido = LeitorDeExtrato::ler($ofx);
Assert::same('ofx', $lido['formato']);
Assert::same('Banco do Brasil', $lido['banco']);
Assert::same('12345-6', $lido['conta']);
Assert::same('2026-12-01', $lido['inicio']);
Assert::same('2026-12-31', $lido['fim']);
Assert::same(9876.54, $lido['saldo']);
Assert::count(2, $lido['itens'], 'transação de valor zero fica de fora');
Assert::same(['data' => '2026-12-05', 'valor' => -350.0, 'descricao' => 'Pagto conta luz Energisa', 'documento' => '778', 'fitid' => 'A1'], $lido['itens'][0]);
Assert::same(1250.4, $lido['itens'][1]['valor'], 'vírgula decimal no OFX');
Assert::same('PIX RECEBIDO JOÃO', $lido['itens'][1]['descricao'], 'converte para UTF-8 e não repete o MEMO contido no NAME');

// OFX 2 (XML).
$xml = '<?xml version="1.0"?><OFX><BANKMSGSRSV1><STMTTRNRS><STMTRS><BANKTRANLIST>'
    . '<STMTTRN><TRNTYPE>DEBIT</TRNTYPE><DTPOSTED>20261110</DTPOSTED><TRNAMT>-12.90</TRNAMT><FITID>X9</FITID><NAME>Tarifa</NAME><MEMO>Tarifa pacote &amp; servicos</MEMO></STMTTRN>'
    . '</BANKTRANLIST></STMTRS></STMTTRNRS></BANKMSGSRSV1></OFX>';
$lido = LeitorDeExtrato::ler($xml);
Assert::same('Tarifa pacote & servicos', $lido['itens'][0]['descricao']);
Assert::same('2026-11-10', $lido['inicio'], 'sem DTSTART o período vem das transações');

// CSV com cabeçalho, ponto e vírgula, linhas de saldo e valor com sinal.
$csv = "Extrato conta corrente\nData;Histórico;Documento;Valor (R$);Saldo (R$)\n01/12/2026;SALDO ANTERIOR;;;1.000,00\n"
    . "02/12/2026;PIX ENVIADO Papelaria Central;123;-89,90;910,10\n03/12/2026;DEPOSITO;;1.500,00;2.410,10\n"
    . "03/12/2026;SALDO DO DIA;;;2.410,10\n";
$lido = LeitorDeExtrato::ler($csv);
Assert::same('csv', $lido['formato']);
Assert::count(2, $lido['itens'], 'linhas de saldo ficam de fora');
Assert::same(['data' => '2026-12-02', 'valor' => -89.9, 'descricao' => 'PIX ENVIADO Papelaria Central', 'documento' => '123', 'fitid' => ''], $lido['itens'][0]);
Assert::same(1500.0, $lido['itens'][1]['valor']);

// CSV com colunas de crédito e débito, separado por vírgula.
$lido = LeitorDeExtrato::ler("Data,Descrição,Crédito,Débito\n2026-12-10,\"Aluguel, salão\",,\"2.000,00\"\n2026-12-11,Oferta,300.00,\n");
Assert::same([-2000.0, 300.0], array_column($lido['itens'], 'valor'));
Assert::same('Aluguel, salão', $lido['itens'][0]['descricao']);

// CSV com coluna D/C.
$lido = LeitorDeExtrato::ler("Data;Lançamento;Valor;D/C\n10/12/2026;Energia;150,00;D\n11/12/2026;Doação;80,00;C\n");
Assert::same([-150.0, 80.0], array_column($lido['itens'], 'valor'));

// CSV sem cabeçalho: data, descrição e valor pela posição.
$lido = LeitorDeExtrato::ler("15/12/2026;Tarifa bancária;-25,00\n");
Assert::same(-25.0, $lido['itens'][0]['valor']);
Assert::same('Tarifa bancária', $lido['itens'][0]['descricao']);

Assert::exception(static fn () => LeitorDeExtrato::ler("nome;idade\nAna;30\n"), InvalidArgumentException::class);
Assert::exception(static fn () => LeitorDeExtrato::ler(''), InvalidArgumentException::class);
