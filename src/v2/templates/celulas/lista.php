<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Celulas\CelulaService;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var bool $equipe */
/** @var bool $inativas */
/** @var list<array{celula: \ChurchCRM\model\ChurchCRM\Celula, lider: ?\ChurchCRM\model\ChurchCRM\Person, participantes: int, ultimo: ?\ChurchCRM\model\ChurchCRM\RelatorioDaCelula, situacao: string, presenca: ?int}> $lista */
/** @var array{celulas: int, participantes: int, presenca: ?int, visitantes: int, pendentes: int} $resumo */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$selo = [
    'em-dia' => ['bg-green-lt text-green', 'fa-circle-check', gettext('Em dia')],
    'pendente' => ['bg-orange-lt text-orange', 'fa-clock', gettext('Relatório pendente')],
    'inativa' => ['bg-secondary-lt', 'fa-pause', gettext('Inativa')],
];
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver as células dela.') ?></div>
<?php else : ?>
<div id="celulas">
    <?php include __DIR__ . "/../rede/_filtro-equipe.php"; ?>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <?php if ($equipe) : ?>
            <a class="btn btn-primary" href="<?= $raiz ?>/v2/celulas/nova" id="celulasNova"><i class="fa-solid fa-plus me-1"></i><?= gettext('Nova célula') ?></a>
        <?php endif; ?>
        <a class="btn btn-outline-secondary" href="<?= $raiz ?>/v2/celulas/mapa" id="celulasMapa"><i class="fa-solid fa-map-location-dot me-1"></i><?= gettext('Ver no mapa') ?></a>
        <?php if ($equipe) : ?>
            <a class="btn btn-link ms-md-auto" href="<?= $raiz ?>/v2/celulas<?= $inativas ? '' : '?inativas=1' ?>">
                <?= $inativas ? gettext('Esconder as inativas') : gettext('Mostrar também as inativas') ?>
            </a>
        <?php endif; ?>
    </div>

    <div class="row row-cards mb-3" id="celulasResumo">
        <?php foreach ([
            [gettext('Células ativas'), (string) $resumo['celulas'], 'fa-people-roof', 'bg-primary'],
            [gettext('Participantes'), (string) $resumo['participantes'], 'fa-users', 'bg-azure'],
            [gettext('Presença média'), $resumo['presenca'] === null ? '—' : $resumo['presenca'] . '%', 'fa-chart-simple', 'bg-green'],
            [gettext('Visitantes em 30 dias'), (string) $resumo['visitantes'], 'fa-hand-holding-heart', 'bg-orange'],
        ] as [$rotulo, $valor, $icone, $cor]) : ?>
            <div class="col-6 col-lg-3">
                <div class="card card-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="avatar <?= $cor ?> text-white"><i class="fa-solid <?= $icone ?>"></i></span>
                        <div>
                            <div class="h2 mb-0"><?= InputUtils::escapeHTML($valor) ?></div>
                            <div class="text-body-secondary small"><?= $rotulo ?></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($resumo['pendentes'] > 0) : ?>
        <div class="alert alert-warning" id="celulasPendentes">
            <?= sprintf(
                ngettext('%d célula ainda não mandou o relatório do último encontro.', '%d células ainda não mandaram o relatório do último encontro.', $resumo['pendentes']),
                $resumo['pendentes']
            ) ?>
        </div>
    <?php endif; ?>

    <?php if ($lista === []) : ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fa-solid fa-people-roof fa-2x text-body-secondary mb-3"></i>
                <p class="mb-3"><?= gettext('Nenhuma célula cadastrada ainda.') ?></p>
                <?php if ($equipe) : ?>
                    <a class="btn btn-primary" href="<?= $raiz ?>/v2/celulas/nova"><?= gettext('Cadastrar a primeira célula') ?></a>
                <?php endif; ?>
            </div>
        </div>
    <?php else : ?>
        <div class="card">
            <div class="table-responsive">
                <table class="table table-vcenter card-table" id="celulasTabela">
                    <thead>
                        <tr>
                            <th><?= gettext('Célula') ?></th>
                            <th class="d-none d-lg-table-cell"><?= gettext('Líder') ?></th>
                            <th class="d-none d-md-table-cell"><?= gettext('Encontro') ?></th>
                            <th class="text-end d-none d-md-table-cell"><?= gettext('Participantes') ?></th>
                            <th class="text-end d-none d-sm-table-cell"><?= gettext('Presença') ?></th>
                            <th><?= gettext('Semana') ?></th>
                            <th class="w-1"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lista as $item) :
                            $celula = $item['celula'];
                            [$classe, $icone, $rotulo] = $selo[$item['situacao']];
                            $ultimo = $item['ultimo']?->getData();
                            ?>
                            <tr data-celula="<?= (int) $celula->getId() ?>">
                                <td>
                                    <a href="<?= $raiz ?>/v2/celulas/<?= (int) $celula->getId() ?>" class="fw-medium"><?= InputUtils::escapeHTML((string) $celula->getNome()) ?></a>
                                    <?php if ($celula->getBairro()) : ?>
                                        <div class="small text-body-secondary"><?= InputUtils::escapeHTML((string) $celula->getBairro()) ?></div>
                                    <?php endif; ?>
                                    <div class="small text-body-secondary d-md-none"><?= InputUtils::escapeHTML(CelulaService::nomeDoDia((int) $celula->getDiaDaSemana()) . ', ' . $celula->getHorario()) ?></div>
                                </td>
                                <td class="d-none d-lg-table-cell"><?= $item['lider'] === null ? '<span class="text-body-secondary">' . gettext('Sem líder') . '</span>' : InputUtils::escapeHTML($item['lider']->getFullName()) ?></td>
                                <td class="text-nowrap d-none d-md-table-cell">
                                    <?= InputUtils::escapeHTML(CelulaService::nomeDoDia((int) $celula->getDiaDaSemana())) ?>
                                    <div class="small text-body-secondary"><?= InputUtils::escapeHTML((string) $celula->getHorario()) ?></div>
                                </td>
                                <td class="text-end d-none d-md-table-cell"><?= $item['participantes'] ?></td>
                                <td class="text-end d-none d-sm-table-cell"><?= $item['presenca'] === null ? '<span class="text-body-secondary">—</span>' : $item['presenca'] . '%' ?></td>
                                <td>
                                    <span class="badge <?= $classe ?>"><i class="fa-solid <?= $icone ?> me-1"></i><?= $rotulo ?></span>
                                    <?php if ($ultimo instanceof \DateTimeInterface) : ?>
                                        <div class="small text-body-secondary mt-1"><?= sprintf(gettext('Último: %s'), InputUtils::escapeHTML(DateTimeUtils::formatWithMonthNames($ultimo, 'j M'))) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($celula->getAtiva()) : ?>
                                        <a class="btn btn-sm <?= $item['situacao'] === 'pendente' ? 'btn-primary' : 'btn-outline-secondary' ?> text-nowrap" href="<?= $raiz ?>/v2/celulas/<?= (int) $celula->getId() ?>/relatorio">
                                            <i class="fa-solid fa-clipboard-check me-1"></i><?= gettext('Relatório') ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
