<?php

use ChurchCRM\dto\SystemURLs;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para editar as pregações dela.') ?></div>
<?php else : ?>
<div class="card" id="sitePregacoes">
    <div class="card-header flex-wrap gap-2">
        <h3 class="card-title"><?= gettext('Pregações') ?></h3>
        <div class="card-actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary btn-sm" href="<?= $sRootPath ?>/pregacoes" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i><?= gettext('Ver no site') ?></a>
            <a class="btn btn-primary btn-sm" href="<?= $sRootPath ?>/v2/site/pregacoes/nova"><i class="fa-solid fa-plus me-1"></i><?= gettext('Nova pregação') ?></a>
        </div>
    </div>
    <div class="list-group list-group-flush" id="sitePregacoesLista">
        <div class="list-group-item text-body-secondary"><?= gettext('Carregando…') ?></div>
    </div>
</div>
<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-site-editor.min.js') ?>"></script>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
