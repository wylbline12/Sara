<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Event $evento */
/** @var string $codigo */
/** @var list<\ChurchCRM\model\ChurchCRM\CheckinInfantil> $criancas */
/** @var array<int, list<string>> $autorizados */
/** @var array<int, string> $fotos */
/** @var ?string $erro */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/infantil/' . (int) $evento->getId();
?>

<form method="post" action="<?= $base ?>/saida" id="infantilRetirada" autocomplete="off">
    <?= CSRFUtils::getTokenInputField() ?>
    <input type="hidden" name="codigo" value="<?= InputUtils::escapeAttribute($codigo) ?>">
    <?php if ($erro !== null) : ?>
        <div class="alert alert-danger" role="alert"><?= InputUtils::escapeHTML($erro) ?></div>
    <?php endif; ?>

    <div class="card mb-3">
        <div class="card-status-top bg-orange"></div>
        <div class="card-header">
            <h3 class="card-title"><?= gettext('Código') ?> <span class="font-monospace ms-1"><?= InputUtils::escapeHTML($codigo) ?></span></h3>
        </div>
        <div class="list-group list-group-flush">
            <?php foreach ($criancas as $checkin) :
                $id = (int) $checkin->getId();
                ?>
                <label class="list-group-item d-flex gap-3 align-items-start">
                    <input class="form-check-input mt-2" type="checkbox" name="criancas[]" value="<?= $id ?>" checked>
                    <?php if (isset($fotos[$id])) : ?>
                        <span class="avatar flex-shrink-0" role="img" aria-label="<?= InputUtils::escapeAttribute((string) $checkin->getNome()) ?>"><img src="<?= InputUtils::escapeAttribute($fotos[$id]) ?>" alt=""></span>
                    <?php else : ?>
                        <span class="avatar flex-shrink-0 bg-primary-lt"><i class="fa-solid fa-child"></i></span>
                    <?php endif; ?>
                    <span class="flex-fill">
                        <span class="d-block h3 mb-1"><?= InputUtils::escapeHTML((string) $checkin->getNome()) ?></span>
                        <span class="d-block text-body-secondary"><?= InputUtils::escapeHTML((string) $checkin->getSala() ?: gettext('Sem sala')) ?> · <?= gettext('entrou às') ?> <?= $checkin->getEntradaEm()?->format('H:i') ?></span>
                        <span class="d-block mt-2"><?= gettext('Deixada por') ?> <strong><?= InputUtils::escapeHTML((string) $checkin->getResponsavel()) ?></strong><?= $checkin->getTelefone() ? ' · ' . InputUtils::escapeHTML((string) $checkin->getTelefone()) : '' ?></span>
                        <?php if (($autorizados[$id] ?? []) !== []) : ?>
                            <span class="d-block small mt-1"><?= gettext('Também podem buscar:') ?> <?= InputUtils::escapeHTML(implode('; ', $autorizados[$id])) ?></span>
                        <?php endif; ?>
                        <?php if ($checkin->getAlergias()) : ?>
                            <span class="d-block small text-danger mt-1"><i class="fa-solid fa-triangle-exclamation me-1"></i><?= InputUtils::escapeHTML((string) $checkin->getAlergias()) ?></span>
                        <?php endif; ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="card-body border-top">
            <label class="form-label required" for="infantilRetiradoPor"><?= gettext('Quem está buscando') ?></label>
            <input class="form-control" id="infantilRetiradoPor" name="retiradoPor" maxlength="100" required value="<?= InputUtils::escapeAttribute((string) $criancas[0]->getResponsavel()) ?>">
            <div class="form-text"><?= gettext('Confira se é quem deixou a criança ou alguém da lista. Na dúvida, peça um documento e chame o líder do ministério infantil.') ?></div>
        </div>
        <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
            <a class="btn btn-link" href="<?= $base ?>"><?= gettext('Voltar') ?></a>
            <button class="btn btn-warning" type="submit"><i class="fa-solid fa-right-from-bracket me-1"></i><?= gettext('Entregar') ?></button>
        </div>
    </div>
</form>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
