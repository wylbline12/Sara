<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Recurso $recurso */
/** @var array<string, mixed> $dados */
/** @var ?string $nomeDaPessoa */
/** @var list<string> $erros */
/** @var list<\ChurchCRM\Sara\Escala\Conflito> $conflitos */
/** @var bool $liberavel */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/recursos/' . (int) $recurso->getId();
$valor = static fn (string $campo): string => (string) ($dados[$campo] ?? '');
$rotuloConfirmar = gettext('Emprestar mesmo assim');
$justificativa = $valor('justificativa');
?>

<form method="post" action="<?= $base ?>/emprestar" id="recursosEmprestar">
    <?= CSRFUtils::getTokenInputField() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <?php if ($erros !== []) : ?>
                <div class="alert alert-danger" role="alert">
                    <?php foreach ($erros as $erro) : ?><div><?= InputUtils::escapeHTML($erro) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php require __DIR__ . '/_conflitos.php'; ?>
            <div class="card">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="emprestimoPessoa"><?= gettext('Quem leva') ?></label>
                        <select class="form-select person-search" id="emprestimoPessoa" name="pessoa" data-placeholder="<?= gettext('Buscar pessoa cadastrada') ?>">
                            <option value=""></option>
                            <?php if ($nomeDaPessoa !== null) : ?>
                                <option value="<?= (int) $dados['pessoa'] ?>" selected><?= InputUtils::escapeHTML($nomeDaPessoa) ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-7">
                            <label class="form-label" for="emprestimoNome"><?= gettext('Ou o nome, se não tem cadastro') ?></label>
                            <input class="form-control" id="emprestimoNome" name="nome" maxlength="100" value="<?= InputUtils::escapeAttribute($valor('nome')) ?>">
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label" for="emprestimoTelefone"><?= gettext('Telefone') ?></label>
                            <input class="form-control" id="emprestimoTelefone" name="telefone" maxlength="30" inputmode="tel" value="<?= InputUtils::escapeAttribute($valor('telefone')) ?>">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-7 col-sm-4">
                            <label class="form-label required" for="emprestimoSaida"><?= gettext('Saída') ?></label>
                            <input class="form-control" type="date" id="emprestimoSaida" name="saida" required value="<?= InputUtils::escapeAttribute($valor('saida')) ?>">
                        </div>
                        <div class="col-5 col-sm-2">
                            <label class="form-label" for="emprestimoSaidaHora"><?= gettext('Hora') ?></label>
                            <input class="form-control" type="time" id="emprestimoSaidaHora" name="saidaHora" required value="<?= InputUtils::escapeAttribute($valor('saidaHora')) ?>">
                        </div>
                        <div class="col-7 col-sm-4">
                            <label class="form-label required" for="emprestimoPrevisto"><?= gettext('Devolve até') ?></label>
                            <input class="form-control" type="date" id="emprestimoPrevisto" name="previsto" required value="<?= InputUtils::escapeAttribute($valor('previsto')) ?>">
                        </div>
                        <div class="col-5 col-sm-2">
                            <label class="form-label" for="emprestimoPrevistoHora"><?= gettext('Hora') ?></label>
                            <input class="form-control" type="time" id="emprestimoPrevistoHora" name="previstoHora" required value="<?= InputUtils::escapeAttribute($valor('previstoHora')) ?>">
                        </div>
                    </div>
                    <div>
                        <label class="form-label" for="emprestimoObservacao"><?= gettext('Observação') ?></label>
                        <input class="form-control" id="emprestimoObservacao" name="observacao" maxlength="200" value="<?= InputUtils::escapeAttribute($valor('observacao')) ?>" placeholder="<?= gettext('Com o cabo HDMI e o controle') ?>">
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2">
                    <a class="btn btn-outline-secondary" href="<?= $base ?>"><?= gettext('Cancelar') ?></a>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-hand-holding me-1"></i><?= gettext('Conferir e emprestar') ?></button>
                </div>
            </div>
        </div>
    </div>
</form>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-recursos.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
