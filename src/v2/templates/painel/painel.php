<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$dashboardSwitchActive = 'painel';
include SystemURLs::getDocumentRoot() . '/Include/partials/dashboard-switch.php';

$iniciais = static function (string $nome): string {
    $partes = preg_split('/\s+/', trim($nome)) ?: [];
    $primeira = $partes[0] ?? '';
    $ultima = count($partes) > 1 ? $partes[count($partes) - 1] : '';

    return mb_strtoupper(mb_substr($primeira, 0, 1) . mb_substr($ultima, 0, 1));
};
?>

<?php if (count($papeis) > 1) : ?>
<div class="mb-3 overflow-auto">
    <div class="btn-group" role="group" id="painelPapeis" aria-label="<?= InputUtils::escapeAttribute(gettext('Ver o painel como')) ?>">
        <?php foreach ($papeis as $chave => $rotulo) : ?>
            <a href="<?= InputUtils::escapeAttribute($sRootPath . '/v2/painel?papel=' . $chave) ?>"
               class="btn<?= $chave === $papel ? ' btn-primary active' : '' ?>"
               data-papel="<?= InputUtils::escapeAttribute($chave) ?>"<?= $chave === $papel ? ' aria-current="page"' : '' ?>>
                <?= InputUtils::escapeHTML($rotulo) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($primeirosPassos)) : ?>
<div class="card mb-3" id="painelPrimeirosPassos">
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <div class="flex-fill">
            <div class="fw-bold"><?= gettext("Primeiros passos") ?> · <?= (int) $primeirosPassos["progresso"] ?>%</div>
            <div class="progress my-2">
                <div class="progress-bar" role="progressbar" style="width: <?= (int) $primeirosPassos["progresso"] ?>%"
                     aria-valuenow="<?= (int) $primeirosPassos["progresso"] ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <?php if ($primeirosPassos["proximo"] !== null) : ?>
                <div class="text-body-secondary"><?= gettext("Próximo passo:") ?> <?= InputUtils::escapeHTML($primeirosPassos["proximo"]["titulo"]) ?></div>
            <?php endif; ?>
        </div>
        <a class="btn btn-primary" href="<?= InputUtils::escapeAttribute($sRootPath . "/admin/primeiros-passos") ?>"><?= gettext("Continuar configuração") ?></a>
    </div>
</div>
<?php endif; ?>

<div class="row row-cards g-2 mb-3" id="painelIndicadores">
    <?php foreach ($painel['indicadores'] as $indicador) : ?>
        <div class="col-6 col-lg-3">
            <?php $tag = $indicador['url'] !== null ? 'a' : 'div'; ?>
            <<?= $tag ?> class="card card-sm h-100<?= $tag === 'a' ? ' text-decoration-none' : '' ?>"<?= $tag === 'a' ? ' href="' . InputUtils::escapeAttribute($indicador['url']) . '"' : '' ?>>
                <div class="card-body">
                    <div class="text-body-secondary small"><?= InputUtils::escapeHTML($indicador['rotulo']) ?></div>
                    <div class="h1 mb-0 text-body"><?= InputUtils::escapeHTML($indicador['valor']) ?></div>
                    <div class="text-body-secondary small"><?= InputUtils::escapeHTML($indicador['nota']) ?></div>
                </div>
            </<?= $tag ?>>
        </div>
    <?php endforeach; ?>
</div>

