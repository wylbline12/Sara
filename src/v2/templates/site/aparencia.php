<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para mudar a aparência do site dela.') ?></div>
<?php else : ?>
<div class="row g-3" id="siteAparencia">
    <div class="col-12 col-xl-4">
        <form class="card" id="aparenciaForm" novalidate>
            <div class="card-body">
                <fieldset class="mb-4">
                    <legend class="form-label"><?= gettext('Estilo') ?></legend>
                    <div class="d-flex flex-column gap-2" id="aparenciaTemas"></div>
                </fieldset>
                <div class="mb-4">
                    <label class="form-label" for="aparenciaCor"><?= gettext('Cor de destaque') ?></label>
                    <select class="form-select" id="aparenciaCor"></select>
                    <div class="form-text"><?= gettext('O site ajusta o tom quando precisa, para o texto continuar legível no claro e no escuro.') ?></div>
                </div>
                <div>
                    <span class="form-label"><?= gettext('Logo') ?></span>
                    <div class="sara-site-logo-caixa mb-2" id="aparenciaLogoCaixa">
                        <span class="text-body-secondary small" id="aparenciaSemLogo"><?= gettext('Sem logo: o topo mostra o nome do site.') ?></span>
                        <img alt="" class="d-none" id="aparenciaLogo">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="aparenciaEscolherLogo"><i class="fa-regular fa-images me-1"></i><?= gettext('Escolher da biblioteca') ?></button>
                        <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="aparenciaRemoverLogo"><?= gettext('Remover') ?></button>
                    </div>
                    <div class="form-text"><?= gettext('Prefira PNG com fundo transparente, mais largo que alto.') ?></div>
                </div>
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

<?php require __DIR__ . '/seletor-midia.php'; ?>

<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-site-editor.min.js') ?>"></script>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
