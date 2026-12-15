<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Cantina\VendaDaCantina;
use ChurchCRM\Utils\InputUtils;

$r = static fn ($v): string => number_format((float) $v, 2, ',', '.');
$tipos = VendaDaCantina::tipos();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= gettext('Comanda') ?> #<?= (int) $venda->getNumero() ?></title>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-cantina.min.css') ?>">

</head>
<body class="comanda"<?= $imprimir ? ' data-sara-auto-imprimir="1"' : '' ?>>
<h1><?= InputUtils::escapeHTML($aviso->getNome()) ?></h1>
<div class="c grande"><?= gettext('Pedido') ?> #<?= (int) $venda->getNumero() ?></div>
<div class="c"><?= InputUtils::escapeHTML($venda->getCriadoEm('d/m/Y H:i')) ?> · <?= gettext('Equipe') ?> <?= InputUtils::escapeHTML($dia->getEquipe()) ?></div>
<div class="linha"></div>
<div class="grande"><?= InputUtils::escapeHTML(mb_strtoupper($tipos[$venda->getTipo()] ?? $venda->getTipo())) ?></div>
<?php if ($venda->getCliente() !== null) : ?><div><?= gettext('Cliente') ?>: <?= InputUtils::escapeHTML($venda->getCliente()) ?></div><?php endif; ?>
<?php if ($venda->getTelefone() !== null) : ?><div><?= gettext('Telefone') ?>: <?= InputUtils::escapeHTML($venda->getTelefone()) ?></div><?php endif; ?>
<?php if ($venda->getEndereco() !== null) : ?><div><?= gettext('Endereço') ?>: <?= InputUtils::escapeHTML($venda->getEndereco()) ?></div><?php endif; ?>
<div class="linha"></div>
<table>
  <?php foreach ($itens as $item) : ?>
    <tr><td><?= (int) $item->getQuantidade() ?>x <?= InputUtils::escapeHTML($item->getNome()) ?></td><td class="v"><?= $r((int) $item->getQuantidade() * (float) $item->getPreco()) ?></td></tr>
  <?php endforeach; ?>
  <?php if ((float) $venda->getTaxa() > 0) : ?>
    <tr><td><?= gettext('Taxa de entrega') ?></td><td class="v"><?= $r($venda->getTaxa()) ?></td></tr>
  <?php endif; ?>
</table>
<div class="linha"></div>
<table><tr class="grande"><td><?= gettext('TOTAL') ?></td><td class="v">R$ <?= $r($venda->getTotal()) ?></td></tr></table>
<div><?= InputUtils::escapeHTML(VendaDaCantina::formas()[$venda->getForma()] ?? $venda->getForma()) ?> · <?= $venda->getPago() ? gettext('Pago') : gettext('A pagar (fiado)') ?></div>
<?php if ($venda->getObs() !== null) : ?><div class="linha"></div><div><strong><?= gettext('Obs.') ?></strong> <?= InputUtils::escapeHTML($venda->getObs()) ?></div><?php endif; ?>
<div class="linha"></div>
<div class="c"><?= gettext('Obrigado e Deus abençoe!') ?></div>
<div class="acoes"><button type="button" data-sara-imprimir><?= gettext('Imprimir') ?></button></div>
<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-cantina.min.js') ?>"></script>
</body>
</html>
