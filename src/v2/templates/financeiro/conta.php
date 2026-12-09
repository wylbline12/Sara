<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Financeiro\Vencimentos;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Lancamento $conta */
/** @var array<string, mixed> $dados */
/** @var array<string, string> $erros */
/** @var array<string, mixed> $errosBaixa */
/** @var array<string, string> $categorias */
/** @var array<string, string> $formas */
/** @var list<array{centro: \ChurchCRM\model\ChurchCRM\CentroDeCusto, ministerio: string}> $centros */
/** @var list<\ChurchCRM\model\ChurchCRM\Lancamento> $parcelas */
/** @var \Closure $moeda */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/financeiro/' . (int) $conta->getId();
$status = (string) $conta->getStatus();
$receber = $conta->getTipo() === 'receber';
$situacao = Vencimentos::situacao($status, $conta->getVencimento(), new \DateTimeImmutable('today'));
$selos = [
    'vencida' => ['bg-danger-lt', gettext('Vencida')],
    'hoje' => ['bg-warning-lt', gettext('Vence hoje')],
    'a_vencer' => ['bg-secondary-lt', gettext('A vencer')],
    'pago' => ['bg-success-lt', $receber ? gettext('Recebida') : gettext('Paga')],
    'cancelado' => ['bg-secondary-lt', gettext('Cancelada')],
];
if ($dados === []) {
    $dados = [
        'tipo' => (string) $conta->getTipo(),
        'descricao' => (string) $conta->getDescricao(),
        'valor' => number_format((float) $conta->getValor(), 2, ',', '.'),
        'vencimento' => $conta->getVencimento()->format('Y-m-d'),
        'categoria' => (string) $conta->getCategoria(),
        'centro' => (string) ($conta->getCentroId() ?? ''),
        'parte' => (string) $conta->getParte(),
        'documento' => (string) $conta->getDocumento(),
        'observacao' => (string) $conta->getObservacao(),
    ];
}
$valorTravado = $status !== 'aberto';
$dadosBaixa = (array) ($errosBaixa['dados'] ?? []);
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.css') ?>">

