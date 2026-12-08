<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Site\ConteudoDoSite;
use ChurchCRM\Utils\CurrencyFormatter;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var bool $podeConfigurar */
/** @var list<array{evento: \ChurchCRM\model\ChurchCRM\Event, config: \ChurchCRM\model\ChurchCRM\InscricaoDoEvento, resumo: array{confirmadas: int, pendentes: int, presentes: int, arrecadado: float, vagas: ?int}, fechada: ?string}> $linhas */
/** @var iterable<\ChurchCRM\model\ChurchCRM\Event> $proximos */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver as inscrições dela.') ?></div>
<?php else : ?>
<div id="inscricoes">
    <?php if ($linhas === []) : ?>
        <div class="card mb-3">
            <div class="card-body text-center py-5">
                <i class="fa-solid fa-ticket-simple fa-2x text-body-secondary mb-3"></i>
                <p class="mb-0"><?= gettext('Nenhum evento com inscrição ainda. Escolha um evento abaixo para abrir as inscrições.') ?></p>
            </div>
        </div>
    <?php else : ?>
        <div class="card mb-3">
            <div class="table-responsive">
                <table class="table table-vcenter card-table" id="inscricoesTabela">
                    <thead>
                        <tr>
                            <th><?= gettext('Evento') ?></th>
                            <th class="text-end"><?= gettext('Confirmadas') ?></th>
                            <th class="text-end d-none d-md-table-cell"><?= gettext('Aguardando') ?></th>
                            <th class="text-end d-none d-md-table-cell"><?= gettext('Arrecadado') ?></th>
                            <th class="d-none d-sm-table-cell"><?= gettext('Inscrições') ?></th>
                            <th class="w-1"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($linhas as $linha) :
                            $evento = $linha['evento'];
                            $id = (int) $evento->getId();
                            ?>
                            <tr data-evento="<?= $id ?>">
                                <td>
                                    <a class="fw-medium" href="<?= $raiz ?>/v2/eventos/<?= $id ?>/inscritos"><?= InputUtils::escapeHTML((string) $evento->getTitle()) ?></a>
                                    <div class="small text-body-secondary"><?= InputUtils::escapeHTML(($evento->getStart() ? ConteudoDoSite::dataPorExtenso($evento->getStart()) . ', ' : '') . ConteudoDoSite::quando($evento->getStart(), $evento->getEnd())) ?></div>
                                </td>
                                <td class="text-end"><?= $linha['resumo']['confirmadas'] ?></td>
                                <td class="text-end d-none d-md-table-cell"><?= $linha['resumo']['pendentes'] ?></td>
                                <td class="text-end text-nowrap d-none d-md-table-cell"><?= InputUtils::escapeHTML(CurrencyFormatter::format($linha['resumo']['arrecadado'])) ?></td>
                                <td class="d-none d-sm-table-cell">
                                    <?php if ($linha['fechada'] === null) : ?>
                                        <span class="badge bg-green-lt text-green"><?= gettext('Abertas') ?></span>
                                    <?php else : ?>
                                        <span class="badge bg-secondary-lt" title="<?= InputUtils::escapeAttribute($linha['fechada']) ?>"><?= gettext('Fechadas') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-primary" href="<?= $raiz ?>/v2/eventos/<?= $id ?>/inscritos"><i class="fa-solid fa-user-check me-1"></i><?= gettext('Inscritos') ?></a>
                                    <?php if ($podeConfigurar) : ?>
                                        <a class="btn btn-sm btn-outline-secondary" href="<?= $raiz ?>/v2/eventos/<?= $id ?>/inscricao" title="<?= gettext('Configurar') ?>" aria-label="<?= gettext('Configurar') ?>"><i class="fa-solid fa-sliders"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($podeConfigurar) : ?>
        <div class="card">
            <div class="card-header"><h3 class="card-title"><?= gettext('Abrir inscrições para um evento') ?></h3></div>
            <?php $vazio = true; ?>
            <div class="list-group list-group-flush" id="inscricoesProximos">
                <?php foreach ($proximos as $evento) : $vazio = false; ?>
                    <a class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-2" href="<?= $raiz ?>/v2/eventos/<?= (int) $evento->getId() ?>/inscricao">
                        <span>
                            <span class="fw-medium"><?= InputUtils::escapeHTML((string) $evento->getTitle()) ?></span>
                            <span class="d-block small text-body-secondary"><?= InputUtils::escapeHTML(($evento->getStart() ? ConteudoDoSite::dataPorExtenso($evento->getStart()) . ', ' : '') . ConteudoDoSite::quando($evento->getStart(), $evento->getEnd())) ?></span>
                        </span>
                        <span class="text-primary text-nowrap"><i class="fa-solid fa-plus me-1"></i><?= gettext('Abrir inscrição') ?></span>
                    </a>
                <?php endforeach; ?>
                <?php if ($vazio) : ?>
                    <div class="list-group-item text-body-secondary"><?= gettext('Nenhum evento futuro no calendário. Crie o evento primeiro em Eventos → Adicionar evento.') ?></div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
