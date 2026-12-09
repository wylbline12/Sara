<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var ?\ChurchCRM\model\ChurchCRM\Trilha $trilha */
/** @var array<string, mixed> $dados */
/** @var list<array{id: int, nome: string, descricao: string}> $etapas */
/** @var array<string, string> $erros */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$valor = static fn (string $campo, string $atual): string => InputUtils::escapeAttribute((string) ($dados[$campo] ?? $atual));
$certificado = $dados === [] ? ($trilha === null || $trilha->getCertificado()) : ($dados['certificado'] ?? '') === '1';
$acao = $trilha === null ? $raiz . '/v2/discipulado/nova' : $raiz . '/v2/discipulado/' . (int) $trilha->getId() . '/editar';
$voltar = $trilha === null ? $raiz . '/v2/discipulado' : $raiz . '/v2/discipulado/' . (int) $trilha->getId();
if ($etapas === []) {
    $etapas = [['id' => 0, 'nome' => '', 'descricao' => ''], ['id' => 0, 'nome' => '', 'descricao' => ''], ['id' => 0, 'nome' => '', 'descricao' => '']];
}
$linha = static function (array $etapa): string {
    ob_start(); ?>
    <li class="discipulado-etapa-linha list-group-item">
        <input type="hidden" name="etapa_id[]" value="<?= (int) $etapa['id'] ?>">
        <div class="d-flex gap-2 align-items-start">
            <span class="discipulado-numero mt-2" aria-hidden="true"></span>
            <div class="flex-fill min-w-0">
                <input type="text" class="form-control mb-2" name="etapa_nome[]" maxlength="100" value="<?= InputUtils::escapeAttribute($etapa['nome']) ?>" placeholder="<?= gettext('Nome da etapa') ?>" aria-label="<?= gettext('Nome da etapa') ?>">
                <textarea class="form-control" name="etapa_descricao[]" rows="2" maxlength="500" placeholder="<?= gettext('O que acontece nesta etapa (opcional)') ?>" aria-label="<?= gettext('Descrição da etapa') ?>"><?= InputUtils::escapeHTML($etapa['descricao']) ?></textarea>
            </div>
            <div class="btn-group-vertical discipulado-etapa-acoes">
                <button type="button" class="btn btn-sm btn-ghost-secondary" data-etapa="subir" aria-label="<?= gettext('Subir') ?>" title="<?= gettext('Subir') ?>"><i class="fa-solid fa-arrow-up"></i></button>
                <button type="button" class="btn btn-sm btn-ghost-secondary" data-etapa="descer" aria-label="<?= gettext('Descer') ?>" title="<?= gettext('Descer') ?>"><i class="fa-solid fa-arrow-down"></i></button>
                <button type="button" class="btn btn-sm btn-ghost-danger" data-etapa="remover" aria-label="<?= gettext('Remover') ?>" title="<?= gettext('Remover') ?>"><i class="fa-solid fa-trash-can"></i></button>
            </div>
        </div>
    </li>
    <?php return (string) ob_get_clean();
};
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-discipulado.min.css') ?>">

<form method="post" action="<?= $acao ?>" id="discipuladoEditar">
    <?= CSRFUtils::getTokenInputField() ?>
    <div class="row row-cards">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required" for="trilhaNome"><?= gettext('Nome') ?></label>
                        <input type="text" class="form-control<?= isset($erros['nome']) ? ' is-invalid' : '' ?>" id="trilhaNome" name="nome" maxlength="100" required value="<?= $valor('nome', (string) $trilha?->getNome()) ?>" placeholder="<?= gettext('Ex.: Novo convertido') ?>">
                        <?php if (isset($erros['nome'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML($erros['nome']) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="trilhaDescricao"><?= gettext('Para quem é e o que se espera') ?></label>
                        <textarea class="form-control" id="trilhaDescricao" name="descricao" rows="3" maxlength="500"><?= InputUtils::escapeHTML((string) ($dados['descricao'] ?? $trilha?->getDescricao() ?? '')) ?></textarea>
                    </div>
                    <label class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="certificado" value="1" id="trilhaCertificado" <?= $certificado ? 'checked' : '' ?>>
                        <span class="form-check-label"><?= gettext('Emitir certificado ao concluir') ?></span>
                    </label>
                    <div class="mt-2" id="trilhaTextoCertificado">
                        <label class="form-label" for="trilhaTexto"><?= gettext('Texto do certificado') ?></label>
                        <textarea class="form-control" id="trilhaTexto" name="texto_certificado" rows="3" maxlength="300" placeholder="<?= gettext('Ex.: concluiu com dedicação as etapas do discipulado de novos convertidos.') ?>"><?= InputUtils::escapeHTML((string) ($dados['texto_certificado'] ?? $trilha?->getTextoCertificado() ?? '')) ?></textarea>
                        <div class="form-text"><?= gettext('Vai abaixo do nome da pessoa. Em branco, o certificado diz que ela concluiu a trilha.') ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><?= gettext('Etapas, em ordem') ?></h3>
                </div>
                <?php if (isset($erros['etapas'])) : ?><div class="alert alert-danger m-3 mb-0"><?= InputUtils::escapeHTML($erros['etapas']) ?></div><?php endif; ?>
                <ol class="list-group list-group-flush discipulado-etapas-editor" id="discipuladoEtapas">
                    <?php foreach ($etapas as $etapa) : ?><?= $linha($etapa) ?><?php endforeach; ?>
                </ol>
                <template id="discipuladoEtapaModelo"><?= $linha(['id' => 0, 'nome' => '', 'descricao' => '']) ?></template>
                <div class="card-footer">
                    <button type="button" class="btn btn-outline-primary" id="discipuladoNovaEtapa"><i class="fa-solid fa-plus me-1"></i><?= gettext('Adicionar etapa') ?></button>
                    <?php if ($trilha !== null) : ?>
                        <div class="form-text mt-2"><?= gettext('Remover uma etapa que alguém já concluiu não apaga o registro: ela só deixa de contar para quem ainda caminha.') ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 justify-content-end mt-3">
        <a class="btn btn-outline-secondary" href="<?= $voltar ?>"><?= gettext('Cancelar') ?></a>
        <button type="submit" class="btn btn-primary"><?= gettext('Salvar trilha') ?></button>
    </div>
</form>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-discipulado.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
