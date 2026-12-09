<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var int $ano */
/** @var ?array{linhas: list<array{centro: ?\ChurchCRM\model\ChurchCRM\CentroDeCusto, nome: string, ministerio: string, orcado: float, realizado: float, aPagar: float}>, orcado: float, realizado: float} $orcamento */
/** @var list<array{centro: \ChurchCRM\model\ChurchCRM\CentroDeCusto, ministerio: string}> $centros */
/** @var array<int, string> $ministerios */
/** @var \Closure $moeda */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$percentual = static fn (float $realizado, float $orcado): ?int => $orcado > 0 ? (int) round($realizado / $orcado * 100) : null;
$cor = static fn (?int $p): string => $p === null ? 'bg-secondary' : ($p > 100 ? 'bg-danger' : ($p >= 85 ? 'bg-warning' : 'bg-success'));
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.css') ?>">

<div id="financeiroCentros">
    <?php if ($semIgreja) : ?>
        <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver os centros de custo.') ?></div>
    <?php else : ?>
        <div class="row row-cards">
            <div class="col-lg-8">
                <form method="post" action="<?= $raiz ?>/v2/financeiro/orcamento" class="card" id="financeiroOrcamento">
                    <?= CSRFUtils::getTokenInputField() ?>
                    <input type="hidden" name="ano" value="<?= $ano ?>">
                    <div class="card-header flex-wrap gap-2">
                        <div class="btn-group" role="group" aria-label="<?= gettext('Ano') ?>">
                            <a class="btn btn-outline-secondary btn-icon" href="?ano=<?= $ano - 1 ?>" aria-label="<?= gettext('Ano anterior') ?>"><i class="fa-solid fa-chevron-left"></i></a>
                            <span class="btn btn-outline-secondary disabled fw-bold"><?= $ano ?></span>
                            <a class="btn btn-outline-secondary btn-icon" href="?ano=<?= $ano + 1 ?>" aria-label="<?= gettext('Próximo ano') ?>"><i class="fa-solid fa-chevron-right"></i></a>
                        </div>
                        <h3 class="card-title mb-0"><?= gettext('Orçamento e realizado') ?></h3>
                    </div>
                    <?php if ($orcamento['linhas'] === []) : ?>
                        <div class="card-body text-body-secondary"><?= gettext('Crie um centro de custo ao lado para começar o orçamento.') ?></div>
                    <?php else : ?>
                        <div class="table-responsive">
                            <table class="table table-vcenter card-table">
                                <thead>
                                    <tr>
                                        <th><?= gettext('Centro de custo') ?></th>
                                        <th class="financeiro-orcado"><?= gettext('Orçado no ano') ?></th>
                                        <th class="text-end"><?= gettext('Pago') ?></th>
                                        <th class="financeiro-barra"><?= gettext('Uso') ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orcamento['linhas'] as $linha) :
                                        $p = $percentual($linha['realizado'], $linha['orcado']); ?>
                                        <tr>
                                            <td>
                                                <div class="fw-medium"><?= InputUtils::escapeHTML($linha['nome']) ?></div>
                                                <?php if ($linha['ministerio'] !== '') : ?><div class="small text-body-secondary"><?= InputUtils::escapeHTML($linha['ministerio']) ?></div><?php endif; ?>
                                                <?php if ($linha['aPagar'] > 0) : ?><div class="small text-body-secondary"><?= sprintf(gettext('%s ainda a pagar no ano'), $moeda($linha['aPagar'])) ?></div><?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($linha['centro'] !== null) : ?>
                                                    <input type="text" inputmode="decimal" class="form-control form-control-sm" name="orcado[<?= (int) $linha['centro']->getId() ?>]" value="<?= $linha['orcado'] > 0 ? number_format($linha['orcado'], 2, ',', '.') : '' ?>" placeholder="0,00" aria-label="<?= InputUtils::escapeAttribute(sprintf(gettext('Orçamento de %s'), $linha['nome'])) ?>">
                                                <?php else : ?>
                                                    <span class="text-body-secondary small"><?= gettext('—') ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end text-nowrap financeiro-valor"><?= $moeda($linha['realizado']) ?></td>
                                            <td>
                                                <?php if ($p !== null) : ?>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="progress progress-sm flex-fill" role="progressbar" aria-valuenow="<?= min(100, $p) ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= InputUtils::escapeAttribute(sprintf(gettext('%d%% do orçamento'), $p)) ?>">
                                                            <div class="progress-bar <?= $cor($p) ?>" style="width: <?= min(100, $p) ?>%"></div>
                                                        </div>
                                                        <span class="small text-nowrap <?= $p > 100 ? 'text-danger fw-bold' : '' ?>"><?= $p ?>%</span>
                                                    </div>
                                                <?php else : ?>
                                                    <span class="small text-body-secondary"><?= gettext('sem orçamento') ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td><?= gettext('Total') ?></td>
                                        <td class="text-nowrap financeiro-valor"><?= $moeda($orcamento['orcado']) ?></td>
                                        <td class="text-end text-nowrap financeiro-valor"><?= $moeda($orcamento['realizado']) ?></td>
                                        <td><?php $total = $percentual($orcamento['realizado'], $orcamento['orcado']); echo $total !== null ? $total . '%' : ''; ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div class="card-footer d-flex flex-wrap gap-2 align-items-center">
                            <span class="small text-body-secondary"><?= gettext('Pago conta as contas a pagar baixadas no ano, pelo centro de custo de cada uma.') ?></span>
                            <button type="submit" class="btn btn-primary ms-auto"><?= sprintf(gettext('Salvar orçamento de %d'), $ano) ?></button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
            <div class="col-lg-4">
                <form method="post" action="<?= $raiz ?>/v2/financeiro/centros" class="card mb-3" id="financeiroNovoCentro">
                    <?= CSRFUtils::getTokenInputField() ?>
                    <div class="card-header"><h3 class="card-title"><?= gettext('Novo centro de custo') ?></h3></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label required" for="financeiroCentroNome"><?= gettext('Nome') ?></label>
                            <input type="text" class="form-control" id="financeiroCentroNome" name="nome" maxlength="80" required placeholder="<?= gettext('Ex.: Louvor, Manutenção, Missões') ?>">
                        </div>
                        <div>
                            <label class="form-label" for="financeiroCentroMinisterio"><?= gettext('Ministério') ?></label>
                            <select class="form-select" id="financeiroCentroMinisterio" name="ministerio">
                                <option value=""><?= gettext('Nenhum') ?></option>
                                <?php foreach ($ministerios as $id => $nome) : ?>
                                    <option value="<?= (int) $id ?>"><?= InputUtils::escapeHTML($nome) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="card-footer text-end"><button type="submit" class="btn btn-primary"><?= gettext('Criar') ?></button></div>
                </form>
                <?php if ($centros !== []) : ?>
                    <div class="card">
                        <div class="card-header"><h3 class="card-title"><?= gettext('Centros') ?></h3></div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($centros as ['centro' => $c, 'ministerio' => $ministerio]) : ?>
                                <details class="list-group-item">
                                    <summary class="d-flex align-items-center gap-2">
                                        <span class="fw-medium<?= $c->getAtivo() ? '' : ' text-body-secondary text-decoration-line-through' ?>"><?= InputUtils::escapeHTML((string) $c->getNome()) ?></span>
                                        <?php if ($ministerio !== '') : ?><span class="badge bg-secondary-lt"><?= InputUtils::escapeHTML($ministerio) ?></span><?php endif; ?>
                                        <span class="ms-auto small text-primary"><?= gettext('Editar') ?></span>
                                    </summary>
                                    <form method="post" action="<?= $raiz ?>/v2/financeiro/centros/<?= (int) $c->getId() ?>" class="mt-2">
                                        <?= CSRFUtils::getTokenInputField() ?>
                                        <input type="text" class="form-control mb-2" name="nome" maxlength="80" required value="<?= InputUtils::escapeAttribute((string) $c->getNome()) ?>" aria-label="<?= gettext('Nome') ?>">
                                        <select class="form-select mb-2" name="ministerio" aria-label="<?= gettext('Ministério') ?>">
                                            <option value=""><?= gettext('Nenhum') ?></option>
                                            <?php foreach ($ministerios as $id => $nome) : ?>
                                                <option value="<?= (int) $id ?>" <?= (int) $c->getMinisterioId() === $id ? 'selected' : '' ?>><?= InputUtils::escapeHTML($nome) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="hidden" name="ativo" value="0">
                                        <label class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="ativo" value="1" <?= $c->getAtivo() ? 'checked' : '' ?>>
                                            <span class="form-check-label"><?= gettext('Em uso') ?></span>
                                        </label>
                                        <button type="submit" class="btn btn-outline-primary btn-sm"><?= gettext('Salvar') ?></button>
                                    </form>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
