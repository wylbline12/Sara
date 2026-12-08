<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Contribuicao;

use ChurchCRM\model\ChurchCRM\Contribuicao;
use ChurchCRM\model\ChurchCRM\MeioDePagamento;

interface ProvedorDePagamento
{
    /**
     * Abre o pagamento no provedor.
     *
     * @param string $urlDeRetorno página para onde a pessoa volta depois de pagar
     * @param string $urlDeAviso   endereço que o provedor chama quando o pagamento muda; vazio
     *                             quando o sistema não está num endereço https público
     *
     * @throws FalhaNoPagamento
     */
    public function cobrar(Contribuicao $contribuicao, MeioDePagamento $meio, string $descricao, string $urlDeRetorno, string $urlDeAviso): Cobranca;

    /**
     * Pergunta ao provedor como está o pagamento. É a única fonte para dar uma contribuição como
     * paga: um aviso recebido pela internet só faz o sistema perguntar.
     *
     * @throws FalhaNoPagamento
     */
    public function consultar(Contribuicao $contribuicao, MeioDePagamento $meio): Situacao;
}
