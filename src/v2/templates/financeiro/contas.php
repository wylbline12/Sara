<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Financeiro\FinanceiroService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var \DateTimeImmutable $mes */
/** @var string $aba */
/** @var string $tipo */
/** @var int $centro */
/** @var string $busca */
/** @var bool $naoConferidas */
/** @var list<array{centro: \ChurchCRM\model\ChurchCRM\CentroDeCusto, ministerio: string}> $centros */
/** @var list<array{lancamento: \ChurchCRM\model\ChurchCRM\Lancamento, centro: string, situacao: string}> $contas */
/** @var ?array{aPagar: float, aReceber: float, vencidas: int, valorVencido: float, pagas: float, recebidas: float, contribuicoes: float, saldo: float} $resumo */
/** @var array<string, string> $formas */
/** @var \Closure $moeda */
/** @var string $voltar */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$meses = [1 => gettext('janeiro'), gettext('fevereiro'), gettext('março'), gettext('abril'), gettext('maio'), gettext('junho'), gettext('julho'), gettext('agosto'), gettext('setembro'), gettext('outubro'), gettext('novembro'), gettext('dezembro')];
$nomeDoMes = $meses[(int) $mes->format('n')] . ' ' . $mes->format('Y');
$filtros = ['mes' => $mes->format('Y-m'), 'aba' => $aba, 'tipo' => $tipo, 'centro' => $centro ?: '', 'busca' => $busca, 'conferir' => $naoConferidas ? '1' : ''];
$link = static fn (array $mais): string => $raiz . '/v2/financeiro?' . http_build_query(array_filter($mais + $filtros, static fn ($v) => $v !== '' && $v !== 'abertas'));
$abas = ['abertas' => gettext('Em aberto'), 'mes' => gettext('Vencem no mês'), 'pagas' => gettext('Pagas no mês'), 'canceladas' => gettext('Canceladas')];
$selos = [
    'vencida' => ['bg-danger-lt', gettext('Vencida')],
    'hoje' => ['bg-warning-lt', gettext('Vence hoje')],
    'a_vencer' => ['bg-secondary-lt', gettext('A vencer')],
    'pago' => ['bg-success-lt', gettext('Paga')],
    'cancelado' => ['bg-secondary-lt', gettext('Cancelada')],
];
$categoriasPagar = FinanceiroService::categorias('pagar');
$categoriasReceber = FinanceiroService::categorias('receber');
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.css') ?>">

