<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Revisao\ConversaDaRevisao;
use ChurchCRM\Sara\Revisao\PagamentoDaRevisaoService;
use ChurchCRM\Sara\Revisao\RevisaoDeVidasService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$raiz = SystemURLs::getRootPath();
$id = (int) $candidato->getId();
$etapa = (string) $candidato->getEtapa();
$proxima = RevisaoDeVidasService::proximaEtapa($etapa);
$anterior = RevisaoDeVidasService::etapaAnterior($etapa);
$desistiu = (bool) $candidato->getDesistiu();
$acoes = $raiz . '/v2/revisao/candidato/' . $id;
$hoje = (new DateTimeImmutable())->format('Y-m-d');
?>
<div class="row row-cards">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title"><?= InputUtils::escapeHTML(RevisaoDeVidasService::nomeDaEtapa($etapa)) ?><?= $desistiu ? ' · ' . gettext('não vai desta vez') : '' ?></h3>
        <div class="card-actions text-body-secondary small"><?= gettext('Acompanha') ?>: <?= InputUtils::escapeHTML($lideres[(int) $candidato->getLiderId()] ?? gettext('ninguém')) ?></div>
      </div>
      <div class="card-body">
        <?php if (!$desistiu) : ?>
          <div class="d-flex flex-wrap gap-2 mb-3">
            <?php if ($anterior !== null) : ?>
              <form method="post" action="<?= $acoes ?>/etapa"><?= CSRFUtils::getTokenInputField() ?><input type="hidden" name="etapa" value="<?= $anterior ?>"><button class="btn btn-outline-secondary btn-sm" type="submit"><i class="fa-solid fa-arrow-left me-1"></i><?= InputUtils::escapeHTML(RevisaoDeVidasService::nomeDaEtapa($anterior)) ?></button></form>
            <?php endif; ?>
            <?php if ($proxima !== null) : ?>
              <form method="post" action="<?= $acoes ?>/etapa"><?= CSRFUtils::getTokenInputField() ?><input type="hidden" name="etapa" value="<?= $proxima ?>"><button class="btn btn-primary btn-sm" type="submit"><?= InputUtils::escapeHTML(sprintf(gettext('Avançar para %s'), RevisaoDeVidasService::nomeDaEtapa($proxima))) ?><i class="fa-solid fa-arrow-right ms-1"></i></button></form>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= $acoes ?>/nota" class="mb-3">
          <?= CSRFUtils::getTokenInputField() ?>
          <label class="form-label" for="nota"><?= gettext('O que foi conversado') ?></label>
          <textarea class="form-control mb-2" id="nota" name="nota" rows="3" maxlength="5000"></textarea>
          <div class="row g-2 align-items-end">
            <div class="col-sm-6"><label class="form-label" for="proximoContato"><?= gettext('Falar de novo em') ?></label><input class="form-control" type="date" id="proximoContato" name="proximoContato" min="<?= $hoje ?>"></div>
            <div class="col-sm-6"><button class="btn btn-outline-primary" type="submit"><?= gettext('Registrar') ?></button></div>
          </div>
        </form>

        <h4 class="mt-4"><?= gettext('Tarefas') ?></h4>
        <?php if ($tarefas === []) : ?>
          <p class="text-body-secondary"><?= gettext('Nenhuma tarefa ainda.') ?></p>
        <?php endif; ?>
        <div class="list-group list-group-flush mb-3">
          <?php foreach ($tarefas as $t) :
              $situacao = RevisaoDeVidasService::situacaoDaTarefa((string) $t->getVenceEm('Y-m-d'), $t->getConcluidaEm() !== null, $hoje);
              $cor = ['atrasada' => 'text-danger', 'hoje' => 'text-warning', 'concluida' => 'text-body-secondary text-decoration-line-through'][$situacao] ?? '';
          ?>
            <div class="list-group-item d-flex flex-wrap gap-2 align-items-center">
              <div class="flex-fill <?= $cor ?>"><?= InputUtils::escapeHTML((string) $t->getTitulo()) ?> <span class="small">· <?= InputUtils::escapeHTML($t->getVenceEm('d/m/Y')) ?></span></div>
              <?php if ($t->getConcluidaEm() === null && !$desistiu) : ?>
                <form method="post" action="<?= $raiz ?>/v2/revisao/tarefas/<?= (int) $t->getId() ?>/concluir">
                  <?= CSRFUtils::getTokenInputField() ?>
                  <input type="hidden" name="voltar" value="candidato">
                  <button class="btn btn-sm btn-outline-success" type="submit"><?= gettext('Feito') ?></button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <?php if (!$desistiu) : ?>
          <form method="post" action="<?= $acoes ?>/tarefa" class="row g-2 align-items-end">
            <?= CSRFUtils::getTokenInputField() ?>
            <div class="col-md-6"><label class="form-label" for="tarefaTitulo"><?= gettext('Nova tarefa') ?></label><input class="form-control" id="tarefaTitulo" name="titulo" maxlength="200" required></div>
            <div class="col-md-3"><label class="form-label" for="tarefaVence"><?= gettext('Até') ?></label><input class="form-control" type="date" id="tarefaVence" name="vence" required></div>
            <div class="col-md-3"><button class="btn btn-outline-primary w-100" type="submit"><?= gettext('Criar') ?></button></div>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-header"><h3 class="card-title"><?= gettext('Histórico') ?></h3></div>
      <div class="list-group list-group-flush">
        <?php if ($historico === []) : ?><div class="list-group-item text-body-secondary"><?= gettext('Sem registros.') ?></div><?php endif; ?>
        <?php foreach ($historico as $h) : ?>
          <div class="list-group-item">
            <div class="small text-body-secondary"><?= InputUtils::escapeHTML($h->getEm('d/m/Y H:i')) ?><?= isset($autores[(int) $h->getAutorId()]) ? ' · ' . InputUtils::escapeHTML($autores[(int) $h->getAutorId()]) : '' ?></div>
            <div><?= match ($h->getTipo()) {
                'etapa' => gettext('Mudou para') . ' <strong>' . InputUtils::escapeHTML((string) $h->getNota()) . '</strong>',
                'nota' => nl2br(InputUtils::escapeHTML((string) $h->getNota())),
                'desistiu' => gettext('Não vai desta vez') . ($h->getNota() ? ': ' . InputUtils::escapeHTML((string) $h->getNota()) : ''),
                'reabriu' => gettext('Voltou para o funil'),
                'lider' => gettext('Passou para') . ' ' . InputUtils::escapeHTML((string) $h->getNota()),
                'tarefa' => gettext('Concluiu') . ': ' . InputUtils::escapeHTML((string) $h->getNota()),
                'ficha' => InputUtils::escapeHTML((string) $h->getNota()),
                'pagamento' => gettext('Pagamento') . ': ' . InputUtils::escapeHTML((string) $h->getNota()),
                'celula', 'trilha', 'checkin', 'app' => InputUtils::escapeHTML((string) $h->getNota()),
                default => InputUtils::escapeHTML((string) $h->getNota()),
            } ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><h3 class="card-title"><?= gettext('Pessoa') ?></h3></div>
      <div class="card-body">
        <div class="fw-medium"><?= InputUtils::escapeHTML($pessoa ? $pessoa->getFullName() : '') ?></div>
        <div class="small text-body-secondary"><?= InputUtils::escapeHTML(trim(((string) ($pessoa?->getCellPhone())) . ' ' . ((string) ($pessoa?->getEmail())))) ?></div>
        <div class="small text-body-secondary mt-2"><?= gettext('Revisão') ?>: <?= InputUtils::escapeHTML((string) $evento->getNome()) ?></div>
        <?php if (!$desistiu) :
            $conversa = ConversaDaRevisao::mensagemDaEtapa($etapa, $pessoa ? (string) $pessoa->getFirstName() : '', $meuNome, (string) $evento->getNome(), sprintf(gettext('de %s a %s'), $evento->getInicio('d/m'), $evento->getFim('d/m')), in_array($etapa, ['decidiu', 'ficha'], true) ? $linkDaFicha : '');
        ?>
          <a class="btn btn-success btn-sm w-100 mt-2" id="chamarNoWhatsApp" href="<?= InputUtils::escapeAttribute(ConversaDaRevisao::linkDoWhatsApp((string) $pessoa?->getCellPhone(), $conversa)) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp me-1"></i><?= gettext('Chamar no WhatsApp') ?></a>
          <div class="form-text"><?= gettext('Abre o WhatsApp com a mensagem desta etapa. Ajuste antes de enviar.') ?></div>
        <?php endif; ?>
        <a class="small" href="<?= $raiz ?>/v2/revisao/<?= (int) $evento->getId() ?>"><?= gettext('Voltar ao funil') ?></a>
      </div>
    </div>

    <?php if ($posEncontro !== null) : ?>
    <div class="card mt-3" id="posEncontro">
      <div class="card-header"><h3 class="card-title"><?= gettext('Depois do encontro') ?></h3></div>
      <div class="card-body">
        <div class="mb-3">
          <div class="subheader mb-1"><?= gettext('Célula') ?></div>
          <?php if ($posEncontro['celulas'] !== []) : ?>
            <div><i class="fa-solid fa-check text-success me-1"></i><?= InputUtils::escapeHTML(implode(', ', array_map(static fn ($c): string => (string) $c->getNome(), $posEncontro['celulas']))) ?></div>
          <?php elseif ($posEncontro['opcoesDeCelula'] === []) : ?>
            <div class="small text-body-secondary"><?= gettext('Nenhuma célula ativa cadastrada.') ?></div>
          <?php else : ?>
            <form method="post" action="<?= $acoes ?>/celula" class="d-flex gap-2">
              <?= CSRFUtils::getTokenInputField() ?>
              <select class="form-select form-select-sm" name="celula" aria-label="<?= gettext('Célula') ?>" required>
                <option value=""><?= gettext('Escolha a célula') ?></option>
                <?php foreach ($posEncontro['opcoesDeCelula'] as $cid => $nomeDaCelula) : ?><option value="<?= (int) $cid ?>"><?= InputUtils::escapeHTML($nomeDaCelula) ?></option><?php endforeach; ?>
              </select>
              <button class="btn btn-sm btn-primary" type="submit"><?= gettext('Colocar') ?></button>
            </form>
          <?php endif; ?>
        </div>
        <div>
          <div class="subheader mb-1"><?= gettext('Trilha de discipulado') ?></div>
          <?php if ($posEncontro['trilhas'] !== []) : ?>
            <div><i class="fa-solid fa-check text-success me-1"></i><?= InputUtils::escapeHTML(implode(', ', array_map(static fn ($tr): string => (string) $tr->getNome(), $posEncontro['trilhas']))) ?></div>
          <?php elseif ($posEncontro['opcoesDeTrilha'] === []) : ?>
            <div class="small text-body-secondary"><?= gettext('Nenhuma trilha ativa cadastrada.') ?></div>
          <?php else : ?>
            <form method="post" action="<?= $acoes ?>/trilha" class="d-flex gap-2">
              <?= CSRFUtils::getTokenInputField() ?>
              <select class="form-select form-select-sm" name="trilha" aria-label="<?= gettext('Trilha de discipulado') ?>" required>
                <option value=""><?= gettext('Escolha a trilha') ?></option>
                <?php foreach ($posEncontro['opcoesDeTrilha'] as $tid => $nomeDaTrilha) : ?><option value="<?= (int) $tid ?>"><?= InputUtils::escapeHTML($nomeDaTrilha) ?></option><?php endforeach; ?>
              </select>
              <button class="btn btn-sm btn-primary" type="submit"><?= gettext('Começar') ?></button>
            </form>
            <div class="form-text"><?= gettext('Quem acompanha a pessoa na Revisão vira o mentor na trilha.') ?></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>
    <?php if ($pagamento['valor'] > 0) : ?>
    <div class="card mt-3" id="pagamentoDaRevisao">
      <div class="card-header">
        <h3 class="card-title"><?= gettext('Pagamento') ?></h3>
        <div class="card-actions"><span class="badge <?= $pagamento['quitado'] ? 'bg-success-lt' : 'bg-warning-lt' ?>"><?= $pagamento['quitado'] ? gettext('Pago') : InputUtils::escapeHTML(sprintf(gettext('Falta R$ %s'), PagamentoDaRevisaoService::reais($pagamento['falta']))) ?></span></div>
      </div>
      <div class="card-body">
        <div class="small text-body-secondary mb-2"><?= InputUtils::escapeHTML(sprintf(gettext('R$ %s pagos de R$ %s'), PagamentoDaRevisaoService::reais($pagamento['pago']), PagamentoDaRevisaoService::reais($pagamento['valor']))) ?></div>
        <?php if ($pagamentos !== []) : ?>
          <ul class="list-unstyled small mb-3">
            <?php foreach ($pagamentos as $pg) : ?>
              <li><?= InputUtils::escapeHTML($pg->getPagoEm('d/m/Y') . ' · R$ ' . PagamentoDaRevisaoService::reais((float) $pg->getValor()) . ' · ' . PagamentoDaRevisaoService::nomeDaForma((string) $pg->getForma())) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php if (!$pagamento['quitado'] && !$desistiu) : ?>
          <?php if ($pagamentoOnline) : ?><p class="small text-body-secondary"><?= gettext('A pessoa pode pagar por PIX no link da ficha, inteiro ou em partes.') ?></p><?php endif; ?>
          <form method="post" action="<?= $acoes ?>/pagamento" class="row g-2 align-items-end">
            <?= CSRFUtils::getTokenInputField() ?>
            <div class="col-6"><label class="form-label small" for="pagamentoValor"><?= gettext('Valor (R$)') ?></label><input class="form-control form-control-sm" id="pagamentoValor" name="valor" inputmode="decimal" placeholder="<?= InputUtils::escapeAttribute(PagamentoDaRevisaoService::reais($pagamento['falta'])) ?>"></div>
            <div class="col-6"><label class="form-label small" for="pagamentoForma"><?= gettext('Como pagou') ?></label>
              <select class="form-select form-select-sm" id="pagamentoForma" name="forma">
                <?php foreach (PagamentoDaRevisaoService::FORMAS as $forma) : ?><option value="<?= $forma ?>"<?= $forma === 'dinheiro' ? ' selected' : '' ?>><?= InputUtils::escapeHTML(PagamentoDaRevisaoService::nomeDaForma($forma)) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-12"><button class="btn btn-sm btn-outline-primary w-100" type="submit"><?= gettext('Registrar o que recebi') ?></button></div>
          </form>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
    <div class="card mt-3" id="fichaDaRevisao">
      <div class="card-header"><h3 class="card-title"><?= gettext('Ficha de inscrição') ?></h3></div>
      <div class="card-body">
        <?php if ($ficha === null) : ?>
          <p class="text-body-secondary small"><?= gettext('A pessoa preenche a ficha pelo celular, num link só dela: contato de emergência, saúde e a autorização do uso dos dados.') ?></p>
          <?php if (!$desistiu) : ?>
            <form method="post" action="<?= $acoes ?>/ficha"><?= CSRFUtils::getTokenInputField() ?><button class="btn btn-outline-primary w-100" type="submit"><i class="fa-solid fa-file-signature me-1"></i><?= gettext('Gerar link da ficha') ?></button></form>
          <?php endif; ?>
        <?php else :
            $mensagem = sprintf(gettext('Olá, %s! Esta é a sua ficha de inscrição para a %s. É rapidinho: %s'), $pessoa ? $pessoa->getFirstName() : '', (string) $evento->getNome(), $linkDaFicha);
            $whatsapp = ConversaDaRevisao::linkDoWhatsApp((string) $pessoa?->getCellPhone(), $mensagem);
        ?>
          <?php if ($ficha->getPreenchidaEm() === null) : ?>
            <p class="small mb-2"><span class="badge bg-warning-lt"><?= gettext('Aguardando a pessoa') ?></span></p>
          <?php else : ?>
            <p class="small mb-2"><span class="badge bg-success-lt"><?= InputUtils::escapeHTML(sprintf(gettext('Preenchida em %s'), $ficha->getPreenchidaEm('d/m/Y H:i'))) ?></span></p>
            <dl class="row small mb-2">
              <?php foreach ([
                  gettext('Nascimento') => $ficha->getNascimento('d/m/Y'),
                  gettext('Telefone') => $ficha->getTelefone(),
                  gettext('E-mail') => $ficha->getEmail(),
                  gettext('Emergência') => trim($ficha->getEmergenciaNome() . ($ficha->getEmergenciaParentesco() ? ' (' . $ficha->getEmergenciaParentesco() . ')' : '') . ' · ' . $ficha->getEmergenciaTelefone(), ' ·'),
                  gettext('Saúde') => $ficha->getSaude(),
                  gettext('Alergias') => $ficha->getAlergias(),
                  gettext('Remédios') => $ficha->getMedicamentos(),
                  gettext('Alimentação') => $ficha->getAlimentacao(),
                  gettext('Camiseta') => $ficha->getCamiseta(),
                  gettext('Observações') => $ficha->getObservacoes(),
              ] as $rotulo => $valor) :
                  if ((string) $valor === '') {
                      continue;
                  } ?>
                <dt class="col-5 text-body-secondary fw-normal"><?= InputUtils::escapeHTML($rotulo) ?></dt>
                <dd class="col-7"><?= nl2br(InputUtils::escapeHTML((string) $valor)) ?></dd>
              <?php endforeach; ?>
            </dl>
          <?php endif; ?>
          <label class="form-label small" for="linkDaFicha"><?= gettext('Link da ficha') ?></label>
          <input class="form-control form-control-sm mb-2" id="linkDaFicha" type="url" value="<?= InputUtils::escapeAttribute($linkDaFicha) ?>" readonly>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-success" href="<?= InputUtils::escapeAttribute($whatsapp) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp me-1"></i><?= gettext('Enviar pelo WhatsApp') ?></a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= InputUtils::escapeAttribute($linkDaFicha) ?>" target="_blank" rel="noopener"><?= gettext('Abrir a ficha') ?></a>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-header"><h3 class="card-title"><?= gettext('Quem acompanha') ?></h3></div>
      <div class="card-body">
        <form method="post" action="<?= $acoes ?>/lider">
          <?= CSRFUtils::getTokenInputField() ?>
          <select class="form-select mb-2" name="lider" aria-label="<?= gettext('Quem acompanha') ?>">
            <option value="0"><?= gettext('Ninguém') ?></option>
            <?php foreach ($lideres as $lid => $nome) : ?>
              <option value="<?= (int) $lid ?>"<?= (int) $lid === (int) $candidato->getLiderId() ? ' selected' : '' ?>><?= InputUtils::escapeHTML($nome) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-outline-primary btn-sm" type="submit"><?= gettext('Trocar') ?></button>
        </form>
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-body">
        <?php if ($desistiu) : ?>
          <form method="post" action="<?= $acoes ?>/reabrir"><?= CSRFUtils::getTokenInputField() ?><button class="btn btn-primary w-100" type="submit"><?= gettext('Voltar para o funil') ?></button></form>
        <?php else : ?>
          <form method="post" action="<?= $acoes ?>/desistir">
            <?= CSRFUtils::getTokenInputField() ?>
            <label class="form-label" for="motivo"><?= gettext('Não vai desta vez: por quê?') ?></label>
            <input class="form-control mb-2" id="motivo" name="motivo" maxlength="200">
            <button class="btn btn-outline-danger w-100" type="submit"><?= gettext('Marcar como não vai desta vez') ?></button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
