<?php

namespace ChurchCRM\Sara\Escala\Regras;

use ChurchCRM\Sara\Escala\Configuracao;
use ChurchCRM\Sara\Escala\Conflito;
use ChurchCRM\Sara\Escala\RegraDeConflito;
use ChurchCRM\Sara\Escala\Servico;

/** A pessoa já serve em outro lugar no mesmo horário, em qualquer ministério ou igreja. */
final class Sobreposicao implements RegraDeConflito
{
    public function chave(): string
    {
        return 'sobreposicao';
    }

    public function avaliar(Servico $novo, array $outros, array $indisponibilidades, Configuracao $config): array
    {
        $conflitos = [];
        foreach ($outros as $outro) {
            if ($outro->ocorrenciaId === $novo->ocorrenciaId) {
                continue;
            }
            $intervalo = $novo->intervaloAte($outro);
            if ($intervalo !== null) {
                if ($intervalo < 0) {
                    $conflitos[] = $config->conflito($this->chave(), sprintf(gettext('Já está escalado(a) no mesmo horário: %s'), $outro->descricao));
                }
                continue;
            }
            if ($novo->mesmoDia($outro)) {
                $conflitos[] = new Conflito($this->chave(), Conflito::ALERTA, sprintf(gettext('Também está escalado(a) neste dia, sem horário definido para comparar: %s'), $outro->descricao));
            }
        }

        return $conflitos;
    }
}
