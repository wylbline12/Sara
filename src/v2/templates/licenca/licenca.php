<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$rotulos = [
    'essencial' => gettext('Essencial'),
    'completo'  => gettext('Completo'),
    'rede'      => gettext('Rede'),
    'interno'   => gettext('Uso próprio (sem licença)'),
];
$modulos = [
    'cantina'       => gettext('Cantina'),
    'questionarios' => gettext('Questionários'),
    'celulas'       => gettext('Células e consolidação'),
    'site'          => gettext('Site da igreja'),
    'louvor'        => gettext('Repertório do louvor'),
    'recursos'      => gettext('Salas e patrimônio'),
    'infantil'      => gettext('Check-in infantil'),
    'discipulado'   => gettext('Discipulado'),
    'oracao'        => gettext('Pedidos de oração'),
    'gabinete'      => gettext('Gabinete pastoral'),
    'rede'          => gettext('Rede de discipulado e indicadores'),
];
$classe = ['ativa' => 'success', 'sem-licenca' => 'info', 'tolerancia' => 'warning', 'vencida' => 'danger', 'invalida' => 'danger'][$estado['situacao']] ?? 'info';
?>
<div class="alert alert-<?= $classe ?>" id="licencaSituacao">
  <strong><?= InputUtils::escapeHTML($rotulos[$estado['plano']] ?? $estado['plano']) ?></strong>
  <?php if ($estado['cliente'] !== '') : ?> · <?= InputUtils::escapeHTML($estado['cliente']) ?><?php endif; ?>
  <div><?= InputUtils::escapeHTML($estado['mensagem']) ?></div>
</div>

<div class="card mb-3">
  <div class="card-header"><h3 class="card-title"><?= gettext('Módulos do plano') ?></h3></div>
  <ul class="list-group list-group-flush" id="licencaModulos">
    <?php foreach ($modulos as $chave => $rotulo) : ?>
      <li class="list-group-item d-flex justify-content-between">
        <span><?= InputUtils::escapeHTML($rotulo) ?></span>
        <?php if (in_array($chave, $estado['modulos'], true)) : ?>
          <span class="badge bg-success-lt"><?= gettext('Incluído') ?></span>
        <?php else : ?>
          <span class="badge bg-secondary-lt"><?= gettext('Fora do plano') ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</div>

<?php if ($ehAdmin) : ?>
<div class="card mb-3">
  <div class="card-header"><h3 class="card-title"><?= gettext('Trocar a licença') ?></h3></div>
  <form method="post" action="<?= SystemURLs::getRootPath() ?>/v2/licenca">
    <?= \ChurchCRM\Utils\CSRFUtils::getTokenInputField() ?>
    <div class="card-body">
      <label class="form-label" for="licenca"><?= gettext('Texto da licença') ?></label>
      <textarea class="form-control font-monospace" id="licenca" name="licenca" rows="4" autocomplete="off"></textarea>
      <small class="form-text text-secondary"><?= gettext('Cole o texto que recebeu do suporte. Deixe vazio e salve para remover a licença.') ?></small>
    </div>
    <div class="card-footer"><button type="submit" class="btn btn-primary"><?= gettext('Salvar licença') ?></button></div>
  </form>
</div>
<?php endif; ?>
<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
