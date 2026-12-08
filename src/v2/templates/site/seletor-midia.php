<?php

use ChurchCRM\Utils\InputUtils;

?>
<div class="modal modal-blur fade" id="siteMidiaSeletor" tabindex="-1" aria-labelledby="siteMidiaSeletorTitulo" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="siteMidiaSeletorTitulo"><?= gettext('Escolher imagem') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= InputUtils::escapeAttribute(gettext('Fechar')) ?>"></button>
            </div>
            <div class="modal-body" id="siteMidiaSeletorCorpo"></div>
        </div>
    </div>
</div>
