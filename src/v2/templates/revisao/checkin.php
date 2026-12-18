<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Revisao\LogisticaDaRevisaoService;
use ChurchCRM\Sara\Revisao\RevisaoDeVidasService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$inscrito = $candidato->getEtapa() === RevisaoDeVidasService::INSCRITO && !$candidato->getDesistiu();
?>
<div class="row row-cards justify-content-center">
  <div class="col-md-8 col-lg-6">
    <div class="card" id="checkinDaRevisao">
      <div class="card-body text-center">
        <div class="h1 mb-1"><?= InputUtils::escapeHTML($pessoa ? $pessoa->getFullName() : '') ?></div>
        <?php if (!$inscrito) : ?>
          <p class="text-danger"><?= gettext('Esta pessoa não está inscrita nesta Revisão.') ?></p>
        <?php else : ?>
          <p class="text-body-secondary mb-3">
            <?= $quarto ? InputUtils::escapeHTML(sprintf(gettext('Quarto: %s'), (string) $quarto->getNome())) : gettext('Ainda sem quarto') ?>
            · <?= InputUtils::escapeHTML(LogisticaDaRevisaoService::nomeDoTransporte((string) $candidato->getTransporte())) ?>
          </p>
          <?php if ($candidato->getCheckinEm() !== null) : ?>
            <div class="alert alert-success"><i class="fa-solid fa-check me-1"></i><?= InputUtils::escapeHTML(sprintf(gettext('Chegou em %s'), $candidato->getCheckinEm('d/m/Y H:i'))) ?></div>
          <?php else : ?>
            <form method="post" action="<?= SystemURLs::getRootPath() ?>/v2/revisao/checkin/<?= InputUtils::escapeAttribute($codigo) ?>">
              <?= CSRFUtils::getTokenInputField() ?>
              <button class="btn btn-success btn-lg w-100" type="submit"><i class="fa-solid fa-check me-1"></i><?= gettext('Confirmar a chegada') ?></button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
