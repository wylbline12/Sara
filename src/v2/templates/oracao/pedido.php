<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\PedidoDeOracao $pedido */
/** @var string $nome */
/** @var list<array{nome: string, vezes: int, ultima: string}> $quemOrou */
/** @var array<string, string> $categorias */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/oracao/' . (int) $pedido->getId();
$status = (string) $pedido->getStatus();
$vencido = $status === 'aberto' && $pedido->getValidoAte() < new \DateTimeImmutable('today');
$total = array_sum(array_column($quemOrou, 'vezes'));
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-oracao.min.css') ?>">

<div class="row row-cards" id="oracaoPedido">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge bg-secondary-lt"><?= $categorias[(string) $pedido->getCategoria()] ?? '' ?></span>
                    <?php if ($pedido->getPrivacidade() === 'pastoral') : ?>
                        <span class="badge bg-warning-lt"><i class="fa-solid fa-lock me-1"></i><?= gettext('Só o cuidado pastoral vê') ?></span>
                    <?php else : ?>
                        <span class="badge bg-azure-lt"><i class="fa-solid fa-people-group me-1"></i><?= $pedido->getAnonimo() ? gettext('A equipe vê, sem o nome') : gettext('A equipe vê') ?></span>
                    <?php endif; ?>
                    <?php if ($status === 'aberto') : ?>
                        <span class="badge <?= $vencido ? 'bg-orange-lt' : 'bg-blue-lt' ?>"><?= $vencido ? gettext('Prazo vencido') : sprintf(gettext('Equipe ora até %s'), $pedido->getValidoAte()->format('d/m/Y')) ?></span>
                    <?php elseif ($status === 'respondido') : ?>
                        <span class="badge bg-success-lt"><?= gettext('Respondido') ?></span>
                    <?php else : ?>
                        <span class="badge bg-secondary-lt"><?= gettext('Encerrado') ?></span>
                    <?php endif; ?>
                    <span class="badge bg-secondary-lt"><?= $pedido->getOrigem() === 'portal' ? gettext('Feito pelo portal') : gettext('Registrado no painel') ?></span>
                </div>
                <div class="oracao-texto"><?= nl2br(InputUtils::escapeHTML((string) $pedido->getTexto())) ?></div>
                <?php if ($pedido->getContato() !== '') : ?>
                    <p class="small mt-3 mb-0"><i class="fa-solid fa-phone me-1"></i><?= InputUtils::escapeHTML((string) $pedido->getContato()) ?></p>
                <?php endif; ?>
                <?php if ($pedido->getPessoaId() !== null) : ?>
                    <a class="small d-inline-block mt-2" href="<?= $raiz ?>/PersonView.php?PersonID=<?= (int) $pedido->getPessoaId() ?>"><i class="fa-solid fa-user me-1"></i><?= gettext('Ver cadastro') ?></a>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($status === 'respondido') : ?>
            <div class="card mb-3 border-success">
                <div class="card-header"><h3 class="card-title text-success"><i class="fa-solid fa-circle-check me-2"></i><?= gettext('Testemunho') ?></h3></div>
                <div class="card-body"><?= $pedido->getTestemunho() !== '' ? nl2br(InputUtils::escapeHTML((string) $pedido->getTestemunho())) : '<span class="text-body-secondary">' . gettext('Sem testemunho escrito.') . '</span>' ?></div>
            </div>
        <?php endif; ?>
        <div class="card">
            <div class="card-header"><h3 class="card-title"><?= gettext('Quem orou') ?></h3><?php if ($total > 0) : ?><span class="card-subtitle ms-2"><?= sprintf(ngettext('%d oração', '%d orações', $total), $total) ?></span><?php endif; ?></div>
            <?php if ($quemOrou === []) : ?>
                <div class="card-body text-body-secondary"><?= $pedido->getPrivacidade() === 'pastoral' ? gettext('Pedido sigiloso: não vai para a equipe.') : gettext('Ninguém da equipe marcou ainda.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($quemOrou as $linha) : ?>
                        <div class="list-group-item d-flex justify-content-between gap-2">
                            <span><?= InputUtils::escapeHTML($linha['nome']) ?></span>
                            <span class="small text-body-secondary text-nowrap"><?= sprintf(ngettext('%d vez', '%d vezes', $linha['vezes']), $linha['vezes']) ?> · <?= $linha['ultima'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-4">
        <?php if ($status === 'aberto') : ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title"><?= gettext('Deus respondeu?') ?></h3></div>
                <div class="card-body">
                    <form method="post" action="<?= $base ?>/responder">
                        <?= CSRFUtils::getTokenInputField() ?>
                        <label class="form-label" for="oracaoTestemunho"><?= gettext('Testemunho') ?></label>
                        <textarea class="form-control mb-2" id="oracaoTestemunho" name="testemunho" rows="3" maxlength="1000" placeholder="<?= gettext('Como foi a resposta (opcional)') ?>"></textarea>
                        <button type="submit" class="btn btn-success w-100"><i class="fa-solid fa-circle-check me-1"></i><?= gettext('Marcar como respondido') ?></button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title"><?= gettext('Privacidade') ?></h3></div>
            <div class="card-body">
                <form method="post" action="<?= $base ?>/privacidade">
                    <?= CSRFUtils::getTokenInputField() ?>
                    <select class="form-select mb-2" name="privacidade" aria-label="<?= gettext('Quem pode ver') ?>">
                        <option value="equipe" <?= $pedido->getPrivacidade() === 'equipe' ? 'selected' : '' ?>><?= gettext('Equipe de intercessão') ?></option>
                        <option value="pastoral" <?= $pedido->getPrivacidade() === 'pastoral' ? 'selected' : '' ?>><?= gettext('Só o cuidado pastoral') ?></option>
                    </select>
                    <label class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="anonimo" value="1" <?= $pedido->getAnonimo() ? 'checked' : '' ?>>
                        <span class="form-check-label"><?= gettext('Não mostrar o nome para a equipe') ?></span>
                    </label>
                    <button type="submit" class="btn btn-outline-primary w-100"><?= gettext('Salvar') ?></button>
                </form>
            </div>
        </div>
        <div class="d-flex flex-column gap-2">
            <?php if ($status !== 'aberto' || $vencido) : ?>
                <form method="post" action="<?= $base ?>/renovar">
                    <?= CSRFUtils::getTokenInputField() ?>
                    <button type="submit" class="btn btn-outline-primary w-100"><i class="fa-solid fa-rotate me-1"></i><?= $status === 'aberto' ? gettext('Renovar o prazo') : gettext('Reabrir o pedido') ?></button>
                </form>
            <?php endif; ?>
            <?php if ($status === 'aberto') : ?>
                <form method="post" action="<?= $base ?>/encerrar" data-confirm="<?= InputUtils::escapeAttribute(gettext('Encerrar este pedido? A equipe para de orar por ele.')) ?>">
                    <?= CSRFUtils::getTokenInputField() ?>
                    <button type="submit" class="btn btn-ghost-secondary w-100"><?= gettext('Encerrar sem resposta') ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-oracao.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
