<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<div class="row g-3" id="siteAparencia">
    <div class="col-12 col-xl-4">
        <form class="card" id="aparenciaForm" novalidate>
            <div class="card-body">
                <fieldset class="mb-4">
                    <legend class="form-label"><?= gettext('Estilo') ?></legend>
                    <div class="d-flex flex-column gap-2" id="aparenciaTemas"></div>
                </fieldset>
                <p class="form-text mb-0">
                    <?= gettext('Cores, logo e nome do site vêm da identidade visual da igreja, a mesma do painel.') ?>
                    <a href="<?= SystemURLs::getRootPath() ?>/admin/identidade-visual"><?= gettext('Mudar a identidade visual') ?></a>
                </p>
            </div>
            <div class="card-footer d-flex gap-2 align-items-center">
                <button type="submit" class="btn btn-primary" id="aparenciaSalvar" disabled><?= gettext('Salvar aparência') ?></button>
                <span class="text-body-secondary small" id="aparenciaEstado"></span>
            </div>
        </form>
    </div>
    <div class="col-12 col-xl-8">
        <div class="card sara-site-previa">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Pré-visualização da página inicial') ?></h3>
                <div class="card-actions btn-group btn-group-sm" role="group" aria-label="<?= InputUtils::escapeAttribute(gettext('Largura da pré-visualização')) ?>">
                    <button type="button" class="btn active" data-largura="100%" aria-pressed="true"><i class="fa-solid fa-desktop"></i><span class="visually-hidden"><?= gettext('Computador') ?></span></button>
                    <button type="button" class="btn" data-largura="390px" aria-pressed="false"><i class="fa-solid fa-mobile-screen"></i><span class="visually-hidden"><?= gettext('Celular') ?></span></button>
                </div>
            </div>
            <div class="sara-site-previa-moldura">
                <iframe id="aparenciaPrevia" class="sara-site-previa-quadro" title="<?= InputUtils::escapeAttribute(gettext('Pré-visualização do site')) ?>"></iframe>
            </div>
        </div>
    </div>
</div>

<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-site-editor.min.js') ?>"></script>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
