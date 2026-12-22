<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Financeiro\ConciliacaoService;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Extrato $extrato */
/** @var array<string, mixed> $relatorio */
/** @var \Closure $moeda */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/financeiro/conciliacao/' . (int) $extrato->getId();
$pendentes = array_values(array_filter($relatorio['linhas'], static fn (array $l): bool => $l['item']->getSituacao() === ConciliacaoService::PENDENTE));
$conciliadas = array_values(array_filter($relatorio['linhas'], static fn (array $l): bool => $l['item']->getSituacao() === ConciliacaoService::CONCILIADO));
$ignoradas = array_values(array_filter($relatorio['linhas'], static fn (array $l): bool => $l['item']->getSituacao() === ConciliacaoService::IGNORADO));
$linkDoVinculo = static fn (array $v): string => $v['tipo'] === 'deposito' ? $raiz . '/finance/deposit/' . (int) $v['id'] : $raiz . '/v2/financeiro/' . (int) $v['id'];
$tabelaDoExtrato = static function (array $linhas, bool $comVinculo) use ($moeda, $linkDoVinculo): void {
    ?>
    <div class="table-responsive">
        <table class="table table-sm table-vcenter card-table">
            <thead>
                <tr>
                    <th><?= gettext('Data') ?></th>
                    <th><?= gettext('No banco') ?></th>
                    <?php if ($comVinculo) : ?><th class="d-none d-md-table-cell"><?= gettext('No sistema') ?></th><?php endif; ?>
                    <th class="text-end"><?= gettext('Valor') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($linhas as ['item' => $item, 'vinculo' => $vinculo]) : $valor = (float) $item->getValor(); ?>
                    <tr>
                        <td class="text-nowrap"><?= $item->getData()->format('d/m/Y') ?></td>
                        <td class="text-break"><?= InputUtils::escapeHTML((string) $item->getDescricao()) ?></td>
                        <?php if ($comVinculo) : ?>
                            <td class="d-none d-md-table-cell small">
                                <?php if ($vinculo !== null) : ?>
                                    <a href="<?= $linkDoVinculo($vinculo) ?>"><?= InputUtils::escapeHTML((string) $vinculo['titulo']) ?></a>
                                    <div class="text-body-secondary"><?= InputUtils::escapeHTML((string) $vinculo['detalhe']) ?></div>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td class="text-end text-nowrap financeiro-valor <?= $valor > 0 ? 'text-success' : '' ?>"><?= $moeda($valor) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
};
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.css') ?>">

