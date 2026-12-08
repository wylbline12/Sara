<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para editar as pregações dela.') ?></div>
<?php else : ?>
<div class="row g-3" id="sermaoEditor">
    <div class="col-12 col-xl-5">
        <form class="card" id="sermaoDados" novalidate>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label required" for="sermaoTitulo"><?= gettext('Título') ?></label>
                    <input type="text" class="form-control" id="sermaoTitulo" maxlength="150" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-sm-5">
                        <label class="form-label required" for="sermaoData"><?= gettext('Data') ?></label>
                        <input type="date" class="form-control" id="sermaoData" required>
                    </div>
                    <div class="col-sm-7">
                        <label class="form-label" for="sermaoPregador"><?= gettext('Pregador') ?></label>
                        <input type="text" class="form-control" id="sermaoPregador" maxlength="120">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-sm-7">
                        <label class="form-label" for="sermaoSerie"><?= gettext('Série') ?></label>
                        <input type="text" class="form-control" id="sermaoSerie" maxlength="120" list="sermaoSeries" autocomplete="off">
                        <datalist id="sermaoSeries"></datalist>
                    </div>
                    <div class="col-sm-5">
                        <label class="form-label" for="sermaoPassagem"><?= gettext('Texto bíblico') ?></label>
                        <input type="text" class="form-control" id="sermaoPassagem" maxlength="120" placeholder="João 3.16-21">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="sermaoVideo"><?= gettext('Vídeo') ?></label>
                    <input type="url" class="form-control" id="sermaoVideo" maxlength="500" placeholder="https://www.youtube.com/watch?v=…" inputmode="url" autocomplete="off">
                    <div class="form-text"><?= gettext('Link do YouTube ou do Vimeo. Sem capa, a miniatura do vídeo é usada.') ?></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="sermaoAudio"><?= gettext('Áudio') ?></label>
                    <input type="url" class="form-control" id="sermaoAudio" maxlength="500" placeholder="https://open.spotify.com/episode/…" inputmode="url" autocomplete="off">
                    <div class="form-text"><?= gettext('Opcional: episódio do Spotify ou link de um arquivo MP3.') ?></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="sermaoResumo"><?= gettext('Resumo') ?></label>
                    <textarea class="form-control" id="sermaoResumo" rows="5" maxlength="5000"></textarea>
                </div>
                <div class="mb-3">
                    <span class="form-label"><?= gettext('Imagem de capa') ?></span>
                    <div class="d-flex align-items-center gap-2">
                        <img alt="" class="sara-site-imagem-previa d-none" id="sermaoCapaMiniatura">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="sermaoEscolherCapa"><i class="fa-regular fa-images me-1"></i><?= gettext('Escolher da biblioteca') ?></button>
                        <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="sermaoRemoverCapa"><?= gettext('Remover') ?></button>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="sermaoSlug"><?= gettext('Endereço') ?></label>
                    <div class="input-group">
                        <span class="input-group-text">/pregacoes/</span>
                        <input type="text" class="form-control" id="sermaoSlug" maxlength="100" autocomplete="off" spellcheck="false">
                    </div>
                    <div class="form-text"><?= gettext('Vazio, usa o título.') ?></div>
                </div>
            </div>
        </form>
    </div>
    <div class="col-12 col-xl-7">
        <div class="card sara-site-previa">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Pré-visualização') ?></h3>
                <div class="card-actions btn-group btn-group-sm" role="group" aria-label="<?= InputUtils::escapeAttribute(gettext('Largura da pré-visualização')) ?>">
                    <button type="button" class="btn active" data-largura="100%" aria-pressed="true"><i class="fa-solid fa-desktop"></i><span class="visually-hidden"><?= gettext('Computador') ?></span></button>
                    <button type="button" class="btn" data-largura="390px" aria-pressed="false"><i class="fa-solid fa-mobile-screen"></i><span class="visually-hidden"><?= gettext('Celular') ?></span></button>
                </div>
            </div>
            <div class="sara-site-previa-moldura">
                <iframe id="sermaoPrevia" class="sara-site-previa-quadro" title="<?= InputUtils::escapeAttribute(gettext('Pré-visualização da pregação')) ?>"></iframe>
            </div>
        </div>
    </div>
</div>

<div class="sara-site-barra" id="sermaoAcoes">
    <span class="text-body-secondary small me-auto" id="sermaoEstado"></span>
    <button type="button" class="btn btn-outline-danger d-none" id="sermaoExcluir"><i class="fa-solid fa-trash me-1"></i><?= gettext('Excluir') ?></button>
    <a class="btn btn-outline-secondary d-none" id="sermaoVer" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i><?= gettext('Ver no site') ?></a>
    <button type="button" class="btn btn-outline-primary" id="sermaoRascunho"><?= gettext('Salvar rascunho') ?></button>
    <button type="button" class="btn btn-primary" id="sermaoPublicar"><?= gettext('Publicar') ?></button>
</div>

<?php require __DIR__ . '/seletor-midia.php'; ?>

<script nonce="<?= SystemURLs::getCSPNonce() ?>">
window.CRM = window.CRM || {};
window.CRM.siteSermao = <?= InputUtils::jsonEncodeForScript(['id' => $sermaoId]) ?>;
</script>
<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-site-editor.min.js') ?>"></script>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
