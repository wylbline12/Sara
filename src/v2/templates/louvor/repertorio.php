<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var bool $podeEditar */
/** @var string $busca */
/** @var bool $arquivadas */
/** @var list<array{musica: \ChurchCRM\model\ChurchCRM\Musica, ultimaVez: ?string, vezesRecentes: int}> $musicas */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-louvor.min.css') ?>">

<div id="louvorRepertorio">
    <?php if ($semIgreja) : ?>
        <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver o repertório.') ?></div>
    <?php else : ?>
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <form class="d-flex gap-2 flex-fill" method="get" role="search">
                <?php if ($arquivadas) : ?><input type="hidden" name="ver" value="arquivadas"><?php endif; ?>
                <div class="input-icon flex-fill">
                    <span class="input-icon-addon"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="search" class="form-control" name="busca" maxlength="60" value="<?= InputUtils::escapeAttribute($busca) ?>" placeholder="<?= gettext('Título, artista ou etiqueta') ?>" aria-label="<?= gettext('Buscar música') ?>">
                </div>
                <button class="btn btn-outline-secondary" type="submit"><?= gettext('Buscar') ?></button>
            </form>
            <div class="btn-list">
                <a class="btn btn-outline-primary" href="<?= $raiz ?>/v2/louvor/cultos"><i class="fa-solid fa-list-ol me-1"></i><?= gettext('Listas dos cultos') ?></a>
                <?php if ($podeEditar) : ?>
                    <a class="btn btn-primary" href="<?= $raiz ?>/v2/louvor/musica/nova"><i class="fa-solid fa-circle-plus me-1"></i><?= gettext('Nova música') ?></a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs">
                    <li class="nav-item"><a class="nav-link<?= $arquivadas ? '' : ' active' ?>" href="<?= $raiz ?>/v2/louvor"><?= gettext('No repertório') ?></a></li>
                    <li class="nav-item"><a class="nav-link<?= $arquivadas ? ' active' : '' ?>" href="<?= $raiz ?>/v2/louvor?ver=arquivadas"><?= gettext('Arquivadas') ?></a></li>
                </ul>
            </div>
            <?php if ($musicas === []) : ?>
                <div class="card-body text-center py-5">
                    <i class="fa-solid fa-music fa-2x text-body-secondary mb-3"></i>
                    <p class="mb-0">
                        <?php if ($busca !== '') : ?>
                            <?= gettext('Nenhuma música encontrada.') ?>
                        <?php elseif ($arquivadas) : ?>
                            <?= gettext('Nenhuma música arquivada.') ?>
                        <?php else : ?>
                            <?= gettext('O repertório está vazio. Cadastre as músicas com a cifra para montar as listas dos cultos.') ?>
                        <?php endif; ?>
                    </p>
                </div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr>
                                <th><?= gettext('Música') ?></th>
                                <th class="text-center"><?= gettext('Tom') ?></th>
                                <th class="d-none d-md-table-cell"><?= gettext('Etiquetas') ?></th>
                                <th class="text-nowrap"><?= gettext('Última vez') ?></th>
                                <th class="text-center d-none d-sm-table-cell" title="<?= gettext('Vezes nos últimos 90 dias') ?>"><?= gettext('90 dias') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($musicas as $linha) :
                                $musica = $linha['musica']; ?>
                                <tr>
                                    <td>
                                        <a class="fw-medium" href="<?= $raiz ?>/v2/louvor/musica/<?= (int) $musica->getId() ?>"><?= InputUtils::escapeHTML((string) $musica->getTitulo()) ?></a>
                                        <?php if ($musica->getArtista()) : ?>
                                            <div class="small text-body-secondary"><?= InputUtils::escapeHTML((string) $musica->getArtista()) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($musica->getTom()) : ?><span class="badge bg-primary-lt"><?= InputUtils::escapeHTML((string) $musica->getTom()) ?></span><?php endif; ?>
                                    </td>
                                    <td class="d-none d-md-table-cell small text-body-secondary"><?= InputUtils::escapeHTML((string) $musica->getTags()) ?></td>
                                    <td class="text-nowrap small"><?= $linha['ultimaVez'] === null ? '<span class="text-body-secondary">' . gettext('Nunca') . '</span>' : (new \DateTimeImmutable($linha['ultimaVez']))->format('d/m/Y') ?></td>
                                    <td class="text-center d-none d-sm-table-cell"><?= $linha['vezesRecentes'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
