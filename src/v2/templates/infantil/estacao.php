<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Site\ConteudoDoSite;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Event $evento */
/** @var string $busca */
/** @var list<array{familia: \ChurchCRM\model\ChurchCRM\Family, criancas: list<\ChurchCRM\model\ChurchCRM\Person>}> $familias */
/** @var list<\ChurchCRM\model\ChurchCRM\CheckinInfantil> $naSala */
/** @var list<\ChurchCRM\model\ChurchCRM\CheckinInfantil> $sairam */
/** @var string $aba */
/** @var array{criancas: int, salas: array<string, int>, alergias: int} $resumo */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/infantil/' . (int) $evento->getId();
$porSala = [];
foreach ($naSala as $checkin) {
    $porSala[(string) $checkin->getSala() !== '' ? (string) $checkin->getSala() : gettext('Sem sala')][] = $checkin;
}
?>

<div id="infantilEstacao">
    <div class="row row-cards mb-3">
        <div class="col-12 col-lg-7">
            <div class="card h-100">
                <div class="card-header"><h3 class="card-title"><i class="fa-solid fa-right-to-bracket me-2 text-green"></i><?= gettext('Entrada') ?></h3></div>
                <div class="card-body">
                    <form method="get" action="<?= $base ?>" role="search">
                        <label class="form-label" for="infantilBusca"><?= gettext('Família da criança') ?></label>
                        <div class="input-group">
                            <input class="form-control" type="search" id="infantilBusca" name="busca" value="<?= InputUtils::escapeAttribute($busca) ?>" placeholder="<?= gettext('Nome de alguém da família ou telefone') ?>" autocomplete="off" autofocus>
                            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass"></i><span class="d-none d-sm-inline ms-1"><?= gettext('Buscar') ?></span></button>
                        </div>
                    </form>
                    <?php if ($busca !== '') : ?>
                        <?php if ($familias === []) : ?>
                            <div class="text-body-secondary mt-3"><?= gettext('Nenhuma família com crianças encontrada.') ?></div>
                        <?php else : ?>
                            <div class="list-group mt-3" id="infantilFamilias">
                                <?php foreach ($familias as $linha) : ?>
                                    <a class="list-group-item list-group-item-action d-flex align-items-center gap-3" href="<?= $base ?>/familia/<?= (int) $linha['familia']->getId() ?>">
                                        <span class="avatar avatar-sm bg-primary-lt"><i class="fa-solid fa-house"></i></span>
                                        <span class="flex-fill">
                                            <span class="d-block fw-medium"><?= sprintf(gettext('Família %s'), InputUtils::escapeHTML((string) $linha['familia']->getName())) ?></span>
                                            <span class="d-block small text-body-secondary"><?= InputUtils::escapeHTML(implode(', ', array_map(static fn ($p): string => (string) $p->getFirstName(), $linha['criancas']))) ?></span>
                                        </span>
                                        <i class="fa-solid fa-chevron-right text-body-secondary"></i>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <a class="btn btn-outline-secondary mt-3" href="<?= $base ?>/visitante"><i class="fa-solid fa-user-plus me-1"></i><?= gettext('Criança visitante, sem cadastro') ?></a>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="card h-100">
                <div class="card-header"><h3 class="card-title"><i class="fa-solid fa-right-from-bracket me-2 text-orange"></i><?= gettext('Retirada') ?></h3></div>
                <div class="card-body">
                    <form method="get" action="<?= $base ?>/retirada" autocomplete="off">
                        <label class="form-label" for="infantilCodigo"><?= gettext('Código da etiqueta do responsável') ?></label>
                        <div class="input-group">
                            <input class="form-control form-control-lg text-uppercase font-monospace" id="infantilCodigo" name="codigo" maxlength="4" minlength="4" required inputmode="text" placeholder="A7KX" aria-describedby="infantilCodigoAjuda">
                            <button class="btn btn-warning" type="submit"><?= gettext('Conferir') ?></button>
                        </div>
                        <div class="form-text" id="infantilCodigoAjuda"><?= gettext('A criança só sai com o mesmo código que está na etiqueta dela.') ?></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex-wrap gap-2">
            <ul class="nav nav-pills">
                <li class="nav-item"><a class="nav-link<?= $aba === 'sala' ? ' active' : '' ?>" href="<?= $base ?>"><?= gettext('Na sala') ?> <span class="badge bg-primary-lt ms-1"><?= (int) $resumo['criancas'] ?></span></a></li>
                <li class="nav-item"><a class="nav-link<?= $aba === 'sairam' ? ' active' : '' ?>" href="<?= $base ?>?aba=sairam"><?= gettext('Já saíram') ?></a></li>
            </ul>
            <div class="ms-md-auto d-flex flex-wrap gap-2 small text-body-secondary">
                <span><?= InputUtils::escapeHTML(ConteudoDoSite::quando($evento->getStart(), $evento->getEnd())) ?></span>
                <?php if ($resumo['alergias'] > 0) : ?>
                    <span class="text-danger fw-medium"><i class="fa-solid fa-triangle-exclamation me-1"></i><?= sprintf(ngettext('%d com alergia', '%d com alergia', $resumo['alergias']), $resumo['alergias']) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($aba === 'sala') : ?>
            <?php if ($naSala === []) : ?>
                <div class="card-body text-center text-body-secondary py-5"><?= gettext('Nenhuma criança na sala agora.') ?></div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table" id="infantilNaSala">
                        <?php foreach ($porSala as $sala => $lista) : ?>
                            <tbody>
                                <tr class="table-active">
                                    <th colspan="4"><?= InputUtils::escapeHTML($sala) ?> <span class="badge bg-secondary-lt ms-1"><?= count($lista) ?></span></th>
                                </tr>
                                <?php foreach ($lista as $checkin) : ?>
                                    <tr>
                                        <td>
                                            <div class="fw-medium"><?= InputUtils::escapeHTML((string) $checkin->getNome()) ?></div>
                                            <?php if ($checkin->getAlergias()) : ?>
                                                <div class="small text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i><?= InputUtils::escapeHTML((string) $checkin->getAlergias()) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="d-none d-md-table-cell">
                                            <div><?= InputUtils::escapeHTML((string) $checkin->getResponsavel()) ?></div>
                                            <div class="small text-body-secondary"><?= InputUtils::escapeHTML((string) $checkin->getTelefone()) ?></div>
                                        </td>
                                        <td class="text-nowrap text-body-secondary small"><?= $checkin->getEntradaEm()?->format('H:i') ?></td>
                                        <td class="text-end text-nowrap">
                                            <span class="badge bg-secondary-lt font-monospace me-1"><?= InputUtils::escapeHTML((string) $checkin->getCodigo()) ?></span>
                                            <a class="btn btn-sm btn-ghost-secondary btn-icon" href="<?= $base ?>/etiquetas/<?= InputUtils::escapeAttribute((string) $checkin->getCodigo()) ?>" title="<?= gettext('Imprimir etiquetas de novo') ?>" aria-label="<?= gettext('Imprimir etiquetas de novo') ?>"><i class="fa-solid fa-print"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>
        <?php else : ?>
            <?php if ($sairam === []) : ?>
                <div class="card-body text-center text-body-secondary py-5"><?= gettext('Nenhuma criança saiu ainda.') ?></div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table" id="infantilSairam">
                        <thead><tr><th><?= gettext('Criança') ?></th><th><?= gettext('Buscou') ?></th><th class="text-end"><?= gettext('Entrada') ?></th><th class="text-end"><?= gettext('Saída') ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($sairam as $checkin) : ?>
                                <tr>
                                    <td><?= InputUtils::escapeHTML((string) $checkin->getNome()) ?><div class="small text-body-secondary"><?= InputUtils::escapeHTML((string) $checkin->getSala()) ?></div></td>
                                    <td><?= InputUtils::escapeHTML((string) $checkin->getRetiradoPor()) ?></td>
                                    <td class="text-end text-body-secondary"><?= $checkin->getEntradaEm()?->format('H:i') ?></td>
                                    <td class="text-end"><?= $checkin->getSaidaEm()?->format('H:i') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
