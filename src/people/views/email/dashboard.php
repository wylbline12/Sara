<?php

use ChurchCRM\dto\SystemURLs;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

?>

<?php if (!$bEmailEnabled): ?>
<div class="alert alert-warning d-flex align-items-start" role="alert">
    <i class="fa-solid fa-triangle-exclamation me-2 mt-1" aria-hidden="true"></i>
    <div>
        <h3 class="alert-heading h4 mb-1"><?= gettext('Email is disabled') ?></h3>
        <p class="mb-2"><?= gettext('Email functionality is currently disabled. The following features will not work until email is enabled') ?>:</p>
        <ul class="mb-2">
            <li><?= gettext('Password reset emails — users cannot recover their accounts') ?></li>
            <li><?= gettext('New member notification emails') ?></li>
            <li><?= gettext('Email links in group and people views') ?></li>
            <li><?= gettext('Kiosk check-in email notifications') ?></li>
        </ul>
        <?php if ($isAdmin): ?>
        <p class="mb-0"><a href="<?= SystemURLs::getRootPath() ?>/admin/email"><?= gettext('Email Settings') ?></a></p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php include SystemURLs::getDocumentRoot() . '/people/views/partials/email-log-table.php'; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
