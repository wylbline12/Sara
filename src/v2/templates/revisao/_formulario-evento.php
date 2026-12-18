<?php

use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var ?\ChurchCRM\model\ChurchCRM\RevisaoDeVidas $editando */
$p = $editando === null ? 'r' : 'e';
$valor = $editando?->getValor();
?>
<?= CSRFUtils::getTokenInputField() ?>
<div class="mb-3"><label class="form-label required" for="<?= $p ?>Nome"><?= gettext('Nome') ?></label><input class="form-control" id="<?= $p ?>Nome" name="nome" maxlength="100" placeholder="<?= InputUtils::escapeAttribute(gettext('Revisão de Vidas de março')) ?>" value="<?= InputUtils::escapeAttribute((string) $editando?->getNome()) ?>" required></div>
<div class="row">
  <div class="col-6 mb-3"><label class="form-label required" for="<?= $p ?>Inicio"><?= gettext('Primeiro dia') ?></label><input class="form-control" type="date" id="<?= $p ?>Inicio" name="inicio" value="<?= InputUtils::escapeAttribute((string) $editando?->getInicio('Y-m-d')) ?>" required></div>
  <div class="col-6 mb-3"><label class="form-label required" for="<?= $p ?>Fim"><?= gettext('Último dia') ?></label><input class="form-control" type="date" id="<?= $p ?>Fim" name="fim" value="<?= InputUtils::escapeAttribute((string) $editando?->getFim('Y-m-d')) ?>" required></div>
</div>
<div class="mb-3"><label class="form-label" for="<?= $p ?>Local"><?= gettext('Local') ?></label><input class="form-control" id="<?= $p ?>Local" name="local" maxlength="150" value="<?= InputUtils::escapeAttribute((string) $editando?->getLocal()) ?>"></div>
<div class="row">
  <div class="col-6 mb-3"><label class="form-label" for="<?= $p ?>Vagas"><?= gettext('Vagas') ?></label><input class="form-control" id="<?= $p ?>Vagas" name="vagas" inputmode="numeric" placeholder="<?= InputUtils::escapeAttribute(gettext('sem limite')) ?>" value="<?= $editando?->getVagas() === null ? '' : (int) $editando->getVagas() ?>"></div>
  <div class="col-6 mb-3"><label class="form-label" for="<?= $p ?>Valor"><?= gettext('Inscrição (R$)') ?></label><input class="form-control" id="<?= $p ?>Valor" name="valor" inputmode="decimal" placeholder="<?= InputUtils::escapeAttribute(gettext('grátis')) ?>" value="<?= $valor === null ? '' : InputUtils::escapeAttribute(number_format((float) $valor, 2, ',', '')) ?>"></div>
</div>
<div class="mb-3"><label class="form-label" for="<?= $p ?>Ate"><?= gettext('Inscrições até') ?></label><input class="form-control" type="date" id="<?= $p ?>Ate" name="inscricoesAte" value="<?= InputUtils::escapeAttribute((string) $editando?->getInscricoesAte('Y-m-d')) ?>"></div>
<div class="mb-3">
  <label class="form-label" for="<?= $p ?>Fundo"><?= gettext('Pagamento online (PIX)') ?></label>
  <select class="form-select" id="<?= $p ?>Fundo" name="fundo">
    <option value="0"><?= gettext('Não receber pelo sistema') ?></option>
    <?php foreach ($fundos as $fid => $nomeDoFundo) : ?>
      <option value="<?= (int) $fid ?>"<?= (int) $fid === (int) $editando?->getFundoId() ? ' selected' : '' ?>><?= InputUtils::escapeHTML(sprintf(gettext('Receber e lançar em: %s'), $nomeDoFundo)) ?></option>
    <?php endforeach; ?>
  </select>
  <div class="form-text"><?= $pagamentoOnline ? gettext('A pessoa paga pelo link da ficha, inteiro ou em partes, e é inscrita quando o valor fecha.') : gettext('A contribuição online da igreja está desligada: ligue em Contribuições para receber por PIX.') ?></div>
</div>
