<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$base = SystemURLs::getRootPath() . '/v2/rede';
?>

<div class="mb-3"><a class="btn btn-outline-secondary" href="<?= $base ?>"><?= gettext('Voltar à rede') ?></a></div>

<?php if ($erro !== '') : ?>
  <div class="alert alert-info"><?= InputUtils::escapeHTML($erro) ?></div>
<?php else : ?>
<div class="card">
  <div class="card-header"><h3 class="card-title"><?= sprintf(gettext('%d pessoas'), count($membros)) ?></h3></div>
  <div class="table-responsive">
    <table class="table table-vcenter card-table">
      <thead><tr><th><?= gettext('Nome') ?></th><th><?= gettext('Telefone') ?></th></tr></thead>
      <tbody>
        <?php foreach ($membros as $m) : ?>
          <tr>
            <td><a href="<?= SystemURLs::getRootPath() ?>/PersonView.php?PersonID=<?= (int) $m['id'] ?>"><?= InputUtils::escapeHTML($m['nome']) ?></a>
              <?= $m['lider'] ? '<span class="badge bg-primary-lt ms-1">' . gettext('Líder') . '</span>' : '' ?></td>
            <td><?= InputUtils::escapeHTML($m['telefone']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
