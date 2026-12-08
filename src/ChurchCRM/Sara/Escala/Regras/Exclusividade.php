<?php

namespace ChurchCRM\Sara\Escala\Regras;

use ChurchCRM\Sara\Escala\Configuracao;
use ChurchCRM\Sara\Escala\RegraDeConflito;
use ChurchCRM\Sara\Escala\Servico;

/** Ministérios que a mesma pessoa não acumula no mesmo culto (por exemplo, Mídia e Louvor). */
final class Exclusividade implements RegraDeConflito
{
    public function chave(): string
    {
        return 'exclusividade';
    }

    public function avaliar(Servico $novo, array $outros, array $indisponibilidades, Configuracao $config): array
    {
        $conflitos = [];
        foreach ($outros as $outro) {
            if ($outro->ministerioId !== $novo->ministerioId
                && $config->exclusivos($novo->ministerioId, $outro->ministerioId)
                && $novo->mesmoCulto($outro)) {
                $conflitos[] = $config->conflito($this->chave(), sprintf(gettext('Este ministério não pode ser acumulado no mesmo culto com: %s'), $outro->descricao));
            }
        }

        return $conflitos;
    }
}
