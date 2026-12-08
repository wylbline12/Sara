<?php

use ChurchCRM\dto\SystemURLs;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para editar o blog dela.') ?></div>
<?php else : ?>
<div class="card" id="siteBlog">
    <div class="card-header flex-wrap gap-2">
        <h3 class="card-title"><?= gettext('Posts') ?></h3>
        <div class="card-actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary btn-sm" id="siteBlogVer" href="<?= $sRootPath ?>/blog" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i><?= gettext('Ver blog') ?></a>
            <a class="btn btn-primary btn-sm" href="<?= $sRootPath ?>/v2/site/posts/novo"><i class="fa-solid fa-plus me-1"></i><?= gettext('Novo post') ?></a>
        </div>
    </div>
    <div class="list-group list-group-flush" id="siteBlogLista">
        <div class="list-group-item text-body-secondary"><?= gettext('Carregando…') ?></div>
    </div>
</div>
<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-site-editor.min.js') ?>"></script>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