<?php
$cartoes = [];
?>
    <?php if ($painel['escalas'] !== null) : ?>
    <?php ob_start(); ?>
        <div class="card" id="painelEscalas">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Próximas escalas') ?></h3>
                <div class="card-actions">
                    <a href="<?= $sRootPath ?>/ministries/dashboard"><?= gettext('Ver ministérios') ?></a>
                </div>
            </div>
            <?php if ($painel['escalas'] === []) : ?>
                <div class="card-body text-body-secondary"><?= gettext('Nenhuma escala nos próximos dias.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($painel['escalas'] as $escala) : ?>
                        <div class="list-group-item">
                            <div class="row align-items-center g-2">
                                <div class="col-auto text-center">
                                    <div class="small fw-bold text-body-secondary"><?= InputUtils::escapeHTML($escala['dia']) ?></div>
                                    <div class="fw-medium"><?= InputUtils::escapeHTML($escala['data']) ?></div>
                                </div>
                                <div class="col text-truncate">
                                    <div class="fw-medium text-truncate"><?= InputUtils::escapeHTML($escala['nome']) ?></div>
                                    <div class="text-body-secondary small text-truncate"><?= InputUtils::escapeHTML($escala['ministerio']) ?></div>
                                </div>
                                <div class="col-auto">
                                    <?php if ($escala['vagas'] > 0) : ?>
                                        <span class="badge bg-warning-lt"><?= InputUtils::escapeHTML(sprintf(ngettext('%d vaga', '%d vagas', $escala['vagas']), $escala['vagas'])) ?></span>
                                    <?php elseif ($escala['pendentes'] > 0) : ?>
                                        <span class="badge bg-info-lt"><?= InputUtils::escapeHTML(sprintf(ngettext('%d aguardando', '%d aguardando', $escala['pendentes']), $escala['pendentes'])) ?></span>
                                    <?php else : ?>
                                        <span class="badge bg-success-lt"><?= gettext('Completa') ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php $cartoes[] = ['escalas', ob_get_clean()]; ?>
    <?php endif; ?>

    <?php if ($painel['vagas'] !== null) : ?>
    <?php ob_start(); ?>
        <div class="card" id="painelVagas">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Vagas abertas') ?></h3>
            </div>
            <?php if ($painel['vagas'] === []) : ?>
                <div class="card-body text-body-secondary"><?= gettext('Todas as funções estão preenchidas.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($painel['vagas'] as $vaga) : ?>
                        <div class="list-group-item d-flex align-items-center gap-2">
                            <div class="flex-grow-1 text-truncate">
                                <div class="fw-medium text-truncate"><?= InputUtils::escapeHTML($vaga['funcao']) ?></div>
                                <div class="text-body-secondary small text-truncate"><?= InputUtils::escapeHTML($vaga['escala'] . ' · ' . $vaga['data']) ?></div>
                            </div>
                            <span class="badge bg-warning-lt"><?= InputUtils::escapeHTML(sprintf(ngettext('falta %d', 'faltam %d', $vaga['faltam']), $vaga['faltam'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php $cartoes[] = ['vagas', ob_get_clean()]; ?>
    <?php endif; ?>

    <?php if ($painel['recusas'] !== null) : ?>
    <?php ob_start(); ?>
        <div class="card" id="painelRecusas">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Recusas recentes') ?></h3>
            </div>
            <?php if ($painel['recusas'] === []) : ?>
                <div class="card-body text-body-secondary"><?= gettext('Ninguém recusou convite nos últimos 30 dias.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($painel['recusas'] as $recusa) : ?>
                        <a href="<?= InputUtils::escapeAttribute($recusa['url']) ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                            <span class="avatar avatar-sm rounded-circle"><?= InputUtils::escapeHTML($iniciais($recusa['nome'])) ?></span>
                            <span class="flex-grow-1 text-truncate">
                                <span class="d-block fw-medium text-truncate"><?= InputUtils::escapeHTML($recusa['nome']) ?></span>
                                <span class="d-block text-body-secondary small text-truncate"><?= InputUtils::escapeHTML($recusa['nota']) ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php $cartoes[] = ['recusas', ob_get_clean()]; ?>
    <?php endif; ?>

    <?php if ($painel['carga'] !== null) : ?>
    <?php ob_start(); ?>
        <div class="card" id="painelCarga">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Mais escalados no mês') ?></h3>
            </div>
            <?php if ($painel['carga'] === []) : ?>
                <div class="card-body text-body-secondary"><?= gettext('Ninguém escalado neste mês.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($painel['carga'] as $voluntario) : ?>
                        <a href="<?= InputUtils::escapeAttribute($voluntario['url']) ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                            <span class="avatar avatar-sm rounded-circle"><?= InputUtils::escapeHTML($iniciais($voluntario['nome'])) ?></span>
                            <span class="flex-grow-1 text-truncate fw-medium"><?= InputUtils::escapeHTML($voluntario['nome']) ?></span>
                            <span class="badge bg-secondary-lt text-nowrap"><?= InputUtils::escapeHTML(sprintf(ngettext('%d escala', '%d escalas', $voluntario['escalas']), $voluntario['escalas'])) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php $cartoes[] = ['carga', ob_get_clean()]; ?>
    <?php endif; ?>

    <?php if ($painel['pessoas'] !== null) : ?>
    <?php ob_start(); ?>
        <div class="card" id="painelPessoas">
            <div class="card-header">
                <h3 class="card-title"><?= InputUtils::escapeHTML($painel['pessoas']['titulo']) ?></h3>
                <div class="card-actions">
                    <a href="<?= InputUtils::escapeAttribute($painel['pessoas']['url']) ?>"><?= gettext('Ver todos') ?></a>
                </div>
            </div>
            <?php if ($painel['pessoas']['itens'] === []) : ?>
                <div class="card-body text-body-secondary"><?= InputUtils::escapeHTML($painel['pessoas']['vazio']) ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($painel['pessoas']['itens'] as $pessoa) : ?>
                        <a href="<?= InputUtils::escapeAttribute($pessoa['url']) ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                            <span class="avatar avatar-sm rounded-circle"><?= InputUtils::escapeHTML($iniciais($pessoa['nome'])) ?></span>
                            <span class="flex-grow-1 text-truncate">
                                <span class="d-block fw-medium text-truncate"><?= InputUtils::escapeHTML($pessoa['nome']) ?></span>
                                <span class="d-block text-body-secondary small"><?= InputUtils::escapeHTML($pessoa['nota']) ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php $cartoes[] = ['pessoas', ob_get_clean()]; ?>
    <?php endif; ?>

    <?php if ($painel['aniversarios'] !== null) : ?>
    <?php ob_start(); ?>
        <div class="card" id="painelAniversarios">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Aniversários da semana') ?></h3>
            </div>
            <?php if ($painel['aniversarios'] === []) : ?>
                <div class="card-body text-body-secondary"><?= gettext('Nenhum aniversário nos próximos 7 dias.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($painel['aniversarios'] as $aniversario) : ?>
                        <a href="<?= InputUtils::escapeAttribute($aniversario['url']) ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                            <i class="fa-solid fa-cake-candles text-body-secondary"></i>
                            <span class="flex-grow-1 text-truncate"><?= InputUtils::escapeHTML($aniversario['nome']) ?></span>
                            <span class="text-body-secondary small text-nowrap"><?= InputUtils::escapeHTML($aniversario['quando']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php $cartoes[] = ['aniversarios', ob_get_clean()]; ?>
    <?php endif; ?>

    <?php if ($painel['depositos'] !== null) : ?>
    <?php ob_start(); ?>
        <div class="card" id="painelDepositos">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Depósitos recentes') ?></h3>
                <div class="card-actions">
                    <a href="<?= $sRootPath ?>/finance/deposit/search"><?= gettext('Ver todos') ?></a>
                </div>
            </div>
            <?php if ($painel['depositos'] === []) : ?>
                <div class="card-body text-body-secondary"><?= gettext('Nenhum depósito registrado.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($painel['depositos'] as $deposito) : ?>
                        <a href="<?= InputUtils::escapeAttribute($deposito['url']) ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                            <span class="flex-grow-1 text-truncate">
                                <span class="d-block fw-medium text-truncate"><?= InputUtils::escapeHTML($deposito['nome']) ?></span>
                                <span class="d-block text-body-secondary small"><?= InputUtils::escapeHTML($deposito['data']) ?></span>
                            </span>
                            <span class="fw-medium text-nowrap"><?= InputUtils::escapeHTML($deposito['total']) ?></span>
                            <?php if ($deposito['aberto']) : ?>
                                <span class="badge bg-warning-lt"><?= gettext('Aberto') ?></span>
                            <?php else : ?>
                                <span class="badge bg-secondary-lt"><?= gettext('Fechado') ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php $cartoes[] = ['depositos', ob_get_clean()]; ?>
    <?php endif; ?>
<?php
$lateral = ['vagas', 'carga', 'aniversarios'];
if ($painel['escalas'] !== null) {
    $lateral[] = 'pessoas';
}
$principal = array_filter($cartoes, static fn (array $c): bool => !in_array($c[0], $lateral, true));
$aoLado = array_filter($cartoes, static fn (array $c): bool => in_array($c[0], $lateral, true));
?>
<div class="row g-3">
    <div class="col-12<?= $aoLado !== [] ? ' col-lg-7' : '' ?> d-flex flex-column gap-3">
        <?php foreach ($principal as [, $html]) : ?>
            <?= $html ?>
        <?php endforeach; ?>
    </div>
    <?php if ($aoLado !== []) : ?>
    <div class="col-12 col-lg-5 d-flex flex-column gap-3">
        <?php foreach ($aoLado as [, $html]) : ?>
            <?= $html ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
