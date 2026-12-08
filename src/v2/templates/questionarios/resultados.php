<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$raiz = SystemURLs::getRootPath();
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver os questionários dela.') ?></div>
<?php elseif ($questionarioId === null) : ?>
    <div class="alert alert-warning"><?= gettext('Questionário não encontrado.') ?> <a href="<?= $raiz ?>/v2/questionarios"><?= gettext('Voltar aos questionários') ?></a></div>
<?php else : ?>
<div id="questionarioResultadosPagina" class="d-flex flex-column gap-3">
    <form class="card" id="resultadosFiltro">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label" for="resultadosDe"><?= gettext('Enviadas de') ?></label>
                    <input type="date" class="form-control" id="resultadosDe">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="resultadosAte"><?= gettext('até') ?></label>
                    <input type="date" class="form-control" id="resultadosAte">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="resultadosQuem"><?= gettext('Quem respondeu') ?></label>
                    <select class="form-select" id="resultadosQuem">
                        <option value="todas"><?= gettext('Todas as respostas') ?></option>
                        <option value="identificadas"><?= gettext('Só identificadas') ?></option>
                        <option value="anonimas"><?= gettext('Só anônimas') ?></option>
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex gap-2 justify-content-md-end">
                    <a class="btn btn-outline-primary" id="resultadosPlanilha" href="#"><i class="fa-solid fa-file-csv me-1"></i><?= gettext('Planilha') ?></a>
                    <a class="btn btn-ghost-secondary" href="<?= $raiz ?>/v2/questionarios/<?= (int) $questionarioId ?>"><i class="fa-solid fa-pen me-1"></i><?= gettext('Editar') ?></a>
                </div>
            </div>
        </div>
    </form>

    <div class="row row-cards" id="resultadosNumeros" aria-live="polite">
        <div class="col-sm-4">
            <div class="card card-sm"><div class="card-body">
                <div class="text-body-secondary small"><?= gettext('Respostas') ?></div>
                <div class="h1 mb-0 mt-1" id="resultadosTotal">–</div>
            </div></div>
        </div>
        <div class="col-sm-4">
            <div class="card card-sm"><div class="card-body">
                <div class="text-body-secondary small"><?= gettext('Com nome ou contato') ?></div>
                <div class="h1 mb-0 mt-1" id="resultadosIdentificadas">–</div>
            </div></div>
        </div>
        <div class="col-sm-4">
            <div class="card card-sm"><div class="card-body">
                <div class="text-body-secondary small"><?= gettext('Última resposta') ?></div>
                <div class="h1 mb-0 mt-1" id="resultadosUltima">–</div>
            </div></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link active" data-bs-toggle="tab" data-bs-target="#resultadosResumo" role="tab" aria-controls="resultadosResumo" aria-selected="true"><?= gettext('Resumo') ?></button>
                </li>
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#resultadosRespostas" role="tab" aria-controls="resultadosRespostas" aria-selected="false" id="resultadosAbaRespostas"><?= gettext('Respostas uma a uma') ?></button>
                </li>
                <li class="nav-item" role="presentation" id="resultadosAbaMinisteriosItem" hidden>
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#resultadosMinisterios" role="tab" aria-controls="resultadosMinisterios" aria-selected="false" id="resultadosAbaMinisterios"><?= gettext('Sugestões de ministério') ?></button>
                </li>
            </ul>
        </div>
        <div class="tab-content">
            <div class="tab-pane active show" id="resultadosResumo" role="tabpanel">
                <div class="card-body text-body-secondary"><?= gettext('Carregando…') ?></div>
            </div>
            <div class="tab-pane" id="resultadosRespostas" role="tabpanel">
                <div id="resultadosLista"></div>
                <div class="card-footer d-flex align-items-center gap-2" id="resultadosPaginas" hidden>
                    <span class="small text-body-secondary me-auto" id="resultadosPaginaTexto"></span>
                    <button type="button" class="btn btn-sm" id="resultadosAnterior"><i class="fa-solid fa-chevron-left me-1"></i><?= gettext('Anteriores') ?></button>
                    <button type="button" class="btn btn-sm" id="resultadosProxima"><?= gettext('Próximas') ?><i class="fa-solid fa-chevron-right ms-1"></i></button>
                </div>
            </div>
            <div class="tab-pane" id="resultadosMinisterios" role="tabpanel">
                <div class="card-body text-body-secondary"><?= gettext('Carregando…') ?></div>
            </div>
        </div>
    </div>
</div>
<script nonce="<?= SystemURLs::getCSPNonce() ?>">
window.CRM = window.CRM || {};
window.CRM.questionario = <?= InputUtils::jsonEncodeForScript(['id' => $questionarioId]) ?>;
</script>
<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-questionarios-resultados.min.js') ?>"></script>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
