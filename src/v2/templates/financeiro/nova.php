<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var array<string, mixed> $dados */
/** @var array<string, string> $erros */
/** @var array<string, string> $categorias */
/** @var array<string, string> $formas */
/** @var list<array{centro: \ChurchCRM\model\ChurchCRM\CentroDeCusto, ministerio: string}> $centros */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$repeticao = (string) ($dados['repeticao'] ?? 'unica');
$receber = ($dados['tipo'] ?? '') === 'receber';
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.css') ?>">

<form method="post" action="<?= $raiz ?>/v2/financeiro/nova" id="financeiroNova">
    <?= CSRFUtils::getTokenInputField() ?>
    <input type="hidden" name="tipo" value="<?= $receber ? 'receber' : 'pagar' ?>">
    <div class="row row-cards justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <?php require __DIR__ . '/_campos.php'; ?>
                    <fieldset class="mt-3">
                        <legend class="form-label"><?= gettext('Repetição') ?></legend>
                        <div class="form-selectgroup form-selectgroup-boxes d-flex flex-column flex-md-row gap-2">
                            <?php foreach ([
                                'unica' => [gettext('Só esta'), gettext('Uma conta única')],
                                'mensal' => [gettext('Todo mês'), gettext('O mesmo valor por vários meses (aluguel, internet)')],
                                'parcelado' => [gettext('Parcelado'), gettext('O valor acima é o total, dividido em parcelas')],
                            ] as $chave => [$titulo, $explicacao]) : ?>
                                <label class="form-selectgroup-item flex-fill">
                                    <input type="radio" name="repeticao" value="<?= $chave ?>" class="form-selectgroup-input" data-financeiro-repeticao <?= $repeticao === $chave ? 'checked' : '' ?>>
                                    <span class="form-selectgroup-label d-block text-start p-3">
                                        <strong class="d-block"><?= $titulo ?></strong>
                                        <span class="small text-body-secondary"><?= $explicacao ?></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <div class="row g-3 mt-1" data-financeiro-quantas <?= $repeticao === 'unica' ? 'hidden' : '' ?>>
                        <div class="col-sm-6">
                            <label class="form-label" for="financeiroQuantas"><?= gettext('Quantas vezes') ?></label>
                            <input type="number" class="form-control<?= isset($erros['quantas']) ? ' is-invalid' : '' ?>" id="financeiroQuantas" name="quantas" min="2" max="60" value="<?= InputUtils::escapeAttribute((string) ($dados['quantas'] ?? '12')) ?>">
                            <?php if (isset($erros['quantas'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML($erros['quantas']) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="mt-3" data-financeiro-ja-paga <?= $repeticao !== 'unica' ? 'hidden' : '' ?>>
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="ja_paga" value="1" data-financeiro-ja-paga-caixa <?= ($dados['ja_paga'] ?? '') === '1' ? 'checked' : '' ?>>
                            <span class="form-check-label"><?= $receber ? gettext('Já foi recebida, na data do vencimento') : gettext('Já foi paga, na data do vencimento') ?></span>
                        </label>
                        <div class="mt-2" data-financeiro-forma <?= ($dados['ja_paga'] ?? '') !== '1' ? 'hidden' : '' ?>>
                            <label class="form-label" for="financeiroForma"><?= gettext('Forma') ?></label>
                            <select class="form-select<?= isset($erros['forma']) ? ' is-invalid' : '' ?>" id="financeiroForma" name="forma">
                                <option value=""><?= gettext('Escolha') ?></option>
                                <?php foreach ($formas as $chave => $rotulo) : ?>
                                    <option value="<?= $chave ?>" <?= ($dados['forma'] ?? '') === $chave ? 'selected' : '' ?>><?= $rotulo ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($erros['forma'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML($erros['forma']) ?></div><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2 justify-content-end">
                    <a class="btn btn-outline-secondary" href="<?= $raiz ?>/v2/financeiro"><?= gettext('Cancelar') ?></a>
                    <button type="submit" class="btn btn-primary"><?= gettext('Lançar') ?></button>
                </div>
            </div>
        </div>
    </div>
</form>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
