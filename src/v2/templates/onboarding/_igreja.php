<?php

use ChurchCRM\Utils\InputUtils;

$valor = static fn (string $campo, ?string $atual): string => InputUtils::escapeAttribute((string) ($enviado !== [] ? ($enviado[$campo] ?? '') : ($atual ?? '')));
?>
<p class="text-body-secondary"><?= gettext('Esses dados aparecem no site da igreja, nos recibos e nos e-mails.') ?></p>
<div class="row g-3">
    <div class="col-12">
        <label class="form-label required" for="nome"><?= gettext('Nome da igreja') ?></label>
        <input type="text" class="form-control" id="nome" name="nome" maxlength="100" required value="<?= $valor('nome', $igreja->getNome()) ?>">
    </div>
    <div class="col-12">
        <label class="form-label" for="endereco"><?= gettext('Endereço') ?></label>
        <input type="text" class="form-control" id="endereco" name="endereco" maxlength="150" autocomplete="street-address" value="<?= $valor('endereco', $igreja->getEndereco()) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label required" for="cidade"><?= gettext('Cidade') ?></label>
        <input type="text" class="form-control" id="cidade" name="cidade" maxlength="80" required value="<?= $valor('cidade', $igreja->getCidade()) ?>">
    </div>
    <div class="col-4 col-md-2">
        <label class="form-label" for="uf"><?= gettext('UF') ?></label>
        <input type="text" class="form-control text-uppercase" id="uf" name="uf" maxlength="2" value="<?= $valor('uf', $igreja->getUf()) ?>">
    </div>
    <div class="col-8 col-md-4">
        <label class="form-label" for="cep"><?= gettext('CEP') ?></label>
        <input type="text" class="form-control" id="cep" name="cep" maxlength="9" inputmode="numeric" placeholder="00000-000" value="<?= $valor('cep', $igreja->getCep()) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="telefone"><?= gettext('Telefone') ?></label>
        <input type="tel" class="form-control" id="telefone" name="telefone" maxlength="20" value="<?= $valor('telefone', $igreja->getTelefone()) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="email"><?= gettext('E-mail') ?></label>
        <input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= $valor('email', $igreja->getEmail()) ?>">
    </div>
    <div class="col-12">
        <span class="form-label"><?= gettext('Logo') ?></span>
        <?php if ($logo !== null) : ?>
        <img src="<?= InputUtils::escapeAttribute($logo) ?>" alt="<?= InputUtils::escapeAttribute(gettext('Logo atual')) ?>" class="d-block mb-2 sara-iv-logo" id="onboardingLogoAtual">
        <?php endif; ?>
        <input type="file" class="form-control" id="logo" name="logo" accept="image/png,image/jpeg,image/gif,image/webp" aria-describedby="logoAjuda">
        <div class="form-text" id="logoAjuda"><?= InputUtils::escapeHTML(sprintf(gettext('PNG com fundo transparente, mais largo que alto. Limite do servidor: %s. Deixe em branco para manter a atual.'), $limiteDeEnvio)) ?></div>
    </div>
</div>
