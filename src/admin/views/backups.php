<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

include SystemURLs::getDocumentRoot() . '/Include/Header.php';
$raiz = SystemURLs::getRootPath();
$tamanho = static fn (int $bytes): string => $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.') . ' MB' : number_format(max(1, $bytes) / 1024, 0, ',', '.') . ' KB';
?>
<?php if ($erro !== '') : ?>
  <div class="alert alert-danger"><?= InputUtils::escapeHTML($erro) ?></div>
<?php endif; ?>

<div class="row row-cards">
  <div class="col-lg-8">
    <div class="card" id="backupsGuardados">
      <div class="card-header">
        <h3 class="card-title"><?= gettext('Backups guardados no servidor') ?></h3>
        <div class="card-actions">
          <form method="post" action="<?= $raiz ?>/admin/system/backups/agora">
            <?= CSRFUtils::getTokenInputField() ?>
            <button class="btn btn-primary" type="submit"><?= gettext('Fazer backup agora') ?></button>
          </form>
        </div>
      </div>
      <?php if ($backups === []) : ?>
        <div class="card-body text-secondary"><?= gettext('Nenhum backup guardado ainda.') ?></div>
      <?php else : ?>
        <div class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead><tr><th><?= gettext('Arquivo') ?></th><th><?= gettext('Data') ?></th><th><?= gettext('Tamanho') ?></th><th></th></tr></thead>
            <tbody>
              <?php foreach ($backups as $b) : ?>
                <tr>
                  <td class="text-break"><?= InputUtils::escapeHTML($b['nome']) ?></td>
                  <td><?= InputUtils::escapeHTML(date('d/m/Y H:i', $b['data'])) ?></td>
                  <td><?= InputUtils::escapeHTML($tamanho($b['bytes'])) ?></td>
                  <td class="text-end">
                    <a class="btn btn-sm btn-outline-secondary" href="<?= $raiz ?>/admin/system/backups/baixar/<?= rawurlencode($b['nome']) ?>"><?= gettext('Baixar') ?></a>
                    <form method="post" class="d-inline" action="<?= $raiz ?>/admin/system/backups/apagar/<?= rawurlencode($b['nome']) ?>">
                      <?= CSRFUtils::getTokenInputField() ?>
                      <button class="btn btn-sm btn-outline-danger" type="submit"><?= gettext('Apagar') ?></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
      <div class="card-footer text-secondary">
        <?= gettext('Para restaurar, baixe o arquivo e envie em') ?>
        <a href="<?= $raiz ?>/admin/system/restore"><?= gettext('Restaurar um backup') ?></a>.
      </div>
    </div>

    <div class="card mt-3" id="historicoAtualizacoes">
      <div class="card-header"><h3 class="card-title"><?= gettext('Histórico de atualizações') ?></h3></div>
      <?php if ($historico === []) : ?>
        <div class="card-body text-secondary"><?= gettext('Nenhuma atualização por arquivo ainda.') ?></div>
      <?php else : ?>
        <div class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead><tr><th><?= gettext('Quando') ?></th><th><?= gettext('Quem') ?></th><th><?= gettext('Versão') ?></th><th><?= gettext('Resultado') ?></th></tr></thead>
            <tbody>
              <?php foreach ($historico as $h) : ?>
                <tr>
                  <td><?= InputUtils::escapeHTML(date('d/m/Y H:i', (int) strtotime((string) $h['em']))) ?></td>
                  <td><?= InputUtils::escapeHTML((string) $h['quem']) ?></td>
                  <td><?= InputUtils::escapeHTML($h['de'] . ' → ' . $h['para']) ?></td>
                  <td>
                    <?php if ($h['ok']) : ?>
                      <span class="badge bg-success-lt"><?= gettext('Atualizou') ?></span>
                    <?php else : ?>
                      <span class="badge bg-danger-lt"><?= gettext('Falhou') ?></span> <?= InputUtils::escapeHTML((string) $h['mensagem']) ?>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card" id="backupAutomatico">
      <div class="card-header"><h3 class="card-title"><?= gettext('Backup automático') ?></h3></div>
      <form method="post" action="<?= $raiz ?>/admin/system/backups/ajustes" class="card-body">
        <?= CSRFUtils::getTokenInputField() ?>
        <label class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="automatico" value="1" <?= $automatico ? 'checked' : '' ?>>
          <span class="form-check-label"><?= gettext('Fazer um backup do banco por dia') ?></span>
        </label>
        <div class="mb-3">
          <label class="form-label" for="retencao"><?= gettext('Quantos backups automáticos manter') ?></label>
          <input class="form-control" type="number" min="1" max="60" name="retencao" id="retencao" value="<?= (int) $retencao ?>">
        </div>
        <button class="btn btn-primary" type="submit"><?= gettext('Salvar') ?></button>
        <?php if ($ultimoResultado !== '') : ?>
          <div class="form-text mt-3"><?= gettext('Último:') ?> <?= InputUtils::escapeHTML($ultimoResultado) ?></div>
        <?php endif; ?>
        <div class="form-text mt-2"><?= gettext('Roda pelo cron do servidor. Os backups ficam numa pasta ao lado do site, sem endereço público.') ?></div>
      </form>
    </div>
  </div>
</div>

<?php include SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