<div id="financeiroContas">
    <?php if ($semIgreja) : ?>
        <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver as contas.') ?></div>
    <?php else : ?>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <div class="btn-group" role="group" aria-label="<?= gettext('Mês') ?>">
                <a class="btn btn-outline-secondary btn-icon" href="<?= $link(['mes' => $mes->modify('-1 month')->format('Y-m')]) ?>" aria-label="<?= gettext('Mês anterior') ?>"><i class="fa-solid fa-chevron-left"></i></a>
                <a class="btn btn-outline-secondary" href="<?= $link(['mes' => (new \DateTimeImmutable())->format('Y-m')]) ?>"><?= gettext('Este mês') ?></a>
                <a class="btn btn-outline-secondary btn-icon" href="<?= $link(['mes' => $mes->modify('+1 month')->format('Y-m')]) ?>" aria-label="<?= gettext('Próximo mês') ?>"><i class="fa-solid fa-chevron-right"></i></a>
            </div>
            <h2 class="h3 mb-0 financeiro-mes"><?= InputUtils::escapeHTML($nomeDoMes) ?></h2>
            <div class="btn-list ms-auto">
                <a class="btn btn-outline-secondary" href="<?= $raiz ?>/v2/financeiro/centros"><i class="fa-solid fa-sitemap me-1"></i><?= gettext('Centros e orçamento') ?></a>
                <a class="btn btn-outline-secondary" href="<?= $raiz ?>/v2/financeiro/contador"><i class="fa-solid fa-file-invoice me-1"></i><?= gettext('Relatório para o contador') ?></a>
                <a class="btn btn-outline-success" href="<?= $raiz ?>/v2/financeiro/nova?tipo=receber"><i class="fa-solid fa-arrow-down me-1"></i><?= gettext('A receber') ?></a>
                <a class="btn btn-primary" href="<?= $raiz ?>/v2/financeiro/nova"><i class="fa-solid fa-circle-plus me-1"></i><?= gettext('Conta a pagar') ?></a>
            </div>
        </div>

        <div class="row row-cards mb-3">
            <?php foreach ([
                [gettext('A pagar no mês'), $moeda($resumo['aPagar']), 'fa-file-invoice-dollar', 'text-primary', ''],
                [gettext('Vencidas'), $moeda($resumo['valorVencido']), 'fa-triangle-exclamation', $resumo['vencidas'] > 0 ? 'text-danger' : 'text-secondary', sprintf(ngettext('%d conta', '%d contas', $resumo['vencidas']), $resumo['vencidas'])],
                [gettext('Pago no mês'), $moeda($resumo['pagas']), 'fa-arrow-up', 'text-orange', ''],
                [gettext('Entrou no mês'), $moeda($resumo['contribuicoes'] + $resumo['recebidas']), 'fa-arrow-down', 'text-success', sprintf(gettext('%s em contribuições'), $moeda($resumo['contribuicoes']))],
                [gettext('Saldo do mês'), $moeda($resumo['saldo']), 'fa-scale-balanced', $resumo['saldo'] < 0 ? 'text-danger' : 'text-success', ''],
            ] as [$rotulo, $valor, $icone, $cor, $nota]) : ?>
                <div class="col-6 col-md-4 col-xl">
                    <div class="card card-sm h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <i class="fa-solid <?= $icone ?> fa-lg <?= $cor ?>"></i>
                            <div class="min-w-0">
                                <div class="fw-bold fs-3 lh-1 text-nowrap financeiro-valor"><?= $valor ?></div>
                                <div class="small text-body-secondary"><?= $rotulo ?></div>
                                <?php if ($nota !== '') : ?><div class="small text-body-secondary"><?= InputUtils::escapeHTML($nota) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <form class="d-flex flex-wrap gap-2 mb-3" method="get" role="search">
            <input type="hidden" name="mes" value="<?= $mes->format('Y-m') ?>">
            <?php if ($aba !== 'abertas') : ?><input type="hidden" name="aba" value="<?= InputUtils::escapeAttribute($aba) ?>"><?php endif; ?>
            <div class="input-icon flex-fill financeiro-busca">
                <span class="input-icon-addon"><i class="fa-solid fa-magnifying-glass"></i></span>
                <input type="search" class="form-control" name="busca" maxlength="60" value="<?= InputUtils::escapeAttribute($busca) ?>" placeholder="<?= gettext('Descrição, fornecedor ou documento') ?>" aria-label="<?= gettext('Buscar') ?>">
            </div>
            <select class="form-select financeiro-filtro" name="tipo" aria-label="<?= gettext('Tipo') ?>">
                <option value=""><?= gettext('Pagar e receber') ?></option>
                <option value="pagar" <?= $tipo === 'pagar' ? 'selected' : '' ?>><?= gettext('Só a pagar') ?></option>
                <option value="receber" <?= $tipo === 'receber' ? 'selected' : '' ?>><?= gettext('Só a receber') ?></option>
            </select>
            <select class="form-select financeiro-filtro" name="centro" aria-label="<?= gettext('Centro de custo') ?>">
                <option value=""><?= gettext('Todos os centros') ?></option>
                <?php foreach ($centros as ['centro' => $c]) : ?>
                    <option value="<?= (int) $c->getId() ?>" <?= $centro === (int) $c->getId() ? 'selected' : '' ?>><?= InputUtils::escapeHTML((string) $c->getNome()) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($aba === 'pagas') : ?>
                <label class="form-check align-self-center mb-0">
                    <input class="form-check-input" type="checkbox" name="conferir" value="1" <?= $naoConferidas ? 'checked' : '' ?>>
                    <span class="form-check-label"><?= gettext('Só as não conferidas') ?></span>
                </label>
            <?php endif; ?>
            <button class="btn btn-outline-secondary" type="submit"><?= gettext('Filtrar') ?></button>
        </form>

        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs">
                    <?php foreach ($abas as $valor => $rotulo) : ?>
                        <li class="nav-item"><a class="nav-link<?= $aba === $valor ? ' active' : '' ?>" href="<?= $link(['aba' => $valor, 'conferir' => '']) ?>"><?= $rotulo ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php if ($contas === []) : ?>
                <div class="card-body text-center text-body-secondary py-5">
                    <i class="fa-solid fa-file-invoice-dollar fa-2x mb-3 d-block"></i>
                    <?= $aba === 'abertas' ? gettext('Nenhuma conta em aberto até o fim deste mês.') : gettext('Nenhuma conta aqui.') ?>
                </div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table" id="financeiroTabela">
                        <thead>
                            <tr>
                                <th><?= $aba === 'pagas' ? gettext('Pago em') : gettext('Vencimento') ?></th>
                                <th><?= gettext('Conta') ?></th>
                                <th class="d-none d-md-table-cell"><?= gettext('Centro') ?></th>
                                <th class="text-end"><?= gettext('Valor') ?></th>
                                <th><?= $aba === 'pagas' ? gettext('Extrato') : gettext('Situação') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $total = 0.0;
                            foreach ($contas as ['lancamento' => $l, 'centro' => $nomeCentro, 'situacao' => $situacao]) :
                                $receber = $l->getTipo() === 'receber';
                                $valor = (float) ($aba === 'pagas' ? $l->getValorPago() : $l->getValor());
                                $total += $receber ? $valor : -$valor;
                                $categoria = ($receber ? $categoriasReceber : $categoriasPagar)[(string) $l->getCategoria()] ?? ''; ?>
                                <tr>
                                    <td class="text-nowrap"><?= ($aba === 'pagas' ? $l->getPagoEm() : $l->getVencimento())->format('d/m/Y') ?></td>
                                    <td>
                                        <a class="fw-medium" href="<?= $raiz ?>/v2/financeiro/<?= (int) $l->getId() ?>"><?= InputUtils::escapeHTML((string) $l->getDescricao()) ?></a>
                                        <?php if ((int) $l->getParcelas() > 1) : ?><span class="text-body-secondary small"><?= (int) $l->getParcela() ?>/<?= (int) $l->getParcelas() ?></span><?php endif; ?>
                                        <div class="small text-body-secondary">
                                            <?= $receber ? '<span class="text-success">' . gettext('Receber') . '</span> · ' : '' ?><?= $categoria ?><?= (string) $l->getParte() !== '' ? ' · ' . InputUtils::escapeHTML((string) $l->getParte()) : '' ?>
                                        </div>
                                    </td>
                                    <td class="d-none d-md-table-cell small"><?= InputUtils::escapeHTML($nomeCentro) ?></td>
                                    <td class="text-end text-nowrap financeiro-valor <?= $receber ? 'text-success' : '' ?>"><?= $receber ? '+' : '' ?><?= $moeda($valor) ?></td>
                                    <td>
                                        <?php if ($aba === 'pagas') : ?>
                                            <form method="post" action="<?= $raiz ?>/v2/financeiro/<?= (int) $l->getId() ?>/conferir" class="m-0">
                                                <?= CSRFUtils::getTokenInputField() ?>
                                                <input type="hidden" name="voltar" value="<?= InputUtils::escapeAttribute($voltar) ?>">
                                                <input type="hidden" name="conferida" value="<?= $l->getConciliado() ? '0' : '1' ?>">
                                                <button type="submit" class="btn btn-sm <?= $l->getConciliado() ? 'btn-success' : 'btn-outline-secondary' ?> text-nowrap" title="<?= $l->getConciliado() ? gettext('Desmarcar') : gettext('Marcar como conferida com o extrato') ?>">
                                                    <i class="fa-solid <?= $l->getConciliado() ? 'fa-check-double' : 'fa-check' ?> me-1"></i><?= $l->getConciliado() ? gettext('Conferida') : gettext('Conferir') ?>
                                                </button>
                                            </form>
                                        <?php else : ?>
                                            <span class="badge <?= $selos[$situacao][0] ?? '' ?>"><?= $selos[$situacao][1] ?? '' ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2" class="fw-medium"><?= sprintf(ngettext('%d conta', '%d contas', count($contas)), count($contas)) ?></td>
                                <td class="d-none d-md-table-cell"></td>
                                <td class="text-end text-nowrap fw-bold financeiro-valor"><?= $moeda($total) ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
