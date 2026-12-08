<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Aplicativo\WhatsApp;

final class FalhaNoWhatsApp extends \RuntimeException
{
    /** O número não tem WhatsApp ou a pessoa bloqueou a igreja: não adianta tentar de novo. */
    public function __construct(string $mensagem, public readonly bool $numeroInvalido = false)
    {
        parent::__construct($mensagem);
    }
}
