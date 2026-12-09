<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Recursos\RecursosService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var bool $podeGerenciar */
/** @var bool $podeReservar */
/** @var string $tipo */
/** @var string $busca */
/** @var bool $baixados */
/** @var list<array{recurso: \ChurchCRM\model\ChurchCRM\Recurso, situacao: string, detalhe: string}> $itens */
/** @var ?array{salas: int, equipamentos: int, emprestados: int, atrasados: int, manutencao: int, reservasHoje: int} $resumo */
/** @var list<array{emprestimo: \ChurchCRM\model\ChurchCRM\Emprestimo, recurso: \ChurchCRM\model\ChurchCRM\Recurso}> $emprestimos */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$sala = $tipo === RecursosService::SALA;
$situacoes = [
    'livre' => ['bg-success-lt', gettext('Livre')],
    'em_uso' => ['bg-info-lt', gettext('Em uso')],
    'emprestado' => ['bg-azure-lt', gettext('Emprestado')],
    'atrasado' => ['bg-danger-lt', gettext('Devolução atrasada')],
    'manutencao' => ['bg-warning-lt', gettext('Em manutenção')],
];
$estados = ['bom' => gettext('Bom'), 'regular' => gettext('Regular'), 'ruim' => gettext('Ruim')];
$agora = new \DateTimeImmutable();
$filtro = static fn (array $mais): string => '?' . http_build_query(array_filter($mais + ['tipo' => $tipo, 'busca' => $busca, 'ver' => $baixados ? 'baixados' : ''], static fn ($v) => $v !== ''));
?>

