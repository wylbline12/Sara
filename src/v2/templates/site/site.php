<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Site\Aparencia;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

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
                <div class="mb-3">
                    <label class="form-label" for="siteAoVivo"><?= gettext('Transmissão ao vivo') ?></label>
                    <input type="url" class="form-control" id="siteAoVivo" maxlength="500" placeholder="https://www.youtube.com/channel/UC…" inputmode="url" autocomplete="off">
                    <div class="form-text"><?= gettext('Opcional. Com o link do canal do YouTube (youtube.com/channel/…), a página /ao-vivo mostra a transmissão sozinha quando o culto começa.') ?></div>
                </div>
                <label class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="sitePublicado">
                    <span class="form-check-label"><?= gettext('Site publicado') ?></span>
                </label>
                <div class="form-text"><?= gettext('Desligado, quem não entrou no sistema continua indo para a tela de entrada.') ?></div>
                <details class="mt-3" id="siteRedes">
                    <summary class="text-body-secondary"><?= gettext('Redes sociais') ?></summary>
                    <div class="form-text mb-2"><?= gettext('Aparecem no rodapé do site. Deixe em branco a rede que a igreja não usa.') ?></div>
                    <?php
                    $exemplos = [
                        'instagram' => '@suaigreja',
                        'youtube' => 'https://www.youtube.com/@suaigreja',
                        'facebook' => 'https://www.facebook.com/suaigreja',
                        'tiktok' => '@suaigreja',
                        'spotify' => 'https://open.spotify.com/show/…',
                        'whatsapp' => '(11) 91234-5678',
                    ];
                    foreach (Aparencia::redesConhecidas() as $rede) : ?>
                    <div class="mb-2">
                        <label class="form-label" for="siteRede-<?= $rede ?>"><?= Aparencia::nomeDaRede($rede) ?></label>
                        <input type="text" class="form-control" id="siteRede-<?= $rede ?>" data-rede="<?= $rede ?>" maxlength="300" autocomplete="off" placeholder="<?= $exemplos[$rede] ?? '' ?>"<?= $rede === 'whatsapp' ? ' inputmode="tel"' : '' ?>>
                    </div>
                    <?php endforeach; ?>
                </details>
            </div>
            <div class="card-footer d-flex gap-2 align-items-center flex-wrap">
                <button type="submit" class="btn btn-primary" id="siteSalvar"><?= gettext('Salvar') ?></button>
                <a class="btn btn-outline-secondary" id="siteVer" href="<?= $sRootPath ?>/" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i><?= gettext('Ver site') ?></a>
            </div>
        </form>
        <div class="card mt-3" id="siteMenu">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Menu do site') ?></h3>
            </div>
            <div class="card-body">
                <p class="text-body-secondary small mb-2"><?= gettext('Arraste ou use as setas para mudar a ordem. Rascunhos só aparecem no site depois de publicados.') ?></p>
                <ol class="list-group sara-site-menu" id="siteMenuLista"></ol>
                <div class="d-flex gap-2 flex-wrap mt-3">
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" id="siteMenuAdicionarPagina"><i class="fa-solid fa-plus me-1"></i><?= gettext('Página') ?></button>
                        <div class="dropdown-menu" id="siteMenuPaginas"></div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="siteMenuAdicionarLink"><i class="fa-solid fa-link me-1"></i><?= gettext('Link') ?></button>
                </div>
                <div class="border rounded p-2 mt-2 d-none" id="siteMenuNovoLink">
                    <div class="mb-2">
                        <label class="form-label" for="siteMenuLinkTitulo"><?= gettext('Nome no menu') ?></label>
                        <input type="text" class="form-control form-control-sm" id="siteMenuLinkTitulo" maxlength="60">
                    </div>
                    <div class="mb-2">
                        <label class="form-label" for="siteMenuLinkUrl"><?= gettext('Endereço') ?></label>
                        <input type="text" class="form-control form-control-sm" id="siteMenuLinkUrl" maxlength="500" placeholder="https://" inputmode="url" autocomplete="off">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-primary" id="siteMenuLinkIncluir"><?= gettext('Incluir') ?></button>
                        <button type="button" class="btn btn-sm btn-link" id="siteMenuLinkCancelar"><?= gettext('Cancelar') ?></button>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex gap-2 align-items-center">
                <button type="button" class="btn btn-primary" id="siteMenuSalvar" disabled><?= gettext('Salvar menu') ?></button>
                <span class="text-body-secondary small" id="siteMenuEstado"></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-7 order-lg-1">
        <div class="card mb-3 d-none" id="siteInicial">
            <div class="card-body d-flex flex-wrap align-items-center gap-3">
                <span class="avatar bg-primary-lt"><i class="fa-solid fa-house" aria-hidden="true"></i></span>
                <div class="flex-grow-1">
                    <h3 class="card-title mb-1"><?= gettext('Página inicial') ?></h3>
                    <p class="text-body-secondary mb-0" id="siteInicialTexto"></p>
                </div>
                <a class="btn btn-primary" id="siteInicialEditar"><i class="fa-solid fa-pen me-1"></i><?= gettext('Editar a página inicial') ?></a>
            </div>
        </div>
        <div class="card" id="sitePaginas">
            <div class="card-header flex-wrap gap-2">
                <h3 class="card-title"><?= gettext('Páginas') ?></h3>
                <div class="card-actions d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-secondary btn-sm" href="<?= $sRootPath ?>/v2/site/aparencia"><i class="fa-solid fa-palette me-1"></i><?= gettext('Aparência') ?></a>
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

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
