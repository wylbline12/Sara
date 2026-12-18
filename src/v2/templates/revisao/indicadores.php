<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Revisao\IndicadoresDaRevisaoService;
use ChurchCRM\Sara\Revisao\RevisaoDeVidasService;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$raiz = SystemURLs::getRootPath();
$porcento = static fn (?int $taxa): string => $taxa === null ? '—' : $taxa . '%';
?>
<div class="row row-cards">
  <?php if ($edicoes === []) : ?>
    <div class="col-12"><div class="card"><div class="card-body text-body-secondary"><?= gettext('Ainda não há Revisões cadastradas.') ?></div></div></div>
  <?php else : ?>
  <div class="col-12">
    <form method="get" action="<?= $raiz ?>/v2/revisao/indicadores" class="d-flex flex-wrap gap-2 align-items-center">
      <label class="form-label mb-0" for="indicadoresRevisao"><?= gettext('Edição') ?></label>
      <select class="form-select w-auto" id="indicadoresRevisao" name="revisao">
        <?php foreach ($edicoes as $linha) : $e = $linha['evento']; ?>
          <option value="<?= (int) $e->getId() ?>"<?= $evento !== null && (int) $e->getId() === (int) $evento->getId() ? ' selected' : '' ?>><?= InputUtils::escapeHTML((string) $e->getNome()) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-secondary" type="submit"><?= gettext('Ver') ?></button>
    </form>
  </div>

  <?php if ($evento !== null) : $total = (int) ($alcancados['indicado'] ?? 0); ?>
  <div class="col-lg-6">
    <div class="card h-100" id="funilDeConversao">
      <div class="card-header"><h3 class="card-title"><?= gettext('Até onde as pessoas chegam') ?></h3></div>
      <div class="card-body">
        <?php if ($total === 0) : ?>
          <p class="text-body-secondary mb-0"><?= gettext('Ninguém indicado nesta edição ainda.') ?></p>
        <?php else : $anterior = null; ?>
          <?php foreach (RevisaoDeVidasService::ETAPAS as $etapa) : $n = (int) $alcancados[$etapa]; $doTotal = IndicadoresDaRevisaoService::taxa($n, $total); ?>
            <div class="mb-3">
              <div class="d-flex justify-content-between small mb-1">
                <span><?= InputUtils::escapeHTML(RevisaoDeVidasService::nomeDaEtapa($etapa)) ?></span>
                <span>
                  <strong><?= $n ?></strong>
                  <?php if ($anterior !== null) : ?><span class="text-body-secondary"> · <?= InputUtils::escapeHTML(sprintf(gettext('%s da etapa anterior'), $porcento(IndicadoresDaRevisaoService::taxa($n, $anterior)))) ?></span><?php endif; ?>
                </span>
              </div>
              <div class="progress" role="progressbar" aria-label="<?= InputUtils::escapeAttribute(RevisaoDeVidasService::nomeDaEtapa($etapa)) ?>" aria-valuenow="<?= (int) $doTotal ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: <?= (int) $doTotal ?>%"></div>
              </div>
            </div>
          <?php $anterior = $n; endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100" id="porRede">
      <div class="card-header"><h3 class="card-title"><?= gettext('Por rede') ?></h3></div>
      <?php if ($redes === []) : ?>
        <div class="card-body text-body-secondary"><?= gettext('Ninguém indicado nesta edição ainda.') ?></div>
      <?php else : ?>
        <div class="table-responsive">
          <table class="table table-vcenter card-table">
            <thead><tr><th><?= gettext('Rede') ?></th><th class="text-end"><?= gettext('Indicados') ?></th><th class="text-end"><?= gettext('Inscritos') ?></th><th class="text-end"><?= gettext('Conversão') ?></th></tr></thead>
            <tbody>
              <?php foreach ($redes as $cabeca => $r) : ?>
                <tr>
                  <td><?= InputUtils::escapeHTML($cabeca === 0 ? gettext('Direto / fora das redes') : sprintf(gettext('Rede de %s'), $nomesDasRedes[$cabeca] ?? '')) ?></td>
                  <td class="text-end"><?= (int) $r['indicados'] ?></td>
                  <td class="text-end"><?= (int) $r['inscritos'] ?></td>
                  <td class="text-end"><?= $porcento(IndicadoresDaRevisaoService::taxa((int) $r['inscritos'], (int) $r['indicados'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="col-12">
    <div class="card" id="porEdicao">
      <div class="card-header"><h3 class="card-title"><?= gettext('Edição por edição') ?></h3></div>
      <div class="table-responsive">
        <table class="table table-vcenter card-table">
          <thead><tr><th><?= gettext('Edição') ?></th><th class="text-end"><?= gettext('Indicados') ?></th><th class="text-end"><?= gettext('Inscritos') ?></th><th class="text-end"><?= gettext('Chegaram') ?></th><th class="text-end"><?= gettext('Não foram') ?></th><th class="text-end"><?= gettext('Conversão') ?></th></tr></thead>
          <tbody>
            <?php foreach ($edicoes as $linha) : $e = $linha['evento']; ?>
              <tr>
                <td><a href="<?= $raiz ?>/v2/revisao/<?= (int) $e->getId() ?>"><?= InputUtils::escapeHTML((string) $e->getNome()) ?></a><div class="small text-body-secondary"><?= InputUtils::escapeHTML($e->getInicio('d/m/Y')) ?></div></td>
                <td class="text-end"><?= (int) $linha['indicados'] ?></td>
                <td class="text-end"><?= (int) $linha['inscritos'] ?></td>
                <td class="text-end"><?= (int) $linha['chegaram'] ?></td>
                <td class="text-end"><?= (int) $linha['desistiram'] ?></td>
                <td class="text-end"><?= $porcento($linha['conversao']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
