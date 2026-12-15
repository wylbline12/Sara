<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Consolidacao\ConsolidacaoService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var array<string, list<array{acompanhamento: \ChurchCRM\model\ChurchCRM\Acompanhamento, pessoa: \ChurchCRM\model\ChurchCRM\Person, situacao: string}>> $quadro */
/** @var array<int, string> $responsaveis */
/** @var bool $meus */
/** @var string $busca */
/** @var list<\ChurchCRM\model\ChurchCRM\Person> $candidatos */
/** @var int $novosDoSite */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$selo = [
    'atrasado' => ['bg-red-lt text-red', gettext('Atrasado')],
    'hoje' => ['bg-orange-lt text-orange', gettext('Hoje')],
    'em-breve' => ['bg-azure-lt text-azure', ''],
    'depois' => ['bg-secondary-lt', ''],
    'sem-data' => ['bg-secondary-lt', gettext('Sem data')],
    'concluido' => ['bg-green-lt text-green', gettext('Membro')],
];
$iniciais = static function (string $nome): string {
    $partes = preg_split('/\s+/u', trim($nome)) ?: [''];

    return mb_strtoupper(mb_substr($partes[0], 0, 1) . (count($partes) > 1 ? mb_substr((string) end($partes), 0, 1) : ''));
};
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver o acompanhamento dos visitantes dela.') ?></div>
<?php else : ?>
<div id="consolidacao">
    <?php include __DIR__ . "/../rede/_filtro-equipe.php"; ?>
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <div class="btn-group" role="group" aria-label="<?= gettext('Quem aparece') ?>">
            <a class="btn <?= $meus ? 'btn-outline-secondary' : 'btn-secondary' ?>" href="<?= $raiz ?>/v2/consolidacao"><?= gettext('Todos') ?></a>
            <a class="btn <?= $meus ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="<?= $raiz ?>/v2/consolidacao?meus=1" id="consolidacaoMeus"><?= gettext('Só os meus') ?></a>
        </div>
        <form class="ms-md-auto d-flex gap-2 flex-grow-1 flex-md-grow-0" method="get" action="<?= $raiz ?>/v2/consolidacao" role="search">
            <?php if ($meus) : ?><input type="hidden" name="meus" value="1"><?php endif; ?>
            <input class="form-control" type="search" name="buscar" id="consolidacaoBuscar" value="<?= InputUtils::escapeAttribute($busca) ?>" placeholder="<?= gettext('Acompanhar alguém: digite o nome') ?>" autocomplete="off">
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-user-plus me-1"></i><?= gettext('Buscar') ?></button>
        </form>
    </div>

    <?php if ($busca !== '') : ?>
        <div class="card mb-3" id="consolidacaoCandidatos">
            <div class="card-header"><h3 class="card-title"><?= sprintf(gettext('Pessoas com "%s"'), InputUtils::escapeHTML($busca)) ?></h3></div>
            <?php if ($candidatos === []) : ?>
                <div class="card-body text-body-secondary"><?= gettext('Ninguém encontrado fora do acompanhamento. Confira o nome ou cadastre a pessoa primeiro.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($candidatos as $pessoa) : ?>
                        <div class="list-group-item d-flex align-items-center gap-3">
                            <span class="avatar avatar-sm"><?= InputUtils::escapeHTML($iniciais($pessoa->getFullName())) ?></span>
                            <div class="flex-fill">
                                <div><?= InputUtils::escapeHTML($pessoa->getFullName()) ?></div>
                                <div class="small text-body-secondary"><?= InputUtils::escapeHTML((string) ($pessoa->getCellPhone() ?: $pessoa->getEmail())) ?></div>
                            </div>
                            <form method="post" action="<?= $raiz ?>/v2/consolidacao/iniciar">
                                <?= CSRFUtils::getTokenInputField() ?>
                                <input type="hidden" name="pessoa" value="<?= (int) $pessoa->getId() ?>">
                                <button class="btn btn-outline-primary btn-sm" type="submit"><?= gettext('Acompanhar') ?></button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($novosDoSite > 0) : ?>
        <div class="alert alert-info d-flex align-items-center gap-2" id="consolidacaoNovosDoSite">
            <i class="fa-solid fa-globe"></i>
            <div class="flex-fill"><?= InputUtils::escapeHTML(sprintf(
                ngettext('%d visitante deixou os dados no site e ainda não foi cadastrado.', '%d visitantes deixaram os dados no site e ainda não foram cadastrados.', $novosDoSite),
                $novosDoSite
            )) ?> <?= gettext('Ao cadastrar, eles entram aqui.') ?></div>
            <a class="btn btn-sm btn-info" href="<?= $raiz ?>/v2/site/mensagens"><?= gettext('Ver mensagens do site') ?></a>
        </div>
    <?php endif; ?>

    <div class="row row-cards" id="consolidacaoQuadro">
        <?php foreach ($quadro as $etapa => $cartoes) : ?>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card h-100" data-etapa="<?= InputUtils::escapeAttribute($etapa) ?>">
                    <div class="card-header">
                        <h3 class="card-title"><?= InputUtils::escapeHTML(ConsolidacaoService::nomeDaEtapa($etapa)) ?></h3>
                        <span class="badge bg-secondary-lt ms-auto"><?= count($cartoes) ?></span>
                    </div>
                    <?php if ($cartoes === []) : ?>
                        <div class="card-body text-body-secondary small"><?= $etapa === 'membro' ? gettext('Quem virar membro aparece aqui por 30 dias.') : gettext('Ninguém nesta etapa.') ?></div>
                    <?php else : ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($cartoes as $cartao) :
                                $acompanhamento = $cartao['acompanhamento'];
                                $pessoa = $cartao['pessoa'];
                                [$classe, $rotulo] = $selo[$cartao['situacao']];
                                $proximo = $acompanhamento->getProximoContato('Y-m-d');
                                $titulo = $proximo === null ? '' : sprintf(gettext('Próximo contato: %s'), DateTimeUtils::formatDate($proximo));
                                $responsavel = $responsaveis[(int) $acompanhamento->getResponsavelId()] ?? null;
                                ?>
                                <a class="list-group-item list-group-item-action" href="<?= $raiz ?>/v2/consolidacao/<?= (int) $acompanhamento->getId() ?>" data-situacao="<?= InputUtils::escapeAttribute($cartao['situacao']) ?>" title="<?= InputUtils::escapeAttribute($titulo) ?>">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar avatar-sm"><?= InputUtils::escapeHTML($iniciais($pessoa->getFullName())) ?></span>
                                        <div class="flex-fill text-truncate">
                                            <div class="text-truncate fw-medium"><?= InputUtils::escapeHTML($pessoa->getFullName()) ?></div>
                                            <div class="small text-body-secondary text-truncate">
                                                <?= $responsavel === null ? gettext('Sem responsável') : InputUtils::escapeHTML($responsavel) ?>
                                                <?php if ($acompanhamento->getOrigem() === 'site') : ?> · <?= gettext('site') ?><?php elseif ($acompanhamento->getOrigem() === 'celula') : ?> · <?= gettext('célula') ?><?php endif; ?>
                                            </div>
                                        </div>
                                        <span class="badge <?= $classe ?>">
                                            <?= InputUtils::escapeHTML($rotulo !== '' ? $rotulo : DateTimeUtils::formatWithMonthNames(new DateTimeImmutable((string) $proximo), 'j M')) ?>
                                        </span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
