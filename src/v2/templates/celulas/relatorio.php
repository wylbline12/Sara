<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Celulas\CelulaService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Celula $celula */
/** @var \DateTimeImmutable $data */
/** @var ?\ChurchCRM\model\ChurchCRM\RelatorioDaCelula $relatorio */
/** @var list<int> $presentes */
/** @var list<\ChurchCRM\model\ChurchCRM\Person> $participantes */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/celulas/' . (int) $celula->getId();
$realizada = $relatorio === null || $relatorio->getRealizada();
$hoje = (new DateTimeImmutable())->format('Y-m-d');
$linhaDeVisitante = static fn (int $n): string => '<div class="row g-2 mb-2 celula-visitante">'
    . '<div class="col-7"><input class="form-control" name="visitante_nome[]" maxlength="100" autocomplete="off" placeholder="' . InputUtils::escapeAttribute(gettext('Nome')) . '" aria-label="' . InputUtils::escapeAttribute(sprintf(gettext('Nome do visitante %d'), $n)) . '"></div>'
    . '<div class="col-5"><input class="form-control" name="visitante_telefone[]" type="tel" maxlength="30" autocomplete="off" placeholder="' . InputUtils::escapeAttribute(gettext('Telefone')) . '" aria-label="' . InputUtils::escapeAttribute(sprintf(gettext('Telefone do visitante %d'), $n)) . '"></div>'
    . '</div>';
?>

<form method="post" action="<?= $base ?>/relatorio" id="celulaRelatorio" class="row g-3">
    <?= CSRFUtils::getTokenInputField() ?>
    <div class="col-lg-8">
        <?php if ($relatorio !== null) : ?>
            <div class="alert alert-info"><?= gettext('Este encontro já tem relatório. Ao salvar, ele é substituído por este.') ?></div>
        <?php endif; ?>
        <div class="card">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label required" for="celulaRelatorioData"><?= gettext('Data do encontro') ?></label>
                        <input class="form-control" type="date" id="celulaRelatorioData" name="data" required max="<?= $hoje ?>" value="<?= $data->format('Y-m-d') ?>">
                        <div class="form-text"><?= sprintf(gettext('Encontros: %1$s, %2$s.'), InputUtils::escapeHTML(mb_strtolower(CelulaService::nomeDoDia((int) $celula->getDiaDaSemana()))), InputUtils::escapeHTML((string) $celula->getHorario())) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <span class="form-label"><?= gettext('O encontro aconteceu?') ?></span>
                        <div class="form-selectgroup">
                            <label class="form-selectgroup-item">
                                <input type="radio" name="realizada" value="1" class="form-selectgroup-input" <?= $realizada ? 'checked' : '' ?>>
                                <span class="form-selectgroup-label"><i class="fa-solid fa-check me-1"></i><?= gettext('Sim') ?></span>
                            </label>
                            <label class="form-selectgroup-item">
                                <input type="radio" name="realizada" value="0" class="form-selectgroup-input" id="celulaNaoHouve" <?= $realizada ? '' : 'checked' ?>>
                                <span class="form-selectgroup-label"><i class="fa-solid fa-xmark me-1"></i><?= gettext('Não houve') ?></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="celulaDoEncontro" <?= $realizada ? '' : 'hidden' ?>>
            <div class="card mt-3">
                <div class="card-header">
                    <h3 class="card-title"><?= gettext('Quem veio') ?></h3>
                    <div class="card-actions">
                        <button type="button" class="btn btn-sm btn-ghost-primary" id="celulaMarcarTodos"><?= gettext('Marcar todos') ?></button>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($participantes === []) : ?>
                        <p class="text-body-secondary mb-0"><?= gettext('A célula ainda não tem participantes. Inclua-os na página da célula.') ?></p>
                    <?php else : ?>
                        <div class="row" id="celulaPresentes">
                            <?php foreach ($participantes as $pessoa) : ?>
                                <div class="col-sm-6">
                                    <label class="form-check">
                                        <input class="form-check-input" type="checkbox" name="presentes[]" value="<?= (int) $pessoa->getId() ?>" <?= in_array((int) $pessoa->getId(), $presentes, true) ? 'checked' : '' ?>>
                                        <span class="form-check-label"><?= InputUtils::escapeHTML($pessoa->getFullName()) ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="small text-body-secondary mt-2" id="celulaContagem" aria-live="polite"></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title"><?= gettext('Visitantes') ?></h3></div>
                <div class="card-body">
                    <p class="text-body-secondary"><?= gettext('Quem visitou pela primeira vez e deixou nome e telefone é cadastrado e entra na consolidação, para a equipe acompanhar.') ?></p>
                    <div id="celulaVisitantes">
                        <?php for ($n = 1; $n <= 2; $n++) : ?><?= $linhaDeVisitante($n) ?><?php endfor; ?>
                    </div>
                    <template id="celulaVisitanteModelo"><?= $linhaDeVisitante(0) ?></template>
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="celulaMaisVisitante"><i class="fa-solid fa-plus me-1"></i><?= gettext('Mais um visitante') ?></button>
                    <label class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="consentiram" value="1" id="celulaConsentiram">
                        <span class="form-check-label"><?= gettext('Os visitantes concordaram em deixar nome e telefone com a igreja.') ?></span>
                    </label>
                    <div class="row g-2 align-items-center">
                        <div class="col-auto"><label class="form-label mb-0" for="celulaOutros"><?= gettext('Outros visitantes, sem nome') ?></label></div>
                        <div class="col-auto"><input class="form-control w-auto" type="number" min="0" max="200" id="celulaOutros" name="outros_visitantes" value="<?= $relatorio === null ? 0 : (int) $relatorio->getVisitantes() ?>" size="4"></div>
                    </div>
                    <?php if ($relatorio !== null && (int) $relatorio->getVisitantes() > 0) : ?>
                        <div class="form-text"><?= gettext('Os visitantes com nome deste encontro já foram cadastrados; o número acima conta todos eles.') ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <label class="form-label" for="celulaObservacao"><?= gettext('Como foi?') ?></label>
                <textarea class="form-control" id="celulaObservacao" name="observacao" rows="5" maxlength="2000" placeholder="<?= gettext('Pedidos de oração, testemunhos, alguém que precisa de visita… Se não houve encontro, conte o motivo.') ?>"><?= InputUtils::escapeHTML((string) $relatorio?->getObservacao()) ?></textarea>
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary flex-fill" type="submit" id="celulaEnviar"><i class="fa-solid fa-paper-plane me-1"></i><?= gettext('Enviar relatório') ?></button>
            <a class="btn btn-outline-secondary" href="<?= $base ?>"><?= gettext('Cancelar') ?></a>
        </div>
    </div>
</form>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-celulas.min.js') ?>"></script>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
