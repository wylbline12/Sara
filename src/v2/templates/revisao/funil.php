<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Revisao\ConversaDaRevisao;
use ChurchCRM\Sara\Revisao\RevisaoDeVidasService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$raiz = SystemURLs::getRootPath();
$id = (int) $evento->getId();
$encerrado = (bool) $evento->getEncerrado();
?>
<div class="row row-cards">
  <div class="col-12">
    <div class="card">
      <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
        <div class="d-flex flex-wrap gap-3">
          <div><div class="subheader"><?= gettext('Inscritos') ?></div><div class="h2 mb-0"><?= (int) $inscritos ?></div></div>
          <?php if ($restantes !== null) : ?><div><div class="subheader"><?= gettext('Vagas restantes') ?></div><div class="h2 mb-0"><?= (int) $restantes ?></div></div><?php endif; ?>
          <?php if ($evento->getValor() !== null) : ?><div><div class="subheader"><?= gettext('Inscrição') ?></div><div class="h2 mb-0">R$ <?= InputUtils::escapeHTML(number_format((float) $evento->getValor(), 2, ',', '.')) ?></div></div><?php endif; ?>
        </div>
        <?php if ($podeGerir) : ?>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="<?= $raiz ?>/v2/revisao/<?= $id ?>/logistica"><i class="fa-solid fa-bed me-1"></i><?= gettext('Logística') ?></a>
            <form method="post" action="<?= $raiz ?>/v2/revisao/<?= $id ?>/<?= $encerrado ? 'reabrir' : 'encerrar' ?>">
              <?= CSRFUtils::getTokenInputField() ?>
              <button class="btn btn-outline-secondary" type="submit"><?= $encerrado ? gettext('Reabrir a Revisão') : gettext('Encerrar a Revisão') ?></button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($podeGerir) : ?>
  <div class="col-12">
    <details class="card" id="editarRevisao">
      <summary class="card-header"><h3 class="card-title"><?= gettext('Editar a Revisão') ?></h3></summary>
      <form method="post" action="<?= $raiz ?>/v2/revisao/<?= $id ?>" class="card-body">
        <?php $editando = $evento; require __DIR__ . '/_formulario-evento.php'; ?>
        <button class="btn btn-primary" type="submit"><?= gettext('Salvar') ?></button>
      </form>
    </details>
  </div>
  <?php endif; ?>

  <?php if (!$encerrado) :
      $convite = sprintf(gettext('Inscrições abertas para a %s, %s! Faça a sua inscrição e preencha a ficha por aqui: %s'), (string) $evento->getNome(), sprintf(gettext('de %s a %s'), $evento->getInicio('d/m'), $evento->getFim('d/m')), $linkDeInscricao);
  ?>
  <div class="col-12">
    <div class="card" id="linkDeInscricao">
      <div class="card-header"><h3 class="card-title"><?= gettext('Link de inscrição') ?></h3></div>
      <div class="card-body">
        <p class="text-body-secondary small mb-2"><?= gettext('Divulgue este link como o de um evento. Quem abrir se inscreve e preenche a ficha; a pessoa entra no funil na etapa Ficha, com o discipulador dela para acompanhar.') ?></p>
        <?php if ($inscricaoFechada !== null) : ?>
          <p class="mb-2"><span class="badge bg-warning-lt"><?= InputUtils::escapeHTML($inscricaoFechada) ?></span></p>
        <?php endif; ?>
        <label class="form-label small" for="linkDeInscricaoUrl"><?= gettext('Link') ?></label>
        <input class="form-control mb-2" id="linkDeInscricaoUrl" type="url" value="<?= InputUtils::escapeAttribute($linkDeInscricao) ?>" readonly>
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-success" href="<?= InputUtils::escapeAttribute(ConversaDaRevisao::linkDoWhatsApp('', $convite)) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp me-1"></i><?= gettext('Divulgar pelo WhatsApp') ?></a>
          <a class="btn btn-outline-secondary" href="<?= InputUtils::escapeAttribute($linkDeInscricao) ?>" target="_blank" rel="noopener"><?= gettext('Abrir o link') ?></a>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12">
    <div class="card" id="indicar">
      <div class="card-header"><h3 class="card-title"><?= gettext('Indicar alguém para a Revisão') ?></h3></div>
      <div class="card-body">
        <form method="get" action="<?= $raiz ?>/v2/revisao/<?= $id ?>" class="row g-2 align-items-end mb-3" role="search">
          <?php if ($lider !== 0) : ?><input type="hidden" name="lider" value="<?= (int) $lider ?>"><?php endif; ?>
          <div class="col-12 col-md-7"><label class="form-label" for="indicarBuscar"><?= gettext('Procure pelo nome') ?></label><input class="form-control" type="search" id="indicarBuscar" name="buscar" value="<?= InputUtils::escapeAttribute($busca) ?>" autocomplete="off"></div>
          <div class="col-auto"><button class="btn btn-outline-primary" type="submit"><?= gettext('Buscar') ?></button></div>
        </form>
        <?php if ($busca !== '') : ?>
          <?php if ($pessoas === []) : ?>
            <p class="text-body-secondary mb-0"><?= gettext('Ninguém encontrado fora deste funil. Confira o nome ou cadastre a pessoa primeiro.') ?></p>
          <?php endif; ?>
          <?php foreach ($pessoas as $pessoa) : ?>
            <form method="post" action="<?= $raiz ?>/v2/revisao/<?= $id ?>/indicar" class="d-flex flex-wrap gap-2 align-items-center border-top py-2">
              <?= CSRFUtils::getTokenInputField() ?>
              <input type="hidden" name="pessoa" value="<?= (int) $pessoa->getId() ?>">
              <div class="flex-fill"><?= InputUtils::escapeHTML($pessoa->getFullName()) ?></div>
              <select class="form-select w-auto" name="lider" aria-label="<?= gettext('Quem acompanha') ?>">
                <?php foreach ($lideres as $lid => $nome) : ?>
                  <option value="<?= (int) $lid ?>"<?= (int) $lid === (int) $eu ? ' selected' : '' ?>><?= InputUtils::escapeHTML($nome) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-primary btn-sm" type="submit"><?= gettext('Indicar') ?></button>
            </form>
          <?php endforeach; ?>
        <?php else : ?>
          <p class="text-body-secondary mb-0"><?= gettext('Digite pelo menos duas letras do nome.') ?></p>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="col-12">
    <form method="get" action="<?= $raiz ?>/v2/revisao/<?= $id ?>" class="d-flex flex-wrap gap-2 align-items-center mb-2" id="filtroDoLider">
      <label class="form-label mb-0" for="funilLider"><?= gettext('Quem acompanha') ?></label>
      <select class="form-select w-auto" id="funilLider" name="lider">
        <option value="0"><?= gettext('Toda a minha equipe') ?></option>
        <?php foreach ($lideres as $lid => $nomeDoLider) : ?>
          <option value="<?= (int) $lid ?>"<?= (int) $lid === (int) $lider ? ' selected' : '' ?>><?= InputUtils::escapeHTML((int) $lid === (int) $eu ? gettext('Só os meus') : $nomeDoLider) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-outline-secondary" type="submit"><?= gettext('Filtrar') ?></button>
    </form>
    <div class="row row-cards" id="funilDaRevisao">
      <?php foreach (RevisaoDeVidasService::ETAPAS as $etapa) : $cartoes = $quadro['etapas'][$etapa]; ?>
        <div class="col-12 col-md-6 col-xl">
          <div class="card h-100" data-etapa="<?= InputUtils::escapeAttribute($etapa) ?>">
            <div class="card-header">
              <h3 class="card-title"><?= InputUtils::escapeHTML(RevisaoDeVidasService::nomeDaEtapa($etapa)) ?></h3>
              <span class="badge bg-secondary-lt ms-auto"><?= count($cartoes) ?></span>
            </div>
            <?php if ($cartoes === []) : ?>
              <div class="card-body text-body-secondary small"><?= gettext('Ninguém nesta etapa.') ?></div>
            <?php else : ?>
              <div class="list-group list-group-flush">
                <?php foreach ($cartoes as $cartao) : $c = $cartao['candidato']; ?>
                  <a class="list-group-item list-group-item-action" href="<?= $raiz ?>/v2/revisao/candidato/<?= (int) $c->getId() ?>">
                    <div class="fw-medium text-truncate"><?= InputUtils::escapeHTML($cartao['pessoa'] ? $cartao['pessoa']->getFullName() : '') ?></div>
                    <?php if ($lider === 0) : ?>
                      <div class="small text-body-secondary text-truncate"><i class="fa-solid fa-user-group me-1"></i><?= InputUtils::escapeHTML($c->getLiderId() === null ? gettext('Sem líder') : ($nomes[(int) $c->getLiderId()] ?? '')) ?></div>
                    <?php endif; ?>
                    <div class="small text-body-secondary">
                      <?= $cartao['atrasadas'] > 0 ? '<span class="text-danger">' . InputUtils::escapeHTML(sprintf(ngettext('%d tarefa atrasada', '%d tarefas atrasadas', $cartao['atrasadas']), $cartao['atrasadas'])) . '</span>' : InputUtils::escapeHTML(sprintf(ngettext('%d tarefa aberta', '%d tarefas abertas', $cartao['abertas']), $cartao['abertas'])) ?>
                    </div>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($posEncontro !== null && $posEncontro !== []) :
      $faltam = array_values(array_filter($posEncontro, static fn (array $p): bool => !$p['celula'] || !$p['trilha']));
  ?>
  <div class="col-12">
    <div class="card" id="posEncontroDoFunil">
      <div class="card-header">
        <h3 class="card-title"><?= gettext('Depois do encontro') ?></h3>
        <span class="badge <?= $faltam === [] ? 'bg-success-lt' : 'bg-warning-lt' ?> ms-auto"><?= InputUtils::escapeHTML(sprintf(gettext('%d de %d encaminhados'), count($posEncontro) - count($faltam), count($posEncontro))) ?></span>
      </div>
      <?php if ($faltam === []) : ?>
        <div class="card-body text-body-secondary"><?= gettext('Todos que foram já estão numa célula e numa trilha.') ?></div>
      <?php else : ?>
        <div class="list-group list-group-flush">
          <?php foreach ($faltam as $p) : ?>
            <a class="list-group-item list-group-item-action d-flex flex-wrap gap-2 align-items-center" href="<?= $raiz ?>/v2/revisao/candidato/<?= (int) $p['candidato']->getId() ?>">
              <span class="flex-fill"><?= InputUtils::escapeHTML($p['pessoa'] ? $p['pessoa']->getFullName() : '') ?></span>
              <?php if (!$p['celula']) : ?><span class="badge bg-warning-lt"><?= gettext('sem célula') ?></span><?php endif; ?>
              <?php if (!$p['trilha']) : ?><span class="badge bg-warning-lt"><?= gettext('sem trilha') ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
  <?php if (count($porLider) > 1) : ?>
  <div class="col-12">
    <div class="card" id="funilPorLider">
      <div class="card-header"><h3 class="card-title"><?= gettext('Por líder') ?></h3></div>
      <div class="table-responsive">
        <table class="table table-vcenter card-table">
          <thead>
            <tr>
              <th><?= gettext('Líder') ?></th>
              <?php foreach (RevisaoDeVidasService::ETAPAS as $etapa) : ?><th class="text-end"><?= InputUtils::escapeHTML(RevisaoDeVidasService::nomeDaEtapa($etapa)) ?></th><?php endforeach; ?>
              <th class="text-end"><?= gettext('Atrasadas') ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($porLider as $lid => $linha) : ?>
              <tr>
                <td>
                  <?php if ($lid === 0 || !isset($lideres[$lid])) : ?>
                    <?= InputUtils::escapeHTML($lid === 0 ? gettext('Sem líder') : ($nomes[$lid] ?? '')) ?>
                  <?php else : ?>
                    <a href="<?= $raiz ?>/v2/revisao/<?= $id ?>?lider=<?= (int) $lid ?>"><?= InputUtils::escapeHTML($nomes[$lid] ?? '') ?></a>
                  <?php endif; ?>
                </td>
                <?php foreach (RevisaoDeVidasService::ETAPAS as $etapa) : ?><td class="text-end"><?= (int) $linha['etapas'][$etapa] ?: '<span class="text-body-secondary">0</span>' ?></td><?php endforeach; ?>
                <td class="text-end<?= $linha['atrasadas'] > 0 ? ' text-danger fw-medium' : '' ?>"><?= (int) $linha['atrasadas'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($quadro['desistiram'] !== []) : ?>
  <div class="col-12">
    <div class="card" id="desistiram">
      <div class="card-header"><h3 class="card-title"><?= gettext('Não vão desta vez') ?></h3></div>
      <div class="list-group list-group-flush">
        <?php foreach ($quadro['desistiram'] as $cartao) : $c = $cartao['candidato']; ?>
          <a class="list-group-item list-group-item-action" href="<?= $raiz ?>/v2/revisao/candidato/<?= (int) $c->getId() ?>">
            <?= InputUtils::escapeHTML($cartao['pessoa'] ? $cartao['pessoa']->getFullName() : '') ?>
            <span class="text-body-secondary small"> · <?= InputUtils::escapeHTML((string) $c->getMotivo()) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
