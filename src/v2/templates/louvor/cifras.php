<?php

use ChurchCRM\Bootstrapper;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Site\ConteudoDoSite;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Event $evento */
/** @var ?\ChurchCRM\model\ChurchCRM\ListaDoCulto $lista */
/** @var list<array{item: \ChurchCRM\model\ChurchCRM\MusicaDoCulto, musica: \ChurchCRM\model\ChurchCRM\Musica, tom: string, ministro: ?string, cifra: list<array{acordes: bool, partes: list<array{acorde: bool, texto: string}>}>}> $musicas */

// Página sem o painel em volta: as cifras do culto, uma por folha, para imprimir ou abrir no tablet.
require_once SystemURLs::getDocumentRoot() . '/Include/Header-Security.php';

$localeInfo = Bootstrapper::getCurrentLocale();
$raiz = SystemURLs::getRootPath();
$titulo = (string) $evento->getTitle();
?>
<!DOCTYPE html>
<html lang="<?= InputUtils::escapeAttribute($localeInfo->getLanguageCode()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= gettext('Cifras') ?> · <?= InputUtils::escapeHTML($titulo) ?></title>
    <?php require SystemURLs::getDocumentRoot() . '/Include/partials/head-assets.php'; ?>
    <link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-louvor.min.css') ?>">
</head>
<body class="louvor-impressao">
    <main class="container py-3" id="louvorCifras">
        <div class="d-print-none d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <a class="btn btn-outline-secondary" href="<?= $raiz ?>/v2/louvor/culto/<?= (int) $evento->getId() ?>"><i class="fa-solid fa-arrow-left me-1"></i><?= gettext('Voltar à lista') ?></a>
            <div class="btn-list">
                <button type="button" class="btn btn-outline-secondary" data-louvor-fonte="-0.1" title="<?= gettext('Diminuir letra') ?>"><i class="fa-solid fa-minus"></i><span class="visually-hidden"><?= gettext('Diminuir letra') ?></span></button>
                <button type="button" class="btn btn-outline-secondary" data-louvor-fonte="0.1" title="<?= gettext('Aumentar letra') ?>"><i class="fa-solid fa-plus"></i><span class="visually-hidden"><?= gettext('Aumentar letra') ?></span></button>
                <button type="button" class="btn btn-primary" data-louvor-imprimir><i class="fa-solid fa-print me-1"></i><?= gettext('Imprimir') ?></button>
            </div>
        </div>

        <header class="mb-4">
            <h1 class="h2 mb-1"><?= InputUtils::escapeHTML($titulo) ?></h1>
            <div class="text-secondary"><?= InputUtils::escapeHTML(ConteudoDoSite::quando($evento->getStart(), $evento->getEnd())) ?></div>
            <?php if ($musicas !== []) : ?>
                <ol class="mt-3 mb-0">
                    <?php foreach ($musicas as $linha) : ?>
                        <li><?= InputUtils::escapeHTML((string) $linha['musica']->getTitulo()) ?><?= $linha['tom'] !== '' ? ' — ' . InputUtils::escapeHTML($linha['tom']) : '' ?><?= $linha['ministro'] !== null ? ' · ' . InputUtils::escapeHTML($linha['ministro']) : '' ?></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
            <?php if ($lista?->getObservacoes()) : ?>
                <p class="mt-3 mb-0"><?= nl2br(InputUtils::escapeHTML((string) $lista->getObservacoes())) ?></p>
            <?php endif; ?>
        </header>

        <?php if ($musicas === []) : ?>
            <p><?= gettext('A lista deste culto ainda não foi montada.') ?></p>
        <?php endif; ?>

        <?php foreach ($musicas as $posicao => $linha) :
            $musica = $linha['musica'];
            $linhasDaCifra = $linha['cifra']; ?>
            <article class="louvor-musica">
                <h2 class="h3 mb-1"><?= $posicao + 1 ?>. <?= InputUtils::escapeHTML((string) $musica->getTitulo()) ?></h2>
                <div class="text-secondary mb-3">
                    <?= implode(' · ', array_filter([
                        InputUtils::escapeHTML((string) $musica->getArtista()),
                        $linha['tom'] !== '' ? gettext('Tom') . ' <strong>' . InputUtils::escapeHTML($linha['tom']) . '</strong>' : '',
                        $musica->getBpm() ? (int) $musica->getBpm() . ' BPM' : '',
                        $linha['ministro'] !== null ? InputUtils::escapeHTML($linha['ministro']) : '',
                        $linha['item']->getObservacao() ? InputUtils::escapeHTML((string) $linha['item']->getObservacao()) : '',
                    ])) ?>
                </div>
                <?php if ($linhasDaCifra === [] || trim((string) $musica->getCifra()) === '') : ?>
                    <p class="text-secondary"><?= gettext('Sem cifra cadastrada.') ?></p>
                <?php else : ?>
                    <?php require __DIR__ . '/_cifra.php'; ?>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </main>

    <script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-louvor.min.js') ?>"></script>
</body>
</html>
