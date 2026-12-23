<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$dashboardSwitchActive = 'painel';
include SystemURLs::getDocumentRoot() . '/Include/partials/dashboard-switch.php';

$e = static fn (string $texto): string => InputUtils::escapeHTML($texto);
$a = static fn (string $texto): string => InputUtils::escapeAttribute($texto);

$controles = static function (array $cartao) use ($a): string {
    $titulo = $cartao['titulo'];

    return '<div class="sara-painel-controles" hidden>'
        . '<span class="sara-painel-alca" title="' . $a(gettext('Arraste para mudar a ordem')) . '" aria-hidden="true"><i class="fa-solid fa-grip-vertical"></i></span>'
        . '<button type="button" class="btn btn-sm btn-ghost-secondary btn-icon" data-mover="-1" aria-label="' . $a(sprintf(gettext('Mover %s para antes'), $titulo)) . '"><i class="fa-solid fa-arrow-left"></i></button>'
        . '<button type="button" class="btn btn-sm btn-ghost-secondary btn-icon" data-mover="1" aria-label="' . $a(sprintf(gettext('Mover %s para depois'), $titulo)) . '"><i class="fa-solid fa-arrow-right"></i></button>'
        . '<button type="button" class="btn btn-sm btn-ghost-secondary btn-icon" data-ocultar aria-label="' . $a(sprintf(gettext('Ocultar %s'), $titulo)) . '"><i class="fa-solid fa-eye-slash"></i></button>'
        . '</div>';
};
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-painel.min.css') ?>">

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <?php if (count($papeis) > 1) : ?>
    <div class="overflow-auto">
        <div class="btn-group" role="group" id="painelPapeis" aria-label="<?= $a(gettext('Ver o painel como')) ?>">
            <?php foreach ($papeis as $chave => $rotulo) : ?>
                <a href="<?= $a($sRootPath . '/v2/painel?papel=' . $chave) ?>"
                   class="btn<?= $chave === $papel ? ' btn-primary active' : '' ?>"
                   data-papel="<?= $a($chave) ?>"<?= $chave === $papel ? ' aria-current="page"' : '' ?>>
                    <?= $e($rotulo) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <div class="ms-auto d-flex gap-2">
        <button type="button" class="btn" id="painelRestaurar"<?= $personalizado ? '' : ' hidden' ?>>
            <i class="fa-solid fa-rotate-left me-1"></i><?= gettext('Restaurar padrão') ?>
        </button>
        <button type="button" class="btn" id="painelPersonalizar" aria-pressed="false" aria-controls="painelCartoes">
            <i class="fa-solid fa-sliders me-1"></i><span data-rotulo><?= gettext('Personalizar') ?></span>
        </button>
    </div>
</div>

<?php if (!empty($onboardingPendente)) : ?>
<div class="card bg-primary-lt mb-3" id="painelOnboarding">
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <div class="flex-fill">
            <div class="fw-bold"><?= gettext("Configuração inicial") ?></div>
            <div class="text-body-secondary"><?= gettext("Dados da igreja, cultos, pastor titular, e-mail e cores, em cinco passos.") ?></div>
        </div>
        <a class="btn btn-primary" href="<?= $a($sRootPath . "/v2/onboarding") ?>"><?= gettext("Abrir o assistente") ?></a>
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
                <div class="text-body-secondary"><?= gettext("Próximo passo:") ?> <?= $e($primeirosPassos["proximo"]["titulo"]) ?></div>
            <?php endif; ?>
        </div>
        <a class="btn btn-primary" href="<?= $a($sRootPath . "/admin/primeiros-passos") ?>"><?= gettext("Continuar configuração") ?></a>
    </div>
</div>
<?php endif; ?>

<div class="alert alert-info mb-3" id="painelAjuda" hidden>
    <div class="fw-medium"><?= gettext('Arraste os cartões para mudar a ordem, ou use as setas.') ?></div>
    <div class="small"><?= gettext('A ordem fica salva na sua conta, só para este papel. Os cartões ocultos voltam pela lista abaixo.') ?></div>
    <div class="d-flex flex-wrap gap-2 mt-2" id="painelOcultos" aria-label="<?= $a(gettext('Cartões ocultos')) ?>">
        <?php foreach ($ocultos as $oculto) : ?>
            <button type="button" class="btn btn-sm" data-mostrar="<?= $a($oculto['codigo']) ?>">
                <i class="fa-solid fa-eye me-1"></i><?= $e($oculto['titulo']) ?>
            </button>
        <?php endforeach; ?>
    </div>
</div>

