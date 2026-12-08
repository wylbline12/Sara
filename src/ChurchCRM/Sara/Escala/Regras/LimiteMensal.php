<?php

namespace ChurchCRM\Sara\Escala\Regras;

use ChurchCRM\Sara\Escala\Configuracao;
use ChurchCRM\Sara\Escala\RegraDeConflito;
use ChurchCRM\Sara\Escala\Servico;

/** Escalas demais no mês: em todos os ministérios, ou só no ministério quando o ajuste é dele. */
final class LimiteMensal implements RegraDeConflito
{
    public function chave(): string
    {
        return 'limite_mensal';
    }

    public function avaliar(Servico $novo, array $outros, array $indisponibilidades, Configuracao $config): array
    {
        $limite = $config->valor($this->chave());
        if ($limite === null || $limite <= 0) {
            return [];
        }
        $mes = $novo->data->format('Y-m');
        $soMinisterio = $config->doMinisterio($this->chave());
        $ocorrencias = [$novo->ocorrenciaId => true];
        foreach ($outros as $outro) {
            if ($outro->data->format('Y-m') === $mes && (!$soMinisterio || $outro->ministerioId === $novo->ministerioId)) {
                $ocorrencias[$outro->ocorrenciaId] = true;
            }
        }
        $total = count($ocorrencias);
        if ($total <= $limite) {
            return [];
        }
        $mensagem = $soMinisterio
            ? gettext('Ficaria com %1$d escalas neste ministério no mês (limite %2$d)')
            : gettext('Ficaria com %1$d escalas no mês (limite %2$d)');

        return [$config->conflito($this->chave(), sprintf($mensagem, $total, $limite))];
    }
}
