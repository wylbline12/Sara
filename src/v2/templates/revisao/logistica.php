<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Revisao\LogisticaDaRevisaoService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$raiz = SystemURLs::getRootPath();
$id = (int) $evento->getId();
$acao = $raiz . '/v2/revisao/' . $id . '/logistica';
$nomesDosQuartos = [];
foreach ($quartos as $q) {
    $nomesDosQuartos[(int) $q->getId()] = (string) $q->getNome();
}
$semQuarto = count(array_filter($inscritos, static fn (array $i): bool => $i['candidato']->getQuartoId() === null));
$chegaram = count(array_filter($inscritos, static fn (array $i): bool => $i['candidato']->getCheckinEm() !== null));
$porTransporte = [];
foreach ($inscritos as $i) {
    $tr = (string) $i['candidato']->getTransporte();
    $porTransporte[$tr] = ($porTransporte[$tr] ?? 0) + 1;
}
$opcoesDeQuarto = static function (?int $atual) use ($nomesDosQuartos): string {
    $html = '<option value="0">' . InputUtils::escapeHTML(gettext('Sem quarto')) . '</option>';
    foreach ($nomesDosQuartos as $qid => $nome) {
        $html .= '<option value="' . $qid . '"' . ($qid === $atual ? ' selected' : '') . '>' . InputUtils::escapeHTML($nome) . '</option>';
    }

    return $html;
};
?>
<div class="row row-cards">
  <div class="col-12">
    <div class="card">
      <div class="card-body d-flex flex-wrap gap-4">
        <div><div class="subheader"><?= gettext('Inscritos') ?></div><div class="h2 mb-0"><?= count($inscritos) ?></div></div>
        <div><div class="subheader"><?= gettext('Sem quarto') ?></div><div class="h2 mb-0<?= $semQuarto > 0 ? ' text-warning' : '' ?>"><?= $semQuarto ?></div></div>
        <div><div class="subheader"><?= gettext('Na equipe') ?></div><div class="h2 mb-0"><?= count($servos) ?></div></div>
        <div><div class="subheader"><?= gettext('Chegaram') ?></div><div class="h2 mb-0"><?= $chegaram ?> / <?= count($inscritos) ?></div></div>
        <?php foreach (LogisticaDaRevisaoService::TRANSPORTES as $tr) : ?>
          <div><div class="subheader"><?= InputUtils::escapeHTML(LogisticaDaRevisaoService::nomeDoTransporte($tr)) ?></div><div class="h2 mb-0"><?= (int) ($porTransporte[$tr] ?? 0) ?></div></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card" id="quartos">
      <div class="card-header">
        <h3 class="card-title"><?= gettext('Quartos') ?></h3>
        <?php if ($quartos !== [] && $semQuarto > 0) : ?>
          <div class="card-actions">
            <form method="post" action="<?= $acao ?>/distribuir"><?= CSRFUtils::getTokenInputField() ?><button class="btn btn-sm btn-primary" type="submit"><i class="fa-solid fa-shuffle me-1"></i><?= gettext('Distribuir quem está sem quarto') ?></button></form>
          </div>
        <?php endif; ?>
      </div>
      <?php if ($quartos === []) : ?>
        <div class="card-body text-body-secondary"><?= gettext('Cadastre os quartos do sítio para distribuir as pessoas.') ?></div>
      <?php else : ?>
        <div class="list-group list-group-flush">
          <?php foreach ($quartos as $q) : $qid = (int) $q->getId(); $ocupados = (int) ($ocupacao[$qid] ?? 0); ?>
            <div class="list-group-item d-flex flex-wrap gap-2 align-items-center">
              <div class="flex-fill">
                <div class="fw-medium"><?= InputUtils::escapeHTML((string) $q->getNome()) ?></div>
                <div class="small text-body-secondary"><?= InputUtils::escapeHTML(LogisticaDaRevisaoService::nomeDoPublico((string) $q->getPublico())) ?></div>
              </div>
              <span class="badge <?= $ocupados > (int) $q->getCapacidade() ? 'bg-danger-lt' : ($ocupados === (int) $q->getCapacidade() ? 'bg-success-lt' : 'bg-secondary-lt') ?>"><?= $ocupados ?> / <?= (int) $q->getCapacidade() ?></span>
              <form method="post" action="<?= $acao ?>/remover-quarto">
                <?= CSRFUtils::getTokenInputField() ?>
                <input type="hidden" name="quarto" value="<?= $qid ?>">
                <button class="btn btn-sm btn-ghost-danger" type="submit" aria-label="<?= InputUtils::escapeAttribute(sprintf(gettext('Remover %s'), (string) $q->getNome())) ?>"><i class="fa-solid fa-trash"></i></button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <form method="post" action="<?= $acao ?>/quarto" class="card-footer row g-2 align-items-end">
        <?= CSRFUtils::getTokenInputField() ?>
        <div class="col-12 col-sm-5"><label class="form-label small" for="quartoNome"><?= gettext('Novo quarto') ?></label><input class="form-control form-control-sm" id="quartoNome" name="nome" maxlength="60" required></div>
        <div class="col-4 col-sm-2"><label class="form-label small" for="quartoCapacidade"><?= gettext('Vagas') ?></label><input class="form-control form-control-sm" id="quartoCapacidade" name="capacidade" inputmode="numeric" required></div>
        <div class="col-8 col-sm-3"><label class="form-label small" for="quartoPublico"><?= gettext('Para') ?></label>
          <select class="form-select form-select-sm" id="quartoPublico" name="publico">
            <?php foreach (LogisticaDaRevisaoService::PUBLICOS as $pub) : ?><option value="<?= $pub ?>"<?= $pub === 'misto' ? ' selected' : '' ?>><?= InputUtils::escapeHTML(LogisticaDaRevisaoService::nomeDoPublico($pub)) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-sm-2"><button class="btn btn-sm btn-outline-primary w-100" type="submit"><?= gettext('Criar') ?></button></div>
      </form>
    </div>

    <div class="card mt-3" id="servos">
      <div class="card-header"><h3 class="card-title"><?= gettext('Equipe que serve') ?></h3></div>
      <?php if ($servos !== []) : ?>
        <div class="list-group list-group-flush">
          <?php foreach ($servos as $item) : $sv = $item['servo']; ?>
            <form method="post" action="<?= $acao ?>/ajustar-servo" class="list-group-item d-flex flex-wrap gap-2 align-items-center">
              <?= CSRFUtils::getTokenInputField() ?>
              <input type="hidden" name="servo" value="<?= (int) $sv->getId() ?>">
              <div class="flex-fill">
                <div class="fw-medium"><?= InputUtils::escapeHTML($item['pessoa'] ? $item['pessoa']->getFullName() : '') ?></div>
                <div class="small text-body-secondary"><?= InputUtils::escapeHTML((string) $sv->getFuncao()) ?></div>
              </div>
              <select class="form-select form-select-sm w-auto" name="quarto" aria-label="<?= gettext('Quarto') ?>"><?= $opcoesDeQuarto($sv->getQuartoId() === null ? null : (int) $sv->getQuartoId()) ?></select>
              <button class="btn btn-sm btn-outline-secondary" type="submit"><?= gettext('Salvar') ?></button>
              <button class="btn btn-sm btn-ghost-danger" type="submit" name="remover" value="1" aria-label="<?= gettext('Remover da equipe') ?>"><i class="fa-solid fa-xmark"></i></button>
            </form>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="card-footer">
        <form method="get" action="<?= $acao ?>#servos" class="d-flex gap-2 mb-2" role="search">
          <input class="form-control form-control-sm" type="search" name="buscarServo" value="<?= InputUtils::escapeAttribute($buscarServo) ?>" placeholder="<?= InputUtils::escapeAttribute(gettext('Procure quem vai servir pelo nome')) ?>" aria-label="<?= gettext('Procure quem vai servir pelo nome') ?>">
          <button class="btn btn-sm btn-outline-primary" type="submit"><?= gettext('Buscar') ?></button>
        </form>
        <?php foreach ($pessoasParaServir as $p) : ?>
          <form method="post" action="<?= $acao ?>/servo" class="d-flex flex-wrap gap-2 align-items-center border-top py-2">
            <?= CSRFUtils::getTokenInputField() ?>
            <input type="hidden" name="pessoa" value="<?= (int) $p->getId() ?>">
            <div class="flex-fill"><?= InputUtils::escapeHTML($p->getFullName()) ?></div>
            <input class="form-control form-control-sm w-auto" name="funcao" maxlength="60" placeholder="<?= InputUtils::escapeAttribute(gettext('Cozinha, louvor, intercessão...')) ?>" aria-label="<?= gettext('Função') ?>" required>
            <button class="btn btn-sm btn-primary" type="submit"><?= gettext('Adicionar') ?></button>
          </form>
        <?php endforeach; ?>
        <?php if ($buscarServo !== '' && $pessoasParaServir === []) : ?><p class="small text-body-secondary mb-0"><?= gettext('Ninguém encontrado fora da equipe.') ?></p><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card" id="inscritosDaLogistica">
      <div class="card-header"><h3 class="card-title"><?= gettext('Inscritos') ?></h3></div>
      <?php if ($inscritos === []) : ?>
        <div class="card-body text-body-secondary"><?= gettext('Ninguém inscrito ainda.') ?></div>
      <?php endif; ?>
      <div class="list-group list-group-flush">
        <?php foreach ($inscritos as $item) : $c = $item['candidato']; ?>
          <div class="list-group-item">
            <div class="d-flex flex-wrap gap-2 align-items-center">
              <a class="fw-medium flex-fill" href="<?= $raiz ?>/v2/revisao/candidato/<?= (int) $c->getId() ?>"><?= InputUtils::escapeHTML($item['pessoa'] ? $item['pessoa']->getFullName() : '') ?></a>
              <?php if ($c->getCheckinEm() !== null) : ?>
                <span class="badge bg-success-lt"><i class="fa-solid fa-check me-1"></i><?= InputUtils::escapeHTML(sprintf(gettext('Chegou %s'), $c->getCheckinEm('d/m H:i'))) ?></span>
              <?php else : ?>
                <form method="post" action="<?= $acao ?>/checkin"><?= CSRFUtils::getTokenInputField() ?><input type="hidden" name="candidato" value="<?= (int) $c->getId() ?>"><button class="btn btn-sm btn-outline-success" type="submit"><?= gettext('Chegou') ?></button></form>
              <?php endif; ?>
            </div>
            <form method="post" action="<?= $acao ?>/inscrito" class="d-flex flex-wrap gap-2 mt-2">
              <?= CSRFUtils::getTokenInputField() ?>
              <input type="hidden" name="candidato" value="<?= (int) $c->getId() ?>">
              <select class="form-select form-select-sm w-auto" name="quarto" aria-label="<?= gettext('Quarto') ?>"><?= $opcoesDeQuarto($c->getQuartoId() === null ? null : (int) $c->getQuartoId()) ?></select>
              <select class="form-select form-select-sm w-auto" name="transporte" aria-label="<?= gettext('Como vai') ?>">
                <option value=""><?= gettext('Como vai?') ?></option>
                <?php foreach (LogisticaDaRevisaoService::TRANSPORTES as $tr) : ?><option value="<?= $tr ?>"<?= $tr === $c->getTransporte() ? ' selected' : '' ?>><?= InputUtils::escapeHTML(LogisticaDaRevisaoService::nomeDoTransporte($tr)) ?></option><?php endforeach; ?>
              </select>
              <button class="btn btn-sm btn-outline-secondary" type="submit"><?= gettext('Salvar') ?></button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
