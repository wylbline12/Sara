<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Cantina\VendaDaCantina;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$base = SystemURLs::getRootPath() . '/v2/cantina';
$rotulos = VendaDaCantina::statusRotulos();
$tipos = VendaDaCantina::tipos();
?>

<div class="mb-3 d-flex gap-2">
  <a class="btn btn-outline-secondary" href="<?= $base ?>"><?= gettext('Voltar à cantina') ?></a>
  <a class="btn btn-outline-secondary" href="<?= $base ?>/cozinha"><?= gettext('Atualizar') ?></a>
</div>

<?php if ($erro !== '') : ?>
  <div class="alert alert-info"><?= InputUtils::escapeHTML($erro) ?></div>
<?php elseif ($pedidos === []) : ?>
  <div class="alert alert-info"><?= gettext('Nenhum pedido em andamento.') ?></div>
<?php else : ?>
  <div class="row row-cards" id="cantinaPedidos">
    <?php foreach ($pedidos as $p) : $v = $p['venda']; ?>
      <div class="col-md-6 col-lg-4">
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">#<?= (int) $v->getNumero() ?> · <?= InputUtils::escapeHTML($v->getCliente()) ?></h3>
            <div class="card-actions"><span class="badge bg-primary-lt"><?= InputUtils::escapeHTML($rotulos[$v->getStatus()] ?? $v->getStatus()) ?></span></div>
          </div>
          <div class="card-body">
            <div class="text-secondary small mb-2"><?= InputUtils::escapeHTML($tipos[$v->getTipo()] ?? $v->getTipo()) ?>
              <?= $v->getEndereco() !== null ? ' · ' . InputUtils::escapeHTML($v->getEndereco()) : '' ?>
              <?= $v->getTelefone() !== null ? ' · ' . InputUtils::escapeHTML($v->getTelefone()) : '' ?></div>
            <ul class="mb-2">
              <?php foreach ($p['itens'] as $item) : ?>
                <li><?= (int) $item->getQuantidade() ?>x <?= InputUtils::escapeHTML($item->getNome()) ?></li>
              <?php endforeach; ?>
            </ul>
            <?php if ($v->getObs() !== null) : ?><div class="small mb-2"><strong><?= gettext('Obs.') ?></strong> <?= InputUtils::escapeHTML($v->getObs()) ?></div><?php endif; ?>
            <div class="small text-secondary"><?= gettext('Total') ?> R$ <?= InputUtils::escapeHTML(number_format((float) $v->getTotal(), 2, ',', '.')) ?>
              · <?= InputUtils::escapeHTML(VendaDaCantina::formas()[$v->getForma()] ?? $v->getForma()) ?></div>
          </div>
          <div class="card-footer d-flex gap-2">
            <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener noreferrer" href="<?= $base ?>/venda/<?= (int) $v->getId() ?>/comanda?imprimir=1"><?= gettext('Comanda') ?></a>
            <?php if ($p['proximo'] !== null) : ?>
              <form method="post" action="<?= $base ?>/venda/<?= (int) $v->getId() ?>/avancar" class="ms-auto">
                <?= CSRFUtils::getTokenInputField() ?>
                <button class="btn btn-sm btn-primary" type="submit"><?= InputUtils::escapeHTML(sprintf(gettext('Marcar: %s'), $rotulos[$p['proximo']] ?? $p['proximo'])) ?></button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
