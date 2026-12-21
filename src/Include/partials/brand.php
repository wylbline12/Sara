<?php

use ChurchCRM\Sara\Identidade\IdentidadeVisual;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Service\ChurchLogoService;
use ChurchCRM\Utils\InputUtils;
use ChurchCRM\view\ChurchLogo;

/** @var string $homeUrl */
$logoEscura = IdentidadeVisual::logoEscura();
?>
<a href="<?= InputUtils::escapeAttribute($homeUrl) ?>" class="navbar-brand py-2">
  <?php if (ChurchLogoService::hasCustomLogo()): ?>
  <?= ChurchLogo::img(['class' => 'navbar-brand-image crm-brand-logo' . ($logoEscura !== null ? ' crm-brand-logo-light' : '')]) ?>
  <?php if ($logoEscura !== null): ?>
  <img src="<?= InputUtils::escapeAttribute($logoEscura) ?>"
       alt="<?= InputUtils::escapeAttribute(IdentidadeVisual::nome()) ?>"
       class="navbar-brand-image crm-brand-logo crm-brand-logo-dark">
  <?php endif; ?>
  <?php else: ?>
  <img src="<?= SystemURLs::getRootPath() ?>/Images/churchcrm-symbol-ink-blue.svg"
       alt="<?= InputUtils::escapeAttribute(IdentidadeVisual::nome()) ?>"
       class="navbar-brand-image crm-brand-logo crm-brand-logo-light">
  <?php if ($logoEscura !== null): ?>
  <img src="<?= InputUtils::escapeAttribute($logoEscura) ?>"
       alt="<?= InputUtils::escapeAttribute(IdentidadeVisual::nome()) ?>"
       class="navbar-brand-image crm-brand-logo crm-brand-logo-dark">
  <?php else: ?>
  <img src="<?= SystemURLs::getRootPath() ?>/Images/churchcrm-symbol-paper-blue.svg"
       alt="<?= InputUtils::escapeAttribute(IdentidadeVisual::nome()) ?>"
       class="navbar-brand-image crm-brand-logo crm-brand-logo-dark">
  <?php endif; ?>
  <span class="navbar-brand-text ps-2 fs-4 fw-bold<?= $logoEscura !== null ? ' crm-brand-logo-light' : '' ?>">
    <?= InputUtils::escapeHTML(IdentidadeVisual::nome()) ?>
  </span>
  <?php endif; ?>
</a>
