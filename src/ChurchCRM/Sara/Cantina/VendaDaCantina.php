<?php

namespace ChurchCRM\Sara\Cantina;

use ChurchCRM\model\ChurchCRM\CantinaDia;
use ChurchCRM\model\ChurchCRM\CantinaProdutoQuery;
use ChurchCRM\model\ChurchCRM\CantinaVenda;
use ChurchCRM\model\ChurchCRM\CantinaVendaItem;
use ChurchCRM\model\ChurchCRM\CantinaVendaQuery;
use Propel\Runtime\Propel;

/** Venda rápida (PDV): itens do cardápio do dia, forma de pagamento e resumo do caixa. */
class VendaDaCantina
{
    public const DINHEIRO = 'dinheiro';
    public const PIX = 'pix';
    public const CARTAO = 'cartao';
    public const FIADO = 'fiado';

    /** @return array<string, string> */
    public static function formas(): array
    {
        return [
            self::DINHEIRO => gettext('Dinheiro'),
            self::PIX => gettext('PIX'),
            self::CARTAO => gettext('Cartão'),
            self::FIADO => gettext('Fiado'),
        ];
    }

    /**
     * Soma quantidade x preço em centavos, sem erro de ponto flutuante.
     *
     * @param list<array{quantidade: int, preco: string}> $linhas
     */
    public static function totalEmCentavos(array $linhas): int
    {
        $total = 0;
        foreach ($linhas as $linha) {
            $total += (int) $linha['quantidade'] * (int) round(((float) $linha['preco']) * 100);
        }

        return $total;
    }

    public static function centavos(int $valor): string
    {
        return number_format($valor / 100, 2, '.', '');
    }

    /**
     * @param array<string, mixed> $dados qtd[produtoId] => quantidade, forma e cliente
     *
     * @throws \InvalidArgumentException
     */
    public static function registrar(int $igrejaId, int $usuarioId, CantinaDia $dia, array $dados, \DateTimeImmutable $agora): CantinaVenda
    {
        if ((int) $dia->getIgrejaId() !== $igrejaId || $dia->getFechadoEm() !== null) {
            throw new \InvalidArgumentException(gettext('Abra o dia da cantina antes de vender.'));
        }
        $forma = (string) ($dados['forma'] ?? '');
        if (!isset(self::formas()[$forma])) {
            throw new \InvalidArgumentException(gettext('Escolha a forma de pagamento.'));
        }
        $cliente = trim((string) ($dados['cliente'] ?? ''));
        if ($forma === self::FIADO && $cliente === '') {
            throw new \InvalidArgumentException(gettext('No fiado, informe o nome de quem vai pagar depois.'));
        }

        $pedido = [];
        foreach ((array) ($dados['qtd'] ?? []) as $produtoId => $quantidade) {
            $quantidade = (int) $quantidade;
            if ($quantidade > 0) {
                $pedido[(int) $produtoId] = min($quantidade, 99);
            }
        }
        if ($pedido === []) {
            throw new \InvalidArgumentException(gettext('Escolha ao menos um produto.'));
        }

        $noCardapio = DiaDaCantina::cardapio($dia);
        $produtos = [];
        foreach (CantinaProdutoQuery::create()->filterByIgrejaId($igrejaId)->filterById(array_keys($pedido))->find() as $produto) {
            $produtos[(int) $produto->getId()] = $produto;
        }
        $linhas = [];
        foreach ($pedido as $produtoId => $quantidade) {
            if (!isset($produtos[$produtoId]) || !in_array($produtoId, $noCardapio, true)) {
                throw new \InvalidArgumentException(gettext('Um dos produtos não está no cardápio de hoje.'));
            }
            $linhas[] = ['produto' => $produtos[$produtoId], 'quantidade' => $quantidade, 'preco' => (string) $produtos[$produtoId]->getPreco()];
        }
        $total = self::centavos(self::totalEmCentavos($linhas));

        $venda = (new CantinaVenda())
            ->setIgrejaId($igrejaId)
            ->setDiaId($dia->getId())
            ->setTotal($total)
            ->setForma($forma)
            ->setCliente($cliente === '' ? null : mb_substr($cliente, 0, 80))
            ->setPago($forma !== self::FIADO)
            ->setCriadoEm($agora)
            ->setCriadoPor($usuarioId > 0 ? $usuarioId : null);

        Propel::getWriteConnection('default')->transaction(function () use ($venda, $linhas, $dia, $igrejaId): void {
            $maior = CantinaVendaQuery::create()->filterByIgrejaId($igrejaId)->filterByDiaId($dia->getId())->withColumn('MAX(cve_Numero)', 'maior')->select(['maior'])->findOne();
            $venda->setNumero(((int) $maior) + 1);
            $venda->save();
            foreach ($linhas as $linha) {
                (new CantinaVendaItem())
                    ->setVendaId($venda->getId())
                    ->setProdutoId($linha['produto']->getId())
                    ->setNome($linha['produto']->getNome())
                    ->setQuantidade($linha['quantidade'])
                    ->setPreco($linha['preco'])
                    ->save();
            }
        });

        return $venda;
    }

    /** @throws \InvalidArgumentException */
    public static function cancelar(int $igrejaId, int $vendaId): void
    {
        $venda = CantinaVendaQuery::create()->filterByIgrejaId($igrejaId)->findPk($vendaId);
        if ($venda === null || $venda->getCancelada() || $venda->getDia()->getFechadoEm() !== null) {
            throw new \InvalidArgumentException(gettext('Venda não encontrada, já cancelada ou de um dia já fechado.'));
        }
        $venda->setCancelada(true)->save();
    }

    /** @return list<CantinaVenda> mais recentes primeiro */
    public static function doDia(int $igrejaId, CantinaDia $dia): array
    {
        return iterator_to_array(CantinaVendaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByDiaId($dia->getId())
            ->orderByNumero('DESC')
            ->find(), false);
    }

    /**
     * Totais do dia (vendas canceladas ficam de fora), em centavos.
     *
     * @param iterable<CantinaVenda> $vendas
     *
     * @return array{vendas: int, total: int, dinheiro: int, pix: int, cartao: int, fiado: int}
     */
    public static function resumo(iterable $vendas): array
    {
        $r = ['vendas' => 0, 'total' => 0, 'dinheiro' => 0, 'pix' => 0, 'cartao' => 0, 'fiado' => 0];
        foreach ($vendas as $venda) {
            if ($venda->getCancelada()) {
                continue;
            }
            $centavos = (int) round(((float) $venda->getTotal()) * 100);
            ++$r['vendas'];
            $r['total'] += $centavos;
            if (isset($r[$venda->getForma()])) {
                $r[$venda->getForma()] += $centavos;
            }
        }

        return $r;
    }
}
