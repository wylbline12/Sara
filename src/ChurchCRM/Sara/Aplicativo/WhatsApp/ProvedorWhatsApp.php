<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Aplicativo\WhatsApp;

/**
 * Quem entrega as mensagens do WhatsApp. Mensagem que a igreja inicia precisa ser um modelo
 * aprovado; o SARA só preenche as variáveis.
 */
interface ProvedorWhatsApp
{
    /**
     * @param string       $telefone   só dígitos, com o código do país
     * @param list<string> $variaveis  na ordem do modelo
     *
     * @throws FalhaNoWhatsApp quando o provedor recusa ou não responde
     */
    public function enviarModelo(string $telefone, string $modelo, string $idioma, array $variaveis): void;
}
