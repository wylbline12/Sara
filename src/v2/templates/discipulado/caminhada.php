<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Caminhada $caminhada */
/** @var \ChurchCRM\model\ChurchCRM\Trilha $trilha */
/** @var string $pessoa */
/** @var array<int, string> $nomes */
/** @var list<\ChurchCRM\model\ChurchCRM\Etapa> $etapas */
/** @var array<int, \ChurchCRM\model\ChurchCRM\Passo> $passos */
/** @var \ChurchCRM\Sara\Discipulado\Progresso $progresso */
/** @var list<array{caminhada: \ChurchCRM\model\ChurchCRM\Caminhada, trilha: \ChurchCRM\model\ChurchCRM\Trilha, progresso: \ChurchCRM\Sara\Discipulado\Progresso}> $outras */
/** @var bool $podeGerenciar */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/discipulado/caminhada/' . (int) $caminhada->getId();
$status = (string) $caminhada->getStatus();
$rotulos = [
    'andamento' => ['bg-blue-lt', gettext('Em andamento')],
    'pausada' => ['bg-warning-lt', gettext('Pausada')],
    'concluida' => ['bg-success-lt', gettext('Concluída')],
    'desistiu' => ['bg-secondary-lt', gettext('Desistiu')],
];
$proxima = $progresso->proxima();
$mentor = $caminhada->getMentorId() !== null ? ($nomes[(int) $caminhada->getMentorId()] ?? null) : null;
$hoje = date('Y-m-d');
$inicio = $caminhada->getInicio()->format('Y-m-d');
$podeMarcar = $status === 'andamento';
$podeDesfazer = in_array($status, ['andamento', 'concluida'], true);
$numero = 0;
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-discipulado.min.css') ?>">

