<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var list<array{intercessor: \ChurchCRM\model\ChurchCRM\Intercessor, nome: string, oracoes: int}> $intercessores */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-oracao.min.css') ?>">

<div id="oracaoEquipe">
    <?php if ($semIgreja) : ?>
        <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para montar a equipe.') ?></div>
    <?php else : ?>
        <div class="row row-cards">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><?= sprintf(ngettext('%d intercessor', '%d intercessores', count($intercessores)), count($intercessores)) ?></h3></div>
                    <?php if ($intercessores === []) : ?>
                        <div class="card-body text-body-secondary"><?= gettext('Ninguém na equipe ainda. Quem entrar passa a ver no portal os pedidos abertos à equipe e recebe um aviso no celular a cada pedido novo.') ?></div>
                    <?php else : ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($intercessores as ['intercessor' => $intercessor, 'nome' => $nome, 'oracoes' => $oracoes]) : ?>
                                <div class="list-group-item d-flex flex-wrap align-items-center gap-2">
                                    <span class="flex-fill min-w-0">
                                        <span class="fw-medium d-block text-truncate"><?= InputUtils::escapeHTML($nome) ?></span>
                                        <span class="small text-body-secondary"><?= sprintf(gettext('Desde %s'), $intercessor->getDesde()->format('d/m/Y')) ?> · <?= sprintf(ngettext('%d oração em 30 dias', '%d orações em 30 dias', $oracoes), $oracoes) ?></span>
                                    </span>
                                    <form method="post" action="<?= $raiz ?>/v2/oracao/equipe/<?= (int) $intercessor->getId() ?>/remover" data-confirm="<?= InputUtils::escapeAttribute(sprintf(gettext('Retirar %s da equipe?'), $nome)) ?>">
                                        <?= CSRFUtils::getTokenInputField() ?>
                                        <button type="submit" class="btn btn-sm btn-ghost-danger"><?= gettext('Retirar') ?></button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><?= gettext('Adicionar à equipe') ?></h3></div>
                    <div class="card-body">
                        <form method="post" action="<?= $raiz ?>/v2/oracao/equipe" id="oracaoAdicionar">
                            <?= CSRFUtils::getTokenInputField() ?>
                            <select class="form-select person-search mb-3" id="oracaoIntercessor" name="pessoa" required data-placeholder="<?= gettext('Digite um nome') ?>" aria-label="<?= gettext('Pessoa') ?>"></select>
                            <button type="submit" class="btn btn-primary w-100"><?= gettext('Adicionar') ?></button>
                        </form>
                        <p class="form-text mt-3 mb-0"><?= gettext('A equipe não vê os pedidos marcados como "só o cuidado pastoral", nem o nome de quem pediu anonimamente.') ?></p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-oracao.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
