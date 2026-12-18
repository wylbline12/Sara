<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$raiz = SystemURLs::getRootPath();
?>
<div class="row row-cards">
  <?php if ($vencidas > 0) : ?>
    <div class="col-12">
      <div class="alert alert-warning d-flex align-items-center gap-2" id="revisaoVencidas">
        <i class="fa-solid fa-bell"></i>
        <div class="flex-fill"><?= InputUtils::escapeHTML(sprintf(ngettext('Você tem %d tarefa vencida na Revisão de Vidas.', 'Você tem %d tarefas vencidas na Revisão de Vidas.', $vencidas), $vencidas)) ?></div>
        <a class="btn btn-sm btn-warning" href="<?= $raiz ?>/v2/revisao/tarefas"><?= gettext('Ver tarefas') ?></a>
      </div>
    </div>
  <?php endif; ?>

  <div class="col-lg-8">
    <div class="card" id="revisoes">
      <div class="card-header">
        <h3 class="card-title"><?= gettext('Edições') ?></h3>
        <div class="card-actions"><a class="btn btn-outline-secondary btn-sm" href="<?= $raiz ?>/v2/revisao/tarefas"><i class="fa-solid fa-list-check me-1"></i><?= gettext('Minhas tarefas') ?></a></div>
      </div>
      <?php if ($eventos === []) : ?>
        <div class="card-body text-body-secondary"><?= gettext('Nenhuma Revisão de Vidas cadastrada ainda.') ?></div>
      <?php endif; ?>
      <div class="list-group list-group-flush">
        <?php foreach ($eventos as $e) : $id = (int) $e->getId(); $c = $contagens[$id] ?? []; $total = array_sum($c); ?>
          <a class="list-group-item list-group-item-action d-flex flex-wrap justify-content-between gap-2 <?= $e->getEncerrado() ? 'text-body-secondary' : '' ?>" href="<?= $raiz ?>/v2/revisao/<?= $id ?>">
            <div>
              <div class="fw-medium"><?= InputUtils::escapeHTML((string) $e->getNome()) ?></div>
              <div class="small text-body-secondary"><?= InputUtils::escapeHTML($e->getInicio('d/m/Y') . ' a ' . $e->getFim('d/m/Y')) ?><?= $e->getLocal() ? ' · ' . InputUtils::escapeHTML((string) $e->getLocal()) : '' ?></div>
            </div>
            <div class="text-end small">
              <span class="badge bg-secondary-lt"><?= $total ?> <?= gettext('no funil') ?></span>
              <span class="badge bg-green-lt"><?= (int) ($c['inscrito'] ?? 0) ?> <?= gettext('inscritos') ?></span>
              <?php if ($e->getEncerrado()) : ?><span class="badge bg-dark-lt"><?= gettext('Encerrada') ?></span><?php endif; ?>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <?php if ($podeGerir) : ?>
  <div class="col-lg-4">
    <div class="card" id="novaRevisao">
      <div class="card-header"><h3 class="card-title"><?= gettext('Nova Revisão de Vidas') ?></h3></div>
      <form method="post" action="<?= $raiz ?>/v2/revisao" class="card-body">
        <?= CSRFUtils::getTokenInputField() ?>
        <div class="mb-3"><label class="form-label required" for="rNome"><?= gettext('Nome') ?></label><input class="form-control" id="rNome" name="nome" maxlength="100" placeholder="<?= InputUtils::escapeAttribute(gettext('Revisão de Vidas de março')) ?>" required></div>
        <div class="row">
          <div class="col-6 mb-3"><label class="form-label required" for="rInicio"><?= gettext('Primeiro dia') ?></label><input class="form-control" type="date" id="rInicio" name="inicio" required></div>
          <div class="col-6 mb-3"><label class="form-label required" for="rFim"><?= gettext('Último dia') ?></label><input class="form-control" type="date" id="rFim" name="fim" required></div>
        </div>
        <div class="mb-3"><label class="form-label" for="rLocal"><?= gettext('Local') ?></label><input class="form-control" id="rLocal" name="local" maxlength="150"></div>
        <div class="row">
          <div class="col-6 mb-3"><label class="form-label" for="rVagas"><?= gettext('Vagas') ?></label><input class="form-control" id="rVagas" name="vagas" inputmode="numeric" placeholder="<?= InputUtils::escapeAttribute(gettext('sem limite')) ?>"></div>
          <div class="col-6 mb-3"><label class="form-label" for="rValor"><?= gettext('Inscrição (R$)') ?></label><input class="form-control" id="rValor" name="valor" inputmode="decimal" placeholder="<?= InputUtils::escapeAttribute(gettext('grátis')) ?>"></div>
        </div>
        <div class="mb-3"><label class="form-label" for="rAte"><?= gettext('Inscrições até') ?></label><input class="form-control" type="date" id="rAte" name="inscricoesAte"></div>
        <button class="btn btn-primary" type="submit"><?= gettext('Criar Revisão') ?></button>
      </form>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