<div id="conciliacaoRelatorioPagina">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <div class="text-body-secondary">
            <?= InputUtils::escapeHTML(trim(implode(' · ', array_filter([(string) $extrato->getBanco(), (string) $extrato->getConta(), (string) $extrato->getArquivo()])))) ?>
        </div>
        <div class="btn-list ms-auto d-print-none">
            <a class="btn btn-outline-secondary" href="<?= $base ?>"><i class="fa-solid fa-arrow-left me-1"></i><?= gettext('Voltar à revisão') ?></a>
            <button type="button" class="btn btn-outline-secondary" data-financeiro-imprimir><i class="fa-solid fa-print me-1"></i><?= gettext('Imprimir') ?></button>
            <a class="btn btn-primary" href="<?= $base ?>/relatorio?formato=csv"><i class="fa-solid fa-file-csv me-1"></i><?= gettext('Baixar planilha (CSV)') ?></a>
        </div>
    </div>

    <?php if ($relatorio['pendentes']['quantas'] === 0 && $relatorio['soNoSistema'] === []) : ?>
        <div class="alert alert-success" id="conciliacaoFechada"><i class="fa-solid fa-circle-check me-2"></i><?= gettext('Extrato conciliado: tudo o que está no banco foi conferido com o sistema.') ?></div>
    <?php endif; ?>

    <div class="row row-cards mb-3" id="conciliacaoResumo">
        <?php foreach ([
            [gettext('Entradas no banco'), $moeda($relatorio['entradas']), 'text-success', ''],
            [gettext('Saídas no banco'), $moeda($relatorio['saidas']), 'text-orange', ''],
            [gettext('Conciliadas'), (string) $relatorio['conciliadas']['quantas'], 'text-success', $moeda($relatorio['conciliadas']['valor'])],
            [gettext('Pendentes'), (string) $relatorio['pendentes']['quantas'], $relatorio['pendentes']['quantas'] > 0 ? 'text-danger' : 'text-secondary', $moeda($relatorio['pendentes']['valor'])],
            [gettext('Só no sistema'), (string) count($relatorio['soNoSistema']), $relatorio['soNoSistema'] !== [] ? 'text-warning' : 'text-secondary', $moeda($relatorio['valorSoNoSistema'])],
        ] as [$rotulo, $valor, $cor, $nota]) : ?>
            <div class="col-6 col-md-4 col-xl">
                <div class="card card-sm h-100">
                    <div class="card-body">
                        <div class="small text-body-secondary"><?= $rotulo ?></div>
                        <div class="fs-2 fw-bold financeiro-valor <?= $cor ?>"><?= $valor ?></div>
                        <?php if ($nota !== '') : ?><div class="small text-body-secondary financeiro-valor"><?= $nota ?></div><?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card mb-3" id="conciliacaoPendentes">
        <div class="card-header"><h3 class="card-title"><?= gettext('No banco e não no sistema') ?></h3></div>
        <?php if ($pendentes === []) : ?>
            <div class="card-body small text-body-secondary"><?= gettext('Nenhuma linha pendente.') ?></div>
        <?php else : $tabelaDoExtrato($pendentes, false); endif; ?>
    </div>

    <div class="card mb-3" id="conciliacaoSoNoSistema">
        <div class="card-header"><h3 class="card-title"><?= gettext('No sistema e não no banco') ?></h3></div>
        <div class="card-body py-2 small text-body-secondary border-bottom"><?= gettext('Contas pagas e depósitos do período que nenhuma linha do extrato confirmou (pagamentos em dinheiro ficam de fora).') ?></div>
        <?php if ($relatorio['soNoSistema'] === []) : ?>
            <div class="card-body small text-body-secondary"><?= gettext('Nada.') ?></div>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-sm table-vcenter card-table">
                    <thead><tr><th><?= gettext('Data') ?></th><th><?= gettext('No sistema') ?></th><th class="text-end"><?= gettext('Valor') ?></th></tr></thead>
                    <tbody>
                        <?php foreach ($relatorio['soNoSistema'] as $c) : ?>
                            <tr>
                                <td class="text-nowrap"><?= (new \DateTimeImmutable($c['data']))->format('d/m/Y') ?></td>
                                <td><a href="<?= $linkDoVinculo($c) ?>"><?= InputUtils::escapeHTML($c['titulo']) ?></a> <span class="small text-body-secondary"><?= InputUtils::escapeHTML($c['detalhe']) ?></span></td>
                                <td class="text-end text-nowrap financeiro-valor <?= $c['valor'] > 0 ? 'text-success' : '' ?>"><?= $moeda($c['valor']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card mb-3" id="conciliacaoConciliadas">
        <div class="card-header"><h3 class="card-title"><?= gettext('Conciliadas') ?></h3></div>
        <?php if ($conciliadas === []) : ?>
            <div class="card-body small text-body-secondary"><?= gettext('Nenhuma ainda.') ?></div>
        <?php else : $tabelaDoExtrato($conciliadas, true); endif; ?>
    </div>

    <?php if ($ignoradas !== []) : ?>
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title"><?= gettext('Ignoradas') ?></h3></div>
            <?php $tabelaDoExtrato($ignoradas, false); ?>
        </div>
    <?php endif; ?>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
