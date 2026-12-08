<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Site\ConteudoDoSite;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var list<\ChurchCRM\model\ChurchCRM\Event> $eventos */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
?>

<div id="infantilEventos">
    <?php if ($semIgreja) : ?>
        <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para fazer o check-in infantil.') ?></div>
    <?php elseif ($eventos === []) : ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fa-solid fa-children fa-2x text-body-secondary mb-3"></i>
                <p class="mb-3"><?= gettext('Nenhum evento acontece hoje. O check-in infantil é feito dentro de um evento do calendário (culto, escola dominical, conferência).') ?></p>
                <a class="btn btn-primary" href="<?= $raiz ?>/event/editor"><i class="fa-solid fa-circle-plus me-1"></i><?= gettext('Criar evento') ?></a>
            </div>
        </div>
    <?php else : ?>
        <div class="card">
            <div class="card-header"><h3 class="card-title"><?= gettext('Eventos de hoje') ?></h3></div>
            <div class="list-group list-group-flush">
                <?php foreach ($eventos as $evento) : ?>
                    <a class="list-group-item list-group-item-action d-flex align-items-center gap-3" href="<?= $raiz ?>/v2/infantil/<?= (int) $evento->getId() ?>">
                        <i class="fa-solid fa-children text-primary"></i>
                        <span class="flex-fill">
                            <span class="d-block fw-medium"><?= InputUtils::escapeHTML((string) $evento->getTitle()) ?></span>
                            <span class="d-block small text-body-secondary"><?= InputUtils::escapeHTML(ConteudoDoSite::quando($evento->getStart(), $evento->getEnd())) ?></span>
                        </span>
                        <i class="fa-solid fa-chevron-right text-body-secondary"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
