<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Trilha $trilha */
/** @var list<\ChurchCRM\model\ChurchCRM\Etapa> $etapas */
/** @var array<int, int> $funil */
/** @var list<array{caminhada: \ChurchCRM\model\ChurchCRM\Caminhada, pessoa: string, mentor: ?string, progresso: \ChurchCRM\Sara\Discipulado\Progresso, proxima: ?string}> $caminhadas */
/** @var string $situacao */
/** @var string $busca */
/** @var array<string, mixed> $dados */
/** @var array<string, string> $erros */
/** @var array<int, string> $nomes */
/** @var int $caminhando */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/discipulado/' . (int) $trilha->getId();
$abas = [
    '' => gettext('Caminhando'),
    'concluida' => gettext('Concluíram'),
    'desistiu' => gettext('Desistências'),
];
$rotulosStatus = [
    'andamento' => ['bg-blue-lt', gettext('Em andamento')],
    'pausada' => ['bg-warning-lt', gettext('Pausada')],
    'concluida' => ['bg-success-lt', gettext('Concluída')],
    'desistiu' => ['bg-secondary-lt', gettext('Desistiu')],
];
$pessoaEscolhida = (int) ($dados['pessoa'] ?? 0);
$mentorEscolhido = (int) ($dados['mentor'] ?? 0);
$invalido = static fn (string $campo): string => isset($erros[$campo]) ? ' is-invalid' : '';
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-discipulado.min.css') ?>">

