<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Consolidacao\ConsolidacaoService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Acompanhamento $acompanhamento */
/** @var \ChurchCRM\model\ChurchCRM\Person $pessoa */
/** @var list<\ChurchCRM\model\ChurchCRM\ContatoDeAcompanhamento> $historico */
/** @var array<int, string> $autores */
/** @var list<array{id: int, nome: string}> $responsaveis */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$acao = SystemURLs::getRootPath() . '/v2/consolidacao/' . (int) $acompanhamento->getId() . '/';
$etapas = ConsolidacaoService::ETAPAS;
$atual = array_search($acompanhamento->getEtapa(), $etapas, true);
$encerrado = (bool) $acompanhamento->getEncerrado() && $acompanhamento->getEtapa() !== 'membro';
$aberto = !$acompanhamento->getEncerrado();
$proximo = (string) $acompanhamento->getProximoContato('Y-m-d');
$telefone = (string) ($pessoa->getCellPhone() ?: $pessoa->getHomePhone());
$whatsapp = preg_replace('/\D/', '', $telefone) ?? '';
if (strlen($whatsapp) === 10 || strlen($whatsapp) === 11) {
    $whatsapp = '55' . $whatsapp;
}
$icones = ['ligacao' => 'fa-phone', 'whatsapp' => 'fa-brands fa-whatsapp', 'visita' => 'fa-house', 'culto' => 'fa-church', 'outro' => 'fa-comment', 'etapa' => 'fa-flag'];
?>

