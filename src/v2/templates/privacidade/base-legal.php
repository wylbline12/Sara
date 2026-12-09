<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Privacidade\BaseLegal;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var list<array{id: ?int, finalidade: string, dados: string, base: string, sensivel: bool, retencao: string}> $linhas */
/** @var bool $personalizado */
/** @var array<string, array{nome: string, artigo: string}> $bases */
/** @var array<string, string> $erros */
/** @var int $editando */
/** @var array<string, mixed> $dados */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
require __DIR__ . '/_abas.php';

$raiz = SystemURLs::getRootPath();
$campos = static function (array $valores, array $erros, string $prefixo) use ($bases): void {
    ?>
    <div class="row g-2">
        <div class="col-md-6">
            <label class="form-label required" for="<?= $prefixo ?>Finalidade"><?= gettext('Para que') ?></label>
            <input type="text" class="form-control<?= isset($erros['finalidade']) ? ' is-invalid' : '' ?>" id="<?= $prefixo ?>Finalidade" name="finalidade" maxlength="120" required value="<?= InputUtils::escapeAttribute((string) ($valores['finalidade'] ?? '')) ?>">
            <?php if (isset($erros['finalidade'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML($erros['finalidade']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label required" for="<?= $prefixo ?>Base"><?= gettext('Base legal') ?></label>
            <select class="form-select<?= isset($erros['base']) ? ' is-invalid' : '' ?>" id="<?= $prefixo ?>Base" name="base" required>
                <option value=""><?= gettext('Escolha') ?></option>
                <?php foreach ($bases as $chave => $base) : ?>
                    <option value="<?= $chave ?>"<?= ($valores['base'] ?? '') === $chave ? ' selected' : '' ?>><?= InputUtils::escapeHTML($base['nome'] . ' (' . $base['artigo'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($erros['base'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML($erros['base']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="<?= $prefixo ?>Dados"><?= gettext('Quais dados') ?></label>
            <input type="text" class="form-control" id="<?= $prefixo ?>Dados" name="dados" maxlength="300" value="<?= InputUtils::escapeAttribute((string) ($valores['dados'] ?? '')) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="<?= $prefixo ?>Retencao"><?= gettext('Por quanto tempo') ?></label>
            <input type="text" class="form-control" id="<?= $prefixo ?>Retencao" name="retencao" maxlength="150" value="<?= InputUtils::escapeAttribute((string) ($valores['retencao'] ?? '')) ?>">
        </div>
        <div class="col-12">
            <label class="form-check">
                <input class="form-check-input" type="checkbox" name="sensivel" value="1"<?= !empty($valores['sensivel']) ? ' checked' : '' ?>>
                <span class="form-check-label"><?= gettext('Envolve dado sensível (fé, saúde, crianças)') ?></span>
            </label>
        </div>
    </div>
    <?php
};
?>
<?php if (!$personalizado) : ?>
    <div class="alert alert-info d-flex flex-wrap align-items-center gap-2">
        <span class="flex-grow-1"><?= gettext('Este é o inventário sugerido. Ele já aparece na política de privacidade. Adote-o para poder ajustar cada linha à realidade da rede.') ?></span>
        <form method="post" action="<?= $raiz ?>/v2/privacidade/base-legal/modelo">
            <?= CSRFUtils::getTokenInputField() ?>
            <button type="submit" class="btn btn-primary btn-sm"><?= gettext('Adotar e editar') ?></button>
        </form>
    </div>
<?php endif; ?>

<div class="card mb-3">
    <div class="table-responsive">
        <table class="table table-vcenter card-table" id="privacidadeInventario">
            <thead>
                <tr>
                    <th><?= gettext('Para que') ?></th>
                    <th><?= gettext('Quais dados') ?></th>
                    <th><?= gettext('Base legal') ?></th>
                    <th><?= gettext('Por quanto tempo') ?></th>
                    <?php if ($personalizado) : ?><th class="w-1" aria-label="<?= gettext('Ações') ?>"></th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($linhas as $linha) : ?>
                    <?php if ($personalizado && $editando === $linha['id']) : ?>
                        <tr>
                            <td colspan="5">
                                <form method="post" action="<?= $raiz ?>/v2/privacidade/base-legal/<?= (int) $linha['id'] ?>" id="privacidadeEditarLinha">
                                    <?= CSRFUtils::getTokenInputField() ?>
                                    <?php $campos($dados !== [] ? $dados : $linha, $erros, 'editar'); ?>
                                    <div class="d-flex gap-2 justify-content-end mt-2">
                                        <a class="btn btn-link" href="<?= $raiz ?>/v2/privacidade/base-legal"><?= gettext('Cancelar') ?></a>
                                        <button type="submit" class="btn btn-primary"><?= gettext('Salvar') ?></button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    <?php else : ?>
                        <tr>
                            <td>
                                <?= InputUtils::escapeHTML($linha['finalidade']) ?>
                                <?php if ($linha['sensivel']) : ?><span class="badge bg-warning-lt ms-1"><?= gettext('sensível') ?></span><?php endif; ?>
                            </td>
                            <td class="text-body-secondary"><?= InputUtils::escapeHTML($linha['dados']) ?></td>
                            <td>
                                <?= InputUtils::escapeHTML(BaseLegal::nome($linha['base'])) ?>
                                <div class="small text-body-secondary"><?= InputUtils::escapeHTML($bases[$linha['base']]['artigo'] ?? '') ?></div>
                            </td>
                            <td class="text-body-secondary"><?= InputUtils::escapeHTML($linha['retencao']) ?></td>
                            <?php if ($personalizado) : ?>
                                <td class="text-nowrap">
                                    <a class="btn btn-sm btn-ghost-secondary" href="<?= $raiz ?>/v2/privacidade/base-legal?editar=<?= (int) $linha['id'] ?>" aria-label="<?= gettext('Editar') ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                    <form class="d-inline" method="post" action="<?= $raiz ?>/v2/privacidade/base-legal/<?= (int) $linha['id'] ?>/excluir" data-confirm="<?= InputUtils::escapeAttribute(gettext('Tirar essa linha do inventário?')) ?>">
                                        <?= CSRFUtils::getTokenInputField() ?>
                                        <button type="submit" class="btn btn-sm btn-ghost-danger" aria-label="<?= gettext('Excluir') ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($personalizado) : ?>
    <form class="card" method="post" action="<?= $raiz ?>/v2/privacidade/base-legal" id="privacidadeNovaLinha">
        <?= CSRFUtils::getTokenInputField() ?>
        <div class="card-header"><h3 class="card-title"><?= gettext('Novo uso de dados') ?></h3></div>
        <div class="card-body">
            <?php $campos($editando === 0 ? $dados : [], $editando === 0 ? $erros : [], 'nova'); ?>
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary"><?= gettext('Incluir') ?></button>
        </div>
    </form>
<?php endif; ?>
<p class="text-body-secondary small mt-3"><?= gettext('Dado sensível (convicção religiosa, saúde) só pode ser tratado com consentimento ou com as hipóteses do art. 11, como obrigação legal e proteção da vida. Interesse legítimo e contrato não valem para ele.') ?></p>
<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-privacidade.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
