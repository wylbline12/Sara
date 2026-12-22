<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Assistente\AssistenteService;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<?php if (!$ativo) : ?>
    <div class="alert alert-info" id="assistenteDesligado">
        <h4 class="alert-title"><?= gettext('O assistente com IA está desligado') ?></h4>
        <div class="text-body-secondary">
            <?= gettext('Ele escreve rascunhos de resumo de pregação, post de blog e legendas para as redes, e revisa escalas no gerador. Para ligar, é preciso uma chave da API da Anthropic.') ?>
        </div>
        <?php if ($admin) : ?>
            <a class="btn btn-primary btn-sm mt-2" href="<?= $sRootPath ?>/admin/settings#assistenteSettings"><?= gettext('Ligar o assistente') ?></a>
        <?php else : ?>
            <div class="mt-2"><?= gettext('Peça a um administrador do sistema para ligá-lo.') ?></div>
        <?php endif; ?>
    </div>
<?php else : ?>
<div class="card" id="assistente">
    <div class="card-header">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <a href="#assistentePregacaoAba" class="nav-link active" data-bs-toggle="tab" role="tab" aria-selected="true"><i class="fa-solid fa-microphone-lines me-2"></i><?= gettext('Pregação') ?></a>
            </li>
            <li class="nav-item" role="presentation">
                <a href="#assistenteLegendasAba" class="nav-link" data-bs-toggle="tab" role="tab" aria-selected="false" tabindex="-1"><i class="fa-solid fa-hashtag me-2"></i><?= gettext('Legendas') ?></a>
            </li>
        </ul>
    </div>
    <div class="card-body">
        <div class="tab-content">
            <div class="tab-pane active show" id="assistentePregacaoAba" role="tabpanel">
                <p class="text-body-secondary"><?= gettext('Cole as anotações ou a transcrição de uma pregação. O assistente escreve o resumo para a página da pregação e um post para o blog. Nada é publicado sem você.') ?></p>
                <form id="assistentePregacao" class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="assistenteSermao"><?= gettext('Pregação cadastrada') ?></label>
                        <select class="form-select" id="assistenteSermao" name="sermao">
                            <option value=""><?= gettext('Nenhuma, só as anotações') ?></option>
                            <?php foreach ($pregacoes as $p) : ?>
                                <option value="<?= (int) $p['id'] ?>"
                                        data-titulo="<?= InputUtils::escapeAttribute($p['titulo']) ?>"
                                        data-data="<?= InputUtils::escapeAttribute($p['data']) ?>"
                                        data-pregador="<?= InputUtils::escapeAttribute($p['pregador']) ?>"
                                        data-passagem="<?= InputUtils::escapeAttribute($p['passagem']) ?>"
                                        data-serie="<?= InputUtils::escapeAttribute($p['serie']) ?>"><?= InputUtils::escapeHTML($p['data'] . ' · ' . $p['titulo']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="small text-body-secondary mt-1"><?= gettext('Escolha para usar o título, o pregador e a passagem, e para salvar o resumo nela.') ?></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label required" for="assistenteAnotacoes"><?= gettext('Anotações ou transcrição') ?></label>
                        <textarea class="form-control" id="assistenteAnotacoes" name="anotacoes" rows="10" maxlength="<?= AssistenteService::MAX_ANOTACOES ?>" required></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary" id="assistentePregacaoEscrever"><i class="fa-solid fa-wand-magic-sparkles me-1"></i><?= gettext('Escrever') ?></button>
                    </div>
                </form>

                <div id="assistentePregacaoResultado" class="d-none mt-4">
                    <div class="mb-4">
                        <label class="form-label" for="assistenteResumo"><?= gettext('Resumo para a página da pregação') ?></label>
                        <textarea class="form-control" id="assistenteResumo" rows="6"></textarea>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-assistente-copiar="assistenteResumo"><i class="fa-regular fa-copy me-1"></i><?= gettext('Copiar') ?></button>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="assistenteSalvarResumo" disabled><i class="fa-solid fa-floppy-disk me-1"></i><?= gettext('Salvar na pregação') ?></button>
                        </div>
                    </div>
                    <div>
                        <h4><?= gettext('Post para o blog') ?></h4>
                        <div class="mb-2">
                            <label class="form-label" for="assistentePostTitulo"><?= gettext('Título') ?></label>
                            <input type="text" class="form-control" id="assistentePostTitulo" maxlength="150">
                        </div>
                        <div class="mb-2">
                            <label class="form-label" for="assistentePostResumo"><?= gettext('Chamada') ?></label>
                            <input type="text" class="form-control" id="assistentePostResumo" maxlength="300">
                        </div>
                        <div class="mb-2">
                            <label class="form-label" for="assistentePostTexto"><?= gettext('Texto') ?></label>
                            <textarea class="form-control" id="assistentePostTexto" rows="12"></textarea>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-assistente-copiar="assistentePostTexto"><i class="fa-regular fa-copy me-1"></i><?= gettext('Copiar') ?></button>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="assistenteCriarPost"><i class="fa-solid fa-newspaper me-1"></i><?= gettext('Criar rascunho no blog') ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane" id="assistenteLegendasAba" role="tabpanel">
                <p class="text-body-secondary"><?= gettext('Conte o que vai ser publicado. O assistente sugere três legendas para você escolher e ajustar.') ?></p>
                <form id="assistenteLegendas" class="row g-3">
                    <div class="col-12">
                        <label class="form-label required" for="assistenteAssunto"><?= gettext('Sobre o que é a publicação') ?></label>
                        <textarea class="form-control" id="assistenteAssunto" name="assunto" rows="5" maxlength="<?= AssistenteService::MAX_ASSUNTO ?>" required placeholder="<?= InputUtils::escapeAttribute(gettext('Ex.: Culto da família neste domingo às 18h, com ministração do pastor e louvor especial das crianças.')) ?>"></textarea>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="assistenteRede"><?= gettext('Rede') ?></label>
                        <select class="form-select" id="assistenteRede" name="rede">
                            <?php foreach ($redes as $chave => $nome) : ?>
                                <option value="<?= InputUtils::escapeAttribute($chave) ?>"><?= InputUtils::escapeHTML($nome) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="assistenteTom"><?= gettext('Tom') ?></label>
                        <select class="form-select" id="assistenteTom" name="tom">
                            <option value="acolhedor"><?= gettext('Acolhedor') ?></option>
                            <option value="animado"><?= gettext('Animado') ?></option>
                            <option value="solene"><?= gettext('Solene') ?></option>
                            <option value="informativo"><?= gettext('Informativo') ?></option>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary" id="assistenteLegendasEscrever"><i class="fa-solid fa-wand-magic-sparkles me-1"></i><?= gettext('Sugerir legendas') ?></button>
                    </div>
                </form>
                <div id="assistenteLegendasResultado" class="row row-cards mt-3"></div>
            </div>
        </div>
    </div>
    <div class="card-footer small text-body-secondary">
        <i class="fa-solid fa-circle-info me-1"></i><?= gettext('Textos escritos por IA podem ter erros. Revise antes de publicar. Para revisar uma escala, use "Revisar com IA" no gerador de escala do ministério.') ?>
    </div>
</div>
<script nonce="<?= SystemURLs::getCSPNonce() ?>" src="<?= SystemURLs::assetVersioned('/skin/v2/sara-assistente.min.js') ?>"></script>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
