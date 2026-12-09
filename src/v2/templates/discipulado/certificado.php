<?php

use ChurchCRM\Bootstrapper;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Caminhada $caminhada */
/** @var \ChurchCRM\model\ChurchCRM\Trilha $trilha */
/** @var string $pessoa */
/** @var array{nome: string, cidade: string} $igreja */
/** @var string $voltar */

// Página sem o painel em volta: é o que vai para a impressora, em A4 deitado.
require_once SystemURLs::getDocumentRoot() . '/Include/Header-Security.php';

$localeInfo = Bootstrapper::getCurrentLocale();
$data = $caminhada->getConcluidaEm();
$meses = [1 => gettext('janeiro'), gettext('fevereiro'), gettext('março'), gettext('abril'), gettext('maio'), gettext('junho'), gettext('julho'), gettext('agosto'), gettext('setembro'), gettext('outubro'), gettext('novembro'), gettext('dezembro')];
$dataPorExtenso = $data === null ? '' : sprintf(gettext('%1$d de %2$s de %3$d'), (int) $data->format('j'), $meses[(int) $data->format('n')], (int) $data->format('Y'));
$texto = trim((string) $trilha->getTextoCertificado());
?>
<!DOCTYPE html>
<html lang="<?= InputUtils::escapeAttribute($localeInfo->getLanguageCode()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= gettext('Certificado') ?> · <?= InputUtils::escapeHTML($pessoa) ?></title>
    <?php require SystemURLs::getDocumentRoot() . '/Include/partials/head-assets.php'; ?>
    <link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-discipulado.min.css') ?>">
</head>
<body class="discipulado-certificado-pagina">
    <div class="d-print-none d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
        <a class="btn btn-outline-secondary" href="<?= InputUtils::escapeAttribute($voltar) ?>"><i class="fa-solid fa-arrow-left me-1"></i><?= gettext('Voltar') ?></a>
        <button type="button" class="btn btn-primary" data-imprimir><i class="fa-solid fa-print me-1"></i><?= gettext('Imprimir') ?></button>
    </div>
    <main class="discipulado-certificado" id="discipuladoCertificado">
        <div class="discipulado-certificado-moldura">
            <div class="discipulado-certificado-igreja"><?= InputUtils::escapeHTML($igreja['nome']) ?></div>
            <h1 class="discipulado-certificado-titulo"><?= gettext('Certificado') ?></h1>
            <p class="discipulado-certificado-intro"><?= gettext('Certificamos que') ?></p>
            <p class="discipulado-certificado-nome"><?= InputUtils::escapeHTML($pessoa) ?></p>
            <p class="discipulado-certificado-texto">
                <?php if ($texto !== '') : ?>
                    <?= InputUtils::escapeHTML($texto) ?>
                <?php else : ?>
                    <?= sprintf(gettext('concluiu a trilha %s.'), '<strong>' . InputUtils::escapeHTML((string) $trilha->getNome()) . '</strong>') ?>
                <?php endif; ?>
            </p>
            <p class="discipulado-certificado-data"><?= InputUtils::escapeHTML(trim(($igreja['cidade'] !== '' ? $igreja['cidade'] . ', ' : '') . $dataPorExtenso)) ?></p>
            <div class="discipulado-certificado-assinaturas">
                <div><span></span><?= gettext('Pastor(a) responsável') ?></div>
                <div><span></span><?= gettext('Liderança do discipulado') ?></div>
            </div>
            <div class="discipulado-certificado-codigo"><?= sprintf(gettext('Código de conferência: %s'), InputUtils::escapeHTML((string) $caminhada->getCodigo())) ?></div>
        </div>
    </main>
    <script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-discipulado.min.js') ?>"></script>
</body>
</html>
