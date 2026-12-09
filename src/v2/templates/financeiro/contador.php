<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var \DateTimeImmutable $de */
/** @var \DateTimeImmutable $ate */
/** @var ?array<string, mixed> $relatorio */
/** @var \Closure $moeda */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$csv = $raiz . '/v2/financeiro/contador?' . http_build_query(['de' => $de->format('Y-m-d'), 'ate' => $ate->format('Y-m-d'), 'formato' => 'csv']);
$atalhos = [
    gettext('Mês passado') => [new \DateTimeImmutable('first day of last month'), new \DateTimeImmutable('last day of last month')],
    gettext('Este mês') => [new \DateTimeImmutable('first day of this month'), new \DateTimeImmutable('last day of this month')],
    gettext('Este ano') => [new \DateTimeImmutable('first day of january this year'), new \DateTimeImmutable('last day of december this year')],
    gettext('Ano passado') => [new \DateTimeImmutable('first day of january last year'), new \DateTimeImmutable('last day of december last year')],
];
$bloco = static function (string $titulo, array $linhas, float $total, string $classe) use ($moeda): void {
    ?>
    <div class="card h-100">
        <div class="card-header"><h3 class="card-title"><?= $titulo ?></h3></div>
        <?php if ($linhas === []) : ?>
            <div class="card-body text-body-secondary small"><?= gettext('Nada no período.') ?></div>
        <?php else : ?>
            <table class="table table-sm card-table">
                <tbody>
                    <?php foreach ($linhas as $nome => $valor) : ?>
                        <tr><td><?= InputUtils::escapeHTML((string) $nome) ?></td><td class="text-end text-nowrap financeiro-valor"><?= $moeda($valor) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot><tr class="fw-bold"><td><?= gettext('Total') ?></td><td class="text-end text-nowrap financeiro-valor <?= $classe ?>"><?= $moeda($total) ?></td></tr></tfoot>
            </table>
        <?php endif; ?>
    </div>
    <?php
};
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.css') ?>">

