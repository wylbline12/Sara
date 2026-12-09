<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

/** @var int $pessoaId */
/** @var string $nome */
/** @var list<array{atendimento: \ChurchCRM\model\ChurchCRM\Atendimento, nome: string, pastor: string}> $atendimentos */
/** @var list<array{anotacao: \ChurchCRM\model\ChurchCRM\AnotacaoPastoral, autor: string, minha: bool}> $anotacoes */
/** @var array<string, string> $tipos */
/** @var array<string, string> $situacoes */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$acaoAnotar = $raiz . '/v2/gabinete/pessoa/' . $pessoaId . '/anotar';
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-gabinete.min.css') ?>">

<div class="row row-cards" id="gabinetePessoa">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= gettext('Atendimentos') ?></h3>
                <div class="card-actions">
                    <a class="btn btn-primary btn-sm" href="<?= $raiz ?>/v2/gabinete/novo?pessoa=<?= $pessoaId ?>"><i class="fa-solid fa-circle-plus me-1"></i><?= gettext('Marcar') ?></a>
                </div>
            </div>
            <?php if ($atendimentos === []) : ?>
                <div class="card-body text-body-secondary small"><?= gettext('Nenhum atendimento ainda.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($atendimentos as ['atendimento' => $a, 'pastor' => $pastor]) :
                        $inicio = $a->getInicio(); ?>
                        <a class="list-group-item list-group-item-action" href="<?= $raiz ?>/v2/gabinete/<?= (int) $a->getId() ?>">
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <span class="fw-medium"><?= $inicio !== null ? $inicio->format('d/m/Y H:i') : gettext('Sem horário') ?></span>
                                <span class="badge bg-secondary-lt"><?= $tipos[(string) $a->getTipo()] ?? '' ?></span>
                                <span class="ms-auto small text-body-secondary"><?= $situacoes[(string) $a->getStatus()] ?? '' ?></span>
                            </div>
                            <?php if ($pastor !== '') : ?><div class="small text-body-secondary"><i class="fa-solid fa-user-tie me-1"></i><?= InputUtils::escapeHTML($pastor) ?></div><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="card-footer small">
                <a href="<?= $raiz ?>/PersonView.php?PersonID=<?= $pessoaId ?>"><i class="fa-solid fa-user me-1"></i><?= gettext('Ver cadastro') ?></a>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <?php require __DIR__ . '/_anotacoes.php'; ?>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-gabinete.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
