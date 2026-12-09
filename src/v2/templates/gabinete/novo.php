<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var array<string, mixed> $dados */
/** @var array<string, string> $erros */
/** @var ?string $conflito */
/** @var array<int, string> $pastores */
/** @var array<string, string> $tipos */
/** @var ?string $nomeDaPessoa */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-gabinete.min.css') ?>">

<form method="post" action="<?= $raiz ?>/v2/gabinete/novo" id="gabineteNovo">
    <?= CSRFUtils::getTokenInputField() ?>
    <div class="row row-cards justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="gabinetePessoa"><?= gettext('Quem será atendido (cadastrado)') ?></label>
                            <select class="form-select person-search<?= isset($erros['pessoa']) ? ' is-invalid' : '' ?>" id="gabinetePessoa" name="pessoa" data-placeholder="<?= gettext('Digite um nome') ?>">
                                <?php if ($nomeDaPessoa !== null) : ?><option value="<?= (int) $dados['pessoa'] ?>" selected><?= InputUtils::escapeHTML($nomeDaPessoa) ?></option><?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="gabineteNome"><?= gettext('…ou o nome') ?></label>
                            <input type="text" class="form-control<?= isset($erros['pessoa']) ? ' is-invalid' : '' ?>" id="gabineteNome" name="nome" maxlength="100" value="<?= InputUtils::escapeAttribute((string) ($dados['nome'] ?? '')) ?>" placeholder="<?= gettext('Visitante, parente, vizinho') ?>">
                        </div>
                        <?php if (isset($erros['pessoa'])) : ?><div class="col-12"><div class="invalid-feedback d-block mt-0"><?= InputUtils::escapeHTML($erros['pessoa']) ?></div></div><?php endif; ?>
                        <div class="col-md-6">
                            <label class="form-label" for="gabineteContato"><?= gettext('Contato') ?></label>
                            <input type="text" class="form-control" id="gabineteContato" name="contato" maxlength="100" value="<?= InputUtils::escapeAttribute((string) ($dados['contato'] ?? '')) ?>" placeholder="<?= gettext('Telefone, para confirmar') ?>">
                        </div>
                    </div>
                    <?php require __DIR__ . '/_horario.php'; ?>
                    <div class="mt-3">
                        <label class="form-label" for="gabineteMotivo"><?= gettext('Assunto') ?></label>
                        <textarea class="form-control" id="gabineteMotivo" name="motivo" rows="2" maxlength="500" placeholder="<?= gettext('Em poucas palavras; o que for confidencial vai nas anotações') ?>"><?= InputUtils::escapeHTML((string) ($dados['motivo'] ?? '')) ?></textarea>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2 justify-content-end">
                    <a class="btn btn-outline-secondary" href="<?= $raiz ?>/v2/gabinete"><?= gettext('Cancelar') ?></a>
                    <button type="submit" class="btn btn-primary"><?= gettext('Marcar atendimento') ?></button>
                </div>
            </div>
        </div>
    </div>
</form>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-gabinete.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
