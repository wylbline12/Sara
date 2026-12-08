<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Contribuicao;

/** O provedor de pagamento recusou o pedido ou não respondeu. A mensagem pode ser mostrada a quem contribui. */
final class FalhaNoPagamento extends \RuntimeException
{
}
