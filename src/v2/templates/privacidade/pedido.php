<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Privacidade\DireitosDoTitular;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\PedidoTitular $pedido */
/** @var ?\ChurchCRM\model\ChurchCRM\Person $pessoa */
/** @var ?string $atendente */
/** @var ?string $impedimento */
/** @var \ChurchCRM\model\ChurchCRM\PedidoTitular[] $outros */
/** @var array<string, string> $tipos */
/** @var array<string, string> $situacoes */
/** @var \DateTimeImmutable $hoje */
/** @var array<string, string> $erros */
/** @var array<string, mixed> $dados */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
require __DIR__ . '/_abas.php';

$raiz = SystemURLs::getRootPath();
$aberto = $pedido->getStatus() === DireitosDoTitular::ABERTO;
$tipo = (string) $pedido->getTipo();
$sugestoes = [
    DireitosDoTitular::ACESSO => gettext('Baixe os dados da pessoa e entregue a ela. Se houver anotações pastorais, decida com o pastor o que entregar.'),
    DireitosDoTitular::PORTABILIDADE => gettext('Baixe os dados da pessoa (arquivo JSON, que outro sistema consegue ler) e entregue a ela.'),
    DireitosDoTitular::CORRECAO => gettext('Abra o cadastro da pessoa, corrija o dado e depois marque o pedido como atendido.'),
    DireitosDoTitular::EXCLUSAO => gettext('Anonimize a pessoa abaixo. Contribuições e pagamentos ficam guardados pela obrigação legal; diga isso na resposta.'),
    DireitosDoTitular::REVOGACAO => gettext('A autorização já foi retirada. Pare os usos que dependiam dela (avisos, escalas) e responda.'),
    DireitosDoTitular::INFORMACAO => gettext('Diga com quem a igreja compartilha os dados (contador, meios de pagamento, provedor do servidor).'),
];
?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4"><?= gettext('Pessoa') ?></dt>
                    <dd class="col-sm-8">
                        <?php if ($pessoa !== null) : ?>
                            <a href="<?= $raiz ?>/PersonView.php?PersonID=<?= (int) $pessoa->getId() ?>"><?= InputUtils::escapeHTML($pessoa->getFullName()) ?></a>
                            <?php if ($pessoa->getEmail() !== null && $pessoa->getEmail() !== '') : ?><div class="small text-body-secondary"><?= InputUtils::escapeHTML($pessoa->getEmail()) ?></div><?php endif; ?>
                        <?php else : ?>
                            <?= gettext('Pessoa removida') ?>
                        <?php endif; ?>
                    </dd>
                    <dt class="col-sm-4"><?= gettext('Pedido') ?></dt>
                    <dd class="col-sm-8"><?= InputUtils::escapeHTML($tipos[$tipo] ?? $tipo) ?></dd>
                    <dt class="col-sm-4"><?= gettext('Feito em') ?></dt>
                    <dd class="col-sm-8"><?= $pedido->getCriadoEm()->format('d/m/Y H:i') ?> · <?= $pedido->getOrigem() === 'portal' ? gettext('pelo portal') : gettext('registrado pela secretaria') ?></dd>
                    <dt class="col-sm-4"><?= gettext('Prazo') ?></dt>
                    <dd class="col-sm-8"><?php $pedidoDoPrazo = $pedido; require __DIR__ . '/_prazo.php'; ?></dd>
                    <?php if ((string) $pedido->getDetalhe() !== '') : ?>
                        <dt class="col-sm-4"><?= gettext('Detalhes') ?></dt>
                        <dd class="col-sm-8 privacidade-texto"><?= InputUtils::escapeHTML((string) $pedido->getDetalhe()) ?></dd>
                    <?php endif; ?>
                    <?php if (!$aberto) : ?>
                        <dt class="col-sm-4"><?= gettext('Situação') ?></dt>
                        <dd class="col-sm-8">
                            <span class="badge <?= $pedido->getStatus() === DireitosDoTitular::ATENDIDO ? 'bg-success-lt' : 'bg-secondary-lt' ?>"><?= $situacoes[(string) $pedido->getStatus()] ?? '' ?></span>
                            <?= $pedido->getAtendidoEm()?->format('d/m/Y H:i') ?><?= $atendente !== null ? ' · ' . InputUtils::escapeHTML($atendente) : '' ?>
                        </dd>
                        <?php if ((string) $pedido->getResposta() !== '') : ?>
                            <dt class="col-sm-4"><?= gettext('Resposta') ?></dt>
                            <dd class="col-sm-8 privacidade-texto"><?= InputUtils::escapeHTML((string) $pedido->getResposta()) ?></dd>
                        <?php endif; ?>
                    <?php endif; ?>
                </dl>
            </div>
            <?php if (!$aberto) : ?>
                <div class="card-footer">
                    <form method="post" action="<?= $raiz ?>/v2/privacidade/pedidos/<?= (int) $pedido->getId() ?>/reabrir">
                        <?= CSRFUtils::getTokenInputField() ?>
                        <button type="submit" class="btn btn-outline-secondary btn-sm"><?= gettext('Reabrir pedido') ?></button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($aberto) : ?>
            <form class="card" method="post" action="<?= $raiz ?>/v2/privacidade/pedidos/<?= (int) $pedido->getId() ?>/responder" id="privacidadeResponder">
                <?= CSRFUtils::getTokenInputField() ?>
                <div class="card-header"><h3 class="card-title"><?= gettext('Responder') ?></h3></div>
                <div class="card-body">
                    <?php if (isset($sugestoes[$tipo])) : ?>
                        <div class="alert alert-info"><?= InputUtils::escapeHTML($sugestoes[$tipo]) ?></div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <span class="form-label"><?= gettext('Resultado') ?></span>
                        <div class="form-selectgroup<?= isset($erros['status']) ? ' is-invalid' : '' ?>">
                            <label class="form-selectgroup-item">
                                <input type="radio" name="status" value="atendido" class="form-selectgroup-input"<?= ($dados['status'] ?? 'atendido') === 'atendido' ? ' checked' : '' ?>>
                                <span class="form-selectgroup-label"><i class="fa-solid fa-check me-2" aria-hidden="true"></i><?= gettext('Atendido') ?></span>
                            </label>
                            <label class="form-selectgroup-item">
                                <input type="radio" name="status" value="recusado" class="form-selectgroup-input"<?= ($dados['status'] ?? '') === 'recusado' ? ' checked' : '' ?>>
                                <span class="form-selectgroup-label"><i class="fa-solid fa-xmark me-2" aria-hidden="true"></i><?= gettext('Recusado') ?></span>
                            </label>
                        </div>
                        <?php if (isset($erros['status'])) : ?><div class="invalid-feedback d-block"><?= InputUtils::escapeHTML($erros['status']) ?></div><?php endif; ?>
                    </div>
                    <div>
                        <label class="form-label" for="privacidadeResposta"><?= gettext('Resposta para a pessoa') ?></label>
                        <textarea class="form-control<?= isset($erros['resposta']) ? ' is-invalid' : '' ?>" id="privacidadeResposta" name="resposta" rows="4" maxlength="1000"><?= InputUtils::escapeHTML((string) ($dados['resposta'] ?? '')) ?></textarea>
                        <?php if (isset($erros['resposta'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML($erros['resposta']) ?></div><?php endif; ?>
                        <div class="form-text"><?= gettext('A pessoa vê a resposta no portal, em "Meus dados".') ?></div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary"><?= gettext('Registrar resposta') ?></button>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <?php if ($pessoa !== null) : ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title"><?= gettext('Dados da pessoa') ?></h3></div>
                <div class="card-body">
                    <p class="text-body-secondary small"><?= gettext('Arquivo com o cadastro e tudo o que o sistema guarda da pessoa: grupos, células, presenças, escalas, pedidos, inscrições e contribuições. Fica registrado quem baixou.') ?></p>
                    <a class="btn btn-outline-primary" href="<?= $raiz ?>/v2/privacidade/pessoa/<?= (int) $pessoa->getId() ?>/exportar" id="privacidadeExportar">
                        <i class="fa-solid fa-file-arrow-down me-2" aria-hidden="true"></i><?= gettext('Baixar os dados') ?>
                    </a>
                </div>
            </div>
            <div class="card card-borderless privacidade-perigo">
                <div class="card-header"><h3 class="card-title text-danger"><?= gettext('Anonimizar a pessoa') ?></h3></div>
                <div class="card-body">
                    <?php if ($impedimento !== null) : ?>
                        <p class="mb-0"><?= InputUtils::escapeHTML($impedimento) ?></p>
                    <?php else : ?>
                        <p class="small"><?= gettext('Apaga nome, contatos, endereço, CPF, foto, campos personalizados, observações, grupos e células, consolidação, pedidos de oração, atendimentos e anotações pastorais, ficha infantil e avisos. O cadastro fica desativado como "Titular (anonimizado)". Ficam os números (presenças, escalas) e as contribuições e pagamentos, que a lei manda guardar.') ?></p>
                        <form method="post" action="<?= $raiz ?>/v2/privacidade/pessoa/<?= (int) $pessoa->getId() ?>/anonimizar" data-confirm="<?= InputUtils::escapeAttribute(gettext('Anonimizar essa pessoa? Não dá para desfazer.')) ?>" id="privacidadeAnonimizar">
                            <?= CSRFUtils::getTokenInputField() ?>
                            <input type="hidden" name="pedido" value="<?= (int) $pedido->getId() ?>">
                            <label class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="confirmo" value="1" required>
                                <span class="form-check-label"><?= gettext('Entendo que não dá para desfazer.') ?></span>
                            </label>
                            <button type="submit" class="btn btn-danger"><i class="fa-solid fa-user-slash me-2" aria-hidden="true"></i><?= gettext('Anonimizar') ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($outros !== []) : ?>
            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title"><?= gettext('Outros pedidos da pessoa') ?></h3></div>
                <div class="list-group list-group-flush">
                    <?php foreach ($outros as $outro) : ?>
                        <a class="list-group-item list-group-item-action" href="<?= $raiz ?>/v2/privacidade/pedidos/<?= (int) $outro->getId() ?>">
                            <?= InputUtils::escapeHTML($tipos[(string) $outro->getTipo()] ?? '') ?>
                            <span class="small text-body-secondary">· <?= $outro->getCriadoEm()->format('d/m/Y') ?> · <?= $situacoes[(string) $outro->getStatus()] ?? '' ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-privacidade.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
