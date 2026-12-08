<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para usar os filtros dela.') ?></div>
<?php else : ?>
<div class="row g-3" id="filtrosPessoas">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Filtros salvos') ?></h3>
                <div class="card-actions">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="filtroNovo"><i class="fa-solid fa-plus me-1"></i><?= gettext('Novo') ?></button>
                </div>
            </div>
            <div class="list-group list-group-flush" id="filtrosSalvos">
                <div class="list-group-item text-body-secondary"><?= gettext('Carregando…') ?></div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <form class="card" id="filtroForm" novalidate>
            <div class="card-header">
                <h3 class="card-title" id="filtroTitulo"><?= gettext('Novo filtro') ?></h3>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="filtroIdadeMin"><?= gettext('Idade') ?></label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="filtroIdadeMin" min="0" max="120" inputmode="numeric" placeholder="<?= InputUtils::escapeAttribute(gettext('de')) ?>" aria-label="<?= InputUtils::escapeAttribute(gettext('Idade mínima')) ?>">
                            <span class="input-group-text"><?= gettext('a') ?></span>
                            <input type="number" class="form-control" id="filtroIdadeMax" min="0" max="120" inputmode="numeric" placeholder="<?= InputUtils::escapeAttribute(gettext('até')) ?>" aria-label="<?= InputUtils::escapeAttribute(gettext('Idade máxima')) ?>">
                            <span class="input-group-text"><?= gettext('anos') ?></span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="filtroGenero"><?= gettext('Sexo') ?></label>
                        <select class="form-select" id="filtroGenero">
                            <option value="0"><?= gettext('Todos') ?></option>
                            <option value="1"><?= gettext('Homens') ?></option>
                            <option value="2"><?= gettext('Mulheres') ?></option>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="filtroMinisterio"><?= gettext('Ministério') ?></label>
                        <select class="form-select" id="filtroMinisterio"></select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="filtroGrupo"><?= gettext('Grupo') ?></label>
                        <select class="form-select" id="filtroGrupo"></select>
                    </div>
                    <div class="col-12">
                        <span class="form-label"><?= gettext('Classificação') ?></span>
                        <div id="filtroClassificacoes"></div>
                        <div class="form-text"><?= gettext('Nenhuma marcada: todas as classificações ativas.') ?></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="filtroPresencaMin"><?= gettext('Frequência') ?></label>
                        <div class="input-group">
                            <span class="input-group-text"><?= gettext('Ao menos') ?></span>
                            <input type="number" class="form-control" id="filtroPresencaMin" min="1" max="365" inputmode="numeric" aria-label="<?= InputUtils::escapeAttribute(gettext('Presenças')) ?>">
                            <span class="input-group-text"><?= gettext('presenças nos últimos') ?></span>
                            <select class="form-select" id="filtroPresencaDias" aria-label="<?= InputUtils::escapeAttribute(gettext('Período')) ?>"></select>
                        </div>
                        <div class="form-text"><?= gettext('Conta as presenças registradas nos eventos. Deixe em branco para não filtrar.') ?></div>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex flex-wrap align-items-end gap-2">
                <div class="flex-grow-1" id="filtroSalvarCampos">
                    <label class="form-label" for="filtroNome"><?= gettext('Nome do filtro') ?></label>
                    <input type="text" class="form-control" id="filtroNome" maxlength="100" placeholder="<?= InputUtils::escapeAttribute(gettext('Ex.: Jovens sem ministério')) ?>">
                </div>
                <button type="submit" class="btn btn-primary" id="filtroSalvar"><?= gettext('Salvar filtro') ?></button>
                <button type="button" class="btn btn-outline-secondary d-none" id="filtroSalvarComo"><?= gettext('Salvar como novo') ?></button>
            </div>
        </form>

        <div class="card mt-3" id="filtroResultado">
            <div class="card-header flex-wrap gap-2">
                <div>
                    <h3 class="card-title" id="filtroTotal"><?= gettext('Carregando…') ?></h3>
                    <div class="text-body-secondary small" id="filtroResumo"></div>
                </div>
                <div class="card-actions">
                    <button type="button" class="btn btn-outline-primary" id="filtroCarrinho" disabled><i class="fa-solid fa-cart-plus me-1"></i><?= gettext('Pôr no carrinho') ?></button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th><?= gettext('Nome') ?></th>
                            <th class="w-1"><?= gettext('Idade') ?></th>
                            <th><?= gettext('Classificação') ?></th>
                            <th><?= gettext('Telefone') ?></th>
                            <th><?= gettext('E-mail') ?></th>
                        </tr>
                    </thead>
                    <tbody id="filtroPessoas"></tbody>
                </table>
            </div>
            <div class="card-footer text-body-secondary small d-none" id="filtroLimite"></div>
        </div>
    </div>
</div>
<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-filtros-pessoas.min.js') ?>"></script>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
