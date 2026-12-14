<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$base = SystemURLs::getRootPath() . '/v2/cantina';
?>

<?php if ($erro !== '') : ?>
  <div class="alert alert-info"><?= InputUtils::escapeHTML($erro) ?></div>
<?php else : ?>

<div class="row row-cards">
  <div class="col-lg-7">
    <div class="card" id="cantinaProdutos">
      <div class="card-header"><h3 class="card-title"><?= gettext('Produtos') ?></h3></div>
      <div class="table-responsive">
        <table class="table table-vcenter card-table">
          <thead><tr>
            <th><?= gettext('Produto') ?></th><th><?= gettext('Categoria') ?></th>
            <th class="text-end"><?= gettext('Preço') ?></th><th><?= gettext('Situação') ?></th><th class="w-1"></th>
          </tr></thead>
          <tbody>
            <?php if ($produtos === []) : ?>
              <tr><td colspan="5" class="text-body-secondary"><?= gettext('Nenhum produto ainda. Cadastre o primeiro abaixo.') ?></td></tr>
            <?php endif; ?>
            <?php foreach ($produtos as $produto) : ?>
              <tr>
                <td><?= InputUtils::escapeHTML($produto->getNome()) ?></td>
                <td class="text-secondary"><?= InputUtils::escapeHTML($produto->getCategoria()) ?></td>
                <td class="text-end">R$ <?= InputUtils::escapeHTML(number_format((float) $produto->getPreco(), 2, ',', '.')) ?></td>
                <td><?= $produto->getAtivo() ? gettext('À venda') : gettext('Fora do cardápio') ?></td>
                <td>
                  <form method="post" action="<?= $base ?>/produtos/<?= (int) $produto->getId() ?>/remover">
                    <?= CSRFUtils::getTokenInputField() ?>
                    <button class="btn btn-sm btn-outline-danger" type="submit"><?= gettext('Remover') ?></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <form method="post" action="<?= $base ?>/produtos" class="card-body border-top">
        <?= CSRFUtils::getTokenInputField() ?>
        <div class="row g-2 align-items-end">
          <div class="col-md-4"><label class="form-label" for="prodNome"><?= gettext('Produto') ?></label>
            <input class="form-control" id="prodNome" name="nome" maxlength="80" required></div>
          <div class="col-md-3"><label class="form-label" for="prodCategoria"><?= gettext('Categoria') ?></label>
            <input class="form-control" id="prodCategoria" name="categoria" maxlength="40" placeholder="<?= InputUtils::escapeAttribute(gettext('Lanche, bebida…')) ?>"></div>
          <div class="col-md-2"><label class="form-label" for="prodPreco"><?= gettext('Preço (R$)') ?></label>
            <input class="form-control" id="prodPreco" name="preco" inputmode="decimal" placeholder="4,50" required></div>
          <div class="col-md-3 d-flex align-items-center gap-2">
            <label class="form-check mb-0"><input class="form-check-input" type="checkbox" name="ativo" value="1" checked>
              <span class="form-check-label"><?= gettext('À venda') ?></span></label>
            <button class="btn btn-primary" type="submit"><?= gettext('Adicionar') ?></button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card" id="cantinaEquipes">
      <div class="card-header"><h3 class="card-title"><?= gettext('Equipe de cada dia') ?></h3></div>
      <div class="list-group list-group-flush">
        <?php if ($equipes === []) : ?>
          <div class="list-group-item text-body-secondary"><?= gettext('Nenhuma equipe definida. Escolha o dia e a equipe abaixo.') ?></div>
        <?php endif; ?>
        <?php foreach ($equipes as $linha) : ?>
          <div class="list-group-item d-flex align-items-center gap-2">
            <div class="flex-fill">
              <div class="fw-bold"><?= InputUtils::escapeHTML($dias[(int) $linha->getDia()] ?? '') ?> · <?= InputUtils::escapeHTML($linha->getEquipe()) ?></div>
              <?php if ($linha->getResponsavelId() !== null) : ?>
                <div class="text-secondary small"><?= gettext('Responsável:') ?> <?= InputUtils::escapeHTML($pessoas[(int) $linha->getResponsavelId()] ?? '') ?></div>
              <?php endif; ?>
            </div>
            <form method="post" action="<?= $base ?>/equipes/<?= (int) $linha->getId() ?>/remover">
              <?= CSRFUtils::getTokenInputField() ?>
              <button class="btn btn-sm btn-outline-danger" type="submit"><?= gettext('Remover') ?></button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
      <form method="post" action="<?= $base ?>/equipes" class="card-body border-top">
        <?= CSRFUtils::getTokenInputField() ?>
        <div class="mb-2"><label class="form-label" for="eqDia"><?= gettext('Dia') ?></label>
          <select class="form-select" id="eqDia" name="dia" required>
            <option value=""><?= gettext('Escolha…') ?></option>
            <?php foreach ($dias as $numero => $nome) : ?>
              <option value="<?= (int) $numero ?>"><?= InputUtils::escapeHTML($nome) ?></option>
            <?php endforeach; ?>
          </select></div>
        <div class="mb-2"><label class="form-label" for="eqNome"><?= gettext('Equipe') ?></label>
          <input class="form-control" id="eqNome" name="equipe" maxlength="80" required></div>
        <div class="mb-3"><label class="form-label" for="eqResp"><?= gettext('Responsável (opcional)') ?></label>
          <select class="form-select" id="eqResp" name="responsavel">
            <option value="0"><?= gettext('Ninguém definido') ?></option>
            <?php foreach ($pessoas as $id => $nome) : ?>
              <option value="<?= (int) $id ?>"><?= InputUtils::escapeHTML($nome) ?></option>
            <?php endforeach; ?>
          </select></div>
        <button class="btn btn-primary" type="submit"><?= gettext('Adicionar equipe') ?></button>
      </form>
    </div>
  </div>
</div>

<?php endif; ?>

<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
