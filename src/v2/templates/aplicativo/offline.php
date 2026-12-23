<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

/** @var string $cor */
/** @var string $nome */
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="<?= InputUtils::escapeAttribute($cor) ?>">
<title><?= InputUtils::escapeHTML(gettext('Sem conexão')) ?> · <?= InputUtils::escapeHTML($nome) ?></title>
<link rel="stylesheet" href="<?= InputUtils::escapeAttribute(SystemURLs::assetVersioned('/skin/v2/portal-offline.min.css')) ?>">
</head>
<body class="portal-offline" style="--cor: <?= InputUtils::escapeAttribute($cor) ?>">
<main>
    <div class="portal-offline-marca" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 18l.01 0"/><path d="M9.172 15.172a4 4 0 0 1 5.656 0"/><path d="M6.343 12.343a7.963 7.963 0 0 1 3.864 -2.14m4.163 .155a7.965 7.965 0 0 1 3.287 2"/><path d="M3.515 9.515a12 12 0 0 1 3.544 -2.455m3.101 -.92a12 12 0 0 1 10.325 3.374"/><path d="M3 3l18 18"/></svg>
    </div>
    <h1><?= InputUtils::escapeHTML(gettext('Sem conexão')) ?></h1>
    <p><?= InputUtils::escapeHTML(gettext('Esta página ainda não foi salva neste aparelho. Assim que a conexão voltar, toque em tentar de novo.')) ?></p>
    <a href=""><?= InputUtils::escapeHTML(gettext('Tentar de novo')) ?></a>
    <a class="portal-offline-inicio" href="<?= InputUtils::escapeAttribute(SystemURLs::getRootPath() . '/portal/') ?>"><?= InputUtils::escapeHTML(gettext('Abrir o início salvo')) ?></a>
    <small><?= InputUtils::escapeHTML($nome) ?></small>
</main>
</body>
</html>
