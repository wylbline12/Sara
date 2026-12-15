<?php

namespace ChurchCRM\Sara\Cantina;

use ChurchCRM\model\ChurchCRM\CantinaDiaQuery;
use ChurchCRM\model\ChurchCRM\CantinaVendaItemQuery;
use ChurchCRM\model\ChurchCRM\CantinaVendaQuery;
use Propel\Runtime\ActiveQuery\Criteria;

/** Vendas da cantina por período: por produto, por equipe, por forma de pagamento e por dia. */
class RelatorioDaCantina
{
    /**
     * Soma as vendas (canceladas ficam de fora). Valores em centavos.
     *
     * @param list<array{dia: string, equipe: string, forma: string, totalCentavos: int, cancelada: bool, itens: list<array{nome: string, quantidade: int, precoCentavos: int}>}> $vendas
     *
     * @return array{vendas: int, total: int, porProduto: list<array{nome: string, quantidade: int, total: int}>, porEquipe: list<array{equipe: string, vendas: int, total: int}>, porForma: array<string, int>, porDia: list<array{dia: string, vendas: int, total: int}>}
     */
    public static function agregar(array $vendas): array
    {
        $r = ['vendas' => 0, 'total' => 0, 'porProduto' => [], 'porEquipe' => [], 'porForma' => [], 'porDia' => []];
        $produtos = [];
        $equipes = [];
        $dias = [];
        foreach ($vendas as $venda) {
            if ($venda['cancelada']) {
                continue;
            }
            ++$r['vendas'];
            $r['total'] += $venda['totalCentavos'];
            $r['porForma'][$venda['forma']] = ($r['porForma'][$venda['forma']] ?? 0) + $venda['totalCentavos'];
            $equipes[$venda['equipe']] ??= ['equipe' => $venda['equipe'], 'vendas' => 0, 'total' => 0];
            ++$equipes[$venda['equipe']]['vendas'];
            $equipes[$venda['equipe']]['total'] += $venda['totalCentavos'];
            $dias[$venda['dia']] ??= ['dia' => $venda['dia'], 'vendas' => 0, 'total' => 0];
            ++$dias[$venda['dia']]['vendas'];
            $dias[$venda['dia']]['total'] += $venda['totalCentavos'];
            foreach ($venda['itens'] as $item) {
                $produtos[$item['nome']] ??= ['nome' => $item['nome'], 'quantidade' => 0, 'total' => 0];
                $produtos[$item['nome']]['quantidade'] += $item['quantidade'];
                $produtos[$item['nome']]['total'] += $item['quantidade'] * $item['precoCentavos'];
            }
        }
        usort($produtos, static fn (array $a, array $b): int => [$b['quantidade'], $a['nome']] <=> [$a['quantidade'], $b['nome']]);
        usort($equipes, static fn (array $a, array $b): int => [$b['total'], $a['equipe']] <=> [$a['total'], $b['equipe']]);
        ksort($dias);
        $r['porProduto'] = $produtos;
        $r['porEquipe'] = $equipes;
        $r['porDia'] = array_values($dias);

        return $r;
    }

    /**
     * Carrega as vendas da igreja entre duas datas (ISO, inclusive).
     * $somenteLideres restringe aos dias das equipes desses líderes (ramo do líder).
     *
     * @param list<int>|null $somenteLideres
     *
     * @return list<array{dia: string, equipe: string, forma: string, totalCentavos: int, cancelada: bool, itens: list<array{nome: string, quantidade: int, precoCentavos: int}>}>
     */
    public static function carregar(int $igrejaId, string $de, string $ate, ?array $somenteLideres = null): array
    {
        $diasQuery = CantinaDiaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByData(['min' => $de, 'max' => $ate]);
        if ($somenteLideres !== null) {
            $diasQuery->filterByLiderId($somenteLideres === [] ? [0] : $somenteLideres, Criteria::IN);
        }
        $dias = [];
        foreach ($diasQuery->find() as $dia) {
            $dias[(int) $dia->getId()] = ['dia' => $dia->getData('Y-m-d'), 'equipe' => (string) $dia->getEquipe()];
        }
        if ($dias === []) {
            return [];
        }
        $vendas = CantinaVendaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByDiaId(array_keys($dias), Criteria::IN)
            ->find();
        $porVenda = [];
        foreach ($vendas as $venda) {
            $dia = $dias[(int) $venda->getDiaId()];
            $porVenda[(int) $venda->getId()] = [
                'dia'           => $dia['dia'],
                'equipe'        => $dia['equipe'],
                'forma'         => (string) $venda->getForma(),
                'totalCentavos' => (int) round(((float) $venda->getTotal()) * 100),
                'cancelada'     => (bool) $venda->getCancelada(),
                'itens'         => [],
            ];
        }
        if ($porVenda !== []) {
            foreach (CantinaVendaItemQuery::create()->filterByVendaId(array_keys($porVenda), Criteria::IN)->find() as $item) {
                $porVenda[(int) $item->getVendaId()]['itens'][] = [
                    'nome'          => (string) $item->getNome(),
                    'quantidade'    => (int) $item->getQuantidade(),
                    'precoCentavos' => (int) round(((float) $item->getPreco()) * 100),
                ];
            }
        }

        return array_values($porVenda);
    }
}
