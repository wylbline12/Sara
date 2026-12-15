<?php

namespace ChurchCRM\Sara\Cantina;

use ChurchCRM\model\ChurchCRM\CantinaAviso;
use ChurchCRM\model\ChurchCRM\CantinaAvisoQuery;
use ChurchCRM\model\ChurchCRM\CantinaCliente;
use ChurchCRM\model\ChurchCRM\CantinaClienteQuery;
use ChurchCRM\model\ChurchCRM\CantinaDiaQuery;
use ChurchCRM\model\ChurchCRM\CantinaPagamento;
use ChurchCRM\model\ChurchCRM\CantinaPagamentoQuery;
use ChurchCRM\model\ChurchCRM\CantinaVendaItemQuery;
use ChurchCRM\model\ChurchCRM\CantinaVendaQuery;

/** Conta do fiado: saldo por cliente, pagamentos parciais e cobrança por WhatsApp (botão com mensagem pronta). */
class FiadoDaCantina
{
    public const MODELO_PADRAO = "Olá, {nome}! Aqui é da {cantina}. No dia {data_cantina} (equipe {equipe}) ficou no fiado: {produtos}, no valor de R\$ {valor}.\nSeu total em aberto é R\$ {total_em_aberto}. O fechamento do fiado é {data_fechamento}.\nPagamento por PIX: {chave_pix}.\nDeus abençoe! Se não quiser receber estes avisos, responda SAIR.";

