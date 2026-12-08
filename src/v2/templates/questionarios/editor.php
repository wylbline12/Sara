<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver os questionários dela.') ?></div>
<?php else : ?>
<form class="row g-3" id="questionarioEditor" novalidate>
    <div class="col-12 col-xl-8 d-flex flex-column gap-3">
        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label required" for="questionarioTitulo"><?= gettext('Título') ?></label>
                    <input type="text" class="form-control form-control-lg" id="questionarioTitulo" maxlength="150" required placeholder="<?= InputUtils::escapeAttribute(gettext('Ex.: Pesquisa de dons')) ?>">
                </div>
                <div>
                    <label class="form-label" for="questionarioDescricao"><?= gettext('Apresentação') ?></label>
                    <textarea class="form-control" id="questionarioDescricao" rows="3" maxlength="2000" placeholder="<?= InputUtils::escapeAttribute(gettext('Para que serve e quanto tempo leva. Aparece no topo do questionário.')) ?>"></textarea>
                </div>
            </div>
        </div>

        <div id="questionarioPerguntas" class="d-flex flex-column gap-3" aria-live="polite"></div>

        <div class="card card-sm sara-questionario-adicionar">
            <div class="card-body">
                <p class="text-body-secondary small mb-2"><?= gettext('Adicionar pergunta') ?></p>
                <div class="d-flex flex-wrap gap-2" id="questionarioTipos"></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="sara-questionario-lateral d-flex flex-column gap-3">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= gettext('Publicação') ?></h3>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="questionarioStatus"><?= gettext('Situação') ?></label>
                        <select class="form-select" id="questionarioStatus">
                            <option value="rascunho"><?= gettext('Rascunho (só a equipe vê)') ?></option>
                            <option value="aberto"><?= gettext('Aberto para respostas') ?></option>
                            <option value="encerrado"><?= gettext('Encerrado') ?></option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="questionarioEncerraEm"><?= gettext('Encerrar automaticamente em') ?></label>
                        <input type="date" class="form-control" id="questionarioEncerraEm">
                        <div class="form-text"><?= gettext('Opcional. Recebe respostas até o fim deste dia.') ?></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="questionarioIdentificacao"><?= gettext('Quem responde') ?></label>
                        <select class="form-select" id="questionarioIdentificacao">
                            <option value="opcional"><?= gettext('Identificação opcional') ?></option>
                            <option value="obrigatoria"><?= gettext('Nome e contato obrigatórios') ?></option>
                            <option value="anonimo"><?= gettext('Anônimo') ?></option>
                            <option value="membro"><?= gettext('Só membros, pelo portal') ?></option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="questionarioSlug"><?= gettext('Endereço') ?></label>
                        <div class="input-group">
                            <span class="input-group-text">/questionario/</span>
                            <input type="text" class="form-control" id="questionarioSlug" maxlength="80" inputmode="url" autocapitalize="off" spellcheck="false" placeholder="<?= InputUtils::escapeAttribute(gettext('gerado do título')) ?>">
                        </div>
                    </div>
                    <div>
                        <label class="form-label" for="questionarioAgradecimento"><?= gettext('Mensagem depois do envio') ?></label>
                        <textarea class="form-control" id="questionarioAgradecimento" rows="2" maxlength="500" placeholder="<?= InputUtils::escapeAttribute(gettext('Obrigado! Suas respostas foram enviadas.')) ?>"></textarea>
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 align-items-center">
                    <button type="submit" class="btn btn-primary" id="questionarioSalvar"><?= gettext('Salvar') ?></button>
                    <a class="btn btn-ghost-secondary" href="<?= SystemURLs::getRootPath() ?>/v2/questionarios"><?= gettext('Voltar') ?></a>
                    <span class="ms-auto small text-body-secondary" id="questionarioEstado" role="status" aria-live="polite"></span>
                </div>
            </div>

            <div class="card" id="questionarioDivulgar" hidden>
                <div class="card-header">
                    <h3 class="card-title"><?= gettext('Divulgar') ?></h3>
                </div>
                <div class="card-body">
                    <label class="form-label" for="questionarioLink"><?= gettext('Link para responder') ?></label>
                    <div class="input-group mb-2">
                        <input type="text" class="form-control" id="questionarioLink" readonly>
                        <button type="button" class="btn" id="questionarioCopiar"><i class="fa-regular fa-copy me-1"></i><?= gettext('Copiar') ?></button>
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <a class="btn btn-sm btn-outline-primary" id="questionarioAbrir" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i><?= gettext('Abrir') ?></a>
                        <a class="btn btn-sm btn-outline-secondary" id="questionarioResultados"><i class="fa-solid fa-chart-column me-1"></i><?= gettext('Resultados') ?></a>
                        <span class="small text-body-secondary" id="questionarioRespostas"></span>
                    </div>
                    <div class="d-flex gap-3 align-items-center mt-3 pt-3 border-top">
                        <img class="sara-questionario-qr" id="questionarioQr" alt="<?= gettext('QR code do link para responder') ?>" width="112" height="112">
                        <div>
                            <p class="small text-body-secondary mb-2"><?= gettext('Para cartaz, boletim ou telão: quem apontar a câmera do celular abre o questionário.') ?></p>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm" id="questionarioQrPng" download><i class="fa-solid fa-download me-1"></i>PNG</a>
                                <a class="btn btn-sm" id="questionarioQrSvg" download><i class="fa-solid fa-download me-1"></i>SVG</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
<script nonce="<?= SystemURLs::getCSPNonce() ?>">
window.CRM = window.CRM || {};
window.CRM.questionario = <?= InputUtils::jsonEncodeForScript(['id' => $questionarioId, 'ministerios' => $ministerios]) ?>;
</script>
<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-questionarios.min.js') ?>"></script>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
