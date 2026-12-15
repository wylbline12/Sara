<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Cantina\VendaDaCantina;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$base = SystemURLs::getRootPath() . '/v2/cantina';
$reais = static fn (int $c): string => number_format($c / 100, 2, ',', '.');
?>

<div class="mb-3"><a class="btn btn-outline-secondary" href="<?= $base ?>"><?= gettext('Voltar à cantina') ?></a></div>

<?php if ($erro !== '') : ?>
  <div class="alert alert-info"><?= InputUtils::escapeHTML($erro) ?></div>
<?php else : ?>

<div class="card mb-3" id="fiadoContas">
  <div class="card-header"><h3 class="card-title"><?= gettext('Quem ainda deve') ?></h3></div>
  <?php if ($contas === []) : ?>
    <div class="card-body text-body-secondary"><?= gettext('Ninguém com fiado em aberto.') ?></div>
  <?php else : ?>
    <div class="table-responsive">
      <table class="table table-vcenter card-table">
        <thead><tr><th><?= gettext('Cliente') ?></th><th class="text-end"><?= gettext('Em aberto') ?></th><th><?= gettext('Telefone') ?></th><th><?= gettext('Pagamento') ?></th><th></th></tr></thead>
        <tbody>
          <?php foreach ($contas as $i => $c) : ?>
            <tr>
              <td><?= InputUtils::escapeHTML($c['cliente']) ?><?= $c['naoCobrar'] ? ' <span class="badge bg-secondary-lt">' . gettext('Não cobrar') . '</span>' : '' ?></td>
              <td class="text-end">R$ <?= $reais($c['saldo']) ?></td>
              <td>
                <form method="post" action="<?= $base ?>/fiado/cliente" class="d-flex gap-1">
                  <?= CSRFUtils::getTokenInputField() ?>
                  <input type="hidden" name="cliente" value="<?= InputUtils::escapeAttribute($c['cliente']) ?>">
                  <input class="form-control form-control-sm" name="telefone" inputmode="tel" placeholder="(11) 91234-5678" aria-label="<?= gettext('Telefone') ?>" value="<?= InputUtils::escapeAttribute((string) $c['telefone']) ?>">
                  <label class="form-check m-0 align-self-center text-nowrap"><input class="form-check-input" type="checkbox" name="nao_cobrar" value="1"<?= $c['naoCobrar'] ? ' checked' : '' ?>> <span class="form-check-label"><?= gettext('Não cobrar') ?></span></label>
                  <button class="btn btn-sm btn-outline-primary" type="submit"><?= gettext('Salvar') ?></button>
                </form>
              </td>
              <td>
                <form method="post" action="<?= $base ?>/fiado/pagamento" class="d-flex gap-1">
                  <?= CSRFUtils::getTokenInputField() ?>
                  <input type="hidden" name="cliente" value="<?= InputUtils::escapeAttribute($c['cliente']) ?>">
                  <input class="form-control form-control-sm" name="valor" inputmode="decimal" placeholder="<?= InputUtils::escapeAttribute($reais($c['saldo'])) ?>" aria-label="<?= gettext('Valor pago') ?>" required>
                  <select class="form-select form-select-sm" name="forma" aria-label="<?= gettext('Forma de pagamento') ?>">
                    <?php foreach ([VendaDaCantina::DINHEIRO, VendaDaCantina::PIX, VendaDaCantina::CARTAO] as $f) : ?>
                      <option value="<?= $f ?>"><?= InputUtils::escapeHTML(VendaDaCantina::formas()[$f]) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-sm btn-success" type="submit"><?= gettext('Receber') ?></button>
                </form>
              </td>
              <td class="text-end">
                <?php if ($c['whatsapp'] !== null) : ?>
                  <a class="btn btn-sm btn-primary" target="_blank" rel="noopener noreferrer" href="<?= InputUtils::escapeAttribute($c['whatsapp']) ?>"><?= gettext('Cobrar no WhatsApp') ?></a>
                <?php elseif ($c['naoCobrar']) : ?>
                  <span class="text-secondary small"><?= gettext('Pediu para não receber avisos') ?></span>
                <?php else : ?>
                  <span class="text-secondary small"><?= gettext('Salve o telefone para cobrar') ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card mb-3" id="fiadoAviso">
  <div class="card-header"><h3 class="card-title"><?= gettext('Mensagem de cobrança') ?></h3></div>
  <form method="post" action="<?= $base ?>/fiado/aviso" class="card-body">
    <?= CSRFUtils::getTokenInputField() ?>
    <div class="row g-2">
      <div class="col-md-4"><label class="form-label" for="avisoNome"><?= gettext('Nome da cantina') ?></label>
        <input class="form-control" id="avisoNome" name="nome" maxlength="80" required value="<?= InputUtils::escapeAttribute($aviso->getNome()) ?>"></div>
      <div class="col-md-4"><label class="form-label" for="avisoPix"><?= gettext('Chave PIX') ?></label>
        <input class="form-control" id="avisoPix" name="pix" maxlength="120" value="<?= InputUtils::escapeAttribute((string) $aviso->getPix()) ?>"></div>
      <div class="col-md-4"><label class="form-label" for="avisoFechamento"><?= gettext('Fechamento do fiado') ?></label>
        <input class="form-control" type="date" id="avisoFechamento" name="fechamento" value="<?= InputUtils::escapeAttribute((string) $aviso->getFechamento('Y-m-d')) ?>"></div>
    </div>
    <div class="mt-2">
      <label class="form-label" for="avisoModelo"><?= gettext('Texto da mensagem') ?></label>
      <textarea class="form-control" id="avisoModelo" name="modelo" rows="6" maxlength="2000"><?= InputUtils::escapeHTML((string) ($aviso->getModelo() ?: $modeloPadrao)) ?></textarea>
      <div class="form-text"><?= gettext('Campos que o sistema preenche:') ?> {nome} {cantina} {equipe} {data_cantina} {produtos} {valor} {total_em_aberto} {data_fechamento} {chave_pix}</div>
    </div>
    <div class="mt-3"><button class="btn btn-primary" type="submit"><?= gettext('Salvar mensagem') ?></button></div>
  </form>
</div>

<?php endif; ?>

<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
