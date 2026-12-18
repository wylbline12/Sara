<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Igreja\IgrejaService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

include SystemURLs::getDocumentRoot() . '/Include/Header.php';

$valor = function (string $campo, ?string $atual) use ($enviado): string {
    return InputUtils::escapeAttribute((string) ($enviado !== [] ? ($enviado[$campo] ?? '') : ($atual ?? '')));
};
$corAtual = $enviado !== [] ? (string) ($enviado['cor'] ?? '') : (string) $igreja->getCor();
$acao = SystemURLs::getRootPath() . '/admin/igreja';
?>

<?php if ($erros !== []): ?>
<div class="alert alert-danger" role="alert">
  <ul class="mb-0">
    <?php foreach ($erros as $erro): ?>
    <li><?= InputUtils::escapeHTML($erro) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<form method="post" action="<?= $acao ?>" id="formIgreja">
  <?= CSRFUtils::getTokenInputField() ?>
  <div class="row row-cards">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header"><h3 class="card-title"><?= gettext('Dados da igreja') ?></h3></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label required" for="nome"><?= gettext('Nome') ?></label>
              <input type="text" class="form-control" id="nome" name="nome" maxlength="100" required value="<?= $valor('nome', $igreja->getNome()) ?>">
            </div>
            <div class="col-12">
              <label class="form-label" for="endereco"><?= gettext('Endereço') ?></label>
              <input type="text" class="form-control" id="endereco" name="endereco" maxlength="150" value="<?= $valor('endereco', $igreja->getEndereco()) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="cidade"><?= gettext('Cidade') ?></label>
              <input type="text" class="form-control" id="cidade" name="cidade" maxlength="80" value="<?= $valor('cidade', $igreja->getCidade()) ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label" for="uf"><?= gettext('UF') ?></label>
              <input type="text" class="form-control text-uppercase" id="uf" name="uf" maxlength="2" value="<?= $valor('uf', $igreja->getUf()) ?>">
            </div>
            <div class="col-md-4">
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
              <span class="form-label"><?= gettext('Cor da igreja') ?></span>
              <div class="row g-2" role="radiogroup" aria-label="<?= InputUtils::escapeAttribute(gettext('Cor da igreja')) ?>">
                <div class="col-auto">
                  <label class="form-colorinput" title="<?= InputUtils::escapeAttribute(gettext('Padrão do sistema')) ?>">
                    <input name="cor" type="radio" value="" class="form-colorinput-input"<?= $corAtual === '' ? ' checked' : '' ?>>
                    <span class="form-colorinput-color bg-white"></span>
                    <span class="visually-hidden"><?= gettext('Padrão do sistema') ?></span>
                  </label>
                </div>
                <?php foreach (IgrejaService::cores() as $cor => $nomeCor): ?>
                <div class="col-auto">
                  <label class="form-colorinput" title="<?= InputUtils::escapeAttribute($nomeCor) ?>">
                    <input name="cor" type="radio" value="<?= $cor ?>" class="form-colorinput-input"<?= $cor === $corAtual ? ' checked' : '' ?>>
                    <span class="form-colorinput-color bg-<?= $cor ?>"></span>
                    <span class="visually-hidden"><?= InputUtils::escapeHTML($nomeCor) ?></span>
                  </label>
                </div>
                <?php endforeach; ?>
              </div>
              <div class="form-text"><?= gettext('Usada nos botões, links e destaques do sistema. Cada pessoa ainda pode escolher outra cor na própria conta.') ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>

  <div class="d-flex gap-2 mt-3">
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= gettext('Salvar') ?></button>
  </div>
</form>

<?php include SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
