<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$base = SystemURLs::getRootPath() . '/v2/rede';
?>

<div class="mb-3"><a class="btn btn-outline-secondary" href="<?= $base ?>"><?= gettext('Voltar à rede') ?></a></div>

<?php if ($erro !== '') : ?>
  <div class="alert alert-info"><?= InputUtils::escapeHTML($erro) ?></div>
<?php else : ?>
<?php $reais = static fn (int $c): string => number_format($c / 100, 2, ',', '.'); ?>
<div class="row row-cards mb-3">
  <div class="col-6 col-md-3"><div class="card card-body"><div class="text-secondary small"><?= gettext('Pessoas') ?></div><strong class="h2 mb-0"><?= (int) $indicadores['membros'] ?></strong></div></div>
  <div class="col-6 col-md-3"><div class="card card-body"><div class="text-secondary small"><?= gettext('Células ativas') ?></div><strong class="h2 mb-0"><?= (int) $indicadores['celulas'] ?></strong><div class="text-secondary small"><?= sprintf(gettext('%d participantes'), (int) $indicadores['participantes']) ?></div></div></div>
  <div class="col-6 col-md-3"><div class="card card-body"><div class="text-secondary small"><?= gettext('Visitantes em acompanhamento') ?></div><strong class="h2 mb-0"><?= (int) $indicadores['visitantes'] ?></strong></div></div>
  <div class="col-6 col-md-3"><div class="card card-body"><div class="text-secondary small"><?= gettext('Cantina no mês') ?></div><strong class="h2 mb-0">R$ <?= $reais((int) $indicadores['cantinaTotal']) ?></strong><div class="text-secondary small"><?= sprintf(gettext('%d vendas'), (int) $indicadores['cantinaVendas']) ?></div></div></div>
</div>

<div class="row row-cards mb-3">
  <div class="col-md-6">
    <div class="card h-100" id="equipeGrupos">
      <div class="card-header"><h3 class="card-title"><?= gettext('Grupos da equipe') ?></h3></div>
      <?php if ($grupos === []) : ?>
        <div class="card-body text-body-secondary"><?= gettext('Ninguém da equipe participa de um grupo ainda.') ?></div>
      <?php else : ?>
        <div class="list-group list-group-flush">
          <?php foreach ($grupos as $g) : ?>
            <a class="list-group-item list-group-item-action d-flex justify-content-between gap-2" href="<?= InputUtils::escapeAttribute($g['url']) ?>">
              <span><?= InputUtils::escapeHTML($g['nome']) ?></span>
              <span class="text-body-secondary small text-nowrap"><?= sprintf(gettext('%d da equipe'), $g['daEquipe']) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card h-100" id="equipeEventos">
      <div class="card-header"><h3 class="card-title"><?= gettext('Próximos eventos da equipe') ?></h3></div>
      <?php if ($eventos === []) : ?>
        <div class="card-body text-body-secondary"><?= gettext('Nenhum evento marcado para a equipe ou para os grupos dela.') ?></div>
      <?php else : ?>
        <div class="list-group list-group-flush">
          <?php foreach ($eventos as $ev) : ?>
            <a class="list-group-item list-group-item-action d-flex justify-content-between gap-2" href="<?= InputUtils::escapeAttribute($ev['url']) ?>">
              <span><?= InputUtils::escapeHTML($ev['titulo']) ?></span>
              <span class="text-body-secondary small text-nowrap"><?= $ev['inicio'] !== null ? InputUtils::escapeHTML(DateTimeUtils::formatWithMonthNames($ev['inicio'], 'j M, H:i')) : '' ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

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
