<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var bool $podeGerenciar */
/** @var bool $arquivadas */
/** @var list<array{trilha: \ChurchCRM\model\ChurchCRM\Trilha, etapas: int, andamento: int, pausada: int, concluida: int}> $trilhas */
/** @var list<array{caminhada: \ChurchCRM\model\ChurchCRM\Caminhada, trilha: \ChurchCRM\model\ChurchCRM\Trilha, pessoa: string, progresso: \ChurchCRM\Sara\Discipulado\Progresso}> $discipulos */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-discipulado.min.css') ?>">

<div id="discipuladoInicio">
    <?php if ($semIgreja) : ?>
        <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver as trilhas de discipulado.') ?></div>
    <?php else : ?>
        <?php if ($discipulos !== []) : ?>
            <div class="card mb-3" id="discipuladoMeus">
                <div class="card-header"><h3 class="card-title"><i class="fa-solid fa-hands-holding-child me-2 text-primary"></i><?= gettext('Quem eu acompanho') ?></h3></div>
                <div class="list-group list-group-flush">
                    <?php foreach ($discipulos as ['caminhada' => $caminhada, 'trilha' => $trilha, 'pessoa' => $pessoa, 'progresso' => $progresso]) : ?>
                        <a class="list-group-item list-group-item-action d-flex flex-wrap align-items-center gap-2" href="<?= $raiz ?>/v2/discipulado/caminhada/<?= (int) $caminhada->getId() ?>">
                            <span class="flex-fill min-w-0">
                                <span class="fw-medium d-block text-truncate"><?= InputUtils::escapeHTML($pessoa) ?></span>
                                <span class="small text-body-secondary"><?= InputUtils::escapeHTML((string) $trilha->getNome()) ?></span>
                            </span>
                            <?php if ($caminhada->getStatus() === 'pausada') : ?>
                                <span class="badge bg-warning-lt"><?= gettext('Pausada') ?></span>
                            <?php endif; ?>
                            <span class="discipulado-progresso-curto">
                                <span class="progress progress-sm"><span class="progress-bar" style="width: <?= $progresso->percentual() ?>%" role="progressbar" aria-valuenow="<?= $progresso->percentual() ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= gettext('Progresso') ?>"></span></span>
                                <span class="small text-body-secondary text-nowrap"><?= sprintf(gettext('%1$d de %2$d etapas'), $progresso->feitas(), $progresso->total()) ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($podeGerenciar) : ?>
            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                <form class="d-flex gap-2" method="get" action="<?= $raiz ?>/v2/discipulado/conferir" role="search">
                    <div class="input-icon">
                        <span class="input-icon-addon"><i class="fa-solid fa-certificate"></i></span>
                        <input type="search" class="form-control text-uppercase" name="codigo" maxlength="20" placeholder="<?= gettext('Código do certificado') ?>" aria-label="<?= gettext('Código do certificado') ?>">
                    </div>
                    <button class="btn btn-outline-secondary" type="submit"><?= gettext('Conferir') ?></button>
                </form>
                <div class="btn-list">
                    <a class="btn btn-outline-secondary" href="<?= $raiz ?>/v2/discipulado<?= $arquivadas ? '' : '?ver=arquivadas' ?>"><?= $arquivadas ? gettext('Ver trilhas ativas') : gettext('Arquivadas') ?></a>
                    <a class="btn btn-primary" href="<?= $raiz ?>/v2/discipulado/nova"><i class="fa-solid fa-circle-plus me-1"></i><?= gettext('Nova trilha') ?></a>
                </div>
            </div>

            <?php if ($trilhas === []) : ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fa-solid fa-route fa-2x text-body-secondary mb-3"></i>
                        <p class="mb-1"><?= $arquivadas ? gettext('Nenhuma trilha arquivada.') : gettext('Nenhuma trilha ainda.') ?></p>
                        <?php if (!$arquivadas) : ?>
                            <p class="text-body-secondary mb-0"><?= gettext('Comece por uma trilha de novo convertido, de batismo ou de membresia, com as etapas que a igreja já usa.') ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else : ?>
                <div class="row row-cards">
                    <?php foreach ($trilhas as ['trilha' => $trilha, 'etapas' => $etapas, 'andamento' => $andamento, 'pausada' => $pausada, 'concluida' => $concluida]) : ?>
                        <div class="col-md-6 col-xl-4">
                            <a class="card card-link h-100" href="<?= $raiz ?>/v2/discipulado/<?= (int) $trilha->getId() ?>">
                                <div class="card-body">
                                    <h3 class="card-title mb-1"><?= InputUtils::escapeHTML((string) $trilha->getNome()) ?></h3>
                                    <div class="small text-body-secondary mb-2">
                                        <?= sprintf(ngettext('%d etapa', '%d etapas', $etapas), $etapas) ?>
                                        <?php if ($trilha->getCertificado()) : ?> · <i class="fa-solid fa-certificate"></i> <?= gettext('com certificado') ?><?php endif; ?>
                                    </div>
                                    <?php if ($trilha->getDescricao() !== '') : ?>
                                        <p class="text-body-secondary discipulado-descricao"><?= InputUtils::escapeHTML((string) $trilha->getDescricao()) ?></p>
                                    <?php endif; ?>
                                    <div class="d-flex flex-wrap gap-2">
                                        <span class="badge bg-blue-lt"><?= sprintf(ngettext('%d caminhando', '%d caminhando', $andamento), $andamento) ?></span>
                                        <?php if ($pausada > 0) : ?><span class="badge bg-warning-lt"><?= sprintf(ngettext('%d pausada', '%d pausadas', $pausada), $pausada) ?></span><?php endif; ?>
                                        <span class="badge bg-success-lt"><?= sprintf(ngettext('%d concluiu', '%d concluíram', $concluida), $concluida) ?></span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
