<?php

use ChurchCRM\Utils\InputUtils;

/** @var array<string, mixed> $dados */
/** @var array<string, string> $erros */
/** @var array<string, string> $categorias */
/** @var list<array{centro: \ChurchCRM\model\ChurchCRM\CentroDeCusto, ministerio: string}> $centros */
/** @var bool $valorTravado */

$valor = static fn (string $campo): string => InputUtils::escapeAttribute((string) ($dados[$campo] ?? ''));
$erro = static fn (string $campo): string => isset($erros[$campo]) ? '<div class="invalid-feedback">' . InputUtils::escapeHTML($erros[$campo]) . '</div>' : '';
$invalido = static fn (string $campo): string => isset($erros[$campo]) ? ' is-invalid' : '';
$valorTravado ??= false;
?>
<div class="row g-3">
    <div class="col-12">
        <label class="form-label required" for="financeiroDescricao"><?= gettext('Descrição') ?></label>
        <input type="text" class="form-control<?= $invalido('descricao') ?>" id="financeiroDescricao" name="descricao" maxlength="150" required value="<?= $valor('descricao') ?>" placeholder="<?= gettext('Ex.: conta de luz, aluguel do templo') ?>">
        <?= $erro('descricao') ?>
    </div>
    <div class="col-sm-6">
        <label class="form-label required" for="financeiroValor"><?= gettext('Valor') ?></label>
        <input type="text" inputmode="decimal" class="form-control<?= $invalido('valor') ?>" id="financeiroValor" name="valor" maxlength="20" required value="<?= $valor('valor') ?>" placeholder="0,00" <?= $valorTravado ? 'readonly' : '' ?>>
        <?= $erro('valor') ?>
    </div>
    <div class="col-sm-6">
        <label class="form-label required" for="financeiroVencimento"><?= gettext('Vencimento') ?></label>
        <input type="date" class="form-control<?= $invalido('vencimento') ?>" id="financeiroVencimento" name="vencimento" required value="<?= $valor('vencimento') ?>" <?= $valorTravado ? 'readonly' : '' ?>>
        <?= $erro('vencimento') ?>
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="financeiroCategoria"><?= gettext('Categoria') ?></label>
        <select class="form-select" id="financeiroCategoria" name="categoria">
            <?php foreach ($categorias as $chave => $rotulo) : ?>
                <option value="<?= $chave ?>" <?= ($dados['categoria'] ?? 'outros') === $chave ? 'selected' : '' ?>><?= $rotulo ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="financeiroCentro"><?= gettext('Centro de custo') ?></label>
        <select class="form-select<?= $invalido('centro') ?>" id="financeiroCentro" name="centro">
            <option value=""><?= gettext('Nenhum') ?></option>
            <?php foreach ($centros as ['centro' => $c, 'ministerio' => $ministerio]) :
                if (!$c->getAtivo() && (int) ($dados['centro'] ?? 0) !== (int) $c->getId()) {
                    continue;
                } ?>
                <option value="<?= (int) $c->getId() ?>" <?= (int) ($dados['centro'] ?? 0) === (int) $c->getId() ? 'selected' : '' ?>><?= InputUtils::escapeHTML((string) $c->getNome()) ?><?= $ministerio !== '' ? ' (' . InputUtils::escapeHTML($ministerio) . ')' : '' ?></option>
            <?php endforeach; ?>
        </select>
        <?= $erro('centro') ?>
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="financeiroParte"><?= ($dados['tipo'] ?? '') === 'receber' ? gettext('De quem') : gettext('Fornecedor') ?></label>
        <input type="text" class="form-control" id="financeiroParte" name="parte" maxlength="100" value="<?= $valor('parte') ?>">
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="financeiroDocumento"><?= gettext('Nota fiscal ou documento') ?></label>
        <input type="text" class="form-control" id="financeiroDocumento" name="documento" maxlength="50" value="<?= $valor('documento') ?>">
    </div>
    <div class="col-12">
        <label class="form-label" for="financeiroObservacao"><?= gettext('Observação') ?></label>
        <textarea class="form-control" id="financeiroObservacao" name="observacao" rows="2" maxlength="500"><?= InputUtils::escapeHTML((string) ($dados['observacao'] ?? '')) ?></textarea>
    </div>
</div>
