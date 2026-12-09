<?php

use ChurchCRM\Utils\InputUtils;

/** @var array<string, mixed> $dados */
/** @var array<string, string> $erros */
/** @var array<int, string> $pastores */
/** @var array<string, string> $tipos */
/** @var ?string $conflito */
/** @var ?bool $estreito */

$estreito ??= false;
$colData = $estreito ? 'col-12' : 'col-sm-6';
$colCurta = $estreito ? 'col-6' : 'col-6 col-sm-3';
$colMeia = $estreito ? 'col-12' : 'col-sm-6';
$valor = static fn (string $campo, string $padrao = ''): string => InputUtils::escapeAttribute((string) ($dados[$campo] ?? $padrao));
?>
<?php if ($conflito !== null) : ?>
    <div class="alert alert-warning" role="alert" id="gabineteConflito">
        <div class="fw-medium mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i><?= gettext('Horário ocupado') ?></div>
        <div class="mb-2"><?= InputUtils::escapeHTML($conflito) ?></div>
        <label class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="forcar" value="1">
            <span class="form-check-label"><?= gettext('Marcar assim mesmo') ?></span>
        </label>
    </div>
<?php endif; ?>
<div class="row g-3">
    <div class="<?= $colData ?>">
        <label class="form-label required" for="gabineteData"><?= gettext('Data') ?></label>
        <input type="date" class="form-control<?= isset($erros['data']) ? ' is-invalid' : '' ?>" id="gabineteData" name="data" value="<?= $valor('data') ?>" required>
        <?php if (isset($erros['data'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML($erros['data']) ?></div><?php endif; ?>
    </div>
    <div class="<?= $colCurta ?>">
        <label class="form-label required" for="gabineteHora"><?= gettext('Hora') ?></label>
        <input type="time" class="form-control<?= isset($erros['data']) ? ' is-invalid' : '' ?>" id="gabineteHora" name="hora" value="<?= $valor('hora') ?>" required>
    </div>
    <div class="<?= $colCurta ?>">
        <label class="form-label" for="gabineteDuracao"><?= gettext('Duração') ?></label>
        <select class="form-select" id="gabineteDuracao" name="duracao">
            <?php foreach ([30, 45, 60, 90, 120] as $minutos) : ?>
                <option value="<?= $minutos ?>" <?= (int) ($dados['duracao'] ?? 60) === $minutos ? 'selected' : '' ?>><?= sprintf(gettext('%d min'), $minutos) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="<?= $colMeia ?>">
        <label class="form-label required" for="gabinetePastor"><?= gettext('Quem atende') ?></label>
        <select class="form-select<?= isset($erros['pastor']) ? ' is-invalid' : '' ?>" id="gabinetePastor" name="pastor" required>
            <?php foreach ($pastores as $id => $nomePastor) : ?>
                <option value="<?= (int) $id ?>" <?= (int) ($dados['pastor'] ?? 0) === $id ? 'selected' : '' ?>><?= InputUtils::escapeHTML($nomePastor) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($erros['pastor'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML($erros['pastor']) ?></div><?php endif; ?>
    </div>
    <div class="<?= $colMeia ?>">
        <label class="form-label" for="gabineteTipo"><?= gettext('Tipo') ?></label>
        <select class="form-select" id="gabineteTipo" name="tipo">
            <?php foreach ($tipos as $chave => $rotulo) : ?>
                <option value="<?= $chave ?>" <?= ($dados['tipo'] ?? '') === $chave ? 'selected' : '' ?>><?= $rotulo ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label" for="gabineteLocal"><?= gettext('Local') ?></label>
        <input type="text" class="form-control" id="gabineteLocal" name="local" maxlength="100" value="<?= $valor('local') ?>" placeholder="<?= gettext('Gabinete, casa da pessoa, chamada de vídeo') ?>">
    </div>
</div>
