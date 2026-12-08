<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Contribuicao;

/** O que o provedor devolve ao abrir o pagamento: o PIX copia e cola, a página de pagamento ou os dois. */
final class Cobranca
{
    public function __construct(
        public readonly ?string $externoId = null,
        public readonly ?string $pixCopiaCola = null,
        public readonly ?string $link = null,
        public readonly ?\DateTimeImmutable $expiraEm = null,
    ) {
    }
}
