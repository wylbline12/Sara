<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Contribuicao;

use ChurchCRM\model\ChurchCRM\Contribuicao;
use ChurchCRM\model\ChurchCRM\MeioDePagamento;

/** PIX direto na chave da igreja: o sistema gera o QR Code e a tesouraria confirma ao ver o extrato. */
final class PixManual implements ProvedorDePagamento
{
    public function cobrar(Contribuicao $contribuicao, MeioDePagamento $meio, string $descricao, string $urlDeRetorno, string $urlDeAviso): Cobranca
    {
        return new Cobranca(
            pixCopiaCola: PixCopiaECola::gerar(
                PixCopiaECola::normalizarChave((string) $meio->getPixChave()),
                (string) $meio->getPixNome(),
                (string) $meio->getPixCidade(),
                (float) $contribuicao->getValor(),
                (string) $contribuicao->getCodigo()
            )
        );
    }

    public function consultar(Contribuicao $contribuicao, MeioDePagamento $meio): Situacao
    {
        return new Situacao(Situacao::PENDENTE);
    }
}
