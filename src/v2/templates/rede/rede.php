<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Rede\RedeDeDiscipulado;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$base = SystemURLs::getRootPath() . '/v2/rede';
$meta = RedeDeDiscipulado::DISCIPULOS_POR_LIDER;

$desenhar = static function (array $no, ?int $pai, int $nivel) use (&$desenhar, $base, $diretos, $meta): void {
    $id = (int) $no['id'];
    $qtd = (int) ($diretos[$id] ?? 0);
    $situacao = RedeDeDiscipulado::situacaoDos12($qtd);
    $cor = ['formando' => 'bg-secondary-lt', 'completa' => 'bg-success-lt', 'acima' => 'bg-warning-lt'][$situacao];
    ?>
    <li class="rede-no">
      <details<?= $nivel < 2 ? ' open' : '' ?>>
        <summary class="d-flex flex-wrap align-items-center gap-2 py-1">
          <span class="fw-medium"><?= InputUtils::escapeHTML($no['nome']) ?></span>
          <span class="badge <?= $cor ?>" title="<?= InputUtils::escapeAttribute(gettext('Discípulos diretos')) ?>"><?= sprintf(gettext('%1$d de %2$d'), $qtd, $meta) ?></span>
          <span class="text-body-secondary small"><?= InputUtils::escapeHTML(RedeDeDiscipulado::rotuloDaGeracao($nivel)) ?></span>
          <span class="ms-auto d-flex flex-wrap gap-2 small">
            <?php if ($qtd > 0) : ?>
              <a href="<?= $base ?>/equipe/<?= $id ?>"><?= gettext('ver equipe') ?></a>
            <?php endif; ?>
            <a href="<?= $base ?>?discipulador=<?= $id ?>#redeAdicionar"><?= gettext('+ discípulo') ?></a>
            <?php if ($pai !== null) : ?>
              <form method="post" action="<?= $base ?>/remover" class="d-inline">
                <?= CSRFUtils::getTokenInputField() ?>
                <input type="hidden" name="discipulo" value="<?= $id ?>">
                <input type="hidden" name="discipulador" value="<?= (int) $pai ?>">
                <button class="btn btn-link btn-sm text-danger p-0" type="submit"><?= gettext('remover') ?></button>
              </form>
            <?php endif; ?>
          </span>
        </summary>
        <?php if ($no['filhos'] !== []) : ?>
          <ul class="list-unstyled ms-3 ps-3 border-start">
            <?php foreach ($no['filhos'] as $filho) {
                $desenhar($filho, $id, $nivel + 1);
            } ?>
          </ul>
        <?php endif; ?>
      </details>
    </li>
    <?php
};
?>

<?php if ($erro !== '') : ?>
  <div class="alert alert-info"><?= InputUtils::escapeHTML($erro) ?></div>
<?php else : ?>

<?php if ($veTudo) : ?>
  <div class="alert alert-info d-flex flex-wrap gap-2 align-items-center" id="redeAcessoTotal">
    <span class="badge bg-primary"><?= $master ? gettext('Master') : gettext('Pastor') ?></span>
    <span><?= gettext('Você vê e edita a rede inteira, acima de todos os níveis. Os líderes veem só o próprio ramo: pessoas, células, grupos e eventos.') ?></span>
    <?php if ($semEquipe !== null && $semEquipe > 0) : ?>
      <span class="ms-md-auto"><?= sprintf(ngettext('%d pessoa ainda fora da rede', '%d pessoas ainda fora da rede', $semEquipe), $semEquipe) ?></span>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="card mb-3" id="redeArvore">
  <div class="card-header"><h3 class="card-title"><?= $veTudo ? gettext('Rede da igreja') : gettext('Minha equipe') ?></h3></div>
  <div class="card-body">
    <?php $temAlgo = false; foreach ($arvores as $arvore) { $temAlgo = $temAlgo || $arvore['filhos'] !== []; } ?>
    <?php if (!$temAlgo) : ?>
      <div class="text-body-secondary"><?= $veTudo ? gettext('Ainda não há ligações. Comece escolhendo o pastor como discipulador e os primeiros discípulos.') : gettext('Você ainda não tem discípulos. Ligue alguém a você abaixo.') ?></div>
    <?php else : ?>
      <ul class="list-unstyled mb-0">
        <?php foreach ($arvores as $arvore) {
            if ($arvore['filhos'] !== []) {
                $desenhar($arvore, null, 0);
            }
        } ?>
      </ul>
    <?php endif; ?>
  </div>
  <div class="card-footer text-body-secondary small"><?= sprintf(gettext('Cada líder forma os seus %d. O número ao lado do nome mostra quantos discípulos diretos ele já tem.'), $meta) ?></div>
</div>

<div class="card mb-3" id="redeAdicionar">
  <div class="card-header"><h3 class="card-title"><?= gettext('Ligar um discípulo a um discipulador') ?></h3></div>
  <form method="post" action="<?= $base ?>/adicionar" class="card-body">
    <?= CSRFUtils::getTokenInputField() ?>
    <div class="row g-2 align-items-end">
      <div class="col-md-5"><label class="form-label" for="redeDiscipulador"><?= gettext('Discipulador (quem lidera)') ?></label>
        <select class="form-select" id="redeDiscipulador" name="discipulador" required>
          <option value=""><?= gettext('Escolha…') ?></option>
          <?php foreach ($opcoesDiscipulador as $id => $nome) : ?>
            <option value="<?= (int) $id ?>"<?= (int) $id === (int) $discipuladorPedido ? ' selected' : '' ?>><?= InputUtils::escapeHTML($nome) ?></option>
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
    <div class="form-text"><?= $veTudo
        ? gettext('Uma pessoa pode ter mais de um discipulador. O sistema não deixa criar círculos.')
        : gettext('Aparecem as pessoas da sua equipe e quem ainda não está em nenhuma equipe. Para trazer alguém de outra equipe, fale com o pastor.') ?></div>
  </form>
</div>

<?php if ($equipes !== []) : ?>
<div class="card mb-3" id="redeEquipes">
  <div class="card-header"><h3 class="card-title"><?= gettext('Equipes') ?></h3></div>
  <div class="list-group list-group-flush">
    <?php foreach ($equipes as $e) : ?>
      <form method="post" action="<?= $base ?>/equipe" class="list-group-item">
        <?= CSRFUtils::getTokenInputField() ?>
        <input type="hidden" name="lider" value="<?= (int) $e['lider'] ?>">
        <div class="row g-2 align-items-center">
          <div class="col-md-6"><input class="form-control" name="nome" maxlength="80" required value="<?= InputUtils::escapeAttribute($e['nome']) ?>" aria-label="<?= gettext('Nome da equipe') ?>"></div>
          <div class="col-6 col-md-3 text-body-secondary"><?= sprintf(gettext('%d na equipe'), (int) $e['membros']) ?> · <a href="<?= $base ?>/equipe/<?= (int) $e['lider'] ?>"><?= gettext('ver') ?></a></div>
          <div class="col-6 col-md-3 text-end"><button class="btn btn-outline-primary btn-sm" type="submit"><?= gettext('Salvar nome') ?></button></div>
        </div>
      </form>
    <?php endforeach; ?>
  </div>
  <div class="card-footer text-body-secondary small"><?= gettext('Cada líder que tem discípulos forma uma equipe: ele e todos abaixo dele.') ?></div>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