<div class="row row-cards" id="consolidacaoFicha">
    <div class="col-12 col-lg-8">
        <div class="card mb-3">
            <div class="card-body">
                <ol class="steps steps-counter my-2" id="consolidacaoEtapas">
                    <?php foreach ($etapas as $i => $etapa) : ?>
                        <li class="step-item<?= $i === $atual ? ' active' : '' ?>"><?= InputUtils::escapeHTML(ConsolidacaoService::nomeDaEtapa($etapa)) ?></li>
                    <?php endforeach; ?>
                </ol>
                <?php if ($encerrado) : ?>
                    <div class="alert alert-secondary mt-3 mb-0 d-flex align-items-center gap-2" id="consolidacaoEncerrado">
                        <div class="flex-fill"><?= gettext('Acompanhamento encerrado') ?>: <?= InputUtils::escapeHTML((string) $acompanhamento->getMotivo()) ?></div>
                        <form method="post" action="<?= $acao ?>reabrir">
                            <?= CSRFUtils::getTokenInputField() ?>
                            <button class="btn btn-sm btn-outline-primary" type="submit"><?= gettext('Reabrir') ?></button>
                        </form>
                    </div>
                <?php elseif ($aberto) : ?>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <?php if ($atual > 0) : ?>
                            <form method="post" action="<?= $acao ?>etapa">
                                <?= CSRFUtils::getTokenInputField() ?>
                                <input type="hidden" name="etapa" value="<?= InputUtils::escapeAttribute($etapas[$atual - 1]) ?>">
                                <button class="btn btn-outline-secondary" type="submit"><i class="fa-solid fa-arrow-left me-1"></i><?= InputUtils::escapeHTML(ConsolidacaoService::nomeDaEtapa($etapas[$atual - 1])) ?></button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= $acao ?>etapa" class="ms-auto">
                            <?= CSRFUtils::getTokenInputField() ?>
                            <input type="hidden" name="etapa" value="<?= InputUtils::escapeAttribute($etapas[$atual + 1]) ?>">
                            <button class="btn btn-primary" type="submit" id="consolidacaoAvancar">
                                <?= $etapas[$atual + 1] === 'membro' ? gettext('Tornou-se membro') : sprintf(gettext('Avançar para %s'), InputUtils::escapeHTML(ConsolidacaoService::nomeDaEtapa($etapas[$atual + 1]))) ?>
                                <i class="fa-solid fa-arrow-right ms-1"></i>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($aberto) : ?>
        <form class="card mb-3" method="post" action="<?= $acao ?>contato" id="consolidacaoNovoContato">
            <?= CSRFUtils::getTokenInputField() ?>
            <div class="card-header"><h3 class="card-title"><?= gettext('Registrar contato') ?></h3></div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="form-label"><?= gettext('Como foi') ?></div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach (ConsolidacaoService::TIPOS_DE_CONTATO as $i => $tipo) : ?>
                            <label class="form-selectgroup-item">
                                <input class="form-selectgroup-input" type="radio" name="tipo" value="<?= $tipo ?>"<?= $i === 0 ? ' checked' : '' ?>>
                                <span class="form-selectgroup-label"><i class="<?= str_starts_with($icones[$tipo], 'fa-brands') ? $icones[$tipo] : 'fa-solid ' . $icones[$tipo] ?> me-1"></i><?= InputUtils::escapeHTML(ConsolidacaoService::nomeDoTipo($tipo)) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="consolidacaoNota"><?= gettext('O que conversaram') ?></label>
                    <textarea class="form-control" id="consolidacaoNota" name="nota" rows="3" maxlength="2000" placeholder="<?= gettext('Ex.: gostou do culto, quer conhecer a célula do bairro, tem dois filhos pequenos') ?>"></textarea>
                </div>
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-sm-6">
                        <label class="form-label" for="consolidacaoProximo"><?= gettext('Próximo contato') ?></label>
                        <input class="form-control" type="date" id="consolidacaoProximo" name="proximo" value="<?= InputUtils::escapeAttribute((new DateTimeImmutable('+7 days'))->format('Y-m-d')) ?>">
                    </div>
                    <div class="col-12 col-sm-6 text-sm-end">
                        <button class="btn btn-primary" type="submit"><?= gettext('Salvar contato') ?></button>
                    </div>
                </div>
            </div>
        </form>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><h3 class="card-title"><?= gettext('Histórico') ?></h3></div>
            <div class="list-group list-group-flush" id="consolidacaoHistorico">
                <?php foreach ($historico as $contato) :
                    $tipo = (string) $contato->getTipo();
                    $icone = $icones[$tipo] ?? 'fa-comment';
                    ?>
                    <div class="list-group-item" data-tipo="<?= InputUtils::escapeAttribute($tipo) ?>">
                        <div class="d-flex gap-3">
                            <span class="avatar avatar-sm <?= $tipo === 'etapa' ? 'bg-secondary-lt' : 'bg-primary-lt' ?>"><i class="<?= str_starts_with($icone, 'fa-brands') ? $icone : 'fa-solid ' . $icone ?>"></i></span>
                            <div class="flex-fill">
                                <div class="d-flex flex-wrap gap-2">
                                    <strong><?= InputUtils::escapeHTML(ConsolidacaoService::nomeDoTipo($tipo)) ?></strong>
                                    <span class="text-body-secondary small ms-auto">
                                        <time datetime="<?= InputUtils::escapeAttribute((string) $contato->getEm('Y-m-d H:i')) ?>"><?= InputUtils::escapeHTML(DateTimeUtils::formatDate($contato->getEm(), true)) ?></time>
                                        <?php if (isset($autores[(int) $contato->getAutorId()])) : ?> · <?= InputUtils::escapeHTML($autores[(int) $contato->getAutorId()]) ?><?php endif; ?>
                                    </span>
                                </div>
                                <?php if ($contato->getNota() !== null) : ?>
                                    <div class="text-body-secondary mt-1"><?= nl2br(InputUtils::escapeHTML((string) $contato->getNota())) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="avatar"><?= InputUtils::escapeHTML(mb_strtoupper(mb_substr((string) $pessoa->getFirstName(), 0, 1) . mb_substr((string) $pessoa->getLastName(), 0, 1))) ?></span>
                    <div class="flex-fill">
                        <div class="fw-medium"><?= InputUtils::escapeHTML($pessoa->getFullName()) ?></div>
                        <div class="small text-body-secondary"><?= match ($acompanhamento->getOrigem()) {
                            'site' => gettext('Chegou pelo site'),
                            'celula' => gettext('Visitou uma célula'),
                            default => gettext('Incluído pela equipe'),
                        } ?></div>
                    </div>
                </div>
                <?php if ($telefone !== '') : ?>
                    <div class="mb-1"><i class="fa-solid fa-phone me-2 text-body-secondary"></i><a href="tel:<?= InputUtils::escapeAttribute($telefone) ?>"><?= InputUtils::escapeHTML($telefone) ?></a>
                        <?php if (strlen($whatsapp) >= 12) : ?>
                            <a class="ms-2" href="https://wa.me/<?= InputUtils::escapeAttribute($whatsapp) ?>" target="_blank" rel="noopener" title="<?= gettext('Conversar no WhatsApp') ?>"><i class="fa-brands fa-whatsapp"></i></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if ($pessoa->getEmail()) : ?>
                    <div class="mb-1 text-truncate"><i class="fa-solid fa-envelope me-2 text-body-secondary"></i><a href="mailto:<?= InputUtils::escapeAttribute((string) $pessoa->getEmail()) ?>"><?= InputUtils::escapeHTML((string) $pessoa->getEmail()) ?></a></div>
                <?php endif; ?>
                <a class="btn btn-outline-secondary w-100 mt-3" href="<?= InputUtils::escapeAttribute($pessoa->getViewURI()) ?>"><?= gettext('Abrir o cadastro') ?></a>
            </div>
        </div>

        <?php if ($aberto) : ?>
        <form class="card mb-3" method="post" action="<?= $acao ?>ajustar" id="consolidacaoAjustes">
            <?= CSRFUtils::getTokenInputField() ?>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label" for="consolidacaoResponsavel"><?= gettext('Responsável') ?></label>
                    <select class="form-select" id="consolidacaoResponsavel" name="responsavel">
                        <option value=""><?= gettext('Ninguém ainda') ?></option>
                        <?php foreach ($responsaveis as $responsavel) : ?>
                            <option value="<?= (int) $responsavel['id'] ?>"<?= (int) $responsavel['id'] === (int) $acompanhamento->getResponsavelId() ? ' selected' : '' ?>><?= InputUtils::escapeHTML($responsavel['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="consolidacaoProximoAjuste"><?= gettext('Próximo contato') ?></label>
                    <input class="form-control" type="date" id="consolidacaoProximoAjuste" name="proximo" value="<?= InputUtils::escapeAttribute($proximo) ?>">
                </div>
                <button class="btn btn-outline-primary w-100" type="submit"><?= gettext('Salvar') ?></button>
            </div>
        </form>

        <details class="card" id="consolidacaoEncerrar">
            <summary class="card-body text-body-secondary"><?= gettext('Encerrar sem virar membro') ?></summary>
            <form class="card-body pt-0" method="post" action="<?= $acao ?>encerrar">
                <?= CSRFUtils::getTokenInputField() ?>
                <label class="form-label" for="consolidacaoMotivo"><?= gettext('Motivo') ?></label>
                <input class="form-control mb-2" id="consolidacaoMotivo" name="motivo" maxlength="200" required placeholder="<?= gettext('Ex.: mudou de cidade, já congrega em outra igreja') ?>">
                <button class="btn btn-outline-danger w-100" type="submit"><?= gettext('Encerrar acompanhamento') ?></button>
            </form>
        </details>
        <?php endif; ?>
    </div>
</div>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