<div id="discipuladoTrilha">
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-start mb-3">
        <p class="text-body-secondary mb-0 discipulado-descricao-longa"><?= InputUtils::escapeHTML((string) $trilha->getDescricao()) ?></p>
        <div class="btn-list">
            <a class="btn btn-outline-primary" href="<?= $base ?>/editar"><i class="fa-solid fa-pen me-1"></i><?= gettext('Editar trilha') ?></a>
            <form method="post" action="<?= $base ?>/arquivar" class="d-inline" <?= $trilha->getAtiva() ? 'data-confirm="' . InputUtils::escapeAttribute(gettext('Arquivar esta trilha? Ninguém novo poderá entrar nela.')) . '"' : '' ?>>
                <?= CSRFUtils::getTokenInputField() ?>
                <button type="submit" class="btn btn-outline-secondary"><?= $trilha->getAtiva() ? gettext('Arquivar') : gettext('Reativar') ?></button>
            </form>
        </div>
    </div>

    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-tabs card-header-tabs">
                        <?php foreach ($abas as $valor => $rotulo) : ?>
                            <li class="nav-item"><a class="nav-link<?= $situacao === $valor || ($valor === '' && $situacao === 'andamento') ? ' active' : '' ?>" href="<?= $base ?><?= $valor === '' ? '' : '?situacao=' . $valor ?>"><?= $rotulo ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="card-body border-bottom py-2">
                    <form method="get" class="d-flex gap-2" role="search">
                        <?php if ($situacao !== '') : ?><input type="hidden" name="situacao" value="<?= InputUtils::escapeAttribute($situacao) ?>"><?php endif; ?>
                        <div class="input-icon flex-fill">
                            <span class="input-icon-addon"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input type="search" class="form-control" name="busca" maxlength="60" value="<?= InputUtils::escapeAttribute($busca) ?>" placeholder="<?= gettext('Buscar pelo nome') ?>" aria-label="<?= gettext('Buscar pelo nome') ?>">
                        </div>
                        <button class="btn btn-outline-secondary" type="submit"><?= gettext('Buscar') ?></button>
                    </form>
                </div>
                <?php if ($caminhadas === []) : ?>
                    <div class="card-body text-center text-body-secondary py-5">
                        <?= $busca !== '' ? gettext('Ninguém encontrado.') : ($situacao === '' ? gettext('Ninguém caminhando nesta trilha agora.') : gettext('Ninguém nesta situação.')) ?>
                    </div>
                <?php else : ?>
                    <div class="list-group list-group-flush" id="discipuladoCaminhadas">
                        <?php foreach ($caminhadas as ['caminhada' => $caminhada, 'pessoa' => $pessoa, 'mentor' => $mentor, 'progresso' => $progresso, 'proxima' => $proxima]) :
                            $status = (string) $caminhada->getStatus(); ?>
                            <a class="list-group-item list-group-item-action" href="<?= $raiz ?>/v2/discipulado/caminhada/<?= (int) $caminhada->getId() ?>">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="flex-fill min-w-0">
                                        <span class="fw-medium d-block text-truncate"><?= InputUtils::escapeHTML($pessoa) ?></span>
                                        <span class="small text-body-secondary">
                                            <?php if ($status === 'concluida') : ?>
                                                <?= sprintf(gettext('Concluiu em %s'), $caminhada->getConcluidaEm()?->format('d/m/Y')) ?>
                                            <?php elseif ($proxima !== null) : ?>
                                                <?= sprintf(gettext('Próxima: %s'), InputUtils::escapeHTML($proxima)) ?>
                                            <?php endif; ?>
                                            <?php if ($mentor !== null) : ?> · <?= sprintf(gettext('com %s'), InputUtils::escapeHTML($mentor)) ?><?php endif; ?>
                                        </span>
                                    </span>
                                    <?php if ($status !== 'andamento') : ?>
                                        <span class="badge <?= $rotulosStatus[$status][0] ?>"><?= $rotulosStatus[$status][1] ?></span>
                                    <?php endif; ?>
                                    <span class="discipulado-progresso-curto">
                                        <span class="progress progress-sm"><span class="progress-bar<?= $status === 'concluida' ? ' bg-success' : '' ?>" style="width: <?= $status === 'concluida' ? 100 : $progresso->percentual() ?>%" role="progressbar" aria-valuenow="<?= $progresso->percentual() ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= gettext('Progresso') ?>"></span></span>
                                        <span class="small text-body-secondary text-nowrap"><?= sprintf(gettext('%1$d de %2$d etapas'), $progresso->feitas(), $progresso->total()) ?></span>
                                    </span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-4">
            <?php if ($trilha->getAtiva()) : ?>
                <div class="card mb-3" id="discipuladoInscrever">
                    <div class="card-header"><h3 class="card-title"><?= gettext('Começar a trilha') ?></h3></div>
                    <div class="card-body">
                        <form method="post" action="<?= $base ?>/inscrever">
                            <?= CSRFUtils::getTokenInputField() ?>
                            <div class="mb-3">
                                <label class="form-label required" for="discipuladoPessoa"><?= gettext('Pessoa') ?></label>
                                <select class="form-select person-search<?= $invalido('pessoa') ?>" id="discipuladoPessoa" name="pessoa" required data-placeholder="<?= gettext('Digite um nome') ?>">
                                    <?php if ($pessoaEscolhida > 0 && isset($nomes[$pessoaEscolhida])) : ?><option value="<?= $pessoaEscolhida ?>" selected><?= InputUtils::escapeHTML($nomes[$pessoaEscolhida]) ?></option><?php endif; ?>
                                </select>
                                <?php if (isset($erros['pessoa'])) : ?><div class="invalid-feedback d-block"><?= InputUtils::escapeHTML($erros['pessoa']) ?></div><?php endif; ?>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="discipuladoMentor"><?= gettext('Mentor') ?></label>
                                <select class="form-select person-search<?= $invalido('mentor') ?>" id="discipuladoMentor" name="mentor" data-placeholder="<?= gettext('Quem vai acompanhar (opcional)') ?>">
                                    <?php if ($mentorEscolhido > 0 && isset($nomes[$mentorEscolhido])) : ?><option value="<?= $mentorEscolhido ?>" selected><?= InputUtils::escapeHTML($nomes[$mentorEscolhido]) ?></option><?php endif; ?>
                                </select>
                                <?php if (isset($erros['mentor'])) : ?><div class="invalid-feedback d-block"><?= InputUtils::escapeHTML($erros['mentor']) ?></div><?php endif; ?>
                                <div class="form-text"><?= gettext('O mentor vê a caminhada no menu Discipulado e registra as etapas.') ?></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="discipuladoInicio"><?= gettext('Início') ?></label>
                                <input type="date" class="form-control" id="discipuladoInicio" name="inicio" max="<?= date('Y-m-d') ?>" value="<?= InputUtils::escapeAttribute((string) ($dados['inicio'] ?? date('Y-m-d'))) ?>">
                            </div>
                            <button type="submit" class="btn btn-primary w-100"><i class="fa-solid fa-person-walking-arrow-right me-1"></i><?= gettext('Começar') ?></button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card" id="discipuladoFunil">
                <div class="card-header"><h3 class="card-title"><?= gettext('Etapas') ?></h3></div>
                <div class="card-body">
                    <?php if ($caminhando > 0) : ?>
                        <p class="small text-body-secondary"><?= gettext('Quantos dos que estão caminhando já passaram por cada etapa.') ?></p>
                    <?php endif; ?>
                    <ol class="discipulado-etapas list-unstyled mb-0">
                        <?php foreach ($etapas as $indice => $etapa) :
                            $passaram = $funil[(int) $etapa->getId()] ?? 0;
                            $total = $caminhando; ?>
                            <li>
                                <div class="d-flex justify-content-between gap-2">
                                    <span><span class="discipulado-numero"><?= $indice + 1 ?></span><?= InputUtils::escapeHTML((string) $etapa->getNome()) ?></span>
                                    <?php if ($total > 0) : ?><span class="small text-body-secondary text-nowrap"><?= $passaram ?>/<?= $total ?></span><?php endif; ?>
                                </div>
                                <?php if ($total > 0) : ?>
                                    <div class="progress progress-sm mt-1"><div class="progress-bar" style="width: <?= (int) floor(min($passaram, $total) * 100 / $total) ?>%"></div></div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-discipulado.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
