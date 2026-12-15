<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

include SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<div class="row row-cards">
  <div class="col-lg-7">
    <div class="card" id="atualizarCartao">
      <div class="card-header"><h3 class="card-title"><?= gettext('Atualizar por arquivo') ?></h3></div>
      <form method="post" enctype="multipart/form-data" action="<?= SystemURLs::getRootPath() ?>/admin/system/atualizar" class="card-body">
        <?= CSRFUtils::getTokenInputField() ?>
        <p><?= gettext('Versão instalada:') ?> <strong><?= InputUtils::escapeHTML($versaoInstalada) ?></strong></p>
        <div class="mb-3">
          <label class="form-label" for="pacote"><?= gettext('Arquivo da nova versão (.zip)') ?></label>
          <input class="form-control" type="file" name="pacote" id="pacote" accept=".zip" required>
          <div class="form-text"><?= gettext('Tamanho máximo de envio desta hospedagem:') ?> <?= InputUtils::escapeHTML((string) $limiteEnvio) ?></div>
        </div>
        <label class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="fiz_backup" value="1" id="fizBackup" required>
          <span class="form-check-label"><?= gettext('Já baixei um backup do banco e dos arquivos') ?></span>
        </label>
        <button class="btn btn-primary" type="submit"><?= gettext('Atualizar agora') ?></button>
      </form>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header"><h3 class="card-title"><?= gettext('Como funciona') ?></h3></div>
      <div class="card-body">
        <ol class="mb-3">
          <li><?= gettext('Antes, faça o backup e baixe o arquivo.') ?></li>
          <li><?= gettext('O sistema confere o pacote e recusa versões mais antigas que a instalada.') ?></li>
          <li><?= gettext('Ele faz outro backup do banco e troca só o código; configuração, imagens e dados ficam.') ?></li>
          <li><?= gettext('As mudanças do banco da nova versão são aplicadas em ordem, sem apagar dados.') ?></li>
        </ol>
        <a class="btn btn-outline-secondary" href="<?= SystemURLs::getRootPath() ?>/admin/system/backup"><?= gettext('Fazer backup agora') ?></a>
        <a class="btn btn-outline-secondary" href="<?= SystemURLs::getRootPath() ?>/admin/system/backups"><?= gettext('Backups do servidor') ?></a>
        <a class="btn btn-outline-secondary" href="<?= SystemURLs::getRootPath() ?>/admin/system/restore"><?= gettext('Restaurar um backup') ?></a>
      </div>
    </div>
  </div>
</div>

<?php include SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
