<?php

namespace ChurchCRM\Sara\Escala\Regras;

use ChurchCRM\Sara\Escala\Configuracao;
use ChurchCRM\Sara\Escala\RegraDeConflito;
use ChurchCRM\Sara\Escala\Servico;

/** A pessoa avisou que não pode servir nesse dia ou horário. */
final class Indisponibilidade implements RegraDeConflito
{
    public function chave(): string
    {
        return 'indisponibilidade';
    }

    public function avaliar(Servico $novo, array $outros, array $indisponibilidades, Configuracao $config): array
    {
        $conflitos = [];
        foreach ($indisponibilidades as $periodo) {
            if ($periodo->vale($novo)) {
                $conflitos[] = $config->conflito($this->chave(), sprintf(gettext('Avisou que está indisponível %s'), $periodo->descricao()));
            }
        }

        return $conflitos;
    }
}
