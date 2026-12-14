<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

include SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<div class="card mb-3">
  <div class="card-body">
    <div class="d-flex justify-content-between mb-2">
      <strong><?= gettext('Progresso') ?></strong>
      <span><?= (int) $progresso ?>%</span>
    </div>
    <div class="progress">
      <div class="progress-bar" style="width: <?= (int) $progresso ?>%" role="progressbar"
           aria-valuenow="<?= (int) $progresso ?>" aria-valuemin="0" aria-valuemax="100"></div>
    </div>
  </div>
</div>

<div class="list-group list-group-flush card">
  <?php foreach ($passos as $passo): ?>
    <div class="list-group-item d-flex align-items-center gap-3" id="passo-<?= InputUtils::escapeAttribute($passo['chave']) ?>">
      <span class="avatar <?= $passo['feito'] ? 'bg-success-lt' : 'bg-secondary-lt' ?>">
        <i class="fa-solid <?= $passo['feito'] ? 'fa-check' : 'fa-circle' ?>"></i>
      </span>
      <div class="flex-fill">
        <div class="fw-bold">
          <?= InputUtils::escapeHTML($passo['titulo']) ?>
          <?php if ($passo['opcional']): ?>
            <span class="badge bg-secondary-lt ms-1"><?= gettext('Opcional') ?></span>
          <?php endif; ?>
        </div>
        <div class="text-secondary"><?= InputUtils::escapeHTML($passo['descricao']) ?></div>
      </div>
      <a class="btn <?= $passo['feito'] ? 'btn-outline-secondary' : 'btn-primary' ?>"
         href="<?= SystemURLs::getRootPath() . InputUtils::escapeAttribute($passo['url']) ?>">
        <?= $passo['feito'] ? gettext('Revisar') : InputUtils::escapeHTML($passo['botao']) ?>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<div class="card mt-3" id="passosExemplo">
  <div class="card-body d-flex flex-wrap align-items-center gap-3">
    <div class="flex-fill">
      <div class="fw-bold"><?= gettext('Quer testar sem medo?') ?></div>
      <div class="text-secondary"><?= gettext('Carregue famílias, pessoas, grupos, eventos e ministérios de exemplo. Depois é possível apagar tudo e começar com os dados da sua igreja.') ?></div>
    </div>
    <a class="btn btn-outline-secondary" href="<?= SystemURLs::getRootPath() ?>/admin/setup"><?= gettext('Dados de exemplo') ?></a>
  </div>
</div>

<?php include SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