<div class="row row-cards" id="financeiroConta">
    <div class="col-lg-5 order-lg-2">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <span class="badge <?= $selos[$situacao][0] ?>"><?= $selos[$situacao][1] ?></span>
                    <span class="badge <?= $receber ? 'bg-success-lt' : 'bg-secondary-lt' ?>"><?= $receber ? gettext('A receber') : gettext('A pagar') ?></span>
                    <?php if ((int) $conta->getParcelas() > 1) : ?><span class="badge bg-secondary-lt"><?= sprintf(gettext('Parcela %d de %d'), (int) $conta->getParcela(), (int) $conta->getParcelas()) ?></span><?php endif; ?>
                </div>
                <div class="display-6 fw-bold financeiro-valor"><?= $moeda($conta->getValor()) ?></div>
                <div class="text-body-secondary"><?= sprintf(gettext('Vence em %s'), $conta->getVencimento()->format('d/m/Y')) ?></div>
                <?php if ($status === 'pago') : ?>
                    <div class="mt-3 p-2 rounded bg-success-lt">
                        <div class="fw-medium"><?= sprintf($receber ? gettext('Recebida em %s') : gettext('Paga em %s'), $conta->getPagoEm()->format('d/m/Y')) ?> · <?= $moeda($conta->getValorPago()) ?></div>
                        <div class="small"><?= $formas[(string) $conta->getForma()] ?? '' ?> · <?= $conta->getConciliado() ? gettext('conferida com o extrato') : gettext('ainda não conferida com o extrato') ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($status === 'aberto') : ?>
            <form method="post" action="<?= $base ?>/baixar" class="card mb-3" id="financeiroBaixar">
                <?= CSRFUtils::getTokenInputField() ?>
                <div class="card-header"><h3 class="card-title"><?= $receber ? gettext('Registrar recebimento') : gettext('Registrar pagamento') ?></h3></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6 col-lg-12 col-xl-6">
                            <label class="form-label required" for="financeiroPagoEm"><?= gettext('Data') ?></label>
                            <input type="date" class="form-control<?= isset($errosBaixa['pago_em']) ? ' is-invalid' : '' ?>" id="financeiroPagoEm" name="pago_em" required value="<?= InputUtils::escapeAttribute((string) ($dadosBaixa['pago_em'] ?? (new \DateTimeImmutable('today'))->format('Y-m-d'))) ?>">
                            <?php if (isset($errosBaixa['pago_em'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML((string) $errosBaixa['pago_em']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-sm-6 col-lg-12 col-xl-6">
                            <label class="form-label required" for="financeiroValorPago"><?= gettext('Valor') ?></label>
                            <input type="text" inputmode="decimal" class="form-control<?= isset($errosBaixa['valor_pago']) ? ' is-invalid' : '' ?>" id="financeiroValorPago" name="valor_pago" required value="<?= InputUtils::escapeAttribute((string) ($dadosBaixa['valor_pago'] ?? number_format((float) $conta->getValor(), 2, ',', '.'))) ?>">
                            <?php if (isset($errosBaixa['valor_pago'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML((string) $errosBaixa['valor_pago']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label required" for="financeiroFormaBaixa"><?= gettext('Forma') ?></label>
                            <select class="form-select<?= isset($errosBaixa['forma']) ? ' is-invalid' : '' ?>" id="financeiroFormaBaixa" name="forma" required>
                                <option value=""><?= gettext('Escolha') ?></option>
                                <?php foreach ($formas as $chave => $rotulo) : ?>
                                    <option value="<?= $chave ?>" <?= ($dadosBaixa['forma'] ?? '') === $chave ? 'selected' : '' ?>><?= $rotulo ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errosBaixa['forma'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML((string) $errosBaixa['forma']) ?></div><?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-success"><?= $receber ? gettext('Recebida') : gettext('Paga') ?></button>
                </div>
            </form>
            <form method="post" action="<?= $base ?>/cancelar" class="mb-3" data-confirm="<?= InputUtils::escapeAttribute(gettext('Cancelar esta conta?')) ?>">
                <?= CSRFUtils::getTokenInputField() ?>
                <?php if ((int) $conta->getParcelas() > 1 && (int) $conta->getParcela() < (int) $conta->getParcelas()) : ?>
                    <label class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="seguintes" value="1">
                        <span class="form-check-label"><?= gettext('Cancelar também as parcelas seguintes em aberto') ?></span>
                    </label>
                <?php endif; ?>
                <button type="submit" class="btn btn-outline-danger w-100"><?= gettext('Cancelar conta') ?></button>
            </form>
        <?php elseif ($status === 'pago') : ?>
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <form method="post" action="<?= $base ?>/conferir">
                        <?= CSRFUtils::getTokenInputField() ?>
                        <input type="hidden" name="conferida" value="<?= $conta->getConciliado() ? '0' : '1' ?>">
                        <button type="submit" class="btn <?= $conta->getConciliado() ? 'btn-outline-secondary' : 'btn-outline-success' ?> w-100"><?= $conta->getConciliado() ? gettext('Desmarcar conferência') : gettext('Conferida com o extrato') ?></button>
                    </form>
                </div>
                <div class="col-6">
                    <form method="post" action="<?= $base ?>/estornar" data-confirm="<?= InputUtils::escapeAttribute(gettext('Desfazer a baixa? A conta volta a ficar em aberto.')) ?>">
                        <?= CSRFUtils::getTokenInputField() ?>
                        <button type="submit" class="btn btn-outline-danger w-100"><?= gettext('Desfazer baixa') ?></button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($parcelas !== []) : ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title"><?= gettext('Parcelas') ?></h3></div>
                <div class="list-group list-group-flush financeiro-parcelas">
                    <?php foreach ($parcelas as $p) : ?>
                        <a class="list-group-item list-group-item-action d-flex gap-2 align-items-center<?= (int) $p->getId() === (int) $conta->getId() ? ' active' : '' ?>" href="<?= $raiz ?>/v2/financeiro/<?= (int) $p->getId() ?>">
                            <span class="text-nowrap"><?= (int) $p->getParcela() ?>/<?= (int) $p->getParcelas() ?></span>
                            <span class="text-nowrap"><?= $p->getVencimento()->format('d/m/Y') ?></span>
                            <span class="ms-auto text-nowrap financeiro-valor"><?= $moeda($p->getValor()) ?></span>
                            <span class="badge <?= $selos[Vencimentos::situacao((string) $p->getStatus(), $p->getVencimento(), new \DateTimeImmutable('today'))][0] ?>"><?= $selos[Vencimentos::situacao((string) $p->getStatus(), $p->getVencimento(), new \DateTimeImmutable('today'))][1] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-lg-7 order-lg-1">
        <?php if ($status !== 'cancelado') : ?>
            <form method="post" action="<?= $base ?>" class="card" id="financeiroEditar">
                <?= CSRFUtils::getTokenInputField() ?>
                <div class="card-header"><h3 class="card-title"><?= gettext('Dados da conta') ?></h3></div>
                <div class="card-body">
                    <?php if ($valorTravado) : ?><div class="form-text mb-3"><?= gettext('Valor e vencimento só mudam com a conta em aberto. Para corrigir, desfaça a baixa.') ?></div><?php endif; ?>
                    <?php require __DIR__ . '/_campos.php'; ?>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary"><?= gettext('Salvar') ?></button>
                </div>
            </form>
        <?php else : ?>
            <div class="card"><div class="card-body text-body-secondary"><?= gettext('Conta cancelada. Ela não entra nos totais nem no relatório.') ?></div></div>
        <?php endif; ?>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
