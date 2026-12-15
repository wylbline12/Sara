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

<div class="mb-3"><a class="btn btn-outline-primary" href="<?= $base ?>/cozinha"><?= gettext('Pedidos e cozinha') ?></a>
  <?php if ($gestao) : ?><a class="btn btn-outline-primary" href="<?= $base ?>/fiado"><?= gettext('Fiado e cobranças') ?></a><?php endif; ?>
  <a class="btn btn-outline-primary" href="<?= $base ?>/relatorio"><?= gettext('Relatório de vendas') ?></a></div>

<div class="card mb-3" id="cantinaDia">
  <div class="card-header"><h3 class="card-title"><?= gettext('Dia da cantina') ?></h3></div>
  <?php if ($diaAberto !== null) : ?>
    <div class="card-body">
      <p class="mb-2">
        <span class="badge bg-success-lt"><?= gettext('Aberto') ?></span>
        <?= InputUtils::escapeHTML($diaAberto->getData('d/m/Y')) ?> · <?= gettext('Equipe') ?> <strong><?= InputUtils::escapeHTML($diaAberto->getEquipe()) ?></strong>
        · <?= gettext('Caixa inicial') ?> R$ <?= InputUtils::escapeHTML(number_format((float) $diaAberto->getCaixaInicial(), 2, ',', '.')) ?>
      </p>
      <div class="mb-3">
        <div class="text-secondary small"><?= gettext('Cardápio do dia') ?></div>
        <?php foreach ($produtos as $produto) : if (!in_array((int) $produto->getId(), $cardapio, true)) { continue; } ?>
          <span class="badge bg-secondary-lt me-1"><?= InputUtils::escapeHTML($produto->getNome()) ?> · R$ <?= InputUtils::escapeHTML(number_format((float) $produto->getPreco(), 2, ',', '.')) ?></span>
        <?php endforeach; ?>
      </div>
      <form method="post" action="<?= $base ?>/dia/<?= (int) $diaAberto->getId() ?>/fechar" class="row g-2 align-items-end">
        <?= CSRFUtils::getTokenInputField() ?>
        <div class="col-md-4"><label class="form-label" for="diaCaixaContado"><?= gettext('Dinheiro contado no caixa (R$)') ?></label>
          <input class="form-control" id="diaCaixaContado" name="caixa" inputmode="decimal" placeholder="120,00" required></div>
        <div class="col-md-3"><button class="btn btn-danger" type="submit"><?= gettext('Fechar o dia') ?></button></div>
      </form>
    </div>
  <?php else : ?>
    <form method="post" action="<?= $base ?>/dia/abrir" class="card-body">
      <?= CSRFUtils::getTokenInputField() ?>
      <div class="row g-2">
        <?php if ($equipesDaRede !== []) : ?>
        <div class="col-md-5"><label class="form-label" for="diaLider"><?= gettext('Equipe de hoje') ?></label>
          <select class="form-select" id="diaLider" name="lider" required>
            <option value=""><?= gettext('Escolha a equipe…') ?></option>
            <?php foreach ($equipesDaRede as $eq) : ?>
              <option value="<?= (int) $eq['lider'] ?>"><?= InputUtils::escapeHTML($eq['nome']) ?></option>
            <?php endforeach; ?>
          </select></div>
        <?php else : ?>
        <div class="col-md-5"><label class="form-label" for="diaEquipe"><?= gettext('Equipe de hoje') ?></label>
          <input class="form-control" id="diaEquipe" name="equipe" maxlength="80" required value="<?= InputUtils::escapeAttribute($equipeSugerida) ?>"></div>
        <?php endif; ?>
        <div class="col-md-3"><label class="form-label" for="diaCaixa"><?= gettext('Caixa inicial (R$)') ?></label>
          <input class="form-control" id="diaCaixa" name="caixa" inputmode="decimal" placeholder="50,00"></div>
      </div>
      <div class="mt-3">
        <div class="form-label"><?= gettext('Cardápio do dia') ?></div>
        <?php $aVenda = array_filter($produtos, static fn ($p): bool => (bool) $p->getAtivo()); ?>
        <?php if ($aVenda === []) : ?>
          <div class="text-body-secondary"><?= gettext('Ainda não há produtos à venda. Peça ao pastor ou ao financeiro para cadastrá-los.') ?></div>
        <?php endif; ?>
        <?php foreach ($aVenda as $produto) : ?>
          <label class="form-check form-check-inline">
            <input class="form-check-input" type="checkbox" name="produtos[]" value="<?= (int) $produto->getId() ?>" checked>
            <span class="form-check-label"><?= InputUtils::escapeHTML($produto->getNome()) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <div class="mt-3"><button class="btn btn-primary" type="submit"><?= gettext('Abrir o dia') ?></button></div>
    </form>
  <?php endif; ?>
  <?php if ($ultimosDias !== []) : ?>
    <div class="table-responsive border-top">
      <table class="table table-vcenter card-table">
        <thead><tr><th><?= gettext('Dia') ?></th><th><?= gettext('Equipe') ?></th><th class="text-end"><?= gettext('Caixa inicial') ?></th><th class="text-end"><?= gettext('Vendido') ?></th><th class="text-end"><?= gettext('Caixa contado') ?></th></tr></thead>
        <tbody>
          <?php foreach ($ultimosDias as $d) : ?>
            <tr><td><?= InputUtils::escapeHTML($d->getData('d/m/Y')) ?></td><td><?= InputUtils::escapeHTML($d->getEquipe()) ?></td>
              <td class="text-end">R$ <?= InputUtils::escapeHTML(number_format((float) $d->getCaixaInicial(), 2, ',', '.')) ?></td>
              <td class="text-end">R$ <?= InputUtils::escapeHTML(number_format(($totaisDosDias[(int) $d->getId()] ?? 0) / 100, 2, ',', '.')) ?></td>
              <td class="text-end">R$ <?= InputUtils::escapeHTML(number_format((float) $d->getCaixaContado(), 2, ',', '.')) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php if ($diaAberto !== null) : ?>
