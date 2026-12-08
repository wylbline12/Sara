<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Contribuicao;

/** A situação de um pagamento segundo o provedor. */
final class Situacao
{
    public const PAGA = 'paga';
    public const PENDENTE = 'pendente';
    public const CANCELADA = 'cancelada';

    public function __construct(
        public readonly string $status,
        public readonly ?string $forma = null,
        public readonly ?string $comprovante = null,
    ) {
    }
}
