<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Louvor\Cifra;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Musica $musica */
/** @var bool $podeEditar */
/** @var string $tom */
/** @var list<array{acordes: bool, partes: list<array{acorde: bool, texto: string}>}> $cifra */
/** @var list<array{pessoaId: int, nome: string, tom: string}> $tonsDosMinistros */
/** @var array<int, string> $ministros */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/louvor/musica/' . (int) $musica->getId();
$original = (string) $musica->getTom();
$tons = $original === '' ? [] : Cifra::tons($original);
$linhasDaCifra = $cifra;
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-louvor.min.css') ?>">

<div class="row g-3" id="louvorMusica">
    <div class="col-lg-8">
        <?php if (!$musica->getAtiva()) : ?>
            <div class="alert alert-warning"><?= gettext('Esta música está arquivada e não aparece para montar listas.') ?></div>
        <?php endif; ?>
        <div class="card">
            <div class="card-header flex-wrap gap-2">
                <h3 class="card-title me-auto"><?= gettext('Cifra') ?><?php if ($tom !== '') : ?> · <?= gettext('Tom') ?> <span class="text-primary"><?= InputUtils::escapeHTML($tom) ?></span><?php endif; ?></h3>
                <div class="btn-group" role="group" aria-label="<?= gettext('Tamanho da letra') ?>">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-louvor-fonte="-0.1" title="<?= gettext('Diminuir letra') ?>"><i class="fa-solid fa-minus"></i><span class="visually-hidden"><?= gettext('Diminuir letra') ?></span></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-louvor-fonte="0.1" title="<?= gettext('Aumentar letra') ?>"><i class="fa-solid fa-plus"></i><span class="visually-hidden"><?= gettext('Aumentar letra') ?></span></button>
                </div>
            </div>
            <?php if ($tons !== []) : ?>
                <div class="card-body border-bottom py-2">
                    <div class="btn-list louvor-tons" role="group" aria-label="<?= gettext('Ver em outro tom') ?>">
                        <?php foreach ($tons as $opcao) : ?>
                            <a class="btn btn-sm <?= $opcao === $tom ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= $base ?>?tom=<?= rawurlencode($opcao) ?>"<?= $opcao === $tom ? ' aria-current="true"' : '' ?>><?= InputUtils::escapeHTML($opcao) ?><?= $opcao === $original ? '*' : '' ?></a>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-text"><?= gettext('* tom em que a cifra foi escrita') ?></div>
                </div>
            <?php endif; ?>
            <div class="card-body">
                <?php if (trim((string) $musica->getCifra()) === '') : ?>
                    <p class="text-body-secondary mb-0"><?= gettext('Esta música ainda não tem cifra.') ?></p>
                <?php else : ?>
                    <?php require __DIR__ . '/_cifra.php'; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5"><?= gettext('Tom original') ?></dt>
                    <dd class="col-7"><?= $original === '' ? '—' : InputUtils::escapeHTML($original) ?></dd>
                    <dt class="col-5"><?= gettext('Andamento') ?></dt>
                    <dd class="col-7"><?= $musica->getBpm() ? (int) $musica->getBpm() . ' BPM' : '—' ?></dd>
                    <?php if ($musica->getTags()) : ?>
                        <dt class="col-5"><?= gettext('Etiquetas') ?></dt>
                        <dd class="col-7"><?= InputUtils::escapeHTML((string) $musica->getTags()) ?></dd>
                    <?php endif; ?>
                </dl>
                <?php if ($musica->getLink()) : ?>
                    <a class="btn btn-outline-secondary w-100 mt-3" href="<?= InputUtils::escapeAttribute((string) $musica->getLink()) ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-play me-1"></i><?= gettext('Ouvir a música') ?></a>
                <?php endif; ?>
            </div>
            <?php if ($podeEditar) : ?>
                <div class="card-footer d-flex gap-2">
                    <a class="btn btn-primary flex-fill" href="<?= $base ?>/editar"><i class="fa-solid fa-pen me-1"></i><?= gettext('Editar') ?></a>
                    <form method="post" action="<?= $base ?>/arquivar" class="flex-fill">
                        <?= CSRFUtils::getTokenInputField() ?>
                        <button type="submit" class="btn btn-outline-secondary w-100">
                            <?= $musica->getAtiva() ? '<i class="fa-solid fa-box-archive me-1"></i>' . gettext('Arquivar') : '<i class="fa-solid fa-rotate-left me-1"></i>' . gettext('Reativar') ?>
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title"><?= gettext('Tom de cada ministro') ?></h3></div>
            <?php if ($tonsDosMinistros === []) : ?>
                <div class="card-body text-body-secondary small"><?= gettext('Ninguém tem um tom salvo. Na lista do culto, a música entra no tom do ministro que conduz, se houver.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($tonsDosMinistros as $linha) : ?>
                        <div class="list-group-item d-flex align-items-center gap-2">
                            <span class="flex-fill text-truncate"><?= InputUtils::escapeHTML($linha['nome']) ?></span>
                            <a class="badge bg-primary-lt" href="<?= $base ?>?tom=<?= rawurlencode($linha['tom']) ?>" title="<?= gettext('Ver neste tom') ?>"><?= InputUtils::escapeHTML($linha['tom']) ?></a>
                            <?php if ($podeEditar) : ?>
                                <form method="post" action="<?= $base ?>/tom" data-confirm="<?= InputUtils::escapeAttribute(sprintf(gettext('Remover o tom de %s?'), $linha['nome'])) ?>">
                                    <?= CSRFUtils::getTokenInputField() ?>
                                    <input type="hidden" name="pessoa" value="<?= $linha['pessoaId'] ?>">
                                    <input type="hidden" name="tom" value="">
                                    <button type="submit" class="btn btn-sm btn-ghost-danger" title="<?= gettext('Remover') ?>"><i class="fa-solid fa-xmark"></i><span class="visually-hidden"><?= gettext('Remover') ?></span></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($podeEditar && $tons !== []) : ?>
                <form class="card-footer" method="post" action="<?= $base ?>/tom" id="louvorTomDoMinistro">
                    <?= CSRFUtils::getTokenInputField() ?>
                    <label class="form-label" for="louvorPessoa"><?= gettext('Salvar o tom de um ministro') ?></label>
                    <select class="form-select mb-2 person-search" id="louvorPessoa" name="pessoa" required data-placeholder="<?= gettext('Buscar pessoa') ?>">
                        <option value=""></option>
                        <?php foreach ($ministros as $id => $nome) : ?>
                            <option value="<?= (int) $id ?>"><?= InputUtils::escapeHTML($nome) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="d-flex gap-2">
                        <select class="form-select" name="tom" required aria-label="<?= gettext('Tom') ?>">
                            <?php foreach ($tons as $opcao) : ?>
                                <option value="<?= InputUtils::escapeAttribute($opcao) ?>"<?= $opcao === $tom ? ' selected' : '' ?>><?= InputUtils::escapeHTML($opcao) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary"><?= gettext('Salvar') ?></button>
                    </div>
                </form>
            <?php elseif ($podeEditar) : ?>
                <div class="card-footer small text-body-secondary"><?= gettext('Informe o tom original da música para salvar o tom de cada ministro.') ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-louvor.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
