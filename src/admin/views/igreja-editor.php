<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Igreja\IgrejaService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

include SystemURLs::getDocumentRoot() . '/Include/Header.php';

$valor = function (string $campo, ?string $atual) use ($enviado): string {
    return InputUtils::escapeAttribute((string) ($enviado !== [] ? ($enviado[$campo] ?? '') : ($atual ?? '')));
};
$tipoAtual = $enviado !== [] ? (string) ($enviado['tipo'] ?? '') : $igreja->getTipo();
$corAtual = $enviado !== [] ? (string) ($enviado['cor'] ?? '') : (string) $igreja->getCor();
$ativa = $enviado !== [] ? !empty($enviado['ativa']) : ($igreja->isNew() || $igreja->getAtiva());
$acao = SystemURLs::getRootPath() . '/admin/igrejas/' . ($igreja->isNew() ? 'nova' : (int) $igreja->getId());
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
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header"><h3 class="card-title"><?= gettext('Dados da igreja') ?></h3></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label required" for="nome"><?= gettext('Nome') ?></label>
              <input type="text" class="form-control" id="nome" name="nome" maxlength="100" required value="<?= $valor('nome', $igreja->getNome()) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label" for="tipo"><?= gettext('Tipo') ?></label>
              <select class="form-select" id="tipo" name="tipo">
                <?php foreach (IgrejaService::TIPOS as $tipo): ?>
                <option value="<?= $tipo ?>"<?= $tipo === $tipoAtual ? ' selected' : '' ?>><?= InputUtils::escapeHTML(IgrejaService::nomeDoTipo($tipo)) ?></option>
                <?php endforeach; ?>
              </select>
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
              <label class="form-label" for="dominio"><?= gettext('Endereço do sistema desta igreja') ?></label>
              <input type="text" class="form-control" id="dominio" name="dominio" maxlength="190" placeholder="igrejavilanova.com.br" value="<?= $valor('dominio', $igreja->getDominio()) ?>">
              <div class="form-text"><?= gettext('Quem entra por este endereço só vê os dados desta igreja, e só entra quem tem acesso a ela. Sem endereço, o sistema não separa pelo endereço.') ?></div>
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
              <div class="form-text"><?= gettext('Usada nos botões, links e destaques para quem está trabalhando nesta igreja. Cada pessoa ainda pode escolher outra cor na própria conta.') ?></div>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="ordem"><?= gettext('Ordem na lista') ?></label>
              <input type="number" class="form-control" id="ordem" name="ordem" min="0" value="<?= $valor('ordem', (string) $igreja->getOrdem()) ?>">
            </div>
            <div class="col-md-8 d-flex align-items-end">
              <label class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" name="ativa" value="1"<?= $ativa ? ' checked' : '' ?>>
                <span class="form-check-label"><?= gettext('Igreja ativa') ?></span>
              </label>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card">
        <div class="card-header"><h3 class="card-title"><?= gettext('Acesso da equipe') ?></h3></div>
        <div class="card-body">
          <p class="text-secondary small"><?= gettext('Marque quem pode ver e editar os dados desta igreja. Administradores sempre têm acesso a todas.') ?></p>
          <?php if (!$igreja->isNew()): ?>
          <div class="alert alert-info small" id="igrejaDicaPastor">
            <?= gettext('Para criar o Pastor desta igreja: escolha a igreja no seletor do topo, abra Acessos da igreja, crie o usuário e marque o papel Pastor. Ele passa a gerir os usuários abaixo dele.') ?>
          </div>
          <?php endif; ?>
          <div class="list-group list-group-flush overflow-auto igreja-usuarios-lista">
            <?php foreach ($usuarios as $usuario): ?>
            <label class="list-group-item d-flex align-items-center gap-2">
              <input class="form-check-input m-0" type="checkbox" name="usuarios[]" value="<?= $usuario['id'] ?>"<?= $usuario['acessa'] ? ' checked' : '' ?>>
              <span class="flex-fill"><?= InputUtils::escapeHTML($usuario['nome']) ?></span>
              <?php if ($usuario['admin']): ?>
              <span class="badge bg-primary-lt"><?= gettext('Administrador') ?></span>
              <?php endif; ?>
            </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="d-flex gap-2 mt-3">
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= gettext('Salvar') ?></button>
    <a href="<?= SystemURLs::getRootPath() ?>/admin/igrejas" class="btn btn-outline-secondary"><?= gettext('Cancelar') ?></a>
  </div>
</form>

<?php include SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
