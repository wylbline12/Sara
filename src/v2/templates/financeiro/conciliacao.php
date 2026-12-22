<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var list<array{extrato: \ChurchCRM\model\ChurchCRM\Extrato, total: int, conciliadas: int, ignoradas: int, entradas: float, saidas: float}> $extratos */
/** @var string $erro */
/** @var \Closure $moeda */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.css') ?>">

<div id="financeiroConciliacao">
    <div class="row row-cards mb-3">
        <div class="col-lg-5">
            <form class="card" method="post" enctype="multipart/form-data" id="conciliacaoImportar">
                <?= CSRFUtils::getTokenInputField() ?>
                <div class="card-header"><h3 class="card-title"><i class="fa-solid fa-file-import me-2"></i><?= gettext('Importar extrato') ?></h3></div>
                <div class="card-body">
                    <?php if ($erro !== '') : ?>
                        <div class="alert alert-danger" role="alert" id="conciliacaoErro"><?= InputUtils::escapeHTML($erro) ?></div>
                    <?php endif; ?>
                    <label class="form-label" for="conciliacaoArquivo"><?= gettext('Arquivo do banco') ?></label>
                    <input type="file" class="form-control" id="conciliacaoArquivo" name="extrato" accept=".ofx,.csv,.txt" required>
                    <div class="small text-body-secondary mt-2">
                        <?= gettext('No internet banking, exporte o extrato em OFX (Money, Quicken) ou em CSV/planilha. O CSV precisa ter as colunas Data e Valor (ou Crédito e Débito) e, de preferência, Histórico.') ?>
                    </div>
                    <div class="small text-body-secondary mt-1"><?= gettext('Pode importar o mesmo período de novo: transações que já vieram ficam de fora.') ?></div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-upload me-1"></i><?= gettext('Importar e conciliar') ?></button>
                </div>
            </form>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><h3 class="card-title"><?= gettext('Como funciona') ?></h3></div>
                <div class="card-body">
                    <ol class="mb-0 ps-3">
                        <li class="mb-2"><?= gettext('Cada linha do extrato é comparada com as contas pagas, as contas em aberto e os depósitos de contribuições do sistema: mesmo valor, data próxima e palavras em comum.') ?></li>
                        <li class="mb-2"><?= gettext('Você revisa as sugestões e confirma uma a uma ou todas de uma vez. Conta em aberto confirmada recebe a baixa com a data e o valor do banco.') ?></li>
                        <li class="mb-2"><?= gettext('O que só está no banco (tarifa, rendimento, um PIX recebido) pode ser lançado ali mesmo, já pago e conferido.') ?></li>
                        <li><?= gettext('O relatório mostra o que bateu, o que ficou pendente e o que o sistema registra e o banco não mostra.') ?></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title"><?= gettext('Extratos importados') ?></h3></div>
        <?php if ($extratos === []) : ?>
            <div class="card-body text-center text-body-secondary py-5" id="conciliacaoVazia">
                <i class="fa-solid fa-building-columns fa-2x mb-3 d-block"></i>
                <?= gettext('Nenhum extrato importado ainda.') ?>
            </div>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-vcenter card-table" id="conciliacaoExtratos">
                    <thead>
                        <tr>
                            <th><?= gettext('Período') ?></th>
                            <th class="d-none d-md-table-cell"><?= gettext('Banco e conta') ?></th>
                            <th class="text-end d-none d-sm-table-cell"><?= gettext('Entradas') ?></th>
                            <th class="text-end d-none d-sm-table-cell"><?= gettext('Saídas') ?></th>
                            <th><?= gettext('Conferido') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($extratos as $linha) :
                            $e = $linha['extrato'];
                            $resolvidas = $linha['conciliadas'] + $linha['ignoradas'];
                            $porcento = $linha['total'] > 0 ? (int) floor(100 * $resolvidas / $linha['total']) : 0; ?>
                            <tr>
                                <td>
                                    <a class="fw-medium text-nowrap" href="<?= $raiz ?>/v2/financeiro/conciliacao/<?= (int) $e->getId() ?>"><?= $e->getInicio()->format('d/m/Y') ?> – <?= $e->getFim()->format('d/m/Y') ?></a>
                                    <div class="small text-body-secondary text-truncate financeiro-arquivo"><?= InputUtils::escapeHTML((string) $e->getArquivo()) ?></div>
                                </td>
                                <td class="d-none d-md-table-cell small"><?= InputUtils::escapeHTML(trim($e->getBanco() . ' ' . $e->getConta())) ?: '—' ?></td>
                                <td class="text-end text-nowrap financeiro-valor text-success d-none d-sm-table-cell"><?= $moeda($linha['entradas']) ?></td>
                                <td class="text-end text-nowrap financeiro-valor d-none d-sm-table-cell"><?= $moeda($linha['saidas']) ?></td>
                                <td class="financeiro-barra">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress progress-sm flex-fill" role="progressbar" aria-valuenow="<?= $porcento ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= gettext('Conferido') ?>">
                                            <div class="progress-bar <?= $porcento === 100 ? 'bg-success' : '' ?>" style="width: <?= $porcento ?>%"></div>
                                        </div>
                                        <span class="small text-nowrap"><?= $resolvidas ?>/<?= $linha['total'] ?></span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
