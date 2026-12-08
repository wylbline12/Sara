<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver as mensagens dela.') ?></div>
<?php else : ?>
<div class="card" id="siteMensagens">
    <div class="card-header flex-wrap gap-2">
        <ul class="nav nav-pills card-header-pills flex-wrap" id="siteMensagensTipos" aria-label="<?= InputUtils::escapeAttribute(gettext('Formulário')) ?>"></ul>
        <div class="card-actions">
            <select class="form-select form-select-sm" id="siteMensagensStatus" aria-label="<?= InputUtils::escapeAttribute(gettext('Situação')) ?>">
                <option value="nova"><?= gettext('Para atender') ?></option>
                <option value="atendida"><?= gettext('Atendidas') ?></option>
                <option value=""><?= gettext('Todas') ?></option>
            </select>
        </div>
    </div>
    <div class="list-group list-group-flush" id="siteMensagensLista">
        <div class="list-group-item text-body-secondary"><?= gettext('Carregando…') ?></div>
    </div>
    <div class="card-footer text-body-secondary small">
        <?= gettext('As mensagens chegam pelos blocos de formulário das páginas do site. Apague o que não precisar mais guardar: a pessoa autorizou o uso dos dados só para receber resposta.') ?>
    </div>
</div>
<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-site-editor.min.js') ?>"></script>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