    public static function chave(string $cliente): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $cliente) ?? $cliente));
    }

    /**
     * Soma compras no fiado e pagamentos por cliente, em centavos.
     *
     * @param list<array{cliente: string, centavos: int, vendaId: int}> $compras  em ordem cronológica
     * @param list<array{cliente: string, centavos: int}>                $pagamentos
     *
     * @return array<string, array{cliente: string, devido: int, pago: int, saldo: int, ultimaVendaId: int}>
     */
    public static function saldos(array $compras, array $pagamentos): array
    {
        $contas = [];
        foreach ($compras as $c) {
            $k = self::chave($c['cliente']);
            $contas[$k] ??= ['cliente' => trim($c['cliente']), 'devido' => 0, 'pago' => 0, 'saldo' => 0, 'ultimaVendaId' => 0];
            $contas[$k]['devido'] += $c['centavos'];
            $contas[$k]['ultimaVendaId'] = $c['vendaId'];
        }
        foreach ($pagamentos as $p) {
            $k = self::chave($p['cliente']);
            if (isset($contas[$k])) {
                $contas[$k]['pago'] += $p['centavos'];
            }
        }
        foreach ($contas as $k => $conta) {
            $contas[$k]['saldo'] = $conta['devido'] - $conta['pago'];
        }

        return $contas;
    }

    /** @return array<string, array{cliente: string, devido: int, pago: int, saldo: int, ultimaVendaId: int}> contas da igreja (inclui as quitadas) */
    public static function contas(int $igrejaId): array
    {
        $compras = [];
        foreach (CantinaVendaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByForma(VendaDaCantina::FIADO)
            ->filterByCancelada(false)
            ->orderById()
            ->find() as $v) {
            $compras[] = ['cliente' => (string) $v->getCliente(), 'centavos' => (int) round(((float) $v->getTotal()) * 100), 'vendaId' => (int) $v->getId()];
        }
        $pagamentos = [];
        foreach (CantinaPagamentoQuery::create()->filterByIgrejaId($igrejaId)->find() as $p) {
            $pagamentos[] = ['cliente' => $p->getCliente(), 'centavos' => (int) round(((float) $p->getValor()) * 100)];
        }

        return self::saldos($compras, $pagamentos);
    }

    /** @return array<string, array{cliente: string, devido: int, pago: int, saldo: int, ultimaVendaId: int}> só quem ainda deve */
    public static function emAberto(int $igrejaId): array
    {
        return array_filter(self::contas($igrejaId), static fn (array $c): bool => $c['saldo'] > 0);
    }

    /** @throws \InvalidArgumentException */
    public static function registrarPagamento(int $igrejaId, int $usuarioId, string $cliente, string $valor, string $forma, \DateTimeImmutable $agora): CantinaPagamento
    {
        $conta = self::contas($igrejaId)[self::chave($cliente)] ?? null;
        if ($conta === null || $conta['saldo'] <= 0) {
            throw new \InvalidArgumentException(gettext('Este cliente não tem fiado em aberto.'));
        }
        $reais = CantinaService::preco($valor);
        if ($reais === null || (float) $reais <= 0) {
            throw new \InvalidArgumentException(gettext('Informe um valor válido para o pagamento, por exemplo 10,00.'));
        }
        $centavos = (int) round(((float) $reais) * 100);
        if ($centavos > $conta['saldo']) {
            throw new \InvalidArgumentException(sprintf(gettext('O valor é maior que o saldo em aberto (R$ %s).'), number_format($conta['saldo'] / 100, 2, ',', '.')));
        }
        if (!in_array($forma, [VendaDaCantina::DINHEIRO, VendaDaCantina::PIX, VendaDaCantina::CARTAO], true)) {
            throw new \InvalidArgumentException(gettext('Escolha a forma de pagamento.'));
        }
        $pagamento = (new CantinaPagamento())
            ->setIgrejaId($igrejaId)
            ->setCliente($conta['cliente'])
            ->setValor($reais)
            ->setForma($forma)
            ->setCriadoEm($agora)
            ->setCriadoPor($usuarioId > 0 ? $usuarioId : null);
        $pagamento->save();

        return $pagamento;
    }

    /** Só dígitos, com 55 na frente; null se vazio. @throws \InvalidArgumentException */
    public static function normalizarTelefone(string $telefone): ?string
    {
        $d = preg_replace('/\D+/', '', $telefone) ?? '';
        if ($d === '') {
            return null;
        }
        if (strlen($d) === 10 || strlen($d) === 11) {
            $d = '55' . $d;
        }
        if (!preg_match('/^55\d{10,11}$/', $d)) {
            throw new \InvalidArgumentException(gettext('Telefone inválido. Use DDD e número, por exemplo (11) 91234-5678.'));
        }

        return $d;
    }

    /** @throws \InvalidArgumentException */
    public static function salvarCliente(int $igrejaId, string $nome, string $telefone, bool $naoCobrar): CantinaCliente
    {
        $nome = trim($nome);
        if ($nome === '' || !isset(self::contas($igrejaId)[self::chave($nome)])) {
            throw new \InvalidArgumentException(gettext('Cliente não encontrado.'));
        }
        $fone = self::normalizarTelefone($telefone);
        $cliente = CantinaClienteQuery::create()->filterByIgrejaId($igrejaId)->filterByNome($nome)->findOne() ?? (new CantinaCliente())->setIgrejaId($igrejaId)->setNome($nome);
        $cliente->setTelefone($fone)->setNaoCobrar($naoCobrar)->save();

        return $cliente;
    }

    public static function cliente(int $igrejaId, string $nome): ?CantinaCliente
    {
        return CantinaClienteQuery::create()->filterByIgrejaId($igrejaId)->filterByNome($nome)->findOne();
    }

    public static function aviso(int $igrejaId): CantinaAviso
    {
        $aviso = CantinaAvisoQuery::create()->filterByIgrejaId($igrejaId)->findOne();
        if ($aviso === null) {
            $aviso = (new CantinaAviso())->setIgrejaId($igrejaId)->setNome('Cantina');
        }

        return $aviso;
    }

    /**
     * @param array<string, mixed> $dados nome, pix, fechamento (Y-m-d) e modelo
     *
     * @throws \InvalidArgumentException
     */
    public static function salvarAviso(int $igrejaId, array $dados): CantinaAviso
    {
        $nome = trim((string) ($dados['nome'] ?? ''));
        if ($nome === '') {
            throw new \InvalidArgumentException(gettext('Informe o nome da cantina para a mensagem.'));
        }
        $fechamento = trim((string) ($dados['fechamento'] ?? ''));
        if ($fechamento !== '' && \DateTimeImmutable::createFromFormat('!Y-m-d', $fechamento) === false) {
            throw new \InvalidArgumentException(gettext('Data de fechamento inválida.'));
        }
        $modelo = trim((string) ($dados['modelo'] ?? ''));
        $aviso = self::aviso($igrejaId);
        $aviso->setNome(mb_substr($nome, 0, 80))
            ->setPix(trim((string) ($dados['pix'] ?? '')) ?: null)
            ->setFechamento($fechamento === '' ? null : $fechamento)
            ->setModelo($modelo === '' ? null : mb_substr($modelo, 0, 2000))
            ->save();

        return $aviso;
    }

    /** @param array<string, string> $variaveis */
    public static function montarMensagem(string $modelo, array $variaveis): string
    {
        $troca = [];
        foreach ($variaveis as $chave => $valor) {
            $troca['{' . $chave . '}'] = $valor;
        }

        return strtr($modelo, $troca);
    }

    public static function linkWhatsApp(string $telefone, string $mensagem): string
    {
        return 'https://wa.me/' . $telefone . '?text=' . rawurlencode($mensagem);
    }

    /**
     * Mensagem pronta para um cliente, com a última compra fiada e o total em aberto.
     *
     * @param array{cliente: string, devido: int, pago: int, saldo: int, ultimaVendaId: int} $conta
     */
    public static function mensagemDoCliente(int $igrejaId, array $conta, CantinaAviso $aviso): string
    {
        $venda = CantinaVendaQuery::create()->filterByIgrejaId($igrejaId)->filterById($conta["ultimaVendaId"])->findOne();
        $dia = $venda !== null ? CantinaDiaQuery::create()->findPk($venda->getDiaId()) : null;
        $itens = [];
        if ($venda !== null) {
            foreach (CantinaVendaItemQuery::create()->filterByVendaId($venda->getId())->find() as $item) {
                $itens[] = (int) $item->getQuantidade() . 'x ' . $item->getNome();
            }
        }
        $reais = static fn (float $v): string => number_format($v, 2, ',', '.');
        $fecha = $aviso->getFechamento('d/m/Y');

        return self::montarMensagem($aviso->getModelo() ?: self::MODELO_PADRAO, [
            'nome' => $conta['cliente'],
            'cantina' => $aviso->getNome(),
            'equipe' => $dia !== null ? $dia->getEquipe() : '',
            'data_cantina' => $dia !== null ? $dia->getData('d/m/Y') : '',
            'produtos' => implode(', ', $itens),
            'valor' => $venda !== null ? $reais((float) $venda->getTotal()) : '0,00',
            'total_em_aberto' => $reais($conta['saldo'] / 100),
            'data_fechamento' => $fecha ?: gettext('em breve'),
            'chave_pix' => $aviso->getPix() ?: gettext('combine com a equipe'),
        ]);
    }
}
