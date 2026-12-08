<?php

use ChurchCRM\dto\SystemURLs;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para editar o site dela.') ?></div>
<?php else : ?>
<div class="row g-3" id="siteEditor">
    <div class="col-12 col-lg-5 order-lg-2">
        <form class="card" id="siteConfig" novalidate>
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Configuração do site') ?></h3>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label required" for="siteTitulo"><?= gettext('Nome do site') ?></label>
                    <input type="text" class="form-control" id="siteTitulo" maxlength="150" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="siteDescricao"><?= gettext('Descrição') ?></label>
                    <textarea class="form-control" id="siteDescricao" rows="2" maxlength="300"></textarea>
                    <div class="form-text"><?= gettext('Aparece no Google e quando o link é compartilhado no WhatsApp.') ?></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="siteDominio"><?= gettext('Domínio próprio') ?></label>
                    <input type="text" class="form-control" id="siteDominio" maxlength="190" placeholder="minhaigreja.com.br" inputmode="url" autocomplete="off">
                    <div class="form-text"><?= gettext('Opcional. Aponte o domínio para esta instalação na hospedagem. Sem domínio, o site da sede abre no endereço principal.') ?></div>
                </div>
                <label class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="sitePublicado">
                    <span class="form-check-label"><?= gettext('Site publicado') ?></span>
                </label>
                <div class="form-text"><?= gettext('Desligado, quem não entrou no sistema continua indo para a tela de entrada.') ?></div>
            </div>
            <div class="card-footer d-flex gap-2 align-items-center flex-wrap">
                <button type="submit" class="btn btn-primary" id="siteSalvar"><?= gettext('Salvar') ?></button>
                <a class="btn btn-outline-secondary" id="siteVer" href="<?= $sRootPath ?>/" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i><?= gettext('Ver site') ?></a>
            </div>
        </form>
    </div>
    <div class="col-12 col-lg-7 order-lg-1">
        <div class="card" id="sitePaginas">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Páginas') ?></h3>
                <div class="card-actions d-flex gap-2">
                    <a class="btn btn-outline-secondary btn-sm" href="<?= $sRootPath ?>/v2/site/midia"><i class="fa-regular fa-images me-1"></i><?= gettext('Biblioteca de mídia') ?></a>
                    <a class="btn btn-primary btn-sm" href="<?= $sRootPath ?>/v2/site/paginas/nova"><i class="fa-solid fa-plus me-1"></i><?= gettext('Nova página') ?></a>
                </div>
            </div>
            <div class="list-group list-group-flush" id="sitePaginasLista">
                <div class="list-group-item text-body-secondary"><?= gettext('Carregando…') ?></div>
            </div>
        </div>
    </div>
</div>
<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-site-editor.min.js') ?>"></script>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
