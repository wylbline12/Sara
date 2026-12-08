<?php

namespace ChurchCRM\Sara\Escala\Regras;

use ChurchCRM\Sara\Escala\Configuracao;
use ChurchCRM\Sara\Escala\RegraDeConflito;
use ChurchCRM\Sara\Escala\Servico;

/** Pouco tempo entre um serviço e o seguinte. */
final class IntervaloMinimo implements RegraDeConflito
{
    public function chave(): string
    {
        return 'intervalo_minimo';
    }

    public function avaliar(Servico $novo, array $outros, array $indisponibilidades, Configuracao $config): array
    {
        $minimo = $config->valor($this->chave()) ?? 0;
        $conflitos = [];
        foreach ($outros as $outro) {
            $intervalo = $outro->ocorrenciaId === $novo->ocorrenciaId ? null : $novo->intervaloAte($outro);
            if ($intervalo !== null && $intervalo >= 0 && $intervalo < $minimo) {
                $conflitos[] = $config->conflito($this->chave(), sprintf(gettext('Só %1$d min de intervalo (mínimo %2$d) até: %3$s'), $intervalo, $minimo, $outro->descricao));
            }
        }

        return $conflitos;
    }
}
