<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Aplicativo\WhatsApp;

final class FalhaNoWhatsApp extends \RuntimeException
{
    /**
     * @param bool $numeroInvalido o número não tem WhatsApp ou a pessoa bloqueou a igreja: não adianta tentar de novo
     * @param bool $contaRecusada  a Meta recusou a conta da igreja (token vencido, sem permissão): nenhuma mensagem sai até corrigir
     */
    public function __construct(string $mensagem, public readonly bool $numeroInvalido = false, public readonly bool $contaRecusada = false)
    {
        parent::__construct($mensagem);
    }
}
