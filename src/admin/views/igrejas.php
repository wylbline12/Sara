<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Igreja\IgrejaService;
use ChurchCRM\Utils\InputUtils;

include SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<div class="card">
  <div class="table-responsive">
    <table class="table table-vcenter card-table" id="tabelaIgrejas">
      <thead>
        <tr>
          <th><?= gettext('Igreja') ?></th>
          <th><?= gettext('Tipo') ?></th>
          <th><?= gettext('Cidade') ?></th>
          <th class="text-end"><?= gettext('Pessoas') ?></th>
          <th class="text-end"><?= gettext('Famílias') ?></th>
          <th class="text-end"><?= gettext('Usuários') ?></th>
          <th><?= gettext('Situação') ?></th>
          <th class="w-1"></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($linhas as $linha):
            $igreja = $linha['igreja'];
            $cidade = trim(($igreja->getCidade() ?? '') . ($igreja->getUf() ? ' / ' . $igreja->getUf() : ''));
            ?>
        <tr>
          <td>
            <a href="<?= SystemURLs::getRootPath() ?>/admin/igrejas/<?= (int) $igreja->getId() ?>" class="fw-bold">
              <?= InputUtils::escapeHTML($igreja->getNome()) ?>
            </a>
          </td>
          <td><?= InputUtils::escapeHTML(IgrejaService::nomeDoTipo($igreja->getTipo())) ?></td>
          <td class="text-secondary"><?= InputUtils::escapeHTML($cidade !== '' ? $cidade : '—') ?></td>
          <td class="text-end"><?= $linha['pessoas'] ?></td>
          <td class="text-end"><?= $linha['familias'] ?></td>
          <td class="text-end"><?= $linha['usuarios'] ?></td>
          <td>
            <?php if ($igreja->getAtiva()): ?>
            <span class="badge bg-success-lt"><?= gettext('Ativa') ?></span>
            <?php else: ?>
            <span class="badge bg-secondary-lt"><?= gettext('Inativa') ?></span>
            <?php endif; ?>
          </td>
          <td>
            <a href="<?= SystemURLs::getRootPath() ?>/admin/igrejas/<?= (int) $igreja->getId() ?>" class="btn btn-sm btn-outline-primary">
              <i class="fa-solid fa-pen me-1" aria-hidden="true"></i><?= gettext('Editar') ?>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer text-secondary small">
    <?= gettext('Administradores veem todas as igrejas. Os demais usuários veem só as igrejas marcadas para eles; quem não tem nenhuma marcada vê a sede.') ?>
  </div>
</div>

<?php include SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
