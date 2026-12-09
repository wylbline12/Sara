<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var array<string, mixed> $dados */
/** @var array<string, string> $erros */
/** @var array<string, string> $categorias */
/** @var ?string $nomeDaPessoa */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$valor = static fn (string $campo, string $padrao = ''): string => InputUtils::escapeAttribute((string) ($dados[$campo] ?? $padrao));
$privacidade = (string) ($dados['privacidade'] ?? 'equipe');
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-oracao.min.css') ?>">

<form method="post" action="<?= $raiz ?>/v2/oracao/novo" id="oracaoNovo">
    <?= CSRFUtils::getTokenInputField() ?>
    <div class="row row-cards justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="oracaoPessoa"><?= gettext('Quem pede (cadastrado)') ?></label>
                            <select class="form-select person-search<?= isset($erros['pessoa']) ? ' is-invalid' : '' ?>" id="oracaoPessoa" name="pessoa" data-placeholder="<?= gettext('Digite um nome') ?>">
                                <?php if ($nomeDaPessoa !== null) : ?><option value="<?= (int) $dados['pessoa'] ?>" selected><?= InputUtils::escapeHTML($nomeDaPessoa) ?></option><?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="oracaoNome"><?= gettext('…ou o nome de quem pede') ?></label>
                            <input type="text" class="form-control<?= isset($erros['pessoa']) ? ' is-invalid' : '' ?>" id="oracaoNome" name="nome" maxlength="100" value="<?= $valor('nome') ?>" placeholder="<?= gettext('Visitante, vizinho, parente') ?>">
                        </div>
                        <?php if (isset($erros['pessoa'])) : ?><div class="col-12"><div class="invalid-feedback d-block mt-0"><?= InputUtils::escapeHTML($erros['pessoa']) ?></div></div><?php endif; ?>
                        <div class="col-md-6">
                            <label class="form-label" for="oracaoContato"><?= gettext('Contato') ?></label>
                            <input type="text" class="form-control" id="oracaoContato" name="contato" maxlength="100" value="<?= $valor('contato') ?>" placeholder="<?= gettext('Telefone ou e-mail, para dar retorno') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="oracaoCategoria"><?= gettext('Categoria') ?></label>
                            <select class="form-select" id="oracaoCategoria" name="categoria">
                                <?php foreach ($categorias as $chave => $rotulo) : ?>
                                    <option value="<?= $chave ?>" <?= ($dados['categoria'] ?? 'outro') === $chave ? 'selected' : '' ?>><?= $rotulo ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required" for="oracaoTexto"><?= gettext('Pedido') ?></label>
                        <textarea class="form-control<?= isset($erros['texto']) ? ' is-invalid' : '' ?>" id="oracaoTexto" name="texto" rows="5" maxlength="2000" required><?= InputUtils::escapeHTML((string) ($dados['texto'] ?? '')) ?></textarea>
                        <?php if (isset($erros['texto'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML($erros['texto']) ?></div><?php endif; ?>
                    </div>
                    <fieldset class="mb-2">
                        <legend class="form-label"><?= gettext('Quem pode ver') ?></legend>
                        <label class="form-selectgroup-item flex-fill d-block mb-2">
                            <input type="radio" name="privacidade" value="equipe" class="form-selectgroup-input" <?= $privacidade !== 'pastoral' ? 'checked' : '' ?>>
                            <span class="form-selectgroup-label d-flex align-items-start gap-2 text-start p-3">
                                <i class="fa-solid fa-people-group mt-1"></i>
                                <span><strong><?= gettext('Equipe de intercessão') ?></strong><span class="d-block small text-body-secondary"><?= gettext('A equipe recebe um aviso e ora pelo pedido no portal.') ?></span></span>
                            </span>
                        </label>
                        <label class="form-selectgroup-item flex-fill d-block">
                            <input type="radio" name="privacidade" value="pastoral" class="form-selectgroup-input" <?= $privacidade === 'pastoral' ? 'checked' : '' ?>>
                            <span class="form-selectgroup-label d-flex align-items-start gap-2 text-start p-3">
                                <i class="fa-solid fa-lock mt-1"></i>
                                <span><strong><?= gettext('Só o cuidado pastoral') ?></strong><span class="d-block small text-body-secondary"><?= gettext('Assunto delicado: ninguém da equipe vê.') ?></span></span>
                            </span>
                        </label>
                    </fieldset>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="anonimo" value="1" <?= ($dados['anonimo'] ?? '') === '1' ? 'checked' : '' ?>>
                        <span class="form-check-label"><?= gettext('Não mostrar o nome para a equipe') ?></span>
                    </label>
                </div>
                <div class="card-footer d-flex gap-2 justify-content-end">
                    <a class="btn btn-outline-secondary" href="<?= $raiz ?>/v2/oracao"><?= gettext('Cancelar') ?></a>
                    <button type="submit" class="btn btn-primary"><?= gettext('Registrar pedido') ?></button>
                </div>
            </div>
        </div>
    </div>
</form>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-oracao.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
