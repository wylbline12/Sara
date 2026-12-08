<?php

/**
 * Admin → Ministry Settings — the one home of the Volunteer Management settings
 * (product-owner decision, 2026-09-18; the Member Portal admin page is the
 * precedent). Two cards: the settings panel and the health of the background
 * jobs — the daily schedule top-up (D31) and the notification outbox.
 *
 * Markup only: the settings panel (`window.CRM.SettingsPanel`, U8) renders and
 * saves the five ConfigItems through POST /admin/api/system/config/{name}.
 */

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var string $sRootPath */
/** @var int $iLeadHours */
/** @var int $iHorizonWeeks */
/** @var int $iMinHorizonWeeks */
/** @var int $iMaxHorizonWeeks */
/** @var array<int, array{value: string, label: string}> $aEventTypeChoices */
/** @var array{ranAt: string, schedules: int, created: int, failed: int, assigned: int, skipped: int, unqualified: int}|null $aLastTopUp */
/** @var int $iFailedCount */
/** @var int $iPendingCount */
/** @var array<int, array{type: string, person: string, lastAttempt: string, error: string}> $aRecentFailures */
/** @var string $sLastTimerJobsRun */
/** @var string $sTimerJobsHint */
/** @var int|null $iIgrejaRegras */
/** @var array<string, array{nome: string, descricao: string, unidade: ?string}> $aRotulosRegras */
/** @var array<string, array{ativa: bool, severidade: string, valor: ?int}> $aRegras */
/** @var list<array{id: int, a: string, b: string}> $aExclusividades */
/** @var array<int, string> $aMinisterios */
/** @var array{configurado: bool, contatos: int} $aWhatsApp */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>

