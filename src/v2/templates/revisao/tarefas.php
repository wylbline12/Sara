<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Revisao\RevisaoDeVidasService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$raiz = SystemURLs::getRootPath();
$hoje = (new DateTimeImmutable())->format('Y-m-d');
?>
<div class="row row-cards">
  <?php if ($temEquipe) : ?>
  <div class="col-12">
    <div class="btn-group" role="group" aria-label="<?= gettext('De quem são as tarefas') ?>">
      <a class="btn <?= $equipe ? 'btn-outline-secondary' : 'btn-secondary' ?>" href="<?= $raiz ?>/v2/revisao/tarefas"<?= $equipe ? '' : ' aria-current="page"' ?>><?= gettext('Minhas') ?></a>
      <a class="btn <?= $equipe ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="<?= $raiz ?>/v2/revisao/tarefas?equipe=1"<?= $equipe ? ' aria-current="page"' : '' ?>><?= gettext('Da minha equipe') ?></a>
    </div>
  </div>
  <?php endif; ?>
  <div class="col-12">
    <div class="card" id="tarefasDaRevisao">
      <?php if ($tarefas === []) : ?>
        <div class="card-body text-body-secondary"><?= $equipe ? gettext('Ninguém da sua equipe tem tarefa aberta na Revisão.') : gettext('Nenhuma tarefa aberta. Quando uma pessoa avança no funil, a próxima tarefa aparece aqui.') ?></div>
      <?php endif; ?>
      <div class="list-group list-group-flush">
        <?php foreach ($tarefas as $item) :
          $t = $item['tarefa'];
          $situacao = RevisaoDeVidasService::situacaoDaTarefa((string) $t->getVenceEm('Y-m-d'), false, $hoje);
          $cor = $situacao === 'atrasada' ? 'text-danger' : ($situacao === 'hoje' ? 'text-warning' : '');
        ?>
          <div class="list-group-item d-flex flex-wrap gap-2 align-items-center">
            <div class="flex-fill">
              <div class="fw-medium <?= $cor ?>"><?= InputUtils::escapeHTML((string) $t->getTitulo()) ?></div>
              <div class="small text-body-secondary">
                <a href="<?= $raiz ?>/v2/revisao/candidato/<?= (int) $item['candidato']->getId() ?>"><?= InputUtils::escapeHTML($item['pessoa'] ? $item['pessoa']->getFullName() : '') ?></a>
                · <?= InputUtils::escapeHTML($item['evento'] ? (string) $item['evento']->getNome() : '') ?>
                · <?= InputUtils::escapeHTML(gettext('até')) ?> <?= InputUtils::escapeHTML($t->getVenceEm('d/m/Y')) ?>
                <?php if ($equipe) : ?>· <i class="fa-solid fa-user-group"></i> <?= InputUtils::escapeHTML($responsaveis[(int) $t->getResponsavelId()] ?? '') ?><?php endif; ?>
              </div>
            </div>
            <form method="post" action="<?= $raiz ?>/v2/revisao/tarefas/<?= (int) $t->getId() ?>/concluir">
              <?= CSRFUtils::getTokenInputField() ?>
              <input type="hidden" name="voltar" value="<?= $equipe ? 'equipe' : 'tarefas' ?>">
              <button class="btn btn-sm btn-outline-success" type="submit"><?= gettext('Feito') ?></button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
