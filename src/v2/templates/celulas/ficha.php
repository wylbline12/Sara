<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Celulas\CelulaService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\GeoUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Celula $celula */
/** @var ?\ChurchCRM\model\ChurchCRM\Person $lider */
/** @var ?\ChurchCRM\model\ChurchCRM\Person $anfitriao */
/** @var list<\ChurchCRM\model\ChurchCRM\Person> $participantes */
/** @var list<\ChurchCRM\model\ChurchCRM\RelatorioDaCelula> $relatorios */
/** @var array<int, \ChurchCRM\model\ChurchCRM\Person> $autores */
/** @var string $busca */
/** @var list<\ChurchCRM\model\ChurchCRM\Person> $candidatos */
/** @var ?\ChurchCRM\model\ChurchCRM\Celula $mae */
/** @var list<\ChurchCRM\model\ChurchCRM\Celula> $filhas */
/** @var \DateTimeImmutable $encontro */
/** @var bool $equipe */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/celulas/' . (int) $celula->getId();
$iniciais = static function (string $nome): string {
    $partes = preg_split('/\s+/u', trim($nome)) ?: [''];

    return mb_strtoupper(mb_substr($partes[0], 0, 1) . (count($partes) > 1 ? mb_substr((string) end($partes), 0, 1) : ''));
};
$total = count($participantes);
$temRelatorioDoEncontro = false;
foreach ($relatorios as $relatorio) {
    if ($relatorio->getData()?->format('Y-m-d') === $encontro->format('Y-m-d')) {
        $temRelatorioDoEncontro = true;
    }
}
$endereco = implode(', ', array_filter([(string) $celula->getEndereco(), (string) $celula->getBairro(), (string) $celula->getCidade()]));
$rota = GeoUtils::buildDirectionsUrl($endereco, (float) ($celula->getLatitude() ?? 0.0), (float) ($celula->getLongitude() ?? 0.0));
?>

