<?php

use ChurchCRM\Sara\Privacidade\DireitosDoTitular;

/** @var \ChurchCRM\model\ChurchCRM\PedidoTitular $pedidoDoPrazo */
/** @var \DateTimeImmutable $hoje */

$prazo = \DateTimeImmutable::createFromInterface($pedidoDoPrazo->getPrazo());
$dias = DireitosDoTitular::diasRestantes($prazo, $hoje);
$situacao = DireitosDoTitular::situacaoDoPrazo($prazo, $hoje);
?>
<?php if ($pedidoDoPrazo->getStatus() !== DireitosDoTitular::ABERTO) : ?>
    <span class="text-body-secondary"><?= $prazo->format('d/m/Y') ?></span>
<?php elseif ($situacao === 'atrasado') : ?>
    <span class="text-danger text-nowrap"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <?= sprintf(ngettext('Atrasado %d dia', 'Atrasado %d dias', -$dias), -$dias) ?></span>
<?php elseif ($situacao === 'vence_logo') : ?>
    <span class="text-warning text-nowrap"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i> <?= $dias === 0 ? gettext('Vence hoje') : sprintf(ngettext('Falta %d dia', 'Faltam %d dias', $dias), $dias) ?></span>
<?php else : ?>
    <span class="text-nowrap"><?= sprintf(gettext('Até %s'), $prazo->format('d/m/Y')) ?></span>
<?php endif; ?>
