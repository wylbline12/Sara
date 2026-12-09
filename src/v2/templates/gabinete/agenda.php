<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Gabinete\Agenda;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var \DateTimeImmutable $segunda */
/** @var array<int, string> $pastores */
/** @var ?int $pastor */
/** @var array<string, list<array{atendimento: \ChurchCRM\model\ChurchCRM\Atendimento, nome: string, pastor: string}>> $semana */
/** @var list<array{atendimento: \ChurchCRM\model\ChurchCRM\Atendimento, nome: string, pastor: string}> $solicitacoes */
/** @var ?array{solicitados: int, semana: int, realizados: int, pendentes: int} $resumo */
/** @var array<string, string> $tipos */
/** @var array<string, string> $situacoes */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$hoje = (new \DateTimeImmutable('today'))->format('Y-m-d');
$diasDaSemana = [gettext('Segunda'), gettext('Terça'), gettext('Quarta'), gettext('Quinta'), gettext('Sexta'), gettext('Sábado'), gettext('Domingo')];
$pastorParam = $pastor === null ? 'todos' : (string) $pastor;
$link = static fn (\DateTimeImmutable $dia): string => $raiz . '/v2/gabinete?' . http_build_query(['semana' => $dia->format('Y-m-d'), 'pastor' => $pastorParam]);
$domingo = $segunda->modify('+6 days');
$cores = ['agendado' => 'bg-primary-lt', 'realizado' => 'bg-success-lt', 'faltou' => 'bg-orange-lt'];
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-gabinete.min.css') ?>">

