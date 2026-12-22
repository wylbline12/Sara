<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Assistente;

/** O modelo de linguagem que escreve os textos do assistente. */
interface Modelo
{
    /**
     * Pede um texto e devolve o JSON da resposta, já validado pelo esquema.
     *
     * @param array<string, mixed> $esquema JSON Schema do objeto esperado
     *
     * @throws FalhaNoAssistente com a mensagem para quem usa
     *
     * @return array<string, mixed>
     */
    public function responder(string $instrucoes, string $pedido, array $esquema): array;
}
