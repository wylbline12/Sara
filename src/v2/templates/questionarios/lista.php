<?php

use ChurchCRM\dto\SystemURLs;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver os questionários dela.') ?></div>
<?php else : ?>
<div class="card" id="questionariosLista">
    <div class="card-header">
        <h3 class="card-title"><?= gettext('Questionários da igreja') ?></h3>
        <div class="card-actions">
            <a class="btn btn-primary" href="<?= SystemURLs::getRootPath() ?>/v2/questionarios/novo"><i class="fa-solid fa-plus me-1"></i><?= gettext('Novo questionário') ?></a>
        </div>
    </div>
    <div id="questionariosConteudo">
        <div class="card-body text-body-secondary"><?= gettext('Carregando…') ?></div>
    </div>
</div>
<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-questionarios.min.js') ?>"></script>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
