<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Atendimento $atendimento */
/** @var string $nome */
/** @var array<int, string> $pastores */
/** @var array<string, mixed> $dados */
/** @var array<string, string> $erros */
/** @var ?string $conflito */
/** @var list<array{anotacao: \ChurchCRM\model\ChurchCRM\AnotacaoPastoral, autor: string, minha: bool}> $anotacoes */
/** @var array<string, string> $tipos */
/** @var array<string, string> $situacoes */
/** @var int $usuarioId */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/gabinete/' . (int) $atendimento->getId();
$status = (string) $atendimento->getStatus();
$inicio = $atendimento->getInicio();
$pastor = $pastores[(int) $atendimento->getPastorId()] ?? '';
$cores = ['solicitado' => 'bg-warning-lt', 'agendado' => 'bg-primary-lt', 'realizado' => 'bg-success-lt', 'faltou' => 'bg-orange-lt', 'cancelado' => 'bg-secondary-lt'];
if ($dados === []) {
    $dados = [
        'data' => $inicio?->format('Y-m-d') ?? '',
        'hora' => $inicio?->format('H:i') ?? '',
        'duracao' => (string) $atendimento->getDuracao(),
        'pastor' => (string) ($atendimento->getPastorId() ?? $usuarioId),
        'tipo' => (string) $atendimento->getTipo(),
        'local' => (string) $atendimento->getLocal(),
    ];
}
$acaoAnotar = $base . '/anotar';
$botaoStatus = static function (string $acao, string $rotulo, string $classe, string $confirmar = '') use ($base): void {
    ?>
    <form method="post" action="<?= $base ?>/<?= $acao ?>"<?= $confirmar !== '' ? ' data-confirm="' . InputUtils::escapeAttribute($confirmar) . '"' : '' ?>>
        <?= CSRFUtils::getTokenInputField() ?>
        <button type="submit" class="btn <?= $classe ?> w-100"><?= $rotulo ?></button>
    </form>
    <?php
};
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-gabinete.min.css') ?>">

<div class="row row-cards" id="gabineteAtendimento">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge <?= $cores[$status] ?? '' ?>"><?= $situacoes[$status] ?? '' ?></span>
                    <span class="badge bg-secondary-lt"><?= $tipos[(string) $atendimento->getTipo()] ?? '' ?></span>
                    <?php if ($atendimento->getOrigem() === 'portal') : ?><span class="badge bg-secondary-lt"><i class="fa-solid fa-mobile-screen me-1"></i><?= gettext('Pedido pelo portal') ?></span><?php endif; ?>
                </div>
                <dl class="row mb-0">
                    <?php if ($inicio !== null) : ?>
                        <dt class="col-5"><?= gettext('Quando') ?></dt>
                        <dd class="col-7"><?= $inicio->format('d/m/Y') ?>, <?= $inicio->format('H:i') ?>–<?= $inicio->modify('+' . (int) $atendimento->getDuracao() . ' minutes')->format('H:i') ?></dd>
                    <?php endif; ?>
                    <?php if ($pastor !== '') : ?>
                        <dt class="col-5"><?= gettext('Quem atende') ?></dt>
                        <dd class="col-7"><?= InputUtils::escapeHTML($pastor) ?></dd>
                    <?php endif; ?>
                    <?php if ((string) $atendimento->getLocal() !== '') : ?>
                        <dt class="col-5"><?= gettext('Local') ?></dt>
                        <dd class="col-7"><?= InputUtils::escapeHTML((string) $atendimento->getLocal()) ?></dd>
                    <?php endif; ?>
                    <?php if ((string) $atendimento->getPreferencia() !== '') : ?>
                        <dt class="col-5"><?= gettext('Pode em') ?></dt>
                        <dd class="col-7"><?= InputUtils::escapeHTML((string) $atendimento->getPreferencia()) ?></dd>
                    <?php endif; ?>
                    <?php if ((string) $atendimento->getContato() !== '') : ?>
                        <dt class="col-5"><?= gettext('Contato') ?></dt>
                        <dd class="col-7"><?= InputUtils::escapeHTML((string) $atendimento->getContato()) ?></dd>
                    <?php endif; ?>
                    <?php if ((string) $atendimento->getMotivo() !== '') : ?>
                        <dt class="col-12"><?= gettext('Assunto') ?></dt>
                        <dd class="col-12 gabinete-nota-texto"><?= InputUtils::escapeHTML((string) $atendimento->getMotivo()) ?></dd>
                    <?php endif; ?>
                </dl>
                <?php if ($atendimento->getPessoaId() !== null) : ?>
                    <div class="d-flex flex-wrap gap-3 mt-2 small">
                        <a href="<?= $raiz ?>/v2/gabinete/pessoa/<?= (int) $atendimento->getPessoaId() ?>"><i class="fa-solid fa-clock-rotate-left me-1"></i><?= gettext('Histórico no gabinete') ?></a>
                        <a href="<?= $raiz ?>/PersonView.php?PersonID=<?= (int) $atendimento->getPessoaId() ?>"><i class="fa-solid fa-user me-1"></i><?= gettext('Ver cadastro') ?></a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($status === 'agendado') : ?>
            <div class="row g-2 mb-3">
                <div class="col-6"><?php $botaoStatus('realizado', gettext('Realizado'), 'btn-success'); ?></div>
                <div class="col-6"><?php $botaoStatus('faltou', gettext('Não compareceu'), 'btn-outline-warning'); ?></div>
                <div class="col-12"><?php $botaoStatus('cancelado', gettext('Cancelar atendimento'), 'btn-outline-danger', gettext('Cancelar este atendimento?')); ?></div>
            </div>
        <?php elseif ($status === 'solicitado') : ?>
            <div class="mb-3"><?php $botaoStatus('cancelado', gettext('Recusar o pedido'), 'btn-outline-danger', gettext('Recusar este pedido de atendimento? Fale com a pessoa antes.')); ?></div>
        <?php elseif (in_array($status, ['realizado', 'faltou'], true)) : ?>
            <div class="mb-3"><?php $botaoStatus('agendado', gettext('Voltar para agendado'), 'btn-outline-secondary'); ?></div>
        <?php endif; ?>

        <?php if (in_array($status, ['solicitado', 'agendado', 'cancelado', 'faltou'], true)) : ?>
            <form method="post" action="<?= $base ?>/marcar" class="card" id="gabineteMarcar">
                <?= CSRFUtils::getTokenInputField() ?>
                <div class="card-header">
                    <h3 class="card-title"><?= $status === 'solicitado' ? gettext('Marcar horário') : ($status === 'agendado' ? gettext('Remarcar') : gettext('Marcar de novo')) ?></h3>
                </div>
                <div class="card-body">
                    <?php $estreito = true; require __DIR__ . '/_horario.php'; ?>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary"><?= gettext('Salvar horário') ?></button>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <div class="col-lg-7">
        <?php require __DIR__ . '/_anotacoes.php'; ?>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-gabinete.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
