<?php

namespace ChurchCRM\Sara\Escala\Regras;

use ChurchCRM\Sara\Escala\Configuracao;
use ChurchCRM\Sara\Escala\RegraDeConflito;
use ChurchCRM\Sara\Escala\Servico;

/** Semanas seguidas servindo no mesmo dia da semana: risco de esgotamento. */
final class Consecutivas implements RegraDeConflito
{
    public function chave(): string
    {
        return 'consecutivas';
    }

    public function avaliar(Servico $novo, array $outros, array $indisponibilidades, Configuracao $config): array
    {
        $limite = $config->valor($this->chave());
        if ($limite === null || $limite <= 0) {
            return [];
        }
        $dias = [];
        foreach ($outros as $outro) {
            $dias[$outro->data->format('Y-m-d')] = true;
        }
        $seguidas = 1;
        foreach ([-7, 7] as $passo) {
            $dia = $novo->data;
            while (isset($dias[($dia = $dia->modify(($passo > 0 ? '+' : '') . $passo . ' days'))->format('Y-m-d')])) {
                $seguidas++;
            }
        }
        if ($seguidas <= $limite) {
            return [];
        }

        return [$config->conflito($this->chave(), sprintf(gettext('Ficaria %1$d semanas seguidas servindo (limite %2$d)'), $seguidas, $limite))];
    }
}