<?php $resumo = \ChurchCRM\Sara\Cantina\VendaDaCantina::resumo($vendasDoDia); $r2 = static fn (int $c): string => number_format($c / 100, 2, ',', '.'); ?>
<div class="card mb-3" id="cantinaVenda">
  <div class="card-header"><h3 class="card-title"><?= gettext('Venda rápida') ?></h3></div>
  <form method="post" action="<?= $base ?>/venda" class="card-body">
    <?= CSRFUtils::getTokenInputField() ?>
    <div class="row g-2">
      <?php foreach ($produtos as $produto) : if (!in_array((int) $produto->getId(), $cardapio, true)) { continue; } ?>
        <div class="col-6 col-md-4 col-lg-3">
          <label class="form-label" for="vendaQtd<?= (int) $produto->getId() ?>"><?= InputUtils::escapeHTML($produto->getNome()) ?>
            <span class="text-secondary">· R$ <?= InputUtils::escapeHTML(number_format((float) $produto->getPreco(), 2, ',', '.')) ?></span></label>
          <input class="form-control" type="number" min="0" max="99" value="0" inputmode="numeric" id="vendaQtd<?= (int) $produto->getId() ?>" name="qtd[<?= (int) $produto->getId() ?>]">
        </div>
      <?php endforeach; ?>
    </div>
    <div class="row g-2 mt-2 align-items-end">
      <div class="col-md-3"><label class="form-label" for="vendaTipo"><?= gettext('Tipo do pedido') ?></label>
        <select class="form-select" id="vendaTipo" name="tipo">
          <?php foreach (\ChurchCRM\Sara\Cantina\VendaDaCantina::tipos() as $chave => $rotulo) : ?>
            <option value="<?= InputUtils::escapeAttribute($chave) ?>"><?= InputUtils::escapeHTML($rotulo) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="col-md-4"><label class="form-label" for="vendaForma"><?= gettext('Pagamento') ?></label>
        <select class="form-select" id="vendaForma" name="forma" required>
          <?php foreach (\ChurchCRM\Sara\Cantina\VendaDaCantina::formas() as $chave => $rotulo) : ?>
            <option value="<?= InputUtils::escapeAttribute($chave) ?>"><?= InputUtils::escapeHTML($rotulo) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="col-md-5"><label class="form-label" for="vendaCliente"><?= gettext('Cliente (obrigatório no fiado)') ?></label>
        <input class="form-control" id="vendaCliente" name="cliente" maxlength="80"></div>
      <div class="col-md-3"><button class="btn btn-primary w-100" type="submit"><?= gettext('Registrar venda') ?></button></div>
    </div>
    <div class="row g-2 mt-1">
      <div class="col-md-4"><label class="form-label" for="vendaTelefone"><?= gettext('Telefone (pedidos)') ?></label>
        <input class="form-control" id="vendaTelefone" name="telefone" inputmode="tel" placeholder="(11) 91234-5678"></div>
      <div class="col-md-5"><label class="form-label" for="vendaEndereco"><?= gettext('Endereço (entrega)') ?></label>
        <input class="form-control" id="vendaEndereco" name="endereco" maxlength="200"></div>
      <div class="col-md-3"><label class="form-label" for="vendaTaxa"><?= gettext('Taxa de entrega (R$)') ?></label>
        <input class="form-control" id="vendaTaxa" name="taxa" inputmode="decimal" placeholder="5,00"></div>
      <div class="col-12"><label class="form-label" for="vendaObs"><?= gettext('Observação') ?></label>
        <input class="form-control" id="vendaObs" name="obs" maxlength="200"></div>
    </div>
    <div class="form-text"><?= gettext('Retirada e entrega pedem o nome do cliente; a entrega também pede o endereço.') ?></div>
  </form>
  <div class="card-body border-top">
    <div class="row text-center">
      <div class="col"><div class="text-secondary small"><?= gettext('Vendas') ?></div><strong><?= (int) $resumo['vendas'] ?></strong></div>
      <div class="col"><div class="text-secondary small"><?= gettext('Total') ?></div><strong>R$ <?= $r2($resumo['total']) ?></strong></div>
      <div class="col"><div class="text-secondary small"><?= gettext('Dinheiro') ?></div><strong>R$ <?= $r2($resumo['dinheiro']) ?></strong></div>
      <div class="col"><div class="text-secondary small"><?= gettext('PIX') ?></div><strong>R$ <?= $r2($resumo['pix']) ?></strong></div>
      <div class="col"><div class="text-secondary small"><?= gettext('Cartão') ?></div><strong>R$ <?= $r2($resumo['cartao']) ?></strong></div>
      <div class="col"><div class="text-secondary small"><?= gettext('Fiado') ?></div><strong>R$ <?= $r2($resumo['fiado']) ?></strong></div>
    </div>
    <div class="text-secondary small mt-2"><?= gettext('Caixa esperado em dinheiro') ?>: R$ <?= $r2((int) round(((float) $diaAberto->getCaixaInicial()) * 100) + $resumo['dinheiro']) ?></div>
  </div>
  <?php if ($vendasDoDia !== []) : ?>
    <div class="table-responsive border-top">
      <table class="table table-vcenter card-table">
        <thead><tr><th>#</th><th><?= gettext('Itens') ?></th><th><?= gettext('Pagamento') ?></th><th class="text-end"><?= gettext('Total') ?></th><th></th></tr></thead>
        <tbody>
          <?php foreach ($vendasDoDia as $v) : ?>
            <tr<?= $v->getCancelada() ? ' class="text-decoration-line-through text-secondary"' : '' ?>>
              <td><?= (int) $v->getNumero() ?></td>
              <td><?php $nomes = []; foreach (\ChurchCRM\model\ChurchCRM\CantinaVendaItemQuery::create()->filterByVendaId($v->getId())->find() as $it) { $nomes[] = (int) $it->getQuantidade() . 'x ' . $it->getNome(); } echo InputUtils::escapeHTML(implode(', ', $nomes)); ?></td>
              <td><?= InputUtils::escapeHTML(\ChurchCRM\Sara\Cantina\VendaDaCantina::formas()[$v->getForma()] ?? $v->getForma()) ?><?= $v->getCliente() !== null ? ' · ' . InputUtils::escapeHTML($v->getCliente()) : '' ?></td>
              <td class="text-end">R$ <?= InputUtils::escapeHTML(number_format((float) $v->getTotal(), 2, ',', '.')) ?></td>
              <td class="text-end"><a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener noreferrer" href="<?= $base ?>/venda/<?= (int) $v->getId() ?>/comanda?imprimir=1"><?= gettext('Comanda') ?></a>
                <?php if (!$v->getCancelada()) : ?>
                <form method="post" action="<?= $base ?>/venda/<?= (int) $v->getId() ?>/cancelar" class="d-inline"><?= CSRFUtils::getTokenInputField() ?>
                  <button class="btn btn-sm btn-outline-danger" type="submit"><?= gettext('Cancelar') ?></button></form>
              <?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($gestao) : ?>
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
<?php endif; ?>

<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