<div id="recursosInventario">
    <?php if ($semIgreja) : ?>
        <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver as salas e o patrimônio.') ?></div>
    <?php else : ?>
        <div class="row row-cards mb-3">
            <?php foreach ([
                [gettext('Salas'), $resumo['salas'], 'fa-door-open', 'text-primary'],
                [gettext('Equipamentos'), $resumo['equipamentos'], 'fa-boxes-stacked', 'text-primary'],
                [gettext('Reservas hoje'), $resumo['reservasHoje'], 'fa-calendar-check', 'text-success'],
                [gettext('Emprestados'), $resumo['emprestados'], 'fa-hand-holding', $resumo['atrasados'] > 0 ? 'text-danger' : 'text-azure'],
                [gettext('Em manutenção'), $resumo['manutencao'], 'fa-screwdriver-wrench', 'text-warning'],
            ] as [$rotulo, $numero, $icone, $cor]) : ?>
                <div class="col-6 col-md">
                    <div class="card card-sm">
                        <div class="card-body d-flex align-items-center gap-3">
                            <i class="fa-solid <?= $icone ?> fa-lg <?= $cor ?>"></i>
                            <div>
                                <div class="fw-bold fs-3 lh-1"><?= (int) $numero ?></div>
                                <div class="small text-body-secondary"><?= $rotulo ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($emprestimos !== []) : ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title"><?= gettext('Fora da igreja agora') ?></h3></div>
                <div class="list-group list-group-flush">
                    <?php foreach ($emprestimos as ['emprestimo' => $emprestimo, 'recurso' => $recurso]) :
                        $atrasado = $emprestimo->getPrevistoPara() < $agora; ?>
                        <div class="list-group-item d-flex flex-wrap align-items-center gap-2">
                            <span class="flex-fill min-w-0">
                                <a class="fw-medium" href="<?= $raiz ?>/v2/recursos/<?= (int) $recurso->getId() ?>"><?= InputUtils::escapeHTML((string) $recurso->getNome()) ?></a>
                                <span class="d-block small text-body-secondary"><?= InputUtils::escapeHTML((string) $emprestimo->getNome()) ?><?= $emprestimo->getTelefone() ? ' · ' . InputUtils::escapeHTML((string) $emprestimo->getTelefone()) : '' ?></span>
                            </span>
                            <span class="badge <?= $atrasado ? 'bg-danger-lt' : 'bg-azure-lt' ?> text-nowrap"><?= $atrasado ? gettext('Atrasado desde') : gettext('Volta em') ?> <?= $emprestimo->getPrevistoPara()->format('d/m') ?></span>
                            <?php if ($podeGerenciar) : ?>
                                <form method="post" action="<?= $raiz ?>/v2/recursos/emprestimo/<?= (int) $emprestimo->getId() ?>/devolver">
                                    <?= CSRFUtils::getTokenInputField() ?>
                                    <input type="hidden" name="voltar" value="inventario">
                                    <button type="submit" class="btn btn-sm btn-outline-success"><?= gettext('Devolvido') ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <form class="d-flex gap-2 flex-fill" method="get" role="search">
                <input type="hidden" name="tipo" value="<?= $tipo ?>">
                <?php if ($baixados) : ?><input type="hidden" name="ver" value="baixados"><?php endif; ?>
                <div class="input-icon flex-fill">
                    <span class="input-icon-addon"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="search" class="form-control" name="busca" maxlength="60" value="<?= InputUtils::escapeAttribute($busca) ?>" placeholder="<?= gettext('Nome, nº de patrimônio, categoria ou local') ?>" aria-label="<?= gettext('Buscar') ?>">
                </div>
                <button class="btn btn-outline-secondary" type="submit"><?= gettext('Buscar') ?></button>
            </form>
            <div class="btn-list">
                <a class="btn btn-outline-primary" href="<?= $raiz ?>/v2/recursos/agenda"><i class="fa-solid fa-calendar-week me-1"></i><?= gettext('Agenda') ?></a>
                <?php if ($podeReservar) : ?>
                    <a class="btn btn-outline-primary" href="<?= $raiz ?>/v2/recursos/reservar"><i class="fa-solid fa-calendar-plus me-1"></i><?= gettext('Reservar') ?></a>
                <?php endif; ?>
                <?php if ($podeGerenciar) : ?>
                    <a class="btn btn-primary" href="<?= $raiz ?>/v2/recursos/novo?tipo=<?= $tipo ?>"><i class="fa-solid fa-circle-plus me-1"></i><?= $sala ? gettext('Nova sala') : gettext('Novo equipamento') ?></a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs">
                    <li class="nav-item"><a class="nav-link<?= $sala ? ' active' : '' ?>" href="<?= $raiz ?>/v2/recursos<?= $filtro(['tipo' => RecursosService::SALA]) ?>"><i class="fa-solid fa-door-open me-1"></i><?= gettext('Salas') ?></a></li>
                    <li class="nav-item"><a class="nav-link<?= $sala ? '' : ' active' ?>" href="<?= $raiz ?>/v2/recursos<?= $filtro(['tipo' => RecursosService::EQUIPAMENTO]) ?>"><i class="fa-solid fa-boxes-stacked me-1"></i><?= gettext('Equipamentos') ?></a></li>
                    <li class="nav-item ms-auto"><a class="nav-link<?= $baixados ? ' active' : '' ?>" href="<?= $raiz ?>/v2/recursos<?= $filtro(['ver' => $baixados ? '' : 'baixados']) ?>"><?= $baixados ? gettext('Ver em uso') : gettext('Baixados') ?></a></li>
                </ul>
            </div>
            <?php if ($itens === []) : ?>
                <div class="card-body text-center py-5">
                    <i class="fa-solid <?= $sala ? 'fa-door-open' : 'fa-boxes-stacked' ?> fa-2x text-body-secondary mb-3"></i>
                    <p class="mb-0">
                        <?php if ($busca !== '') : ?>
                            <?= gettext('Nada encontrado.') ?>
                        <?php elseif ($baixados) : ?>
                            <?= gettext('Nenhum item baixado.') ?>
                        <?php else : ?>
                            <?= $sala ? gettext('Nenhuma sala cadastrada. Cadastre as salas para reservar sem choque de horário.') : gettext('Nenhum equipamento cadastrado. Cadastre o patrimônio para controlar empréstimos e manutenções.') ?>
                        <?php endif; ?>
                    </p>
                </div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr>
                                <th><?= $sala ? gettext('Sala') : gettext('Equipamento') ?></th>
                                <th class="d-none d-md-table-cell"><?= gettext('Local') ?></th>
                                <th class="d-none d-sm-table-cell"><?= $sala ? gettext('Lugares') : gettext('Patrimônio') ?></th>
                                <th class="d-none d-lg-table-cell"><?= gettext('Estado') ?></th>
                                <th><?= gettext('Agora') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($itens as ['recurso' => $recurso, 'situacao' => $situacao, 'detalhe' => $detalhe]) : ?>
                                <tr>
                                    <td>
                                        <a class="fw-medium" href="<?= $raiz ?>/v2/recursos/<?= (int) $recurso->getId() ?>"><?= InputUtils::escapeHTML((string) $recurso->getNome()) ?></a>
                                        <?php if ($recurso->getCategoria()) : ?><div class="small text-body-secondary"><?= InputUtils::escapeHTML((string) $recurso->getCategoria()) ?></div><?php endif; ?>
                                    </td>
                                    <td class="d-none d-md-table-cell small"><?= InputUtils::escapeHTML((string) $recurso->getLocal()) ?></td>
                                    <td class="d-none d-sm-table-cell small"><?= $sala ? ($recurso->getCapacidade() ? (int) $recurso->getCapacidade() : '—') : InputUtils::escapeHTML((string) $recurso->getPatrimonio() ?: '—') ?></td>
                                    <td class="d-none d-lg-table-cell small"><?= $estados[(string) $recurso->getEstado()] ?? '' ?></td>
                                    <td>
                                        <span class="badge <?= $situacoes[$situacao][0] ?> text-nowrap"><?= $situacoes[$situacao][1] ?></span>
                                        <?php if ($detalhe !== '') : ?><div class="small text-body-secondary text-truncate"><?= InputUtils::escapeHTML($detalhe) ?></div><?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