<div id="gabineteAgenda">
    <?php if ($semIgreja) : ?>
        <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver a agenda do gabinete.') ?></div>
    <?php else : ?>
        <div class="row row-cards mb-3">
            <?php foreach ([
                [gettext('Pedidos esperando horário'), $resumo['solicitados'], 'fa-inbox', 'text-warning'],
                [gettext('Atendimentos na semana'), $resumo['semana'], 'fa-calendar-week', 'text-primary'],
                [gettext('Realizados em 30 dias'), $resumo['realizados'], 'fa-circle-check', 'text-success'],
                [gettext('Passados sem registro'), $resumo['pendentes'], 'fa-clock-rotate-left', 'text-orange'],
            ] as [$rotulo, $numero, $icone, $cor]) : ?>
                <div class="col-6 col-lg-3">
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

        <div class="row row-cards">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header flex-wrap gap-2">
                        <div class="btn-group" role="group" aria-label="<?= gettext('Semana') ?>">
                            <a class="btn btn-outline-secondary btn-icon" href="<?= $link($segunda->modify('-7 days')) ?>" aria-label="<?= gettext('Semana anterior') ?>"><i class="fa-solid fa-chevron-left"></i></a>
                            <a class="btn btn-outline-secondary" href="<?= $link(new \DateTimeImmutable('today')) ?>"><?= gettext('Hoje') ?></a>
                            <a class="btn btn-outline-secondary btn-icon" href="<?= $link($segunda->modify('+7 days')) ?>" aria-label="<?= gettext('Próxima semana') ?>"><i class="fa-solid fa-chevron-right"></i></a>
                        </div>
                        <h3 class="card-title mb-0"><?= $segunda->format('d/m') ?> – <?= $domingo->format('d/m/Y') ?></h3>
                        <form method="get" class="ms-auto d-flex gap-2">
                            <input type="hidden" name="semana" value="<?= $segunda->format('Y-m-d') ?>">
                            <select class="form-select gabinete-filtro" name="pastor" aria-label="<?= gettext('Quem atende') ?>" data-gabinete-auto-submit>
                                <option value="todos"><?= gettext('Todos os pastores') ?></option>
                                <?php foreach ($pastores as $id => $nomePastor) : ?>
                                    <option value="<?= (int) $id ?>" <?= $pastor === $id ? 'selected' : '' ?>><?= InputUtils::escapeHTML($nomePastor) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <noscript><button class="btn btn-outline-secondary" type="submit"><?= gettext('Filtrar') ?></button></noscript>
                        </form>
                        <a class="btn btn-primary" href="<?= $raiz ?>/v2/gabinete/novo"><i class="fa-solid fa-circle-plus me-1"></i><?= gettext('Marcar') ?></a>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php foreach (Agenda::diasDaSemana($segunda) as $i => $dia) :
                            $chave = $dia->format('Y-m-d');
                            $doDia = $semana[$chave] ?? []; ?>
                            <div class="list-group-item gabinete-dia<?= $chave === $hoje ? ' gabinete-hoje' : '' ?>">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="fw-medium"><?= $diasDaSemana[$i] ?></span>
                                    <span class="text-body-secondary small"><?= $dia->format('d/m') ?></span>
                                    <?php if ($chave === $hoje) : ?><span class="badge bg-primary text-primary-fg"><?= gettext('Hoje') ?></span><?php endif; ?>
                                    <a class="ms-auto small" href="<?= $raiz ?>/v2/gabinete/novo?data=<?= $chave ?>"><i class="fa-solid fa-plus me-1"></i><?= gettext('Marcar') ?></a>
                                </div>
                                <?php if ($doDia === []) : ?>
                                    <div class="small text-body-secondary"><?= gettext('Nada marcado') ?></div>
                                <?php else : ?>
                                    <?php foreach ($doDia as ['atendimento' => $a, 'nome' => $nome, 'pastor' => $nomePastor]) :
                                        $inicio = $a->getInicio(); ?>
                                        <a class="gabinete-item d-flex flex-wrap align-items-center gap-2 py-1" href="<?= $raiz ?>/v2/gabinete/<?= (int) $a->getId() ?>">
                                            <span class="gabinete-hora text-nowrap"><?= $inicio->format('H:i') ?>–<?= $inicio->modify('+' . (int) $a->getDuracao() . ' minutes')->format('H:i') ?></span>
                                            <span class="fw-medium"><?= InputUtils::escapeHTML($nome) ?></span>
                                            <span class="badge bg-secondary-lt"><?= $tipos[(string) $a->getTipo()] ?? '' ?></span>
                                            <?php if ($a->getStatus() !== 'agendado') : ?><span class="badge <?= $cores[(string) $a->getStatus()] ?? '' ?>"><?= $situacoes[(string) $a->getStatus()] ?? '' ?></span><?php endif; ?>
                                            <span class="small text-body-secondary ms-auto text-truncate">
                                                <?php if ($pastor === null && $nomePastor !== '') : ?><i class="fa-solid fa-user-tie me-1"></i><?= InputUtils::escapeHTML($nomePastor) ?><?php endif; ?>
                                                <?php if ((string) $a->getLocal() !== '') : ?> · <?= InputUtils::escapeHTML((string) $a->getLocal()) ?><?php endif; ?>
                                            </span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card" id="gabineteSolicitacoes">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fa-solid fa-inbox me-2 text-warning"></i><?= gettext('Pedidos do portal') ?></h3>
                    </div>
                    <?php if ($solicitacoes === []) : ?>
                        <div class="card-body text-body-secondary small"><?= gettext('Ninguém esperando horário.') ?></div>
                    <?php else : ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($solicitacoes as ['atendimento' => $a, 'nome' => $nome]) : ?>
                                <a class="list-group-item list-group-item-action" href="<?= $raiz ?>/v2/gabinete/<?= (int) $a->getId() ?>">
                                    <div class="d-flex gap-2 align-items-center">
                                        <span class="fw-medium"><?= InputUtils::escapeHTML($nome) ?></span>
                                        <span class="badge bg-secondary-lt"><?= $tipos[(string) $a->getTipo()] ?? '' ?></span>
                                        <span class="ms-auto small text-body-secondary text-nowrap"><?= $a->getCriadoEm()->format('d/m') ?></span>
                                    </div>
                                    <div class="small text-body-secondary"><i class="fa-regular fa-clock me-1"></i><?= InputUtils::escapeHTML((string) $a->getPreferencia()) ?></div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-gabinete.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
