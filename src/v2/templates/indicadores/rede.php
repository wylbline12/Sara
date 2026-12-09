<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

/** @var int $meses */
/** @var int[] $periodos */
/** @var array<string, \DateTimeImmutable> $janelas */
/** @var list<array<string, mixed>> $igrejas */
/** @var array<string, mixed> $rede */
/** @var array{meses: string[], series: list<array{id: int, nome: string, valores: int[]}>} $grafico */
/** @var int $limite */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$data = static fn (\DateTimeImmutable $d): string => $d->format('d/m/Y');
$numero = static fn (int $n): string => number_format($n, 0, ',', '.');
$decimal = static fn (?float $n): string => $n === null ? '—' : number_format($n, 1, ',', '.');
$porcento = static fn (?float $n): string => $n === null ? '—' : number_format($n, 1, ',', '.') . '%';
$nomesDosMeses = [gettext('jan'), gettext('fev'), gettext('mar'), gettext('abr'), gettext('mai'), gettext('jun'), gettext('jul'), gettext('ago'), gettext('set'), gettext('out'), gettext('nov'), gettext('dez')];
$mesCurto = static function (string $mes) use ($nomesDosMeses): string {
    [$ano, $m] = explode('-', $mes);

    return $nomesDosMeses[(int) $m - 1] . '/' . substr($ano, 2);
};
$variacao = static function (?float $v): string {
    if ($v === null) {
        return '<span class="text-body-secondary">' . gettext('sem base') . '</span>';
    }
    if ($v > 0) {
        return '<span class="text-success text-nowrap"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> ' . number_format($v, 1, ',', '.') . '%</span>';
    }
    if ($v < 0) {
        return '<span class="text-danger text-nowrap"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i> ' . number_format(abs($v), 1, ',', '.') . '%</span>';
    }

    return '<span class="text-body-secondary">' . gettext('estável') . '</span>';
};
$tiles = [
    [gettext('Pessoas ativas'), $numero($rede['pessoas']), sprintf(gettext('%s membros'), $numero($rede['membros']))],
    [gettext('Novos cadastros'), $numero($rede['novos']), $variacao($rede['novosVariacao']) . ' ' . gettext('vs. período anterior')],
    [gettext('Frequentaram'), $numero($rede['frequentes']), $variacao($rede['frequentesVariacao']) . ' ' . gettext('vs. período anterior')],
    [gettext('Retenção'), $porcento($rede['retencao']), sprintf(gettext('%s de %s voltaram'), $numero($rede['retidos']), $numero($rede['frequentesAnterior']))],
    [gettext('Servindo'), $porcento($rede['servindo']), sprintf(gettext('%s voluntários escalados'), $numero($rede['servos']))],
    [gettext('Sobrecarregados'), $numero($rede['sobrecarregados']), sprintf(gettext('mais de %d escalações no período'), $limite)],
];

// Mais de oito igrejas no gráfico: as menores vão juntas em "Outras" para as cores continuarem distintas.
$series = $grafico['series'];
if (count($series) > 8) {
    usort($series, static fn (array $a, array $b): int => array_sum($b['valores']) <=> array_sum($a['valores']));
    $outras = array_slice($series, 7);
    $series = array_slice($series, 0, 7);
    $series[] = [
        'id' => -1,
        'nome' => gettext('Outras'),
        'valores' => array_map(static fn (int $i): int => array_sum(array_map(static fn (array $s): int => $s['valores'][$i], $outras)), array_keys($grafico['meses'])),
    ];
}
$totaisPorMes = array_map(static fn (int $i): int => array_sum(array_map(static fn (array $s): int => $s['valores'][$i], $series)), array_keys($grafico['meses']));
$maior = max(1, ...$totaisPorMes);
$temCadastros = array_sum($totaisPorMes) > 0;
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-indicadores.min.css') ?>">

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div class="btn-group" role="group" aria-label="<?= gettext('Período') ?>">
        <?php foreach ($periodos as $opcao) : ?>
            <a href="<?= $raiz ?>/v2/indicadores?meses=<?= $opcao ?>" class="btn <?= $opcao === $meses ? 'btn-primary' : 'btn-outline-secondary' ?>"<?= $opcao === $meses ? ' aria-current="page"' : '' ?>>
                <?= sprintf(gettext('%d meses'), $opcao) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <span class="text-body-secondary small">
        <?= sprintf(gettext('De %s a %s, comparado com %s a %s'), $data($janelas['inicio']), $data($janelas['fim']), $data($janelas['inicioAnterior']), $data($janelas['fimAnterior'])) ?>
    </span>
