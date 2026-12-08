<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var ?\ChurchCRM\model\ChurchCRM\Musica $musica */
/** @var array<string, mixed> $dados */
/** @var list<string> $erros */
/** @var list<string> $tons */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$acao = $musica === null ? $raiz . '/v2/louvor/musica/nova' : $raiz . '/v2/louvor/musica/' . (int) $musica->getId() . '/editar';
$voltar = $musica === null ? $raiz . '/v2/louvor' : $raiz . '/v2/louvor/musica/' . (int) $musica->getId();
$valor = static fn (string $campo, ?string $atual): string => (string) ($dados[$campo] ?? $atual ?? '');
$tomAtual = $valor('tom', $musica?->getTom());
$exemplo = "Intro: G  D/F#  Em  C\n\n       G             D/F#\nGrande é o Senhor e mui digno\n     Em            C\nde ser louvado\n\n[G]Grande é o [D]Senhor";
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-louvor.min.css') ?>">

<form method="post" action="<?= $acao ?>" id="louvorEditarMusica">
    <?= CSRFUtils::getTokenInputField() ?>
    <?php if ($erros !== []) : ?>
        <div class="alert alert-danger" role="alert">
            <?php foreach ($erros as $erro) : ?><div><?= InputUtils::escapeHTML($erro) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required" for="musicaTitulo"><?= gettext('Título') ?></label>
                        <input class="form-control" id="musicaTitulo" name="titulo" maxlength="150" required value="<?= InputUtils::escapeAttribute($valor('titulo', $musica?->getTitulo())) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="musicaArtista"><?= gettext('Artista ou ministério') ?></label>
                        <input class="form-control" id="musicaArtista" name="artista" maxlength="100" value="<?= InputUtils::escapeAttribute($valor('artista', $musica?->getArtista())) ?>">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label" for="musicaTom"><?= gettext('Tom da cifra') ?></label>
                            <select class="form-select" id="musicaTom" name="tom">
                                <option value=""><?= gettext('Sem tom') ?></option>
                                <?php foreach ($tons as $opcao) : ?>
                                    <option value="<?= InputUtils::escapeAttribute($opcao) ?>"<?= $opcao === $tomAtual ? ' selected' : '' ?>><?= InputUtils::escapeHTML($opcao) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="musicaBpm"><?= gettext('Andamento (BPM)') ?></label>
                            <input class="form-control" id="musicaBpm" name="bpm" type="number" min="30" max="300" inputmode="numeric" value="<?= InputUtils::escapeAttribute($valor('bpm', $musica?->getBpm() === null ? null : (string) $musica->getBpm())) ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="musicaLink"><?= gettext('Link para ouvir') ?></label>
                        <input class="form-control" id="musicaLink" name="link" type="url" maxlength="255" placeholder="https://" value="<?= InputUtils::escapeAttribute($valor('link', $musica?->getLink())) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="musicaTags"><?= gettext('Etiquetas') ?></label>
                        <input class="form-control" id="musicaTags" name="tags" maxlength="255" placeholder="<?= gettext('adoração, ceia, rápida') ?>" value="<?= InputUtils::escapeAttribute($valor('tags', $musica?->getTags())) ?>">
                        <div class="form-text"><?= gettext('Separe com vírgula. Ajudam a achar a música na busca.') ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <label class="form-label" for="musicaCifra"><?= gettext('Cifra') ?></label>
                    <textarea class="form-control louvor-cifra" id="musicaCifra" name="cifra" rows="22" spellcheck="false" placeholder="<?= InputUtils::escapeAttribute($exemplo) ?>"><?= InputUtils::escapeHTML($valor('cifra', $musica?->getCifra())) ?></textarea>
                    <div class="form-text"><?= gettext('Cole a cifra como texto. Os acordes podem vir na linha acima da letra ou entre colchetes no meio dela, como [G]. Ao trocar o tom, todos são transpostos.') ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-3">
        <a class="btn btn-outline-secondary" href="<?= $voltar ?>"><?= gettext('Cancelar') ?></a>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i><?= gettext('Salvar música') ?></button>
    </div>
</form>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
