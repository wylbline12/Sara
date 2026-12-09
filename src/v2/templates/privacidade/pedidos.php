<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var bool $encerrados */
/** @var list<array{pedido: \ChurchCRM\model\ChurchCRM\PedidoTitular, pessoa: ?\ChurchCRM\model\ChurchCRM\Person}> $fila */
/** @var array<string, string> $tipos */
/** @var array<string, string> $situacoes */
/** @var \DateTimeImmutable $hoje */
/** @var array<string, mixed> $dados */
/** @var array<string, string> $erros */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
require __DIR__ . '/_abas.php';

$raiz = SystemURLs::getRootPath();
?>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?= $encerrados ? gettext('Pedidos respondidos') : gettext('Pedidos em aberto') ?></h3>
                <div class="card-actions">
                    <a class="btn btn-sm btn-outline-secondary" href="<?= $raiz ?>/v2/privacidade<?= $encerrados ? '' : '?ver=encerrados' ?>">
                        <?= $encerrados ? gettext('Ver os em aberto') : gettext('Ver os respondidos') ?>
                    </a>
                </div>
            </div>
            <?php if ($fila === []) : ?>
                <div class="card-body text-body-secondary">
                    <?= $encerrados ? gettext('Nenhum pedido respondido ainda.') : gettext('Nenhum pedido esperando resposta.') ?>
                </div>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table" id="privacidadeFila">
                        <thead>
                            <tr>
                                <th><?= gettext('Pessoa') ?></th>
                                <th><?= gettext('Pedido') ?></th>
                                <th><?= gettext('Feito em') ?></th>
                                <th><?= $encerrados ? gettext('Situação') : gettext('Prazo') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fila as ['pedido' => $pedido, 'pessoa' => $pessoa]) : ?>
                                <tr>
                                    <td>
                                        <a href="<?= $raiz ?>/v2/privacidade/pedidos/<?= (int) $pedido->getId() ?>"><?= InputUtils::escapeHTML($pessoa?->getFullName() ?? gettext('Pessoa removida')) ?></a>
                                    </td>
                                    <td><?= InputUtils::escapeHTML($tipos[(string) $pedido->getTipo()] ?? (string) $pedido->getTipo()) ?>
                                        <div class="small text-body-secondary"><?= $pedido->getOrigem() === 'portal' ? gettext('pelo portal') : gettext('registrado pela secretaria') ?></div>
                                    </td>
                                    <td class="text-nowrap"><?= $pedido->getCriadoEm()->format('d/m/Y') ?></td>
                                    <td>
                                        <?php if ($encerrados) : ?>
                                            <span class="badge <?= $pedido->getStatus() === 'atendido' ? 'bg-success-lt' : 'bg-secondary-lt' ?>"><?= $situacoes[(string) $pedido->getStatus()] ?? '' ?></span>
                                            <div class="small text-body-secondary"><?= $pedido->getAtendidoEm()?->format('d/m/Y') ?></div>
                                        <?php else : ?>
                                            <?php $pedidoDoPrazo = $pedido; require __DIR__ . '/_prazo.php'; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-4">
        <form class="card" method="post" action="<?= $raiz ?>/v2/privacidade/pedidos" id="privacidadeNovoPedido">
            <?= CSRFUtils::getTokenInputField() ?>
            <div class="card-header"><h3 class="card-title"><?= gettext('Registrar pedido') ?></h3></div>
            <div class="card-body">
                <p class="small text-body-secondary"><?= gettext('Para pedidos feitos por telefone, e-mail ou pessoalmente. Pelo portal a pessoa faz sozinha.') ?></p>
                <div class="mb-3">
                    <label class="form-label required" for="privacidadePessoa"><?= gettext('Pessoa') ?></label>
                    <select class="form-select person-search<?= isset($erros['pessoa']) ? ' is-invalid' : '' ?>" id="privacidadePessoa" name="pessoa" data-placeholder="<?= gettext('Digite um nome') ?>"></select>
                    <?php if (isset($erros['pessoa'])) : ?><div class="invalid-feedback d-block"><?= InputUtils::escapeHTML($erros['pessoa']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label required" for="privacidadeTipo"><?= gettext('O que a pessoa pediu') ?></label>
                    <select class="form-select<?= isset($erros['tipo']) ? ' is-invalid' : '' ?>" id="privacidadeTipo" name="tipo" required>
                        <option value=""><?= gettext('Escolha') ?></option>
                        <?php foreach ($tipos as $chave => $rotulo) : ?>
                            <option value="<?= $chave ?>"<?= ($dados['tipo'] ?? '') === $chave ? ' selected' : '' ?>><?= InputUtils::escapeHTML($rotulo) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($erros['tipo'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML($erros['tipo']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="privacidadeDetalhe"><?= gettext('Detalhes') ?></label>
                    <textarea class="form-control<?= isset($erros['detalhe']) ? ' is-invalid' : '' ?>" id="privacidadeDetalhe" name="detalhe" rows="3" maxlength="1000"><?= InputUtils::escapeHTML((string) ($dados['detalhe'] ?? '')) ?></textarea>
                    <?php if (isset($erros['detalhe'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML($erros['detalhe']) ?></div><?php endif; ?>
                </div>
                <p class="small text-body-secondary mb-0"><?= sprintf(gettext('A resposta completa deve sair em até %d dias (LGPD, art. 19).'), \ChurchCRM\Sara\Privacidade\DireitosDoTitular::PRAZO_EM_DIAS) ?></p>
            </div>
            <div class="card-footer text-end">
                <button type="submit" class="btn btn-primary"><?= gettext('Registrar') ?></button>
            </div>
        </form>
    </div>
</div>
<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-privacidade.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
