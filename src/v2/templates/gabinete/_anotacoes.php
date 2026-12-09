<?php

use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var list<array{anotacao: \ChurchCRM\model\ChurchCRM\AnotacaoPastoral, autor: string, minha: bool}> $anotacoes */
/** @var string $acaoAnotar */
/** @var string $raiz */
?>
<div class="card gabinete-anotacoes" id="anotacoes">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-lock me-2 text-warning"></i><?= gettext('Anotações confidenciais') ?></h3>
    </div>
    <div class="card-body">
        <form method="post" action="<?= $acaoAnotar ?>" class="mb-3">
            <?= CSRFUtils::getTokenInputField() ?>
            <label class="form-label visually-hidden" for="gabineteAnotacao"><?= gettext('Nova anotação') ?></label>
            <textarea class="form-control mb-2" id="gabineteAnotacao" name="texto" rows="3" maxlength="5000" required placeholder="<?= gettext('O que foi conversado, o que acompanhar') ?>"></textarea>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <select class="form-select gabinete-filtro" name="sigilo" aria-label="<?= gettext('Quem pode ler') ?>">
                    <option value="autor"><?= gettext('Só eu leio') ?></option>
                    <option value="pastoral"><?= gettext('O cuidado pastoral lê') ?></option>
                </select>
                <button type="submit" class="btn btn-primary ms-auto"><?= gettext('Guardar anotação') ?></button>
            </div>
            <div class="form-text"><?= gettext('Cada leitura e mudança destas anotações fica registrada.') ?></div>
        </form>
        <?php if ($anotacoes === []) : ?>
            <div class="text-body-secondary small"><?= gettext('Nenhuma anotação que você possa ler.') ?></div>
        <?php else : ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($anotacoes as ['anotacao' => $nota, 'autor' => $autor, 'minha' => $minha]) :
                    $id = (int) $nota->getId(); ?>
                    <div class="gabinete-nota" id="anotacao-<?= $id ?>">
                        <div class="d-flex flex-wrap align-items-center gap-2 small text-body-secondary mb-1">
                            <span class="fw-medium text-body"><?= InputUtils::escapeHTML($autor) ?></span>
                            <span><?= $nota->getCriadaEm()->format('d/m/Y H:i') ?></span>
                            <?php if ($nota->getSigilo() === 'pastoral') : ?>
                                <span class="badge bg-azure-lt"><i class="fa-solid fa-people-group me-1"></i><?= gettext('Cuidado pastoral') ?></span>
                            <?php else : ?>
                                <span class="badge bg-warning-lt"><i class="fa-solid fa-user-lock me-1"></i><?= gettext('Só o autor') ?></span>
                            <?php endif; ?>
                            <?php if ($nota->getAtualizadaEm() > $nota->getCriadaEm()) : ?><span><?= gettext('editada') ?></span><?php endif; ?>
                        </div>
                        <div class="gabinete-nota-texto"><?= InputUtils::escapeHTML((string) $nota->getTexto()) ?></div>
                        <?php if ($minha) : ?>
                            <details class="mt-2">
                                <summary class="small text-primary"><?= gettext('Editar') ?></summary>
                                <form method="post" action="<?= $raiz ?>/v2/gabinete/anotacao/<?= $id ?>/editar" class="mt-2">
                                    <?= CSRFUtils::getTokenInputField() ?>
                                    <textarea class="form-control mb-2" name="texto" rows="3" maxlength="5000" required aria-label="<?= gettext('Texto da anotação') ?>"><?= InputUtils::escapeHTML((string) $nota->getTexto()) ?></textarea>
                                    <div class="d-flex flex-wrap gap-2">
                                        <select class="form-select gabinete-filtro" name="sigilo" aria-label="<?= gettext('Quem pode ler') ?>">
                                            <option value="autor" <?= $nota->getSigilo() === 'autor' ? 'selected' : '' ?>><?= gettext('Só eu leio') ?></option>
                                            <option value="pastoral" <?= $nota->getSigilo() === 'pastoral' ? 'selected' : '' ?>><?= gettext('O cuidado pastoral lê') ?></option>
                                        </select>
                                        <button type="submit" class="btn btn-outline-primary"><?= gettext('Salvar') ?></button>
                                    </div>
                                </form>
                                <form method="post" action="<?= $raiz ?>/v2/gabinete/anotacao/<?= $id ?>/excluir" class="mt-2" data-confirm="<?= InputUtils::escapeAttribute(gettext('Apagar esta anotação? Não dá para desfazer.')) ?>">
                                    <?= CSRFUtils::getTokenInputField() ?>
                                    <button type="submit" class="btn btn-link link-danger px-0 btn-sm"><?= gettext('Apagar anotação') ?></button>
                                </form>
                            </details>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
