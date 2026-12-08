<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Louvor\Cifra;
use ChurchCRM\Sara\Site\ConteudoDoSite;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Event $evento */
/** @var ?\ChurchCRM\model\ChurchCRM\ListaDoCulto $lista */
/** @var list<array{item: \ChurchCRM\model\ChurchCRM\MusicaDoCulto, musica: \ChurchCRM\model\ChurchCRM\Musica, tom: string, ministro: ?string}> $itens */
/** @var list<array{pessoaId: int, nome: string, posicao: string, ministerio: string, status: string}> $escalados */
/** @var array<int, string> $ministros */
/** @var list<array{musica: \ChurchCRM\model\ChurchCRM\Musica, ultimaVez: ?string, vezesRecentes: int}> $disponiveis */
/** @var ?string $erro */
/** @var bool $podeEditar */
/** @var int $maximo */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/louvor/culto/' . (int) $evento->getId();
$idsEscalados = array_flip(array_column($escalados, 'pessoaId'));
$porMinisterio = [];
foreach ($escalados as $escalado) {
    $porMinisterio[$escalado['ministerio']][] = $escalado;
}

$opcoesDeMinistro = static function (?int $escolhido) use ($ministros, $idsEscalados): string {
    $grupos = [gettext('Escalados para este culto') => [], gettext('Outros') => []];
    foreach ($ministros as $id => $nome) {
        $grupos[isset($idsEscalados[$id]) ? gettext('Escalados para este culto') : gettext('Outros')][$id] = $nome;
    }
    $html = '<option value="">' . gettext('Ninguém definido') . '</option>';
    foreach ($grupos as $rotulo => $pessoas) {
        if ($pessoas === []) {
            continue;
        }
        $html .= '<optgroup label="' . InputUtils::escapeAttribute($rotulo) . '">';
        foreach ($pessoas as $id => $nome) {
            $html .= '<option value="' . (int) $id . '"' . ($id === $escolhido ? ' selected' : '') . '>' . InputUtils::escapeHTML($nome) . '</option>';
        }
        $html .= '</optgroup>';
    }

    return $html;
};
$botao = static fn (int $itemId, string $acao, string $icone, string $rotulo, string $classe = 'btn-ghost-secondary', string $confirmar = ''): string => '<form method="post" action="' . $base . '"' . ($confirmar === '' ? '' : ' data-confirm="' . InputUtils::escapeAttribute($confirmar) . '"') . '>'
    . CSRFUtils::getTokenInputField()
    . '<input type="hidden" name="acao" value="' . $acao . '"><input type="hidden" name="item" value="' . $itemId . '">'
    . '<button type="submit" class="btn btn-sm btn-icon ' . $classe . '" title="' . InputUtils::escapeAttribute($rotulo) . '"><i class="fa-solid ' . $icone . '"></i><span class="visually-hidden">' . InputUtils::escapeHTML($rotulo) . '</span></button></form>';
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-louvor.min.css') ?>">

