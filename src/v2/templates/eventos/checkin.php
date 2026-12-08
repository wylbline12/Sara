<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Eventos\InscricaoService;
use ChurchCRM\Sara\Site\ConteudoDoSite;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var ?\ChurchCRM\model\ChurchCRM\Inscricao $inscricao */
/** @var bool $outraIgreja */
/** @var ?\ChurchCRM\model\ChurchCRM\Event $evento */
/** @var string $lote */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$situacao = $inscricao === null ? '' : (string) $inscricao->getStatus();
$presente = $inscricao?->getCheckinEm() !== null;
?>

<div class="row justify-content-center" id="checkin">
    <div class="col-12 col-md-8 col-lg-6">
        <?php if ($inscricao === null) : ?>
            <div class="card">
                <div class="card-status-top bg-danger"></div>
                <div class="card-body text-center py-5">
                    <i class="fa-solid fa-circle-xmark fa-3x text-danger mb-3"></i>
                    <h2><?= $outraIgreja ? gettext('Ingresso de outra igreja') : gettext('Ingresso não encontrado') ?></h2>
                    <p class="text-body-secondary mb-0"><?= $outraIgreja ? gettext('Troque a igreja no seletor do topo para fazer este check-in.') : gettext('Confira se o QR Code é de um ingresso desta igreja.') ?></p>
                </div>
            </div>
        <?php else : ?>
            <div class="card">
                <div class="card-status-top <?= $presente ? 'bg-blue' : ($situacao === InscricaoService::CONFIRMADA ? 'bg-green' : ($situacao === InscricaoService::PENDENTE ? 'bg-yellow' : 'bg-danger')) ?>"></div>
                <div class="card-body text-center py-4">
                    <?php if ($presente) : ?>
                        <i class="fa-solid fa-circle-check fa-3x text-blue mb-3"></i>
                        <div class="text-blue fw-medium mb-2"><?= sprintf(gettext('Check-in feito às %s'), $inscricao->getCheckinEm()->format('H:i')) ?></div>
                    <?php elseif ($situacao === InscricaoService::CONFIRMADA) : ?>
                        <i class="fa-solid fa-ticket-simple fa-3x text-green mb-3"></i>
                        <div class="text-green fw-medium mb-2"><?= gettext('Inscrição confirmada') ?></div>
                    <?php elseif ($situacao === InscricaoService::PENDENTE) : ?>
                        <i class="fa-solid fa-hourglass-half fa-3x text-yellow mb-3"></i>
                        <div class="text-yellow fw-medium mb-2"><?= gettext('Pagamento ainda não confirmado') ?></div>
                    <?php else : ?>
                        <i class="fa-solid fa-ban fa-3x text-danger mb-3"></i>
                        <div class="text-danger fw-medium mb-2"><?= gettext('Inscrição cancelada') ?></div>
                    <?php endif; ?>
                    <h2 class="mb-1"><?= InputUtils::escapeHTML((string) $inscricao->getNome()) ?></h2>
                    <div class="text-body-secondary"><?= InputUtils::escapeHTML($lote) ?></div>
                    <?php if ($evento !== null) : ?>
                        <div class="text-body-secondary small mt-2"><?= InputUtils::escapeHTML((string) $evento->getTitle()) ?> · <?= InputUtils::escapeHTML(ConteudoDoSite::quando($evento->getStart(), $evento->getEnd())) ?></div>
                    <?php endif; ?>
                </div>
                <div class="card-footer d-flex flex-wrap gap-2 justify-content-center">
                    <?php if ($situacao === InscricaoService::CONFIRMADA && !$presente) : ?>
                        <form method="post" action="<?= $raiz ?>/v2/eventos/inscritos/<?= (int) $inscricao->getId() ?>/checkin" class="w-100">
                            <?= CSRFUtils::getTokenInputField() ?>
                            <input type="hidden" name="voltar" value="checkin">
                            <button class="btn btn-success btn-lg w-100" type="submit"><i class="fa-solid fa-door-open me-2"></i><?= gettext('Fazer check-in') ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if ($evento !== null) : ?>
                        <a class="btn btn-link" href="<?= $raiz ?>/v2/eventos/<?= (int) $evento->getId() ?>/inscritos"><?= gettext('Ver inscritos') ?></a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