<div class="row row-cards g-3" id="painelCartoes" data-papel="<?= $a($papel) ?>">
    <?php if ($cartoes === []) : ?>
        <div class="col-12" id="painelVazio">
            <div class="card card-body text-body-secondary"><?= gettext('Todos os cartões estão ocultos. Clique em Personalizar para mostrar algum.') ?></div>
        </div>
    <?php endif; ?>
    <?php foreach ($cartoes as $cartao) : ?>
        <?php if ($cartao['tipo'] === 'indicador') : ?>
            <div class="col-6 col-md-4 col-xl-3 sara-painel-cartao" data-codigo="<?= $a($cartao['codigo']) ?>" data-titulo="<?= $a($cartao['titulo']) ?>">
                <?php $tag = $cartao['url'] !== null ? 'a' : 'div'; ?>
                <<?= $tag ?> id="<?= $a($cartao['id']) ?>" class="card card-sm h-100 sara-painel-indicador<?= $tag === 'a' ? ' text-decoration-none' : '' ?>"<?= $tag === 'a' ? ' href="' . $a($cartao['url']) . '"' : '' ?>>
                    <div class="card-body">
                        <div class="text-body-secondary small"><?= $e($cartao['titulo']) ?></div>
                        <div class="d-flex align-items-baseline gap-2">
                            <div class="h1 mb-0 <?= $cartao['alerta'] ? 'text-danger' : 'text-body' ?>"><?= $e($cartao['valor']) ?></div>
                            <?php if ($cartao['variacao'] !== null) : ?>
                                <?php $sobe = $cartao['variacao'] >= 0; ?>
                                <span class="small fw-medium <?= $sobe ? 'text-success' : 'text-danger' ?>">
                                    <i class="fa-solid <?= $sobe ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' ?>" aria-hidden="true"></i>
                                    <?= $e(sprintf(gettext('%s%% sobre os 30 dias anteriores'), ($sobe ? '+' : '') . str_replace('.', ',', (string) $cartao['variacao']))) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="text-body-secondary small"><?= $e($cartao['nota']) ?></div>
                    </div>
                </<?= $tag ?>>
                <?= $controles($cartao) ?>
            </div>
        <?php else : ?>
            <div class="col-12 col-lg-6 sara-painel-cartao" data-codigo="<?= $a($cartao['codigo']) ?>" data-titulo="<?= $a($cartao['titulo']) ?>">
                <div class="card h-100" id="<?= $a($cartao['id']) ?>">
                    <div class="card-header">
                        <h3 class="card-title"><?= $e($cartao['titulo']) ?></h3>
                        <?php if ($cartao['link'] !== null) : ?>
                            <div class="card-actions">
                                <a href="<?= $a($cartao['link']['url']) ?>"><?= $e($cartao['link']['texto']) ?></a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if ($cartao['tipo'] === 'barras') : ?>
                        <?php if ($cartao['barras'] === []) : ?>
                            <div class="card-body text-body-secondary"><?= $e($cartao['vazio']) ?></div>
                        <?php else : ?>
                            <?php $maximo = max(array_map(static fn (array $b): float => (float) $b['valor'], $cartao['barras'])) ?: 1.0; ?>
                            <div class="card-body">
                                <dl class="sara-painel-barras mb-2">
                                    <?php foreach ($cartao['barras'] as $barra) : ?>
                                        <dt class="text-truncate"><?= $e($barra['rotulo']) ?></dt>
                                        <dd>
                                            <span class="progress progress-sm flex-fill" aria-hidden="true">
                                                <span class="progress-bar" style="width: <?= (int) round(100 * (float) $barra['valor'] / $maximo) ?>%"></span>
                                            </span>
                                            <span class="text-nowrap fw-medium"><?= $e($barra['texto']) ?></span>
                                        </dd>
                                    <?php endforeach; ?>
                                </dl>
                                <div class="text-body-secondary small"><?= $e($cartao['nota']) ?></div>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($cartao['itens'] === []) : ?>
                        <div class="card-body text-body-secondary"><?= $e($cartao['vazio']) ?></div>
                    <?php else : ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($cartao['itens'] as $item) : ?>
                                <?php $temLink = isset($item['url']); ?>
                                <<?= $temLink ? 'a href="' . $a($item['url']) . '"' : 'div' ?> class="list-group-item<?= $temLink ? ' list-group-item-action' : '' ?> d-flex align-items-center gap-2">
                                    <?php if (isset($item['data'])) : ?>
                                        <span class="text-center flex-shrink-0 sara-painel-data">
                                            <span class="d-block small fw-bold text-body-secondary"><?= $e($item['data']['dia']) ?></span>
                                            <span class="d-block fw-medium"><?= $e($item['data']['data']) ?></span>
                                        </span>
                                    <?php elseif (isset($item['avatar'])) : ?>
                                        <span class="avatar avatar-sm rounded-circle flex-shrink-0"><?= $e($item['avatar']) ?></span>
                                    <?php elseif (isset($item['icone'])) : ?>
                                        <i class="fa-solid <?= $a($item['icone']) ?> text-body-secondary flex-shrink-0" aria-hidden="true"></i>
                                    <?php endif; ?>
                                    <span class="flex-grow-1 text-truncate">
                                        <span class="d-block fw-medium text-truncate"><?= $e($item['texto']) ?></span>
                                        <?php if (($item['nota'] ?? '') !== '') : ?>
                                            <span class="d-block text-body-secondary small text-truncate"><?= $e($item['nota']) ?></span>
                                        <?php endif; ?>
                                    </span>
                                    <?php if (isset($item['valor'])) : ?>
                                        <span class="fw-medium text-nowrap"><?= $e($item['valor']) ?></span>
                                    <?php endif; ?>
                                    <?php if (isset($item['selo'])) : ?>
                                        <span class="badge bg-<?= $a($item['selo']['cor']) ?>-lt text-nowrap"><?= $e($item['selo']['texto']) ?></span>
                                    <?php endif; ?>
                                </<?= $temLink ? 'a' : 'div' ?>>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?= $controles($cartao) ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-painel.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
