<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$e = static fn (string $texto): string => InputUtils::escapeHTML($texto);
$a = static fn (string $texto): string => InputUtils::escapeAttribute($texto);
$base = $sRootPath . '/v2/onboarding';
$indice = array_search($passo, $passos, true);
?>

<div class="container-xl px-0" id="onboarding" data-passo="<?= $a($passo) ?>">
    <ol class="steps steps-counter mb-4" id="onboardingPassos">
        <?php foreach ($passos as $i => $chave) : ?>
        <li class="step-item<?= $chave === $passo ? ' active' : '' ?>"<?= $chave === $passo ? ' aria-current="step"' : '' ?>>
            <a href="<?= $a($base . '/' . $chave) ?>" class="text-reset" data-passo-link="<?= $a($chave) ?>">
                <?= $e($titulos[$chave]) ?>
                <?php if ($situacao[$chave] && $chave !== $passo) : ?>
                <i class="fa-solid fa-circle-check text-success ms-1" aria-hidden="true"></i><span class="visually-hidden"><?= gettext('(pronto)') ?></span>
                <?php endif; ?>
            </a>
        </li>
        <?php endforeach; ?>
    </ol>

    <?php if ($erros !== []) : ?>
    <div class="alert alert-danger" role="alert" id="onboardingErros">
        <ul class="mb-0">
            <?php foreach ($erros as $erro) : ?>
            <li><?= $e($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="post" action="<?= $a($base . '/' . $passo) ?>" id="onboardingForm"<?= $passo === 'igreja' ? ' enctype="multipart/form-data"' : '' ?>>
        <?= CSRFUtils::getTokenInputField() ?>
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="text-body-secondary small"><?= $e(sprintf(gettext('Passo %1$d de %2$d'), (int) $indice + 1, count($passos))) ?></div>
                    <h3 class="card-title"><?= $e($titulos[$passo]) ?></h3>
                </div>
            </div>
            <div class="card-body">
                <?php require __DIR__ . '/_' . $passo . '.php'; ?>
            </div>
            <div class="card-footer d-flex flex-wrap align-items-center gap-2">
                <?php if ($anterior !== null) : ?>
                <a class="btn" href="<?= $a($base . '/' . $anterior) ?>" id="onboardingVoltar">
                    <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i><?= gettext('Voltar') ?>
                </a>
                <?php endif; ?>
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <?php if ($proximo !== null) : ?>
                    <a class="btn btn-ghost-secondary" href="<?= $a($base . '/' . $proximo) ?>" id="onboardingPular"><?= gettext('Pular este passo') ?></a>
                    <button type="submit" class="btn btn-primary" id="onboardingSalvar">
                        <?= gettext('Salvar e continuar') ?><i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                    </button>
                    <?php else : ?>
                    <button type="submit" class="btn btn-ghost-secondary" form="onboardingConcluir" id="onboardingPular"><?= gettext('Pular e concluir') ?></button>
                    <button type="submit" class="btn btn-primary" id="onboardingSalvar">
                        <i class="fa-solid fa-check me-1" aria-hidden="true"></i><?= gettext('Salvar e concluir') ?>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </form>

    <form method="post" action="<?= $a($base . '/concluir') ?>" id="onboardingConcluir" class="d-flex flex-wrap align-items-center gap-2 mt-3">
        <?= CSRFUtils::getTokenInputField() ?>
        <a href="<?= $a($sRootPath . '/v2/painel') ?>" class="btn btn-link px-0" id="onboardingDepois"><?= gettext('Terminar depois') ?></a>
        <span class="text-body-secondary small"><?= gettext('Até concluir, o assistente fica no topo do painel.') ?></span>
        <?php if ($proximo !== null) : ?>
        <button type="submit" class="btn btn-link ms-auto" id="onboardingNaoMostrar"><?= gettext('Já configurei tudo, não mostrar mais') ?></button>
        <?php endif; ?>
    </form>
</div>

<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
