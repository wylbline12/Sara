<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<?php $post = ($tipo ?? 'pagina') === 'post'; ?>
<div class="row g-3" id="paginaEditor">
    <div class="col-12 col-xl-5">
        <form class="card mb-3" id="paginaDados" novalidate>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label required" for="paginaTitulo"><?= gettext('Título') ?></label>
                    <input type="text" class="form-control" id="paginaTitulo" maxlength="150" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="paginaSlug"><?= gettext('Endereço') ?></label>
                    <div class="input-group">
                        <span class="input-group-text"><?= $post ? '/blog/' : '/' ?></span>
                        <input type="text" class="form-control" id="paginaSlug" maxlength="100" autocomplete="off" spellcheck="false">
                    </div>
                    <div class="form-text"><?= gettext('Vazio, usa o título. Só letras minúsculas, números e hífens.') ?></div>
                </div>
                <?php if ($post) : ?>
                <div class="mb-3">
                    <label class="form-label" for="paginaResumo"><?= gettext('Resumo') ?></label>
                    <textarea class="form-control" id="paginaResumo" rows="2" maxlength="300"></textarea>
                    <div class="form-text"><?= gettext('Aparece na lista do blog e quando o link é compartilhado.') ?></div>
                </div>
                <div class="mb-2">
                    <span class="form-label"><?= gettext('Imagem de capa') ?></span>
                    <div class="d-flex align-items-center gap-2">
                        <img alt="" class="sara-site-imagem-previa d-none" id="paginaCapaMiniatura">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="paginaEscolherCapa"><i class="fa-regular fa-images me-1"></i><?= gettext('Escolher da biblioteca') ?></button>
                        <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="paginaRemoverCapa"><?= gettext('Remover') ?></button>
                    </div>
                </div>
                <?php else : ?>
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="paginaInicial">
                            <span class="form-check-label"><?= gettext('Página inicial') ?></span>
                        </label>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="paginaNoMenu" checked>
                            <span class="form-check-label"><?= gettext('Mostrar no menu') ?></span>
                        </label>
                    </div>
                </div>
                <?php endif; ?>
                <details class="mt-3">
                    <summary class="text-body-secondary"><?= gettext('Busca e compartilhamento') ?></summary>
                    <div class="mt-2 mb-2">
                        <label class="form-label" for="paginaSeoTitulo"><?= gettext('Título para o Google') ?></label>
                        <input type="text" class="form-control" id="paginaSeoTitulo" maxlength="150">
                    </div>
                    <div>
                        <label class="form-label" for="paginaSeoDescricao"><?= gettext('Descrição para o Google') ?></label>
                        <textarea class="form-control" id="paginaSeoDescricao" rows="2" maxlength="300"></textarea>
                    </div>
                </details>
            </div>
        </form>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Blocos') ?></h3>
                <div class="card-actions d-flex gap-1">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-ghost-secondary" id="paginaAbrirTodos" title="<?= InputUtils::escapeAttribute(gettext('Abrir todos')) ?>" aria-label="<?= InputUtils::escapeAttribute(gettext('Abrir todos')) ?>"><i class="fa-solid fa-angles-down"></i></button>
                        <button type="button" class="btn btn-ghost-secondary" id="paginaFecharTodos" title="<?= InputUtils::escapeAttribute(gettext('Fechar todos')) ?>" aria-label="<?= InputUtils::escapeAttribute(gettext('Fechar todos')) ?>"><i class="fa-solid fa-angles-up"></i></button>
                    </div>
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" id="paginaAdicionar"><i class="fa-solid fa-plus me-1"></i><?= gettext('Adicionar bloco') ?></button>
                        <div class="dropdown-menu dropdown-menu-end sara-site-tipos" id="paginaTiposDeBloco"></div>
                    </div>
                </div>
            </div>
            <p class="form-text px-3 pt-2 mb-0"><?= gettext('Arraste os blocos pela alça para mudar a ordem. Clique num bloco da pré-visualização para editá-lo.') ?></p>
            <div class="card-body d-flex flex-column gap-2" id="paginaBlocos">
                <div class="text-body-secondary"><?= gettext('Carregando…') ?></div>
            </div>
        </div>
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
                <iframe id="paginaPrevia" title="<?= InputUtils::escapeAttribute(gettext('Pré-visualização da página')) ?>"></iframe>
            </div>
        </div>
    </div>
</div>

<div class="sara-site-barra" id="paginaAcoes">
    <span class="text-body-secondary small me-auto" id="paginaEstado"></span>
    <button type="button" class="btn btn-outline-secondary d-none" id="paginaHistorico"><i class="fa-solid fa-clock-rotate-left me-1"></i><?= gettext('Histórico') ?></button>
    <button type="button" class="btn btn-outline-danger d-none" id="paginaExcluir"><i class="fa-solid fa-trash me-1"></i><?= gettext('Excluir') ?></button>
    <a class="btn btn-outline-secondary d-none" id="paginaVer" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i><?= gettext('Ver no site') ?></a>
    <button type="button" class="btn btn-outline-primary" id="paginaRascunho"><?= gettext('Salvar rascunho') ?></button>
    <button type="button" class="btn btn-primary" id="paginaPublicar"><?= gettext('Publicar') ?></button>
</div>

<?php require __DIR__ . '/seletor-midia.php'; ?>

<div class="modal modal-blur fade" id="paginaVersoes" tabindex="-1" aria-labelledby="paginaVersoesTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="paginaVersoesTitulo"><?= gettext('Histórico de versões') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= InputUtils::escapeAttribute(gettext('Fechar')) ?>"></button>
            </div>
            <div class="modal-body p-0">
                <p class="text-body-secondary small px-3 pt-3 mb-2"><?= gettext('Cada vez que você salva, uma cópia fica guardada (até as 30 mais recentes). Restaurar coloca a cópia no editor; ela só substitui a atual quando você salvar.') ?></p>
                <div class="list-group list-group-flush" id="paginaVersoesLista"></div>
            </div>
        </div>
    </div>
</div>

<script nonce="<?= SystemURLs::getCSPNonce() ?>">
window.CRM = window.CRM || {};
window.CRM.sitePagina = <?= InputUtils::jsonEncodeForScript(['id' => $paginaId, 'tipo' => $post ? 'post' : 'pagina']) ?>;
</script>
<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-site-editor.min.js') ?>"></script>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
