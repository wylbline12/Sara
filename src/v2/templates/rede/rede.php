<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$base = SystemURLs::getRootPath() . '/v2/rede';

$desenhar = static function (array $no, ?int $pai) use (&$desenhar, $base): void {
    ?>
    <li>
      <?= InputUtils::escapeHTML($no['nome']) ?>
      <?php if ($pai !== null) : ?>
        <form method="post" action="<?= $base ?>/remover" class="d-inline">
          <?= CSRFUtils::getTokenInputField() ?>
          <input type="hidden" name="discipulo" value="<?= (int) $no['id'] ?>">
          <input type="hidden" name="discipulador" value="<?= (int) $pai ?>">
          <button class="btn btn-sm btn-link text-danger p-0 ms-1" type="submit" aria-label="<?= gettext('Remover desta ligação') ?>"><?= gettext('remover') ?></button>
        </form>
      <?php endif; ?>
      <?php if ($no['filhos'] !== []) : ?>
        <ul>
          <?php foreach ($no['filhos'] as $filho) {
              $desenhar($filho, (int) $no['id']);
          } ?>
        </ul>
      <?php endif; ?>
    </li>
    <?php
};
?>

<?php if ($erro !== '') : ?>
  <div class="alert alert-info"><?= InputUtils::escapeHTML($erro) ?></div>
<?php else : ?>

<div class="card mb-3" id="redeAdicionar">
  <div class="card-header"><h3 class="card-title"><?= gettext('Ligar um discípulo a um discipulador') ?></h3></div>
  <form method="post" action="<?= $base ?>/adicionar" class="card-body">
    <?= CSRFUtils::getTokenInputField() ?>
    <div class="row g-2 align-items-end">
      <div class="col-md-5"><label class="form-label" for="redeDiscipulador"><?= gettext('Discipulador (quem lidera)') ?></label>
        <select class="form-select" id="redeDiscipulador" name="discipulador" required>
          <option value=""><?= gettext('Escolha…') ?></option>
          <?php foreach ($opcoesDiscipulador as $id => $nome) : ?>
            <option value="<?= (int) $id ?>"><?= InputUtils::escapeHTML($nome) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="col-md-5"><label class="form-label" for="redeDiscipulo"><?= gettext('Discípulo') ?></label>
        <select class="form-select" id="redeDiscipulo" name="discipulo" required>
          <option value=""><?= gettext('Escolha…') ?></option>
          <?php foreach ($pessoas as $id => $nome) : ?>
            <option value="<?= (int) $id ?>"><?= InputUtils::escapeHTML($nome) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div class="col-md-2"><button class="btn btn-primary w-100" type="submit"><?= gettext('Ligar') ?></button></div>
    </div>
    <div class="form-text"><?= gettext('Uma pessoa pode ter mais de um discipulador. O sistema não deixa criar círculos.') ?></div>
  </form>
</div>

<div class="card mb-3" id="redeArvore">
  <div class="card-header"><h3 class="card-title"><?= $veTudo ? gettext('Rede da igreja') : gettext('Minha equipe') ?></h3></div>
  <div class="card-body">
    <?php $temAlgo = false; foreach ($arvores as $arvore) { $temAlgo = $temAlgo || $arvore['filhos'] !== []; } ?>
    <?php if (!$temAlgo) : ?>
      <div class="text-body-secondary"><?= $veTudo ? gettext('Ainda não há ligações. Comece escolhendo o pastor como discipulador e os primeiros discípulos.') : gettext('Você ainda não tem discípulos. Ligue alguém a você acima.') ?></div>
    <?php else : ?>
      <ul class="rede-arvore">
        <?php foreach ($arvores as $arvore) {
            if ($arvore['filhos'] !== []) {
                $desenhar($arvore, null);
            }
        } ?>
      </ul>
    <?php endif; ?>
  </div>
</div>

<?php endif; ?>

<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
