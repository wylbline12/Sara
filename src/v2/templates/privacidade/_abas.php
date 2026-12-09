<?php

/** @var string $aba */
/** @var int $abertos */
/** @var string $sRootPath */

$abas = [
    'pedidos' => [gettext('Pedidos'), '/v2/privacidade', 'fa-inbox'],
    'acessos' => [gettext('Registro de acessos'), '/v2/privacidade/acessos', 'fa-eye'],
    'base-legal' => [gettext('Base legal'), '/v2/privacidade/base-legal', 'fa-scale-balanced'],
];
?>
<link rel="stylesheet" href="<?= \ChurchCRM\dto\SystemURLs::assetVersioned('/skin/v2/sara-privacidade.min.css') ?>">
<div class="card mb-3 privacidade-abas-cartao">
    <div class="card-header">
<ul class="nav nav-tabs card-header-tabs privacidade-abas">
    <?php foreach ($abas as $chave => [$rotulo, $url, $icone]) : ?>
        <li class="nav-item">
            <a class="nav-link<?= $aba === $chave ? ' active' : '' ?>" href="<?= $sRootPath . $url ?>"<?= $aba === $chave ? ' aria-current="page"' : '' ?>>
                <i class="fa-solid <?= $icone ?> me-2" aria-hidden="true"></i><?= $rotulo ?>
                <?php if ($chave === 'pedidos' && $abertos > 0) : ?><span class="badge bg-primary text-primary-fg ms-2"><?= $abertos ?></span><?php endif; ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
    </div>
</div>
