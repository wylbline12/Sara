<?php

use ChurchCRM\Sara\Recursos\ConflitosDeRecurso;
use ChurchCRM\Utils\InputUtils;

/** @var list<\ChurchCRM\Sara\Escala\Conflito> $conflitos */
/** @var bool $liberavel */
/** @var string $rotuloConfirmar */
/** @var string $justificativa */

if ($conflitos === []) {
    return;
}
$bloqueia = ConflitosDeRecurso::temBloqueio($conflitos);
?>
<div class="card mb-3 border-<?= $bloqueia ? 'danger' : 'warning' ?>" id="recursosConflitos">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fa-solid <?= $bloqueia ? 'fa-ban text-danger' : 'fa-triangle-exclamation text-warning' ?> me-2"></i>
            <?= $bloqueia ? gettext('Este horário não está livre') : gettext('Confira antes de continuar') ?>
        </h3>
    </div>
    <ul class="list-group list-group-flush">
        <?php foreach ($conflitos as $conflito) : ?>
            <li class="list-group-item d-flex gap-2">
                <span class="badge <?= $conflito->bloqueia() ? 'bg-danger-lt' : 'bg-warning-lt' ?> align-self-start"><?= $conflito->bloqueia() ? gettext('Bloqueio') : gettext('Alerta') ?></span>
                <span><?= InputUtils::escapeHTML($conflito->mensagem) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <div class="card-body">
        <?php if (!$bloqueia) : ?>
            <button type="submit" class="btn btn-warning" name="confirmar" value="1"><?= InputUtils::escapeHTML($rotuloConfirmar) ?></button>
        <?php elseif ($liberavel) : ?>
            <label class="form-label required" for="recursosJustificativa"><?= gettext('Justificativa para liberar o choque') ?></label>
            <textarea class="form-control mb-2" id="recursosJustificativa" name="justificativa" rows="2" maxlength="255" minlength="10"><?= InputUtils::escapeHTML($justificativa) ?></textarea>
            <div class="form-text mb-2"><?= gettext('Fica registrada junto com quem liberou. Combine antes com o responsável pela outra reserva.') ?></div>
            <button type="submit" class="btn btn-danger" name="confirmar" value="1"><?= gettext('Liberar e gravar mesmo assim') ?></button>
        <?php else : ?>
            <p class="mb-0 text-body-secondary"><?= ConflitosDeRecurso::liberavel($conflitos) ? gettext('Escolha outro horário ou outro item. Só quem gerencia o patrimônio pode liberar um choque com outra reserva.') : gettext('Escolha outro horário ou outro item.') ?></p>
        <?php endif; ?>
    </div>
</div>