<div id="financeiroContador">
    <?php if ($semIgreja) : ?>
        <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para gerar o relatório.') ?></div>
    <?php else : ?>
        <form method="get" class="card mb-3 d-print-none">
            <div class="card-body d-flex flex-wrap align-items-end gap-2">
                <div>
                    <label class="form-label" for="financeiroDe"><?= gettext('De') ?></label>
                    <input type="date" class="form-control" id="financeiroDe" name="de" value="<?= $de->format('Y-m-d') ?>" required>
                </div>
                <div>
                    <label class="form-label" for="financeiroAte"><?= gettext('Até') ?></label>
                    <input type="date" class="form-control" id="financeiroAte" name="ate" value="<?= $ate->format('Y-m-d') ?>" required>
                </div>
                <button type="submit" class="btn btn-primary"><?= gettext('Gerar') ?></button>
                <div class="btn-list ms-md-auto">
                    <?php foreach ($atalhos as $rotulo => [$inicio, $fim]) : ?>
                        <a class="btn btn-sm btn-ghost-secondary" href="?<?= http_build_query(['de' => $inicio->format('Y-m-d'), 'ate' => $fim->format('Y-m-d')]) ?>"><?= $rotulo ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </form>

        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <h2 class="h3 mb-0"><?= sprintf(gettext('De %s a %s'), $de->format('d/m/Y'), $ate->format('d/m/Y')) ?></h2>
            <div class="btn-list ms-auto d-print-none">
                <button type="button" class="btn btn-outline-secondary" data-financeiro-imprimir><i class="fa-solid fa-print me-1"></i><?= gettext('Imprimir') ?></button>
                <a class="btn btn-primary" href="<?= $csv ?>"><i class="fa-solid fa-file-csv me-1"></i><?= gettext('Baixar planilha (CSV)') ?></a>
            </div>
        </div>

        <?php if ($relatorio['abertas'] > 0) : ?>
            <div class="alert alert-warning d-print-none"><?= sprintf(ngettext('%d conta vencida até o fim do período ainda está em aberto: ela não entra no relatório até ser baixada.', '%d contas vencidas até o fim do período ainda estão em aberto: elas não entram no relatório até serem baixadas.', $relatorio['abertas']), $relatorio['abertas']) ?></div>
        <?php endif; ?>

        <div class="row row-cards mb-3">
            <div class="col-sm-4"><div class="card card-sm"><div class="card-body"><div class="small text-body-secondary"><?= gettext('Entradas') ?></div><div class="fs-2 fw-bold text-success financeiro-valor"><?= $moeda($relatorio['totalEntradas']) ?></div></div></div></div>
            <div class="col-sm-4"><div class="card card-sm"><div class="card-body"><div class="small text-body-secondary"><?= gettext('Saídas') ?></div><div class="fs-2 fw-bold text-orange financeiro-valor"><?= $moeda($relatorio['totalSaidas']) ?></div></div></div></div>
            <div class="col-sm-4"><div class="card card-sm"><div class="card-body"><div class="small text-body-secondary"><?= gettext('Resultado do período') ?></div><div class="fs-2 fw-bold financeiro-valor <?= $relatorio['saldo'] < 0 ? 'text-danger' : '' ?>"><?= $moeda($relatorio['saldo']) ?></div></div></div></div>
        </div>

        <div class="row row-cards mb-3">
            <div class="col-md-6 col-xl-3"><?php $bloco(gettext('Contribuições por fundo'), $relatorio['entradasPorFundo'], array_sum($relatorio['entradasPorFundo']), 'text-success'); ?></div>
            <div class="col-md-6 col-xl-3"><?php $bloco(gettext('Outras entradas'), $relatorio['entradasPorCategoria'], array_sum($relatorio['entradasPorCategoria']), 'text-success'); ?></div>
            <div class="col-md-6 col-xl-3"><?php $bloco(gettext('Saídas por categoria'), $relatorio['saidasPorCategoria'], $relatorio['totalSaidas'], ''); ?></div>
            <div class="col-md-6 col-xl-3"><?php $bloco(gettext('Saídas por centro de custo'), $relatorio['saidasPorCentro'], $relatorio['totalSaidas'], ''); ?></div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title"><?= gettext('Movimentos') ?></h3></div>
            <?php if ($relatorio['movimentos'] === []) : ?>
                <div class="card-body text-body-secondary"><?= gettext('Nenhum movimento no período.') ?></div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-sm table-vcenter card-table" id="financeiroMovimentos">
                        <thead>
                            <tr>
                                <th><?= gettext('Data') ?></th>
                                <th><?= gettext('Categoria') ?></th>
                                <th><?= gettext('Descrição') ?></th>
                                <th class="d-none d-lg-table-cell"><?= gettext('Fornecedor ou pagador') ?></th>
                                <th class="d-none d-lg-table-cell"><?= gettext('Documento') ?></th>
                                <th class="text-end"><?= gettext('Valor') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($relatorio['movimentos'] as $m) : ?>
                                <tr>
                                    <td class="text-nowrap"><?= (new \DateTimeImmutable($m['data']))->format('d/m/Y') ?></td>
                                    <td><?= InputUtils::escapeHTML($m['categoria']) ?><?= $m['centro'] !== '' ? '<div class="small text-body-secondary">' . InputUtils::escapeHTML($m['centro']) . '</div>' : '' ?></td>
                                    <td><?= InputUtils::escapeHTML($m['descricao']) ?></td>
                                    <td class="d-none d-lg-table-cell"><?= InputUtils::escapeHTML($m['parte']) ?></td>
                                    <td class="d-none d-lg-table-cell"><?= InputUtils::escapeHTML($m['documento']) ?></td>
                                    <td class="text-end text-nowrap financeiro-valor <?= $m['valor'] >= 0 ? 'text-success' : '' ?>"><?= $moeda($m['valor']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
