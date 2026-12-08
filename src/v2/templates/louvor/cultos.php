<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Site\ConteudoDoSite;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var array{proximos: list<array{evento: \ChurchCRM\model\ChurchCRM\Event, musicas: int}>, recentes: list<array{evento: \ChurchCRM\model\ChurchCRM\Event, musicas: int}>} $cultos */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$secoes = [
    [gettext('Próximos'), $cultos['proximos'], gettext('Nenhum evento nos próximos 60 dias. A lista de músicas é montada dentro de um evento do calendário.')],
    [gettext('Recentes'), $cultos['recentes'], null],
];
?>

<div id="louvorCultos">
    <?php if ($semIgreja) : ?>
        <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver os cultos.') ?></div>
    <?php else : ?>
        <?php foreach ($secoes as [$titulo, $linhas, $vazio]) :
            if ($linhas === [] && $vazio === null) {
                continue;
            } ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title"><?= $titulo ?></h3></div>
                <?php if ($linhas === []) : ?>
                    <div class="card-body text-center py-4">
                        <p class="mb-3"><?= $vazio ?></p>
                        <a class="btn btn-primary" href="<?= $raiz ?>/event/editor"><i class="fa-solid fa-circle-plus me-1"></i><?= gettext('Criar evento') ?></a>
                    </div>
                <?php else : ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($linhas as $linha) :
                            $evento = $linha['evento']; ?>
                            <a class="list-group-item list-group-item-action d-flex align-items-center gap-3" href="<?= $raiz ?>/v2/louvor/culto/<?= (int) $evento->getId() ?>">
                                <i class="fa-solid fa-music text-primary"></i>
                                <span class="flex-fill">
                                    <span class="d-block fw-medium"><?= InputUtils::escapeHTML((string) $evento->getTitle()) ?></span>
                                    <span class="d-block small text-body-secondary"><?= InputUtils::escapeHTML(ConteudoDoSite::quando($evento->getStart(), $evento->getEnd())) ?></span>
                                </span>
                                <?php if ($linha['musicas'] > 0) : ?>
                                    <span class="badge bg-success-lt text-nowrap"><?= sprintf(ngettext('%d música', '%d músicas', $linha['musicas']), $linha['musicas']) ?></span>
                                <?php else : ?>
                                    <span class="badge bg-secondary-lt text-nowrap"><?= gettext('Sem lista') ?></span>
                                <?php endif; ?>
                                <i class="fa-solid fa-chevron-right text-body-secondary"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
