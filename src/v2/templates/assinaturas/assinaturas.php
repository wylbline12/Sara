<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$raiz = SystemURLs::getRootPath();
$situacoes = ['pendente' => [gettext('Aguardando o cliente autorizar'), 'warning'], 'ativa' => [gettext('Ativa'), 'success'], 'suspensa' => [gettext('Suspensa'), 'danger'], 'cancelada' => [gettext('Cancelada'), 'secondary']];
?>
<div class="row row-cards">
  <div class="col-lg-8">
    <div class="card" id="assinaturas">
      <div class="card-header"><h3 class="card-title"><?= gettext('Clientes') ?></h3></div>
      <?php if ($linhas === []) : ?>
        <div class="card-body text-secondary"><?= gettext('Nenhuma assinatura ainda.') ?></div>
      <?php endif; ?>
      <?php foreach ($linhas as $l) : $a = $l['assinatura']; [$rotulo, $cor] = $situacoes[$a->getSituacao()] ?? [$a->getSituacao(), 'secondary']; ?>
        <div class="card-body border-top">
          <div class="d-flex justify-content-between">
            <div>
              <strong><?= InputUtils::escapeHTML((string) $a->getCliente()) ?></strong>
              <span class="text-secondary"> · <?= InputUtils::escapeHTML(ucfirst((string) $a->getPlano())) ?> · R$ <?= InputUtils::escapeHTML(number_format((float) $a->getValor(), 2, ',', '.')) ?></span>
              <div class="text-secondary"><?= InputUtils::escapeHTML((string) $a->getEmail()) ?><?= $a->getDominio() ? ' · ' . InputUtils::escapeHTML((string) $a->getDominio()) : '' ?></div>
            </div>
            <div class="text-end">
              <span class="badge bg-<?= $cor ?>-lt"><?= InputUtils::escapeHTML($rotulo) ?></span>
              <div class="text-secondary"><?= $a->getPagaAte('Y-m-d') ? gettext('Pago até') . ' ' . InputUtils::escapeHTML($a->getPagaAte('d/m/Y')) : gettext('Nada pago ainda') ?></div>
            </div>
          </div>
          <?php if ($a->getLink() && $a->getSituacao() === 'pendente') : ?>
            <label class="form-label mt-2" for="link<?= (int) $a->getId() ?>"><?= gettext('Link para o cliente autorizar a cobrança') ?></label>
            <input class="form-control" id="link<?= (int) $a->getId() ?>" readonly value="<?= InputUtils::escapeAttribute((string) $a->getLink()) ?>">
          <?php endif; ?>
          <?php if ($l['licenca'] !== null) : ?>
            <label class="form-label mt-2" for="lic<?= (int) $a->getId() ?>"><?= gettext('Licença atual (cole na tela Licença e plano do cliente)') ?></label>
            <textarea class="form-control font-monospace" id="lic<?= (int) $a->getId() ?>" rows="3" readonly><?= InputUtils::escapeHTML($l['licenca']) ?></textarea>
          <?php elseif ($l['erro'] !== '') : ?>
            <div class="form-text text-danger"><?= InputUtils::escapeHTML($l['erro']) ?></div>
          <?php endif; ?>
          <form method="post" class="mt-2" action="<?= $raiz ?>/v2/assinaturas/<?= (int) $a->getId() ?>/conferir">
            <?= CSRFUtils::getTokenInputField() ?>
            <button class="btn btn-sm btn-outline-secondary" type="submit"><?= gettext('Conferir no Mercado Pago') ?></button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card" id="novaAssinatura">
      <div class="card-header"><h3 class="card-title"><?= gettext('Nova assinatura') ?></h3></div>
      <form method="post" action="<?= $raiz ?>/v2/assinaturas" class="card-body">
        <?= CSRFUtils::getTokenInputField() ?>
        <div class="mb-3"><label class="form-label required" for="cliente"><?= gettext('Cliente (igreja)') ?></label><input class="form-control" id="cliente" name="cliente" maxlength="150" required></div>
        <div class="mb-3"><label class="form-label required" for="email"><?= gettext('E-mail de quem paga') ?></label><input class="form-control" type="email" id="email" name="email" maxlength="100" required></div>
        <div class="mb-3">
          <label class="form-label required" for="plano"><?= gettext('Plano') ?></label>
          <select class="form-select" id="plano" name="plano">
            <?php foreach ($planos as $p) : ?><option value="<?= InputUtils::escapeAttribute($p) ?>"><?= InputUtils::escapeHTML(ucfirst($p)) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3"><label class="form-label required" for="valor"><?= gettext('Valor mensal (R$)') ?></label><input class="form-control" id="valor" name="valor" inputmode="decimal" placeholder="99,00" required></div>
        <div class="mb-3"><label class="form-label" for="dominio"><?= gettext('Endereço do sistema do cliente') ?></label><input class="form-control" id="dominio" name="dominio" maxlength="190" placeholder="igrejax.emauz.com.br"></div>
        <button class="btn btn-primary" type="submit" <?= $temToken ? '' : 'disabled' ?>><?= gettext('Criar e gerar o link') ?></button>
        <?php if (!$temToken) : ?><div class="form-text text-danger"><?= gettext('Configure o Access Token abaixo primeiro.') ?></div><?php endif; ?>
      </form>
    </div>

    <div class="card mt-3" id="ajustesDaVenda">
      <div class="card-header"><h3 class="card-title"><?= gettext('Ajustes da venda') ?></h3></div>
      <form method="post" action="<?= $raiz ?>/v2/assinaturas/ajustes" class="card-body" autocomplete="off">
        <?= CSRFUtils::getTokenInputField() ?>
        <div class="mb-3"><label class="form-label" for="token"><?= gettext('Access Token do Mercado Pago') ?> <?= $temToken ? '✓' : '' ?></label><input class="form-control" type="password" id="token" name="token" autocomplete="new-password" placeholder="<?= $temToken ? '••••••••' : '' ?>"></div>
        <div class="mb-3"><label class="form-label" for="segredo"><?= gettext('Assinatura secreta dos avisos') ?> <?= $temSegredo ? '✓' : '' ?></label><input class="form-control" type="password" id="segredo" name="segredo" autocomplete="new-password" placeholder="<?= $temSegredo ? '••••••••' : '' ?>"></div>
        <div class="mb-3"><label class="form-label" for="chave"><?= gettext('Chave privada de licenças (.pem)') ?> <?= $temChave ? '✓' : '' ?></label><textarea class="form-control font-monospace" id="chave" name="chave" rows="3" autocomplete="off"></textarea></div>
        <button class="btn btn-primary" type="submit"><?= gettext('Salvar ajustes') ?></button>
        <div class="form-text mt-3"><?= gettext('Deixe em branco o que não quer trocar. No painel do Mercado Pago, cadastre este endereço para os avisos:') ?> <code><?= InputUtils::escapeHTML($enderecoDoAviso) ?></code></div>
      </form>
    </div>
  </div>
</div>
<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