<div id="ministry-settings">
  <div class="row">
    <div class="col-12 col-xl-7">
      <!-- The Settings Panel component renders and saves these five ConfigItems. -->
      <div id="ministrySettingsPanel"></div>

      <div class="card mb-3" id="conflitos">
        <div class="card-header">
          <h3 class="card-title mb-0">
            <i class="fa-solid fa-triangle-exclamation me-2"></i><?= gettext('Conflitos nas escalas') ?>
          </h3>
        </div>
        <?php if ($iIgrejaRegras === null) : ?>
          <div class="card-body text-body-secondary">
            <?= gettext('As regras valem para cada igreja. Escolha uma igreja no topo da página para ajustá-las.') ?>
          </div>
        <?php else : ?>
          <form method="post" action="<?= $sRootPath ?>/admin/ministry-settings/conflitos" id="formRegrasConflito">
            <?= CSRFUtils::getTokenInputField() ?>
            <div class="card-body">
              <p class="text-body-secondary">
                <?= gettext('Antes de escalar alguém, o sistema olha a pessoa em todos os ministérios e igrejas. Um bloqueio impede a escala, a menos que quem escala escreva uma justificativa, que fica registrada. Um alerta só avisa.') ?>
              </p>
              <div class="divide-y">
                <?php foreach ($aRotulosRegras as $chave => $rotulo) : ?>
                  <?php $regra = $aRegras[$chave]; ?>
                  <div class="row g-2 align-items-center py-2" data-regra="<?= InputUtils::escapeAttribute($chave) ?>">
                    <div class="col-12 col-md-6">
                      <label class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="<?= $chave ?>[ativa]" value="1"<?= $regra['ativa'] ? ' checked' : '' ?>>
                        <span class="form-check-label fw-medium"><?= InputUtils::escapeHTML($rotulo['nome']) ?></span>
                      </label>
                      <div class="text-body-secondary small"><?= InputUtils::escapeHTML($rotulo['descricao']) ?></div>
                    </div>
                    <div class="col-6 col-md-3">
                      <select class="form-select form-select-sm" name="<?= $chave ?>[severidade]" aria-label="<?= InputUtils::escapeAttribute(sprintf(gettext('Gravidade: %s'), $rotulo['nome'])) ?>">
                        <option value="bloqueio"<?= $regra['severidade'] === 'bloqueio' ? ' selected' : '' ?>><?= gettext('Bloqueia') ?></option>
                        <option value="alerta"<?= $regra['severidade'] !== 'bloqueio' ? ' selected' : '' ?>><?= gettext('Só avisa') ?></option>
                      </select>
                    </div>
                    <div class="col-6 col-md-3">
                      <?php if ($rotulo['unidade'] !== null) : ?>
                        <div class="input-group input-group-sm">
                          <input type="number" class="form-control" min="1" max="1440" name="<?= $chave ?>[valor]" value="<?= (int) $regra['valor'] ?>" aria-label="<?= InputUtils::escapeAttribute($rotulo['nome']) ?>">
                          <span class="input-group-text"><?= InputUtils::escapeHTML($rotulo['unidade']) ?></span>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="card-footer text-end">
              <button type="submit" class="btn btn-primary"><?= gettext('Salvar regras') ?></button>
            </div>
          </form>

          <div class="card-body border-top" id="exclusividades">
            <h4 class="mb-2"><?= gettext('Ministérios exclusivos') ?></h4>
            <?php if ($aExclusividades === []) : ?>
              <p class="text-body-secondary"><?= gettext('Nenhum par cadastrado. Exemplo: quem está na Mídia não serve no Louvor no mesmo culto.') ?></p>
            <?php else : ?>
              <ul class="list-group mb-3">
                <?php foreach ($aExclusividades as $par) : ?>
                  <li class="list-group-item d-flex align-items-center gap-2">
                    <span class="flex-grow-1"><?= InputUtils::escapeHTML($par['a']) ?> <i class="fa-solid fa-xmark mx-1 text-body-secondary"></i> <?= InputUtils::escapeHTML($par['b']) ?></span>
                    <form method="post" action="<?= $sRootPath ?>/admin/ministry-settings/exclusividades/<?= (int) $par['id'] ?>/remover">
                      <?= CSRFUtils::getTokenInputField() ?>
                      <button type="submit" class="btn btn-sm btn-ghost-danger" aria-label="<?= InputUtils::escapeAttribute(gettext('Remover par')) ?>"><i class="fa-solid fa-trash"></i></button>
                    </form>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
            <?php if (count($aMinisterios) >= 2) : ?>
              <form method="post" action="<?= $sRootPath ?>/admin/ministry-settings/exclusividades" class="row g-2" id="formExclusividade">
                <?= CSRFUtils::getTokenInputField() ?>
                <?php foreach (['a', 'b'] as $lado) : ?>
                  <div class="col-12 col-sm-5">
                    <select class="form-select" name="<?= $lado ?>" required aria-label="<?= InputUtils::escapeAttribute(gettext('Ministério')) ?>">
                      <option value=""><?= gettext('Ministério…') ?></option>
                      <?php foreach ($aMinisterios as $id => $nome) : ?>
                        <option value="<?= (int) $id ?>"><?= InputUtils::escapeHTML($nome) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                <?php endforeach; ?>
                <div class="col-12 col-sm-2 d-grid">
                  <button type="submit" class="btn btn-outline-primary"><?= gettext('Adicionar') ?></button>
                </div>
              </form>
            <?php else : ?>
              <p class="text-body-secondary mb-0"><?= gettext('É preciso ter pelo menos dois ministérios ativos nesta igreja.') ?></p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-12 col-xl-5">
      <div class="card mb-3" id="ministry-delivery-card">
        <div class="card-header">
          <h3 class="card-title mb-0">
            <i class="fa-solid fa-envelope-circle-check me-2"></i><?= gettext('Background jobs and delivery') ?>
          </h3>
        </div>
        <div class="card-body">
          <div class="datagrid mb-4">
            <div class="datagrid-item">
              <div class="datagrid-title"><?= gettext('Delivery') ?></div>
              <div class="datagrid-content">
                <span class="badge <?= $iFailedCount > 0 ? 'bg-red-lt text-red' : 'bg-green-lt text-green' ?> me-1" id="ministry-failed-count"><?= (int) $iFailedCount ?></span>
                <?= $iFailedCount > 0
                    ? gettext('messages could not be delivered after five attempts')
                    : gettext('every message has been delivered or is still queued') ?>
              </div>
            </div>
            <div class="datagrid-item">
              <div class="datagrid-title"><?= gettext('Queue') ?></div>
              <div class="datagrid-content">
                <span class="badge bg-secondary-lt me-1" id="ministry-pending-count"><?= (int) $iPendingCount ?></span>
                <?= gettext('messages waiting to be sent') ?>
              </div>
            </div>
            <div class="datagrid-item">
              <div class="datagrid-title"><i class="fa-solid fa-clock-rotate-left me-1"></i><?= gettext('Background jobs last ran') ?></div>
              <div class="datagrid-content" id="ministry-last-run"><?php if ($sLastTimerJobsRun === ''): ?><?= gettext('never') ?><?php else: ?><time datetime="<?= InputUtils::escapeAttribute($sLastTimerJobsRun) ?>" data-format="datetime"><?= InputUtils::escapeHTML($sLastTimerJobsRun) ?></time><?php endif; ?></div>
            </div>
            <div class="datagrid-item" id="ministry-topup">
              <div class="datagrid-title"><i class="fa-solid fa-calendar-plus me-1"></i><?= gettext('Schedules last topped up') ?></div>
              <div class="datagrid-content">
                <span id="ministry-topup-last-run"><?php if ($aLastTopUp === null): ?><?= gettext('never') ?><?php else: ?><time datetime="<?= InputUtils::escapeAttribute($aLastTopUp['ranAt']) ?>" data-format="datetime"><?= InputUtils::escapeHTML($aLastTopUp['ranAt']) ?></time><?php endif; ?></span>
                <?php if ($aLastTopUp !== null): ?>
                  <span class="text-body-secondary" id="ministry-topup-created">— <?= InputUtils::escapeHTML(sprintf(
                      ngettext('%d new occurrence', '%d new occurrences', $aLastTopUp['created']),
                      $aLastTopUp['created']
                  )) ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php if ($aLastTopUp !== null && $aLastTopUp['assigned'] + $aLastTopUp['unqualified'] + $aLastTopUp['skipped'] > 0): ?>
            <ul class="list-unstyled small mb-4" id="ministry-topup-defaults">
              <li id="ministry-topup-assigned"><?= InputUtils::escapeHTML(sprintf(
                  ngettext('%d default volunteer assigned', '%d default volunteers assigned', $aLastTopUp['assigned']),
                  $aLastTopUp['assigned']
              )) ?></li>
              <?php if ($aLastTopUp['unqualified'] > 0): ?>
                <li class="text-warning" id="ministry-topup-unqualified">
                  <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i><?= InputUtils::escapeHTML(sprintf(
                      ngettext('%d default skipped: qualification revoked', '%d defaults skipped: qualification revoked', $aLastTopUp['unqualified']),
                      $aLastTopUp['unqualified']
                  )) ?>
                </li>
              <?php endif; ?>
              <?php if ($aLastTopUp['skipped'] > 0): ?>
                <li class="text-body-secondary" id="ministry-topup-skipped"><?= InputUtils::escapeHTML(sprintf(
                    ngettext('%d default skipped for another reason (the occurrence is over, canceled or full)', '%d defaults skipped for another reason (the occurrence is over, canceled or full)', $aLastTopUp['skipped']),
                    $aLastTopUp['skipped']
                )) ?></li>
              <?php endif; ?>
            </ul>
          <?php endif; ?>
          <div class="border-top pt-3 mb-3">
            <p class="text-body-secondary mb-3" id="ministry-topup-hint">
              <?= InputUtils::escapeHTML(sprintf(
                  ngettext(
                      'Once a day every active schedule gets occurrences for the events it follows, up to %d week ahead, and each position\'s default volunteer is assigned on the new ones while they stay qualified.',
                      'Once a day every active schedule gets occurrences for the events it follows, up to %d weeks ahead, and each position\'s default volunteer is assigned on the new ones while they stay qualified.',
                      $iHorizonWeeks
                  ),
                  $iHorizonWeeks
              )) ?>
            </p>
            <button type="button" class="btn btn-outline-primary" id="ministry-run-jobs-btn">
              <i class="fa-solid fa-play me-1"></i><?= gettext('Run background jobs now') ?>
            </button>
            <div class="form-text mt-2"><?= gettext('Tops up every schedule, sends whatever is queued and closes out finished occurrences, without waiting for the next scheduled run.') ?></div>
          </div>
          <div class="border-top pt-3 text-body-secondary" id="ministry-cron-hint">
            <i class="fa-solid fa-clock me-1"></i>
            <?= gettext('Reminders and alerts are only delivered when background jobs run. For on-time delivery, run the scheduled-task runner from cron every 15 minutes') ?> —
            <code><?= InputUtils::escapeHTML($sTimerJobsHint) ?></code>
          </div>
          <?php if ($aRecentFailures !== []): ?>
            <div class="table-responsive mt-4">
              <table class="table table-sm table-vcenter mb-0" id="ministry-failed-table">
                <thead>
                  <tr>
                    <th><?= gettext('Message') ?></th>
                    <th><?= gettext('Recipient') ?></th>
                    <th><?= gettext('Last attempt') ?></th>
                    <th><?= gettext('Error') ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($aRecentFailures as $failure): ?>
                    <tr>
                      <td><?= InputUtils::escapeHTML($failure['type']) ?></td>
                      <td><?= InputUtils::escapeHTML($failure['person']) ?></td>
                      <td><time datetime="<?= InputUtils::escapeAttribute($failure['lastAttempt']) ?>" data-format="datetime"><?= InputUtils::escapeHTML($failure['lastAttempt']) ?></time></td>
                      <td class="text-body-secondary small"><?= InputUtils::escapeHTML($failure['error']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="card mb-3" id="whatsapp">
        <div class="card-header">
          <h3 class="card-title mb-0">
            <i class="fa-brands fa-whatsapp me-2"></i><?= gettext('Avisos no WhatsApp') ?>
          </h3>
          <span class="badge ms-auto <?= $aWhatsApp['configurado'] ? 'bg-green-lt text-green' : 'bg-secondary-lt' ?>" id="whatsapp-estado">
            <?= $aWhatsApp['configurado'] ? gettext('Ligado') : gettext('Desligado') ?>
          </span>
        </div>
        <div class="card-body">
          <p class="text-body-secondary">
            <?= gettext('Os avisos de escala vão também pelo WhatsApp oficial da igreja (WhatsApp Business, da Meta), para quem aceitar no portal, em Aparelhos. A Meta cobra por mensagem enviada.') ?>
          </p>
          <p class="mb-1"><?= InputUtils::escapeHTML(sprintf(
              ngettext('%d pessoa aceitou receber pelo WhatsApp.', '%d pessoas aceitaram receber pelo WhatsApp.', $aWhatsApp['contatos']),
              $aWhatsApp['contatos']
          )) ?></p>
          <details class="mb-3" id="whatsapp-como-configurar">
            <summary><?= gettext('Como configurar') ?></summary>
            <ol class="mt-2 mb-0 small">
              <li><?= gettext('Crie a conta do WhatsApp Business no painel de desenvolvedor da Meta e registre o número da igreja.') ?></li>
              <li><?= gettext('Crie um modelo de mensagem da categoria Utilidade, em português (Brasil), com o nome abaixo e este texto:') ?>
                <pre class="mt-1 mb-1">{{1}}
{{2}}
<?= gettext('Abrir') ?>: {{3}}</pre>
              </li>
              <li><?= gettext('Quando a Meta aprovar o modelo, preencha o número e o token abaixo, ligue e envie um teste.') ?></li>
            </ol>
          </details>
          <?php if ($aWhatsApp['configurado']) : ?>
            <form method="post" action="<?= $sRootPath ?>/admin/ministry-settings/whatsapp/teste" class="row g-2 align-items-end" id="formTesteWhatsApp">
              <?= CSRFUtils::getTokenInputField() ?>
              <div class="col-12 col-sm">
                <label class="form-label" for="whatsappTelefoneTeste"><?= gettext('Enviar um teste para') ?></label>
                <input type="tel" class="form-control" id="whatsappTelefoneTeste" name="telefone" inputmode="tel" autocomplete="tel" placeholder="(11) 98765-4321" required>
              </div>
              <div class="col-12 col-sm-auto">
                <button type="submit" class="btn btn-outline-primary w-100"><i class="fa-solid fa-paper-plane me-1"></i><?= gettext('Enviar teste') ?></button>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <div id="whatsappSettingsPanel"></div>
    </div>
  </div>
</div>

<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/system-settings-panel.min.css') ?>">
<script src="<?= SystemURLs::assetVersioned('/skin/v2/system-settings-panel.min.js') ?>" nonce="<?= SystemURLs::getCSPNonce() ?>"></script>
<script src="<?= SystemURLs::assetVersioned('/skin/v2/ministries-settings.min.js') ?>" nonce="<?= SystemURLs::getCSPNonce() ?>"></script>
<script nonce="<?= SystemURLs::getCSPNonce() ?>">
$(document).ready(function () {
    new window.CRM.SettingsPanel().init({
        container: '#ministrySettingsPanel',
        title: <?= InputUtils::jsonEncodeForScript(gettext('Settings')) ?>,
        icon: 'fa-solid fa-sliders',
        headerClass: 'bg-info-lt',
        // These items deliberately carry no System Settings category, so a link
        // to that page would be a dead end.
        columns: 2,
        settings: [
            {
                name: 'iVolunteerReminderLeadHours',
                type: 'number',
                min: 0,
                max: 720,
                label: <?= InputUtils::jsonEncodeForScript(gettext('Reminder lead time (hours)')) ?>,
                tooltip: <?= InputUtils::jsonEncodeForScript(gettext('How many hours before an occurrence the reminder email is sent. Set to 0 to send no reminders at all.')) ?>
            },
            {
                name: 'iVolunteerGapAlertLeadHours',
                type: 'number',
                min: 0,
                max: 720,
                label: <?= InputUtils::jsonEncodeForScript(gettext('Unfilled-position alert lead time (hours)')) ?>,
                tooltip: <?= InputUtils::jsonEncodeForScript(gettext('How many hours before an occurrence its coordinators are told about positions still unfilled. Set to 0 to send no such alerts; reminders are not affected.')) ?>
            },
            {
                name: 'sVolunteerGapAlertBatchTime',
                type: 'time',
                label: <?= InputUtils::jsonEncodeForScript(gettext('Daily unfilled-position email time')) ?>,
                tooltip: <?= InputUtils::jsonEncodeForScript(gettext('Once a day at this time (church time zone), coordinators get one email listing the unfilled positions that start within the alert lead time plus 24 hours. A gap that opens later in the day is sent on its own.')) ?>
            },
            {
                name: 'iVolunteerSchedulingHorizonWeeks',
                type: 'number',
                min: <?= (int) $iMinHorizonWeeks ?>,
                max: <?= (int) $iMaxHorizonWeeks ?>,
                label: <?= InputUtils::jsonEncodeForScript(gettext('Scheduling horizon (weeks)')) ?>,
                tooltip: <?= InputUtils::jsonEncodeForScript(gettext('How far ahead occurrences are created for the events each schedule follows. A daily background job keeps every schedule filled up to this point.')) ?>
            },
            {
                name: 'iVolunteerDefaultEventTypeId',
                type: 'choice',
                label: <?= InputUtils::jsonEncodeForScript(gettext('Default event type for ministry events')) ?>,
                tooltip: <?= InputUtils::jsonEncodeForScript(gettext('The type a new event on a ministry\'s Calendar tab starts with. It can still be changed for each event, for example for a class that needs headcount categories.')) ?>,
                choices: <?= InputUtils::jsonEncodeForScript($aEventTypeChoices) ?>
            }
        ],
        onSave: function () {
            // The page reads these settings server-side, so a saved change needs a fresh page.
            setTimeout(function () { window.location.reload(); }, 1500);
        }
    });
    new window.CRM.SettingsPanel().init({
        container: '#whatsappSettingsPanel',
        title: <?= InputUtils::jsonEncodeForScript(gettext('Conta do WhatsApp')) ?>,
        icon: 'fa-brands fa-whatsapp',
        headerClass: 'bg-green-lt',
        columns: 1,
        settings: [
            { name: 'bWhatsAppAtivo', type: 'boolean', label: <?= InputUtils::jsonEncodeForScript(gettext('Enviar avisos pelo WhatsApp')) ?> },
            { name: 'sWhatsAppNumeroId', type: 'text', label: <?= InputUtils::jsonEncodeForScript(gettext('ID do número')) ?>, dependsOn: 'bWhatsAppAtivo' },
            { name: 'sWhatsAppToken', type: 'password', label: <?= InputUtils::jsonEncodeForScript(gettext('Token de acesso')) ?>, dependsOn: 'bWhatsAppAtivo' },
            { name: 'sWhatsAppModelo', type: 'text', label: <?= InputUtils::jsonEncodeForScript(gettext('Nome do modelo')) ?>, dependsOn: 'bWhatsAppAtivo' },
            { name: 'sWhatsAppIdioma', type: 'text', label: <?= InputUtils::jsonEncodeForScript(gettext('Idioma do modelo')) ?>, dependsOn: 'bWhatsAppAtivo' }
        ],
        onSave: function () {
            setTimeout(function () { window.location.reload(); }, 1500);
        }
    });
});
</script>

<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