<div class="row g-3" id="celulaFicha">
    <div class="col-lg-8">
        <?php if (!$celula->getAtiva()) : ?>
            <div class="alert alert-secondary"><?= gettext('Esta célula está inativa. O histórico continua aqui para consulta.') ?></div>
        <?php elseif (!$temRelatorioDoEncontro && $celula->getCriadaEm() <= $encontro) : ?>
            <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2" id="celulaRelatorioPendente">
                <div class="flex-fill"><?= sprintf(gettext('Falta o relatório do encontro de %s.'), InputUtils::escapeHTML(mb_strtolower(CelulaService::nomeDoDia((int) $encontro->format('N'))) . ', ' . DateTimeUtils::formatWithMonthNames($encontro, 'j M'))) ?></div>
                <a class="btn btn-warning" href="<?= $base ?>/relatorio?data=<?= $encontro->format('Y-m-d') ?>"><i class="fa-solid fa-clipboard-check me-1"></i><?= gettext('Enviar relatório') ?></a>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Encontros') ?></h3>
                <?php if ($celula->getAtiva()) : ?>
                    <div class="card-actions">
                        <a class="btn btn-sm btn-outline-primary" href="<?= $base ?>/relatorio" id="celulaNovoRelatorio"><i class="fa-solid fa-plus me-1"></i><?= gettext('Relatório') ?></a>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($relatorios === []) : ?>
                <div class="card-body text-body-secondary"><?= gettext('Nenhum relatório enviado ainda. Depois de cada encontro, o líder conta quem veio e quem visitou.') ?></div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table" id="celulaRelatorios">
                        <thead>
                            <tr>
                                <th><?= gettext('Data') ?></th>
                                <th><?= gettext('Presença') ?></th>
                                <th class="text-end"><?= gettext('Visitantes') ?></th>
                                <th><?= gettext('Observação') ?></th>
                                <th class="w-1"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($relatorios as $relatorio) :
                                $data = $relatorio->getData();
                                $porcento = $total > 0 ? (int) round(100 * min(1, (int) $relatorio->getPresentes() / $total)) : 0;
                                $autor = $autores[(int) $relatorio->getAutorId()] ?? null;
                                ?>
                                <tr>
                                    <td class="text-nowrap">
                                        <?= InputUtils::escapeHTML(DateTimeUtils::formatWithMonthNames($data, 'j M Y')) ?>
                                        <?php if ($autor !== null) : ?><div class="small text-body-secondary"><?= InputUtils::escapeHTML($autor->getFullName()) ?></div><?php endif; ?>
                                    </td>
                                    <td class="w-25">
                                        <?php if (!$relatorio->getRealizada()) : ?>
                                            <span class="badge bg-secondary-lt"><?= gettext('Não houve encontro') ?></span>
                                        <?php else : ?>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="text-nowrap"><?= (int) $relatorio->getPresentes() ?>/<?= $total ?></span>
                                                <div class="progress progress-sm flex-fill" role="img" aria-label="<?= $porcento ?>%">
                                                    <div class="progress-bar" style="width: <?= $porcento ?>%"></div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end"><?= (int) $relatorio->getVisitantes() ?></td>
                                    <td class="text-body-secondary small"><?= InputUtils::escapeHTML(mb_strimwidth((string) $relatorio->getObservacao(), 0, 90, '…')) ?></td>
                                    <td>
                                        <a class="btn btn-sm btn-ghost-secondary" href="<?= $base ?>/relatorio?data=<?= $data?->format('Y-m-d') ?>" title="<?= gettext('Abrir o relatório') ?>" aria-label="<?= gettext('Abrir o relatório') ?>"><i class="fa-solid fa-pen"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5"><?= gettext('Líder') ?></dt>
                    <dd class="col-7"><?= $lider === null ? '—' : InputUtils::escapeHTML($lider->getFullName()) ?></dd>
                    <?php if ($anfitriao !== null) : ?>
                        <dt class="col-5"><?= gettext('Anfitrião') ?></dt>
                        <dd class="col-7"><?= InputUtils::escapeHTML($anfitriao->getFullName()) ?></dd>
                    <?php endif; ?>
                    <dt class="col-5"><?= gettext('Encontro') ?></dt>
                    <dd class="col-7"><?= InputUtils::escapeHTML(CelulaService::nomeDoDia((int) $celula->getDiaDaSemana()) . ', ' . $celula->getHorario()) ?></dd>
                    <?php if ($endereco !== '') : ?>
                        <dt class="col-5"><?= gettext('Endereço') ?></dt>
                        <dd class="col-7">
                            <?= InputUtils::escapeHTML($endereco) ?>
                            <?php if ($rota !== '') : ?>
                                <div><a href="<?= InputUtils::escapeAttribute($rota) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-diamond-turn-right me-1"></i><?= gettext('Como chegar') ?></a></div>
                            <?php endif; ?>
                        </dd>
                    <?php endif; ?>
                    <?php if ($mae !== null) : ?>
                        <dt class="col-5"><?= gettext('Nasceu de') ?></dt>
                        <dd class="col-7"><a href="<?= $raiz ?>/v2/celulas/<?= (int) $mae->getId() ?>"><?= InputUtils::escapeHTML((string) $mae->getNome()) ?></a></dd>
                    <?php endif; ?>
                    <?php if ($filhas !== []) : ?>
                        <dt class="col-5"><?= gettext('Multiplicou em') ?></dt>
                        <dd class="col-7">
                            <?php foreach ($filhas as $i => $filha) : ?><?= $i > 0 ? ', ' : '' ?><a href="<?= $raiz ?>/v2/celulas/<?= (int) $filha->getId() ?>"><?= InputUtils::escapeHTML((string) $filha->getNome()) ?></a><?php endforeach; ?>
                        </dd>
                    <?php endif; ?>
                </dl>
                <?php if ($equipe) : ?>
                    <a class="btn btn-outline-secondary w-100 mt-3" href="<?= $base ?>/editar" id="celulaEditar"><i class="fa-solid fa-pen me-1"></i><?= gettext('Editar a célula') ?></a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mt-3" id="celulaParticipantes">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Participantes') ?></h3>
                <div class="card-actions"><span class="badge bg-secondary-lt"><?= $total ?></span></div>
            </div>
            <div class="card-body border-bottom">
                <form method="get" action="<?= $base ?>" class="d-flex gap-2" role="search">
                    <input class="form-control" type="search" name="buscar" id="celulaBuscar" value="<?= InputUtils::escapeAttribute($busca) ?>" placeholder="<?= gettext('Incluir alguém: digite o nome') ?>" autocomplete="off">
                    <button class="btn btn-outline-primary" type="submit" aria-label="<?= gettext('Buscar') ?>"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
                <?php if ($busca !== '') : ?>
                    <div class="mt-2" id="celulaCandidatos">
                        <?php if ($candidatos === []) : ?>
                            <div class="small text-body-secondary"><?= gettext('Ninguém encontrado fora da célula. Confira o nome ou cadastre a pessoa primeiro.') ?></div>
                        <?php endif; ?>
                        <?php foreach ($candidatos as $pessoa) : ?>
                            <form method="post" action="<?= $base ?>/participantes" class="d-flex align-items-center gap-2 py-1">
                                <?= CSRFUtils::getTokenInputField() ?>
                                <input type="hidden" name="pessoa" value="<?= (int) $pessoa->getId() ?>">
                                <span class="flex-fill text-truncate"><?= InputUtils::escapeHTML($pessoa->getFullName()) ?></span>
                                <button class="btn btn-sm btn-outline-primary" type="submit"><?= gettext('Incluir') ?></button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($participantes as $pessoa) :
                    $id = (int) $pessoa->getId();
                    ?>
                    <div class="list-group-item d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm"><?= InputUtils::escapeHTML($iniciais($pessoa->getFullName())) ?></span>
                        <div class="flex-fill text-truncate">
                            <?= InputUtils::escapeHTML($pessoa->getFullName()) ?>
                            <?php if ($id === (int) $celula->getLiderId()) : ?>
                                <span class="badge bg-primary-lt ms-1"><?= gettext('Líder') ?></span>
                            <?php elseif ($id === (int) $celula->getAnfitriaoId()) : ?>
                                <span class="badge bg-azure-lt ms-1"><?= gettext('Anfitrião') ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($id !== (int) $celula->getLiderId()) : ?>
                            <form method="post" action="<?= $base ?>/participantes/<?= $id ?>/remover" data-confirm="<?= InputUtils::escapeAttribute(sprintf(gettext('Tirar %s da célula?'), $pessoa->getFullName())) ?>">
                                <?= CSRFUtils::getTokenInputField() ?>
                                <button class="btn btn-sm btn-ghost-danger" type="submit" title="<?= gettext('Tirar da célula') ?>" aria-label="<?= gettext('Tirar da célula') ?>"><i class="fa-solid fa-user-minus"></i></button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-celulas.min.js') ?>"></script>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
