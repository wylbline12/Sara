<?php

use ChurchCRM\Utils\InputUtils;

$valor = static fn (string $campo): string => InputUtils::escapeAttribute((string) ($enviado !== [] ? ($enviado[$campo] ?? '') : $email[$campo]));
$criptografia = $enviado !== [] ? (string) ($enviado['criptografia'] ?? '') : $email['criptografia'];
?>
<p class="text-body-secondary"><?= gettext('O servidor de e-mail que envia avisos, recuperação de senha e o acesso dos membros ao portal. Na Hostinger, use os dados da conta de e-mail criada no hPanel.') ?></p>
<?php if ($email['ligado']) : ?>
<div class="alert alert-success" role="status"><?= gettext('O envio de e-mails já está ligado. Salve só se quiser trocar o servidor.') ?></div>
<?php endif; ?>
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label required" for="servidor"><?= gettext('Servidor SMTP') ?></label>
        <input type="text" class="form-control" id="servidor" name="servidor" maxlength="200" required placeholder="smtp.hostinger.com:465" autocomplete="off" value="<?= $valor('servidor') ?>">
        <div class="form-text"><?= gettext('Endereço e porta, separados por dois-pontos.') ?></div>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="criptografia"><?= gettext('Criptografia') ?></label>
        <select class="form-select" id="criptografia" name="criptografia">
            <?php foreach (['' => gettext('Nenhuma'), 'ssl' => 'SSL (465)', 'tls' => 'TLS (587)'] as $chave => $rotulo) : ?>
            <option value="<?= $chave ?>"<?= $criptografia === $chave ? ' selected' : '' ?>><?= InputUtils::escapeHTML($rotulo) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="usuario"><?= gettext('Usuário') ?></label>
        <input type="text" class="form-control" id="usuario" name="usuario" maxlength="100" autocomplete="off" placeholder="contato@suaigreja.com.br" value="<?= $valor('usuario') ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="senha"><?= gettext('Senha') ?></label>
        <input type="password" class="form-control" id="senha" name="senha" autocomplete="new-password"
               placeholder="<?= InputUtils::escapeAttribute($email['temSenha'] ? gettext('Em branco mantém a senha gravada') : '') ?>">
    </div>
</div>
<div class="form-text mt-3"><?= gettext('Depois de salvar, envie um e-mail de teste em Admin → E-mail → Diagnóstico.') ?></div>
