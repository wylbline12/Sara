<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Celulas\CelulaService;
use ChurchCRM\Utils\InputUtils;

/** @var array{pontos: list<array<string, mixed>>, igreja: ?array{nome: string, lat: float, lng: float}, zoom: int, url: string} $mapa */
/** @var list<array{celula: \ChurchCRM\model\ChurchCRM\Celula}> $semPosicao */
/** @var bool $equipe */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
?>

<div class="row g-3">
    <div class="col-lg-9">
        <?php if ($mapa['pontos'] === [] && $mapa['igreja'] === null) : ?>
            <div class="alert alert-info"><?= gettext('Nenhuma célula tem posição no mapa ainda. Informe o endereço de cada célula para ela aparecer aqui.') ?></div>
        <?php else : ?>
            <div class="card">
                <div class="card-body p-0">
                    <div id="celulasNoMapa" class="people-map w-100" role="region" aria-label="<?= gettext('Mapa das células') ?>"></div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-lg-3">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><?= sprintf(gettext('%d no mapa'), count($mapa['pontos'])) ?></h3></div>
            <div class="list-group list-group-flush" id="celulasLegenda">
                <?php foreach ($mapa['pontos'] as $ponto) : ?>
                    <a class="list-group-item list-group-item-action" href="<?= $raiz ?>/v2/celulas/<?= (int) $ponto['id'] ?>" data-ponto="<?= (int) $ponto['id'] ?>">
                        <div class="fw-medium"><?= InputUtils::escapeHTML((string) $ponto['nome']) ?></div>
                        <div class="small text-body-secondary"><?= InputUtils::escapeHTML($ponto['dia'] . ', ' . $ponto['horario'] . ($ponto['bairro'] !== '' ? ' · ' . $ponto['bairro'] : '')) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if ($semPosicao !== []) : ?>
            <div class="card mt-3" id="celulasSemPosicao">
                <div class="card-header"><h3 class="card-title"><?= gettext('Fora do mapa') ?></h3></div>
                <div class="card-body small text-body-secondary pb-2"><?= gettext('Sem endereço ou com um endereço que o mapa não encontrou.') ?></div>
                <div class="list-group list-group-flush">
                    <?php foreach ($semPosicao as $item) :
                        $celula = $item['celula'];
                        ?>
                        <a class="list-group-item list-group-item-action" href="<?= $raiz ?>/v2/celulas/<?= (int) $celula->getId() ?><?= $equipe ? '/editar' : '' ?>">
                            <?= InputUtils::escapeHTML((string) $celula->getNome()) ?>
                            <div class="small text-body-secondary"><?= InputUtils::escapeHTML(CelulaService::nomeDoDia((int) $celula->getDiaDaSemana())) ?></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script nonce="<?= SystemURLs::getCSPNonce() ?>">window.CRM.celulasMapa = <?= InputUtils::jsonEncodeForScript($mapa) ?>;</script>
<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-celulas.min.js') ?>"></script>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