<div class="row g-3" id="louvorCulto">
    <div class="col-lg-8">
        <?php if ($erro !== null) : ?>
            <div class="alert alert-danger" role="alert"><?= InputUtils::escapeHTML($erro) ?></div>
        <?php endif; ?>
        <div class="card mb-3">
            <div class="card-header flex-wrap gap-2">
                <div class="me-auto">
                    <h3 class="card-title"><?= gettext('Músicas') ?></h3>
                    <div class="small text-body-secondary"><?= InputUtils::escapeHTML(ConteudoDoSite::quando($evento->getStart(), $evento->getEnd())) ?></div>
                </div>
                <?php if ($itens !== []) : ?>
                    <a class="btn btn-outline-primary" href="<?= $base ?>/cifras" target="_blank" rel="noopener"><i class="fa-solid fa-print me-1"></i><?= gettext('Cifras para imprimir') ?></a>
                <?php endif; ?>
            </div>
            <?php if ($itens === []) : ?>
                <div class="card-body text-center py-4 text-body-secondary">
                    <i class="fa-solid fa-music fa-2x mb-3"></i>
                    <p class="mb-0"><?= $podeEditar ? gettext('A lista está vazia. Adicione as músicas abaixo, na ordem em que serão tocadas.') : gettext('A lista deste culto ainda não foi montada.') ?></p>
                </div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($itens as $posicao => $linha) :
                        $item = $linha['item'];
                        $musica = $linha['musica'];
                        $itemId = (int) $item->getId();
                        $tonsDaMusica = Cifra::tons($musica->getTom() ?: 'C'); ?>
                        <div class="list-group-item">
                            <div class="d-flex align-items-center gap-3">
                                <span class="louvor-ordem avatar avatar-sm rounded-circle bg-primary-lt fw-bold"><?= $posicao + 1 ?></span>
                                <div class="flex-fill min-w-0">
                                    <a class="fw-medium" href="<?= $raiz ?>/v2/louvor/musica/<?= (int) $musica->getId() ?><?= $linha['tom'] !== '' ? '?tom=' . rawurlencode($linha['tom']) : '' ?>"><?= InputUtils::escapeHTML((string) $musica->getTitulo()) ?></a>
                                    <div class="small text-body-secondary">
                                        <?= $linha['ministro'] === null ? gettext('Sem ministro definido') : InputUtils::escapeHTML($linha['ministro']) ?>
                                        <?php if ($item->getObservacao()) : ?> · <?= InputUtils::escapeHTML((string) $item->getObservacao()) ?><?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($linha['tom'] !== '') : ?>
                                    <span class="badge bg-primary-lt fs-5" title="<?= gettext('Tom') ?>"><?= InputUtils::escapeHTML($linha['tom']) ?></span>
                                <?php endif; ?>
                                <?php if ($podeEditar) : ?>
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <?php if ($posicao > 0) : ?><?= $botao($itemId, 'subir', 'fa-arrow-up', gettext('Subir')) ?><?php endif; ?>
                                        <?php if ($posicao < count($itens) - 1) : ?><?= $botao($itemId, 'descer', 'fa-arrow-down', gettext('Descer')) ?><?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-icon btn-ghost-secondary" data-bs-toggle="collapse" data-bs-target="#louvorAjuste<?= $itemId ?>" aria-expanded="false" aria-controls="louvorAjuste<?= $itemId ?>" title="<?= gettext('Ajustar') ?>"><i class="fa-solid fa-sliders"></i><span class="visually-hidden"><?= gettext('Ajustar') ?></span></button>
                                        <?= $botao($itemId, 'remover', 'fa-xmark', gettext('Tirar da lista'), 'btn-ghost-danger', sprintf(gettext('Tirar %s da lista?'), $musica->getTitulo())) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if ($podeEditar) : ?>
                                <form class="collapse mt-3" id="louvorAjuste<?= $itemId ?>" method="post" action="<?= $base ?>">
                                    <?= CSRFUtils::getTokenInputField() ?>
                                    <input type="hidden" name="acao" value="alterar">
                                    <input type="hidden" name="item" value="<?= $itemId ?>">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-sm-3">
                                            <label class="form-label" for="louvorTom<?= $itemId ?>"><?= gettext('Tom') ?></label>
                                            <select class="form-select" id="louvorTom<?= $itemId ?>" name="tom">
                                                <option value=""><?= gettext('Original') ?><?= $musica->getTom() ? ' (' . InputUtils::escapeHTML((string) $musica->getTom()) . ')' : '' ?></option>
                                                <?php if ($musica->getTom()) : ?>
                                                    <?php foreach ($tonsDaMusica as $opcao) : ?>
                                                        <option value="<?= InputUtils::escapeAttribute($opcao) ?>"<?= $opcao === (string) $item->getTom() ? ' selected' : '' ?>><?= InputUtils::escapeHTML($opcao) ?></option>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </select>
                                        </div>
                                        <div class="col-sm-4">
                                            <label class="form-label" for="louvorMinistro<?= $itemId ?>"><?= gettext('Quem conduz') ?></label>
                                            <select class="form-select" id="louvorMinistro<?= $itemId ?>" name="ministro"><?= $opcoesDeMinistro($item->getMinistroId() === null ? null : (int) $item->getMinistroId()) ?></select>
                                        </div>
                                        <div class="col-sm-5">
                                            <label class="form-label" for="louvorObs<?= $itemId ?>"><?= gettext('Observação') ?></label>
                                            <div class="input-group">
                                                <input class="form-control" id="louvorObs<?= $itemId ?>" name="observacao" maxlength="255" value="<?= InputUtils::escapeAttribute((string) $item->getObservacao()) ?>" placeholder="<?= gettext('Só voz e violão no início') ?>">
                                                <button type="submit" class="btn btn-primary"><?= gettext('Salvar') ?></button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($podeEditar && count($itens) < $maximo) : ?>
                <form class="card-footer" method="post" action="<?= $base ?>" id="louvorAdicionar">
                    <?= CSRFUtils::getTokenInputField() ?>
                    <input type="hidden" name="acao" value="adicionar">
                    <?php if ($disponiveis === []) : ?>
                        <p class="mb-0 small text-body-secondary"><?= gettext('Todas as músicas do repertório já estão na lista.') ?> <a href="<?= $raiz ?>/v2/louvor/musica/nova"><?= gettext('Cadastrar música') ?></a></p>
                    <?php else : ?>
                        <div class="row g-2 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label" for="louvorNovaMusica"><?= gettext('Adicionar música') ?></label>
                                <select class="form-select" id="louvorNovaMusica" name="musica" required>
                                    <option value=""><?= gettext('Escolha…') ?></option>
                                    <?php foreach ($disponiveis as $linha) :
                                        $musica = $linha['musica']; ?>
                                        <option value="<?= (int) $musica->getId() ?>"><?= InputUtils::escapeHTML((string) $musica->getTitulo()) ?><?= $musica->getTom() ? ' (' . InputUtils::escapeHTML((string) $musica->getTom()) . ')' : '' ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="louvorNovoMinistro"><?= gettext('Quem conduz') ?></label>
                                <select class="form-select" id="louvorNovoMinistro" name="ministro"><?= $opcoesDeMinistro(null) ?></select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-plus me-1"></i><?= gettext('Adicionar') ?></button>
                            </div>
                        </div>
                        <div class="form-text"><?= gettext('A música entra no tom salvo para quem conduz; sem tom salvo, no tom original. Dá para trocar depois em Ajustar.') ?></div>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title"><?= gettext('Observações para a equipe') ?></h3></div>
            <?php if ($podeEditar) : ?>
                <form class="card-body" method="post" action="<?= $base ?>">
                    <?= CSRFUtils::getTokenInputField() ?>
                    <input type="hidden" name="acao" value="observacoes">
                    <label class="visually-hidden" for="louvorObservacoes"><?= gettext('Observações para a equipe') ?></label>
                    <textarea class="form-control mb-2" id="louvorObservacoes" name="observacoes" rows="3" maxlength="5000" placeholder="<?= gettext('Horário da passagem de som, tema do culto, momento da ceia…') ?>"><?= InputUtils::escapeHTML((string) $lista?->getObservacoes()) ?></textarea>
                    <button type="submit" class="btn btn-outline-primary"><?= gettext('Salvar observações') ?></button>
                </form>
            <?php else : ?>
                <div class="card-body"><?= $lista?->getObservacoes() ? nl2br(InputUtils::escapeHTML((string) $lista->getObservacoes())) : '<span class="text-body-secondary">' . gettext('Sem observações.') . '</span>' ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><?= gettext('Escala deste culto') ?></h3></div>
            <?php if ($escalados === []) : ?>
                <div class="card-body small text-body-secondary"><?= gettext('Ninguém escalado para este evento. As escalas dos ministérios ligadas a este evento aparecem aqui.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($porMinisterio as $ministerio => $pessoas) : ?>
                        <div class="list-group-header sticky-top"><?= InputUtils::escapeHTML($ministerio) ?></div>
                        <?php foreach ($pessoas as $escalado) : ?>
                            <div class="list-group-item d-flex align-items-center gap-2">
                                <span class="flex-fill min-w-0">
                                    <span class="d-block text-truncate"><?= InputUtils::escapeHTML($escalado['nome']) ?></span>
                                    <span class="d-block small text-body-secondary"><?= InputUtils::escapeHTML($escalado['posicao']) ?></span>
                                </span>
                                <?php if ($escalado['status'] === 'pending') : ?>
                                    <span class="badge bg-warning-lt"><?= gettext('Não confirmou') ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-louvor.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
