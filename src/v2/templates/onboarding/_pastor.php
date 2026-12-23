<?php

use ChurchCRM\Utils\InputUtils;

$valor = static fn (string $campo): string => InputUtils::escapeAttribute((string) ($enviado !== [] ? ($enviado[$campo] ?? '') : $pastor[$campo]));
?>
<p class="text-body-secondary"><?= gettext('Quem lidera a igreja. Ele entra no cadastro de pessoas.') ?></p>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label required" for="pastorNome"><?= gettext('Nome') ?></label>
        <input type="text" class="form-control" id="pastorNome" name="nome" minlength="2" maxlength="50" required autocomplete="off" value="<?= $valor('nome') ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label required" for="pastorSobrenome"><?= gettext('Sobrenome') ?></label>
        <input type="text" class="form-control" id="pastorSobrenome" name="sobrenome" minlength="2" maxlength="50" required autocomplete="off" value="<?= $valor('sobrenome') ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="pastorEmail"><?= gettext('E-mail') ?></label>
        <input type="email" class="form-control" id="pastorEmail" name="email" maxlength="100" autocomplete="off" value="<?= $valor('email') ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="pastorCelular"><?= gettext('Celular') ?></label>
        <input type="tel" class="form-control" id="pastorCelular" name="celular" maxlength="30" autocomplete="off" value="<?= $valor('celular') ?>">
    </div>
</div>
<div class="form-text mt-3"><?= gettext('Para ele entrar no sistema, crie o acesso dele depois em Acessos.') ?></div>
