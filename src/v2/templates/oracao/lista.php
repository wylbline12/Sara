<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var string $situacao */
/** @var string $categoria */
/** @var string $privacidade */
/** @var string $busca */
/** @var array<string, string> $categorias */
/** @var list<array{pedido: \ChurchCRM\model\ChurchCRM\PedidoDeOracao, nome: string, oracoes: int}> $pedidos */
/** @var ?array{abertos: int, sigilosos: int, respondidos: int, intercessores: int, oracoes: int} $resumo */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$abas = ['aberto' => gettext('Abertos'), 'respondido' => gettext('Respondidos'), 'encerrado' => gettext('Encerrados'), 'todos' => gettext('Todos')];
$filtro = static fn (array $mais): string => '?' . http_build_query(array_filter($mais + ['situacao' => $situacao, 'categoria' => $categoria, 'privacidade' => $privacidade, 'busca' => $busca], static fn ($v) => $v !== '' && $v !== 'aberto'));
$hoje = new \DateTimeImmutable('today');
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-oracao.min.css') ?>">

<div id="oracaoLista">
    <?php if ($semIgreja) : ?>
        <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver os pedidos de oração.') ?></div>
    <?php else : ?>
        <div class="row row-cards mb-3">
            <?php foreach ([
                [gettext('Abertos'), $resumo['abertos'], 'fa-hands-praying', 'text-primary'],
                [gettext('Só pastoral'), $resumo['sigilosos'], 'fa-lock', 'text-warning'],
                [gettext('Respondidos em 90 dias'), $resumo['respondidos'], 'fa-circle-check', 'text-success'],
                [gettext('Intercessores'), $resumo['intercessores'], 'fa-people-group', 'text-azure'],
                [gettext('Orações em 7 dias'), $resumo['oracoes'], 'fa-heart', 'text-pink'],
            ] as [$rotulo, $numero, $icone, $cor]) : ?>
                <div class="col-6 col-md">
                    <div class="card card-sm">
                        <div class="card-body d-flex align-items-center gap-3">
                            <i class="fa-solid <?= $icone ?> fa-lg <?= $cor ?>"></i>
                            <div>
                                <div class="fw-bold fs-3 lh-1"><?= (int) $numero ?></div>
                                <div class="small text-body-secondary"><?= $rotulo ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <form class="d-flex flex-wrap gap-2 flex-fill" method="get" role="search">
                <?php if ($situacao !== 'aberto') : ?><input type="hidden" name="situacao" value="<?= InputUtils::escapeAttribute($situacao) ?>"><?php endif; ?>
                <div class="input-icon flex-fill oracao-busca">
                    <span class="input-icon-addon"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="search" class="form-control" name="busca" maxlength="60" value="<?= InputUtils::escapeAttribute($busca) ?>" placeholder="<?= gettext('Nome ou trecho do pedido') ?>" aria-label="<?= gettext('Buscar') ?>">
                </div>
                <select class="form-select oracao-filtro" name="categoria" aria-label="<?= gettext('Categoria') ?>">
                    <option value=""><?= gettext('Todas as categorias') ?></option>
                    <?php foreach ($categorias as $valor => $rotulo) : ?>
                        <option value="<?= $valor ?>" <?= $categoria === $valor ? 'selected' : '' ?>><?= $rotulo ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="form-select oracao-filtro" name="privacidade" aria-label="<?= gettext('Privacidade') ?>">
                    <option value=""><?= gettext('Equipe e pastoral') ?></option>
                    <option value="equipe" <?= $privacidade === 'equipe' ? 'selected' : '' ?>><?= gettext('Equipe vê') ?></option>
                    <option value="pastoral" <?= $privacidade === 'pastoral' ? 'selected' : '' ?>><?= gettext('Só pastoral') ?></option>
                </select>
                <button class="btn btn-outline-secondary" type="submit"><?= gettext('Filtrar') ?></button>
            </form>
            <div class="btn-list">
                <a class="btn btn-outline-primary" href="<?= $raiz ?>/v2/oracao/equipe"><i class="fa-solid fa-people-group me-1"></i><?= gettext('Equipe') ?></a>
                <a class="btn btn-primary" href="<?= $raiz ?>/v2/oracao/novo"><i class="fa-solid fa-circle-plus me-1"></i><?= gettext('Novo pedido') ?></a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs">
                    <?php foreach ($abas as $valor => $rotulo) : ?>
                        <li class="nav-item"><a class="nav-link<?= $situacao === $valor ? ' active' : '' ?>" href="<?= $raiz ?>/v2/oracao<?= $filtro(['situacao' => $valor]) ?>"><?= $rotulo ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php if ($pedidos === []) : ?>
                <div class="card-body text-center text-body-secondary py-5">
                    <i class="fa-solid fa-hands-praying fa-2x mb-3 d-block"></i>
                    <?= $busca !== '' || $categoria !== '' || $privacidade !== '' ? gettext('Nenhum pedido com esses filtros.') : gettext('Nenhum pedido aqui.') ?>
                </div>
            <?php else : ?>
                <div class="list-group list-group-flush" id="oracaoPedidos">
                    <?php foreach ($pedidos as ['pedido' => $pedido, 'nome' => $nome, 'oracoes' => $oracoes]) :
                        $vencido = $pedido->getStatus() === 'aberto' && $pedido->getValidoAte() < $hoje; ?>
                        <a class="list-group-item list-group-item-action" href="<?= $raiz ?>/v2/oracao/<?= (int) $pedido->getId() ?>">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="fw-medium"><?= InputUtils::escapeHTML($nome) ?></span>
                                <span class="badge bg-secondary-lt"><?= $categorias[(string) $pedido->getCategoria()] ?? '' ?></span>
                                <?php if ($pedido->getPrivacidade() === 'pastoral') : ?>
                                    <span class="badge bg-warning-lt"><i class="fa-solid fa-lock me-1"></i><?= gettext('Só pastoral') ?></span>
                                <?php elseif ($pedido->getAnonimo()) : ?>
                                    <span class="badge bg-secondary-lt"><i class="fa-solid fa-user-secret me-1"></i><?= gettext('Anônimo para a equipe') ?></span>
                                <?php endif; ?>
                                <?php if ($pedido->getStatus() === 'respondido') : ?><span class="badge bg-success-lt"><?= gettext('Respondido') ?></span><?php endif; ?>
                                <?php if ($pedido->getStatus() === 'encerrado') : ?><span class="badge bg-secondary-lt"><?= gettext('Encerrado') ?></span><?php endif; ?>
                                <?php if ($vencido) : ?><span class="badge bg-orange-lt"><?= gettext('Prazo vencido') ?></span><?php endif; ?>
                                <span class="ms-auto small text-body-secondary text-nowrap"><?= $pedido->getCriadoEm()->format('d/m/Y') ?></span>
                            </div>
                            <div class="text-body-secondary oracao-trecho"><?= InputUtils::escapeHTML((string) $pedido->getTexto()) ?></div>
                            <?php if ($oracoes > 0) : ?>
                                <div class="small text-pink mt-1"><i class="fa-solid fa-heart me-1"></i><?= sprintf(ngettext('%d oração da equipe', '%d orações da equipe', $oracoes), $oracoes) ?></div>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
