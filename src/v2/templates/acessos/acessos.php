<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$csrf = SystemURLs::getRootPath();
$caixas = static function (array $papeis, array $atribuiveis, array $marcados, string $prefixo) {
    foreach ($papeis as $chave => $rotulo) {
        $livre = in_array($chave, $atribuiveis, true);
        ?>
        <label class="form-check form-check-inline<?= $livre ? '' : ' text-body-secondary' ?>">
          <input class="form-check-input" type="checkbox" name="papeis[]" value="<?= InputUtils::escapeAttribute($chave) ?>"
                 id="<?= InputUtils::escapeAttribute($prefixo . '-' . $chave) ?>"
                 <?= in_array($chave, $marcados, true) ? 'checked' : '' ?> <?= $livre ? '' : 'disabled' ?>>
          <span class="form-check-label"><?= InputUtils::escapeHTML($rotulo) ?></span>
        </label>
        <?php
    }
};
?>

<?php if ($erro !== '') : ?>
  <div class="alert alert-info"><?= InputUtils::escapeHTML($erro) ?></div>
<?php else : ?>

<?php if (!empty($senhaNova)) : ?>
  <div class="alert alert-warning" id="acessoSenhaNova">
    <strong><?= gettext('Senha provisória') ?>:</strong>
    <?= InputUtils::escapeHTML($senhaNova['login']) ?> / <code><?= InputUtils::escapeHTML($senhaNova['senha']) ?></code>
    <?php if (!empty($senhaNova['email'])) : ?>
      <div class="small" id="acessoSenhaEmail"><?= InputUtils::escapeHTML($senhaNova['email']) ?></div>
    <?php endif; ?>
    <div class="small"><?= gettext('Passe para a pessoa agora. Ela troca a senha no primeiro acesso e esta tela não mostra de novo.') ?></div>
  </div>
<?php endif; ?>

<div class="card mb-3" id="acessosLista">
  <div class="card-header"><h3 class="card-title"><?= gettext('Usuários desta igreja') ?></h3></div>
  <div class="list-group list-group-flush">
    <?php if ($usuarios === []) : ?>
      <div class="list-group-item text-body-secondary"><?= gettext('Nenhum usuário ainda. Crie o primeiro abaixo.') ?></div>
    <?php endif; ?>
    <?php foreach ($usuarios as $u) : ?>
      <div class="list-group-item">
        <div class="fw-bold"><?= InputUtils::escapeHTML($u['nome']) ?> <span class="text-body-secondary fw-normal">(<?= InputUtils::escapeHTML($u['login']) ?>)</span></div>
        <?php if ($u['editavel']) : ?>
          <form method="post" action="<?= $csrf ?>/v2/acessos/<?= (int) $u['id'] ?>" class="mt-2">
            <?= \ChurchCRM\Utils\CSRFUtils::getTokenInputField() ?>
            <?php $caixas($papeis, $atribuiveis, $u['papeis'], 'u' . $u['id']); ?>
            <button class="btn btn-sm btn-primary ms-2" type="submit"><?= gettext('Salvar papéis') ?></button>
          </form>
          <form method="post" action="<?= $csrf ?>/v2/acessos/<?= (int) $u['id'] ?>/revogar" class="mt-2">
            <?= \ChurchCRM\Utils\CSRFUtils::getTokenInputField() ?>
            <button class="btn btn-sm btn-outline-danger" type="submit"><?= gettext('Remover o acesso ao sistema') ?></button>
          </form>
        <?php else : ?>
          <div class="text-body-secondary small mt-1">
            <?= InputUtils::escapeHTML(implode(', ', array_map(static fn (string $p): string => $papeis[$p] ?? $p, $u['papeis'])) ?: gettext('Sem papéis')) ?>
            · <?= gettext('Só o administrador do sistema altera este usuário.') ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="card" id="acessosNovo">
  <div class="card-header"><h3 class="card-title"><?= gettext('Novo usuário') ?></h3></div>
  <form method="post" action="<?= $csrf ?>/v2/acessos/novo" class="card-body">
    <?= \ChurchCRM\Utils\CSRFUtils::getTokenInputField() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="acessoPessoa"><?= gettext('Pessoa da igreja') ?></label>
        <select class="form-select" name="pessoa" id="acessoPessoa" required>
          <option value=""><?= gettext('Escolha…') ?></option>
          <?php foreach ($pessoas as $p) : ?>
            <option value="<?= (int) $p['id'] ?>"><?= InputUtils::escapeHTML($p['nome']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="acessoLogin"><?= gettext('Login (3 a 50 letras ou números)') ?></label>
        <input class="form-control" name="login" id="acessoLogin" required minlength="3" maxlength="50" autocomplete="off">
      </div>
      <div class="col-md-6">
        <label class="form-label" for="acessoSenha"><?= gettext('Senha provisória (opcional)') ?></label>
        <input class="form-control" type="text" name="senha" id="acessoSenha" minlength="<?= (int) $senhaMinima ?>" maxlength="100" autocomplete="off">
        <div class="form-text"><?= sprintf(gettext('Mínimo de %d caracteres. Em branco, o sistema sorteia uma. A pessoa troca no primeiro acesso.'), (int) $senhaMinima) ?></div>
      </div>
      <div class="col-12">
        <div class="form-label"><?= gettext('Papéis (pode marcar vários)') ?></div>
        <?php $caixas($papeis, $atribuiveis, [], 'novo'); ?>
      </div>
    </div>
    <div class="mt-3"><button class="btn btn-primary" type="submit"><?= gettext('Criar usuário') ?></button></div>
  </form>
</div>

<?php endif; ?>

<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
