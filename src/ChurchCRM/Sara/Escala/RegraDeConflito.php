<?php

namespace ChurchCRM\Sara\Escala;

interface RegraDeConflito
{
    public function chave(): string;

    /**
     * @param list<Servico> $outros outros serviços vivos da mesma pessoa, de qualquer ministério ou igreja
     * @param list<PeriodoIndisponivel> $indisponibilidades
     *
     * @return list<Conflito>
     */
    public function avaliar(Servico $novo, array $outros, array $indisponibilidades, Configuracao $config): array;
}
