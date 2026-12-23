<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Aplicativo\WhatsApp;

/**
 * Quem entrega as mensagens do WhatsApp. Mensagem que a igreja inicia precisa ser um modelo
 * aprovado; texto livre só chega a quem escreveu para a igreja nas últimas 24 horas.
 */
interface ProvedorWhatsApp
{
    /**
     * @param string       $telefone   só dígitos, com o código do país
     * @param list<string> $variaveis  na ordem do modelo
     *
     * @throws FalhaNoWhatsApp quando o provedor recusa ou não responde
     *
     * @return string o id da mensagem no WhatsApp, ou vazio quando o provedor não informa
     */
    public function enviarModelo(string $telefone, string $modelo, string $idioma, array $variaveis): string;

    /**
     * @param string $telefone só dígitos, com o código do país
     *
     * @throws FalhaNoWhatsApp quando o provedor recusa ou não responde
     *
     * @return string o id da mensagem no WhatsApp, ou vazio quando o provedor não informa
     */
    public function enviarTexto(string $telefone, string $texto): string;
}