<div class="row row-cards" id="discipuladoCaminhada">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><?= InputUtils::escapeHTML((string) $trilha->getNome()) ?></h3></div>
            <ol class="list-group list-group-flush discipulado-linha-do-tempo">
                <?php foreach ($etapas as $etapa) :
                    $id = (int) $etapa->getId();
                    $passo = $passos[$id] ?? null;
                    if (!$etapa->getAtiva() && $passo === null) {
                        continue;
                    }
                    if ($etapa->getAtiva()) {
                        $numero++;
                    }
                    $atual = $id === $proxima && $podeMarcar; ?>
                    <li class="list-group-item discipulado-passo<?= $passo !== null ? ' feito' : '' ?><?= $atual ? ' atual' : '' ?>" data-etapa="<?= $id ?>">
                        <div class="d-flex gap-3">
                            <span class="discipulado-marca" aria-hidden="true">
                                <?php if ($passo !== null) : ?><i class="fa-solid fa-check"></i><?php else : ?><?= $etapa->getAtiva() ? $numero : '' ?><?php endif; ?>
                            </span>
                            <div class="flex-fill min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-medium"><?= InputUtils::escapeHTML((string) $etapa->getNome()) ?></span>
                                    <?php if (!$etapa->getAtiva()) : ?><span class="badge bg-secondary-lt"><?= gettext('Etapa retirada da trilha') ?></span><?php endif; ?>
                                    <?php if ($passo !== null) : ?>
                                        <span class="badge bg-success-lt"><?= sprintf(gettext('Concluída em %s'), $passo->getConcluidoEm()->format('d/m/Y')) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($etapa->getDescricao() !== '') : ?>
                                    <div class="small text-body-secondary mt-1"><?= nl2br(InputUtils::escapeHTML((string) $etapa->getDescricao())) ?></div>
                                <?php endif; ?>
                                <?php if ($passo !== null) : ?>
                                    <?php if ($passo->getObservacao() !== '') : ?><div class="small mt-1"><i class="fa-regular fa-comment me-1"></i><?= InputUtils::escapeHTML((string) $passo->getObservacao()) ?></div><?php endif; ?>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                        <?php if ($passo->getRegistradoPor() !== null && isset($nomes[(int) $passo->getRegistradoPor()])) : ?>
                                            <span class="small text-body-secondary"><?= sprintf(gettext('Registrado por %s'), InputUtils::escapeHTML($nomes[(int) $passo->getRegistradoPor()])) ?></span>
                                        <?php endif; ?>
                                        <?php if ($podeDesfazer) : ?>
                                            <form method="post" action="<?= $base ?>/etapa/<?= $id ?>/desfazer" data-confirm="<?= InputUtils::escapeAttribute(gettext('Desmarcar esta etapa?')) ?>">
                                                <?= CSRFUtils::getTokenInputField() ?>
                                                <button type="submit" class="btn btn-sm btn-ghost-secondary"><?= gettext('Desmarcar') ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif ($podeMarcar && $etapa->getAtiva()) : ?>
                                    <details class="mt-2"<?= $atual ? ' open' : '' ?>>
                                        <summary class="small text-primary"><?= $atual ? gettext('Registrar conclusão') : gettext('Registrar conclusão fora de ordem') ?></summary>
                                        <form method="post" action="<?= $base ?>/etapa/<?= $id ?>/concluir" class="discipulado-concluir mt-2">
                                            <?= CSRFUtils::getTokenInputField() ?>
                                            <div class="row g-2 align-items-end">
                                                <div class="col-sm-4">
                                                    <label class="form-label small mb-1" for="data<?= $id ?>"><?= gettext('Concluída em') ?></label>
                                                    <input type="date" class="form-control form-control-sm" id="data<?= $id ?>" name="data" value="<?= $hoje ?>" min="<?= $inicio ?>" max="<?= $hoje ?>" required>
                                                </div>
                                                <div class="col-sm">
                                                    <label class="form-label small mb-1" for="obs<?= $id ?>"><?= gettext('Observação') ?></label>
                                                    <input type="text" class="form-control form-control-sm" id="obs<?= $id ?>" name="observacao" maxlength="255" placeholder="<?= gettext('Opcional') ?>">
                                                </div>
                                                <div class="col-sm-auto">
                                                    <button type="submit" class="btn btn-sm btn-success w-100"><i class="fa-solid fa-check me-1"></i><?= gettext('Concluir') ?></button>
                                                </div>
                                            </div>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge <?= $rotulos[$status][0] ?>"><?= $rotulos[$status][1] ?></span>
                    <span class="small text-body-secondary"><?= sprintf(gettext('%1$d de %2$d etapas'), $progresso->feitas(), $progresso->total()) ?></span>
                </div>
                <div class="progress mb-3"><div class="progress-bar<?= $status === 'concluida' ? ' bg-success' : '' ?>" style="width: <?= $status === 'concluida' ? 100 : $progresso->percentual() ?>%" role="progressbar" aria-valuenow="<?= $progresso->percentual() ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= gettext('Progresso') ?>"></div></div>
                <dl class="row mb-0 small">
                    <dt class="col-5"><?= gettext('Início') ?></dt><dd class="col-7"><?= $caminhada->getInicio()->format('d/m/Y') ?></dd>
                    <?php if ($caminhada->getConcluidaEm() !== null) : ?>
                        <dt class="col-5"><?= gettext('Conclusão') ?></dt><dd class="col-7"><?= $caminhada->getConcluidaEm()->format('d/m/Y') ?></dd>
                    <?php endif; ?>
                    <dt class="col-5"><?= gettext('Mentor') ?></dt><dd class="col-7"><?= $mentor !== null ? InputUtils::escapeHTML($mentor) : '<span class="text-body-secondary">' . gettext('Ninguém ainda') . '</span>' ?></dd>
                    <?php if ($caminhada->getCodigo() !== null) : ?>
                        <dt class="col-5"><?= gettext('Certificado') ?></dt><dd class="col-7 font-monospace"><?= InputUtils::escapeHTML((string) $caminhada->getCodigo()) ?></dd>
                    <?php endif; ?>
                </dl>
                <?php if ($caminhada->getObservacao() !== '') : ?>
                    <p class="small mt-2 mb-0"><?= nl2br(InputUtils::escapeHTML((string) $caminhada->getObservacao())) ?></p>
                <?php endif; ?>
            </div>
            <div class="card-footer d-flex flex-wrap gap-2">
                <?php if ($status === 'concluida' && $trilha->getCertificado()) : ?>
                    <a class="btn btn-success" href="<?= $base ?>/certificado" target="_blank" rel="noopener"><i class="fa-solid fa-certificate me-1"></i><?= gettext('Certificado') ?></a>
                <?php endif; ?>
                <?php if ($status === 'andamento') : ?>
                    <form method="post" action="<?= $base ?>/pausar">
                        <?= CSRFUtils::getTokenInputField() ?>
                        <button type="submit" class="btn btn-outline-warning"><i class="fa-solid fa-pause me-1"></i><?= gettext('Pausar') ?></button>
                    </form>
                <?php endif; ?>
                <?php if ($podeGerenciar && in_array($status, ['pausada', 'desistiu'], true)) : ?>
                    <form method="post" action="<?= $base ?>/retomar">
                        <?= CSRFUtils::getTokenInputField() ?>
                        <button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-play me-1"></i><?= gettext('Retomar') ?></button>
                    </form>
                <?php endif; ?>
                <?php if ($podeGerenciar && in_array($status, ['andamento', 'pausada'], true)) : ?>
                    <form method="post" action="<?= $base ?>/desistir" data-confirm="<?= InputUtils::escapeAttribute(gettext('Registrar que a pessoa desistiu desta trilha? As etapas concluídas ficam guardadas.')) ?>">
                        <?= CSRFUtils::getTokenInputField() ?>
                        <button type="submit" class="btn btn-ghost-danger"><?= gettext('Desistiu') ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($podeGerenciar) : ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title"><?= gettext('Ajustar') ?></h3></div>
                <div class="card-body">
                    <form method="post" action="<?= $base ?>/ajustar" id="discipuladoAjustar">
                        <?= CSRFUtils::getTokenInputField() ?>
                        <div class="mb-3">
                            <label class="form-label" for="ajusteMentor"><?= gettext('Mentor') ?></label>
                            <select class="form-select person-search" id="ajusteMentor" name="mentor" data-placeholder="<?= gettext('Ninguém') ?>">
                                <?php if ($mentor !== null) : ?><option value="<?= (int) $caminhada->getMentorId() ?>" selected><?= InputUtils::escapeHTML($mentor) ?></option><?php endif; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="ajusteInicio"><?= gettext('Início') ?></label>
                            <input type="date" class="form-control" id="ajusteInicio" name="inicio" value="<?= $inicio ?>" max="<?= $hoje ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="ajusteObservacao"><?= gettext('Anotação') ?></label>
                            <textarea class="form-control" id="ajusteObservacao" name="observacao" rows="2" maxlength="500"><?= InputUtils::escapeHTML((string) $caminhada->getObservacao()) ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-primary w-100"><?= gettext('Salvar') ?></button>
                    </form>
                </div>
            </div>
            <div class="d-flex flex-column gap-2">
                <a class="btn btn-ghost-primary" href="<?= $raiz ?>/PersonView.php?PersonID=<?= (int) $caminhada->getPessoaId() ?>"><i class="fa-solid fa-user me-1"></i><?= gettext('Ver cadastro da pessoa') ?></a>
            </div>
        <?php endif; ?>

        <?php if ($outras !== []) : ?>
            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title"><?= gettext('Outras trilhas') ?></h3></div>
                <div class="list-group list-group-flush">
                    <?php foreach ($outras as ['caminhada' => $outra, 'trilha' => $outraTrilha, 'progresso' => $outroProgresso]) : ?>
                        <?php $marca = '<span class="text-truncate">' . InputUtils::escapeHTML((string) $outraTrilha->getNome()) . '</span><span class="badge ' . $rotulos[(string) $outra->getStatus()][0] . '">' . $rotulos[(string) $outra->getStatus()][1] . '</span>'; ?>
                        <?php if ($podeGerenciar) : ?>
                            <a class="list-group-item list-group-item-action d-flex justify-content-between gap-2" href="<?= $raiz ?>/v2/discipulado/caminhada/<?= (int) $outra->getId() ?>"><?= $marca ?></a>
                        <?php else : ?>
                            <div class="list-group-item d-flex justify-content-between gap-2"><?= $marca ?></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-discipulado.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
