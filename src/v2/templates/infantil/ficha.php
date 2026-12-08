<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Person $pessoa */
/** @var ?\ChurchCRM\model\ChurchCRM\FichaDaCrianca $ficha */
/** @var string $voltar */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
?>

<form method="post" action="<?= $raiz ?>/v2/infantil/ficha/<?= (int) $pessoa->getId() ?>" id="infantilFicha">
    <?= CSRFUtils::getTokenInputField() ?>
    <input type="hidden" name="voltar" value="<?= InputUtils::escapeAttribute($voltar) ?>">
    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="fichaAlergias"><?= gettext('Alergias') ?></label>
                    <input class="form-control" id="fichaAlergias" name="alergias" maxlength="500" value="<?= InputUtils::escapeAttribute((string) $ficha?->getAlergias()) ?>" placeholder="<?= gettext('Amendoim, lactose, dipirona…') ?>">
                    <div class="form-text"><?= gettext('Aparece em destaque na etiqueta e na lista da sala.') ?></div>
                </div>
                <div class="col-12 col-lg-6">
                    <label class="form-label" for="fichaCuidados"><?= gettext('Cuidados') ?></label>
                    <textarea class="form-control" id="fichaCuidados" name="cuidados" rows="4" maxlength="2000" placeholder="<?= gettext('Medicamentos, restrições, necessidades especiais…') ?>"><?= InputUtils::escapeHTML((string) $ficha?->getCuidados()) ?></textarea>
                </div>
                <div class="col-12 col-lg-6">
                    <label class="form-label" for="fichaAutorizados"><?= gettext('Também podem buscar') ?></label>
                    <textarea class="form-control" id="fichaAutorizados" name="autorizados" rows="4" maxlength="1500" placeholder="<?= gettext("Maria Souza (avó)\nJoão Lima (tio) 61 99999-0000") ?>"><?= InputUtils::escapeHTML((string) $ficha?->getAutorizados()) ?></textarea>
                    <div class="form-text"><?= gettext('Uma pessoa por linha, além dos adultos da família. A equipe vê a lista na retirada.') ?></div>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap gap-2 justify-content-end">
            <a class="btn btn-link" href="<?= $voltar !== '' ? $raiz . InputUtils::escapeAttribute($voltar) : InputUtils::escapeAttribute($pessoa->getViewURI()) ?>"><?= gettext('Voltar') ?></a>
            <button class="btn btn-primary" type="submit"><?= gettext('Salvar') ?></button>
        </div>
    </div>
</form>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