</div>

<div class="row row-cards mb-3">
    <?php foreach ($tiles as [$rotulo, $valor, $nota]) : ?>
        <div class="col-6 col-md-4 col-xxl-2">
            <div class="card card-sm h-100">
                <div class="card-body">
                    <div class="subheader"><?= $rotulo ?></div>
                    <div class="h1 mb-1 indicadores-numero"><?= $valor ?></div>
                    <div class="small text-body-secondary"><?= $nota ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title"><?= gettext('Por igreja') ?></h3>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table indicadores-tabela">
            <thead>
                <tr>
                    <th><?= gettext('Igreja') ?></th>
                    <th class="text-end"><?= gettext('Pessoas ativas') ?></th>
                    <th class="text-end"><?= gettext('Novos cadastros') ?></th>
                    <th class="text-end"><?= gettext('Novos membros') ?></th>
                    <th class="text-end"><?= gettext('Frequentaram') ?></th>
                    <th class="text-end"><?= gettext('Retenção') ?></th>
                    <th class="text-end"><?= gettext('Média na célula') ?></th>
                    <th class="text-end"><?= gettext('Visitantes integrados') ?></th>
                    <th class="text-end"><?= gettext('Servindo') ?></th>
                    <th class="text-end"><?= gettext('Escalações por voluntário') ?></th>
                    <th class="text-end"><?= gettext('Sobrecarregados') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ([...$igrejas, $rede] as $linha) : ?>
                    <?php $total = $linha['id'] === 0; ?>
                    <tr<?= $total ? ' class="indicadores-total"' : '' ?>>
                        <th scope="row" class="text-nowrap"><?= InputUtils::escapeHTML($linha['nome']) ?></th>
                        <td class="text-end">
                            <?= $numero($linha['pessoas']) ?>
                            <div class="small text-body-secondary text-nowrap"><?= sprintf(gettext('%s membros'), $numero($linha['membros'])) ?></div>
                        </td>
                        <td class="text-end">
                            <?= $numero($linha['novos']) ?>
                            <div class="small"><?= $variacao($linha['novosVariacao']) ?></div>
                        </td>
                        <td class="text-end">
                            <?= $numero($linha['novosMembros']) ?>
                            <div class="small text-body-secondary text-nowrap"><?= sprintf(gettext('antes: %s'), $numero($linha['novosMembrosAnterior'])) ?></div>
                        </td>
                        <td class="text-end">
                            <?= $numero($linha['frequentes']) ?>
                            <div class="small"><?= $variacao($linha['frequentesVariacao']) ?></div>
                        </td>
                        <td class="text-end">
                            <?= $porcento($linha['retencao']) ?>
                            <?php if ($linha['retencao'] !== null) : ?>
                                <div class="small text-body-secondary text-nowrap"><?= sprintf(gettext('%s de %s'), $numero($linha['retidos']), $numero($linha['frequentesAnterior'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?= $decimal($linha['mediaCelula']) ?>
                            <?php if ($linha['reunioes'] > 0) : ?>
                                <div class="small text-body-secondary text-nowrap"><?= sprintf(ngettext('%s reunião', '%s reuniões', $linha['reunioes']), $numero($linha['reunioes'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?= $porcento($linha['consolidacao']) ?>
                            <?php if ($linha['consolidacaoEntraram'] > 0) : ?>
                                <div class="small text-body-secondary text-nowrap"><?= sprintf(gettext('%s de %s'), $numero($linha['consolidacaoIntegrados']), $numero($linha['consolidacaoEntraram'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?= $porcento($linha['servindo']) ?>
                            <div class="small text-body-secondary text-nowrap"><?= sprintf(gettext('%s pessoas'), $numero($linha['servos'])) ?></div>
                        </td>
                        <td class="text-end"><?= $decimal($linha['media']) ?></td>
                        <td class="text-end">
                            <?php if ($linha['sobrecarregados'] > 0) : ?>
                                <span class="text-warning text-nowrap"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> <?= $numero($linha['sobrecarregados']) ?></span>
                            <?php else : ?>
                                0
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title"><?= gettext('Novos cadastros por mês') ?></h3>
    </div>
    <div class="card-body">
        <?php if (!$temCadastros) : ?>
            <p class="text-body-secondary mb-0"><?= gettext('Nenhuma pessoa cadastrada nesses meses.') ?></p>
        <?php else : ?>
            <?php if (count($series) > 1) : ?>
                <ul class="indicadores-legenda list-unstyled d-flex flex-wrap gap-3 mb-3">
                    <?php foreach ($series as $i => $serie) : ?>
                        <li><span class="indicadores-chave indicadores-serie-<?= $i + 1 ?>" aria-hidden="true"></span><?= InputUtils::escapeHTML($serie['nome']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <div class="indicadores-grafico" role="img" aria-label="<?= gettext('Novos cadastros por mês, por igreja. Os números estão na tabela abaixo do gráfico.') ?>">
                <?php foreach ($grafico['meses'] as $m => $mes) : ?>
                    <div class="indicadores-coluna" tabindex="0">
                        <div class="indicadores-pilha">
                            <span class="indicadores-rotulo"><?= $numero($totaisPorMes[$m]) ?></span>
                            <div class="indicadores-barra" style="height: <?= round(100 * $totaisPorMes[$m] / $maior, 2) ?>%">
                                <?php foreach (array_reverse($series, true) as $i => $serie) : ?>
                                    <?php if ($serie['valores'][$m] > 0) : ?>
                                        <span class="indicadores-segmento indicadores-serie-<?= $i + 1 ?>" style="flex-grow: <?= $serie['valores'][$m] ?>"></span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <span class="indicadores-mes"><?= $mesCurto($mes) ?></span>
                        <div class="indicadores-dica" role="tooltip">
                            <strong><?= $mesCurto($mes) ?></strong>
                            <?php foreach ($series as $i => $serie) : ?>
                                <span><span class="indicadores-chave indicadores-serie-<?= $i + 1 ?>" aria-hidden="true"></span><?= InputUtils::escapeHTML($serie['nome']) ?>: <?= $numero($serie['valores'][$m]) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <details class="mt-3">
                <summary><?= gettext('Ver em tabela') ?></summary>
                <div class="table-responsive mt-2">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th><?= gettext('Igreja') ?></th>
                                <?php foreach ($grafico['meses'] as $mes) : ?>
                                    <th class="text-end"><?= $mesCurto($mes) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($series as $serie) : ?>
                                <tr>
                                    <th scope="row" class="text-nowrap"><?= InputUtils::escapeHTML($serie['nome']) ?></th>
                                    <?php foreach ($serie['valores'] as $valor) : ?>
                                        <td class="text-end"><?= $numero($valor) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><?= gettext('Como cada número é contado') ?></h3>
    </div>
    <div class="card-body">
        <dl class="row mb-0 small">
            <dt class="col-md-3"><?= gettext('Pessoas ativas') ?></dt>
            <dd class="col-md-9"><?= gettext('Cadastros da igreja que não foram desativados, hoje.') ?></dd>
            <dt class="col-md-3"><?= gettext('Novos cadastros e membros') ?></dt>
            <dd class="col-md-9"><?= gettext('Pessoas incluídas, e pessoas com data de membresia, dentro do período. A seta compara com o período anterior de mesmo tamanho.') ?></dd>
            <dt class="col-md-3"><?= gettext('Frequentaram') ?></dt>
            <dd class="col-md-9"><?= gettext('Pessoas diferentes com presença registrada num evento ou numa reunião de célula da igreja.') ?></dd>
            <dt class="col-md-3"><?= gettext('Retenção') ?></dt>
            <dd class="col-md-9"><?= gettext('Dos que frequentaram no período anterior, quantos voltaram a frequentar neste.') ?></dd>
            <dt class="col-md-3"><?= gettext('Visitantes integrados') ?></dt>
            <dd class="col-md-9"><?= gettext('Visitantes que entraram na consolidação no período e já chegaram à integração ou a membro.') ?></dd>
            <dt class="col-md-3"><?= gettext('Servindo') ?></dt>
            <dd class="col-md-9"><?= gettext('Pessoas escaladas nos ministérios da igreja, sobre os membros e frequentadores regulares ativos.') ?></dd>
            <dt class="col-md-3"><?= gettext('Sobrecarregados') ?></dt>
            <dd class="col-md-9"><?= sprintf(gettext('Voluntários com mais de %d escalações no período (mais de uma por semana, em média). Na linha da rede, quem serve em mais de uma igreja tem as escalações somadas.'), $limite) ?></dd>
        </dl>
    </div>
</div>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
