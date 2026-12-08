<?php

use ChurchCRM\Bootstrapper;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Event $evento */
/** @var list<\ChurchCRM\model\ChurchCRM\CheckinInfantil> $criancas */
/** @var string $codigo */
/** @var string $formato */

// Página sem o painel em volta: é o que vai para a impressora de etiquetas.
require_once SystemURLs::getDocumentRoot() . '/Include/Header-Security.php';

$localeInfo = Bootstrapper::getCurrentLocale();
$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/infantil/' . (int) $evento->getId();
$data = $criancas[0]->getEntradaEm()?->format('d/m/Y H:i') ?? '';
$titulo = (string) $evento->getTitle();
?>
<!DOCTYPE html>
<html lang="<?= InputUtils::escapeAttribute($localeInfo->getLanguageCode()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= gettext('Etiquetas') ?> <?= InputUtils::escapeHTML($codigo) ?></title>
    <?php require SystemURLs::getDocumentRoot() . '/Include/partials/head-assets.php'; ?>
    <link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-infantil.min.css') ?>">
</head>
<body class="bg-white infantil-etiquetas formato-<?= $formato ?>">
    <main class="container-fluid py-3" id="infantilEtiquetas" data-imprimir="1">
        <div class="d-print-none d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <a class="btn btn-outline-secondary" href="<?= $base ?>"><i class="fa-solid fa-arrow-left me-1"></i><?= gettext('Voltar à recepção') ?></a>
            <div class="btn-list">
                <a class="btn btn-outline-secondary<?= $formato === 'etiqueta' ? ' active' : '' ?>" href="?formato=etiqueta"><?= gettext('Etiqueta 62 × 40 mm') ?></a>
                <a class="btn btn-outline-secondary<?= $formato === 'a4' ? ' active' : '' ?>" href="?formato=a4"><?= gettext('Folha A4') ?></a>
                <button type="button" class="btn btn-primary" id="infantilImprimir"><i class="fa-solid fa-print me-1"></i><?= gettext('Imprimir') ?></button>
            </div>
        </div>

        <div class="etiquetas">
            <?php foreach ($criancas as $checkin) : ?>
                <section class="etiqueta etiqueta-crianca">
                    <div class="etiqueta-topo"><span><?= InputUtils::escapeHTML($titulo) ?></span><span><?= $data ?></span></div>
                    <div class="etiqueta-nome"><?= InputUtils::escapeHTML((string) $checkin->getNome()) ?></div>
                    <div class="etiqueta-sala"><?= InputUtils::escapeHTML((string) $checkin->getSala() ?: gettext('Sem sala')) ?></div>
                    <?php if ($checkin->getAlergias()) : ?>
                        <div class="etiqueta-alerta">⚠ <?= gettext('ALERGIA') ?>: <?= InputUtils::escapeHTML((string) $checkin->getAlergias()) ?></div>
                    <?php endif; ?>
                    <?php if ($checkin->getCuidados()) : ?>
                        <div class="etiqueta-cuidados"><?= InputUtils::escapeHTML(mb_strimwidth((string) $checkin->getCuidados(), 0, 90, '…')) ?></div>
                    <?php endif; ?>
                    <div class="etiqueta-rodape">
                        <span><?= InputUtils::escapeHTML((string) $checkin->getResponsavel()) ?><?= $checkin->getTelefone() ? ' · ' . InputUtils::escapeHTML((string) $checkin->getTelefone()) : '' ?></span>
                        <span class="etiqueta-codigo"><?= InputUtils::escapeHTML($codigo) ?></span>
                    </div>
                </section>
            <?php endforeach; ?>
            <section class="etiqueta etiqueta-responsavel">
                <div class="etiqueta-topo"><span><?= gettext('RETIRADA') ?> · <?= InputUtils::escapeHTML($titulo) ?></span><span><?= $data ?></span></div>
                <div class="etiqueta-codigo-grande"><?= InputUtils::escapeHTML($codigo) ?></div>
                <div class="etiqueta-sala"><?= InputUtils::escapeHTML(implode(', ', array_map(static fn ($c): string => (string) $c->getNome(), $criancas))) ?></div>
                <div class="etiqueta-cuidados"><?= gettext('Guarde esta etiqueta: a criança só é entregue com este código.') ?></div>
            </section>
        </div>
    </main>

    <script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-infantil.min.js') ?>"></script>
</body>
</html>
