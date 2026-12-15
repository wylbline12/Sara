<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$base = SystemURLs::getRootPath() . '/v2/cantina';
$reais = static fn (int $c): string => number_format($c / 100, 2, ',', '.');
?>

<div class="mb-3"><a class="btn btn-outline-secondary" href="<?= $base ?>"><?= gettext('Voltar à cantina') ?></a></div>

<?php if ($erro !== '') : ?>
  <div class="alert alert-info"><?= InputUtils::escapeHTML($erro) ?></div>
<?php else : ?>

<form method="get" class="card card-body mb-3">
  <div class="row g-2 align-items-end">
    <div class="col-6 col-md-3"><label class="form-label" for="relDe"><?= gettext('De') ?></label>
      <input class="form-control" type="date" id="relDe" name="de" value="<?= InputUtils::escapeAttribute($de) ?>"></div>
    <div class="col-6 col-md-3"><label class="form-label" for="relAte"><?= gettext('Até') ?></label>
      <input class="form-control" type="date" id="relAte" name="ate" value="<?= InputUtils::escapeAttribute($ate) ?>"></div>
    <div class="col-12 col-md-3"><button class="btn btn-primary" type="submit"><?= gettext('Ver relatório') ?></button></div>
  </div>
</form>

<?php if ($resumo['vendas'] === 0) : ?>
  <div class="alert alert-info"><?= gettext('Nenhuma venda neste período.') ?></div>
<?php else : ?>
<div class="row row-cards mb-3">
  <div class="col-6 col-md-3"><div class="card card-body"><div class="text-secondary small"><?= gettext('Vendas') ?></div><strong class="h2 mb-0"><?= (int) $resumo['vendas'] ?></strong></div></div>
  <div class="col-6 col-md-3"><div class="card card-body"><div class="text-secondary small"><?= gettext('Total vendido') ?></div><strong class="h2 mb-0">R$ <?= $reais($resumo['total']) ?></strong></div></div>
  <?php foreach ($formas as $chave => $nome) : ?>
    <?php if (!empty($resumo['porForma'][$chave])) : ?>
      <div class="col-6 col-md-3"><div class="card card-body"><div class="text-secondary small"><?= InputUtils::escapeHTML($nome) ?></div><strong>R$ <?= $reais($resumo['porForma'][$chave]) ?></strong></div></div>
    <?php endif; ?>
  <?php endforeach; ?>
</div>

<div class="row row-cards">
  <div class="col-lg-6">
    <div class="card"><div class="card-header"><h3 class="card-title"><?= gettext('Por produto') ?></h3></div>
      <div class="table-responsive"><table class="table table-vcenter card-table">
        <thead><tr><th><?= gettext('Produto') ?></th><th class="text-end"><?= gettext('Qtd.') ?></th><th class="text-end"><?= gettext('Total') ?></th></tr></thead>
        <tbody><?php foreach ($resumo['porProduto'] as $p) : ?>
          <tr><td><?= InputUtils::escapeHTML($p['nome']) ?></td><td class="text-end"><?= (int) $p['quantidade'] ?></td><td class="text-end">R$ <?= $reais($p['total']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div></div>
  </div>
  <div class="col-lg-6">
    <div class="card mb-3"><div class="card-header"><h3 class="card-title"><?= gettext('Por equipe') ?></h3></div>
      <div class="table-responsive"><table class="table table-vcenter card-table">
        <thead><tr><th><?= gettext('Equipe') ?></th><th class="text-end"><?= gettext('Vendas') ?></th><th class="text-end"><?= gettext('Total') ?></th></tr></thead>
        <tbody><?php foreach ($resumo['porEquipe'] as $e) : ?>
          <tr><td><?= InputUtils::escapeHTML($e['equipe']) ?></td><td class="text-end"><?= (int) $e['vendas'] ?></td><td class="text-end">R$ <?= $reais($e['total']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div></div>
    <div class="card"><div class="card-header"><h3 class="card-title"><?= gettext('Por dia') ?></h3></div>
      <div class="table-responsive"><table class="table table-vcenter card-table">
        <thead><tr><th><?= gettext('Dia') ?></th><th class="text-end"><?= gettext('Vendas') ?></th><th class="text-end"><?= gettext('Total') ?></th></tr></thead>
        <tbody><?php foreach ($resumo['porDia'] as $d) : ?>
          <tr><td><?= InputUtils::escapeHTML(implode('/', array_reverse(explode('-', $d['dia'])))) ?></td><td class="text-end"><?= (int) $d['vendas'] ?></td><td class="text-end">R$ <?= $reais($d['total']) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div></div>
  </div>
</div>
<?php endif; ?>
<?php endif; ?>

<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
