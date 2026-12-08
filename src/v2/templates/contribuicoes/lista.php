<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\CurrencyFormatter;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var string $status */
/** @var array{contribuicoes: list<\ChurchCRM\model\ChurchCRM\Contribuicao>, fundos: array<int, string>, pessoas: array<int, string>} $lista */
/** @var ?array{mes: float, quantidade: int, pendentes: int, semDoador: int} $resumo */
/** @var ?\ChurchCRM\model\ChurchCRM\MeioDePagamento $meio */
/** @var bool $ativa */
/** @var string $endereco */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$selo = [
    'pendente' => ['bg-orange-lt text-orange', 'fa-clock'],
    'paga' => ['bg-green-lt text-green', 'fa-circle-check'],
    'cancelada' => ['bg-secondary-lt', 'fa-ban'],
    'expirada' => ['bg-secondary-lt', 'fa-hourglass-end'],
];
$filtros = ['' => gettext('Todas'), 'pendente' => gettext('Aguardando'), 'paga' => gettext('Pagas'), 'cancelada' => gettext('Canceladas'), 'expirada' => gettext('Expiradas')];
$sufixo = $status !== '' ? '?status=' . rawurlencode($status) : '';
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver as contribuições dela.') ?></div>
<?php else : ?>
<div id="contribuicoes">
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <a class="btn btn-primary" href="<?= $raiz ?>/v2/contribuicoes/configurar" id="contribuicoesConfigurar"><i class="fa-solid fa-sliders me-1"></i><?= gettext('Como a igreja recebe') ?></a>
        <?php if ($ativa) : ?>
            <div class="input-group col-12 col-md-7 col-xl-5 ms-md-auto w-auto flex-grow-1 flex-md-grow-0">
                <input type="text" class="form-control" id="contribuicoesEndereco" value="<?= InputUtils::escapeAttribute($endereco) ?>" readonly aria-label="<?= gettext('Endereço para contribuir') ?>">
                <button class="btn btn-outline-secondary" type="button" data-copiar="contribuicoesEndereco"><i class="fa-regular fa-copy me-1"></i><?= gettext('Copiar') ?></button>
                <a class="btn btn-outline-secondary" href="<?= InputUtils::escapeAttribute($endereco) ?>" target="_blank" rel="noopener" title="<?= gettext('Abrir') ?>"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$ativa) : ?>
        <div class="alert alert-info" id="contribuicoesDesligada">
            <?= $meio === null
                ? gettext('A contribuição online ainda não foi configurada. Escolha como a igreja vai receber: PIX com conferência manual, Mercado Pago ou InfinitePay.')
                : gettext('A contribuição online está desligada. Ligue-a em "Como a igreja recebe" para aparecer no site e no portal.') ?>
        </div>
    <?php endif; ?>

    <?php if ($resumo !== null) : ?>
    <div class="row row-cards mb-3" id="contribuicoesResumo">
        <?php foreach ([
            [gettext('Recebido no mês'), CurrencyFormatter::format($resumo['mes']), 'fa-sack-dollar', 'bg-green'],
            [gettext('Contribuições pagas no mês'), (string) $resumo['quantidade'], 'fa-receipt', 'bg-primary'],
            [gettext('Aguardando pagamento'), (string) $resumo['pendentes'], 'fa-clock', 'bg-orange'],
            [gettext('Pagas sem doador'), (string) $resumo['semDoador'], 'fa-user-slash', 'bg-secondary'],
        ] as [$rotulo, $valor, $icone, $cor]) : ?>
            <div class="col-6 col-lg-3">
                <div class="card card-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="avatar <?= $cor ?> text-white"><i class="fa-solid <?= $icone ?>"></i></span>
                        <div>
                            <div class="h2 mb-0 text-nowrap"><?= InputUtils::escapeHTML($valor) ?></div>
                            <div class="text-body-secondary small"><?= $rotulo ?></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <ul class="nav nav-pills mb-3 flex-nowrap overflow-auto" id="contribuicoesFiltros">
        <?php foreach ($filtros as $chave => $rotulo) : ?>
            <li class="nav-item"><a class="nav-link text-nowrap<?= $status === $chave ? ' active' : '' ?>" href="<?= $raiz ?>/v2/contribuicoes<?= $chave === '' ? '' : '?status=' . $chave ?>"><?= $rotulo ?></a></li>
        <?php endforeach; ?>
    </ul>

    <?php if ($lista['contribuicoes'] === []) : ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fa-solid fa-qrcode fa-2x text-body-secondary mb-3"></i>
                <p class="mb-0"><?= gettext('Nenhuma contribuição por aqui ainda.') ?></p>
            </div>
        </div>
    <?php else : ?>
        <div class="card">
            <div class="table-responsive">
                <table class="table table-vcenter card-table" id="contribuicoesTabela">
                    <thead>
                        <tr>
                            <th><?= gettext('Quem') ?></th>
                            <th class="text-end"><?= gettext('Valor') ?></th>
                            <th class="d-none d-md-table-cell"><?= gettext('Destino') ?></th>
                            <th class="d-none d-lg-table-cell"><?= gettext('Meio') ?></th>
                            <th><?= gettext('Situação') ?></th>
                            <th class="w-1"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lista['contribuicoes'] as $c) :
                            $id = (int) $c->getId();
                            $situacao = (string) $c->getStatus();
                            [$classe, $icone] = $selo[$situacao] ?? $selo['pendente'];
                            $pessoa = $lista['pessoas'][(int) $c->getPessoaId()] ?? null;
                            $quando = $c->getPagaEm() ?? $c->getCriadaEm();
                            $acao = $raiz . '/v2/contribuicoes/' . $id . '/';
                            ?>
                            <tr data-contribuicao="<?= $id ?>">
                                <td>
                                    <?php if ($pessoa !== null) : ?>
                                        <a href="<?= $raiz ?>/PersonView.php?PersonID=<?= (int) $c->getPessoaId() ?>" class="fw-medium"><?= InputUtils::escapeHTML($pessoa) ?></a>
                                    <?php else : ?>
                                        <span class="fw-medium"><?= InputUtils::escapeHTML((string) $c->getNome()) ?></span>
                                    <?php endif; ?>
                                    <div class="small text-body-secondary">
                                        <?= InputUtils::escapeHTML(trim(($c->getEmail() ?? '') . ' · ' . ($c->getOrigem() === 'portal' ? gettext('portal') : gettext('site')), ' ·')) ?>
                                    </div>
                                    <?php if ($quando instanceof \DateTimeInterface) : ?>
                                        <div class="small text-body-secondary"><?= InputUtils::escapeHTML(DateTimeUtils::formatWithMonthNames($quando, 'j M Y, H:i')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap fw-medium"><?= InputUtils::escapeHTML(CurrencyFormatter::format((string) $c->getValor())) ?></td>
                                <td class="d-none d-md-table-cell"><?= InputUtils::escapeHTML($lista['fundos'][(int) $c->getFundoId()] ?? '—') ?></td>
                                <td class="d-none d-lg-table-cell">
                                    <?= InputUtils::escapeHTML(ContribuicaoService::nomeDoProvedor((string) $c->getProvedor())) ?>
                                    <?php if ($situacao === 'paga') : ?>
                                        <div class="small text-body-secondary"><?= $c->getForma() === 'cartao' ? gettext('Cartão') : 'PIX' ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $classe ?>"><i class="fa-solid <?= $icone ?> me-1"></i><?= $situacao === 'pendente' ? gettext('Aguardando') : InputUtils::escapeHTML(ContribuicaoService::nomeDoStatus($situacao)) ?></span>
                                    <?php if ($situacao === 'paga' && $c->getGrupoLancamento() === null) : ?>
                                        <div class="small text-danger mt-1"><?= gettext('Sem lançamento') ?></div>
                                    <?php elseif ($situacao === 'paga' && $pessoa === null) : ?>
                                        <div class="small text-body-secondary mt-1"><?= gettext('Sem doador') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= gettext('Ações') ?>"><i class="fa-solid fa-ellipsis"></i><span class="d-none d-md-inline ms-1"><?= gettext('Ações') ?></span></button>
                                        <div class="dropdown-menu dropdown-menu-end">
                                            <?php if ($situacao === 'pendente') : ?>
                                                <form method="post" action="<?= $acao ?>confirmar<?= $sufixo ?>" data-confirm="<?= InputUtils::escapeAttribute(sprintf(gettext('Confirmar que %1$s de %2$s caiu na conta da igreja?'), CurrencyFormatter::format((string) $c->getValor()), (string) $c->getNome())) ?>">
                                                    <?= CSRFUtils::getTokenInputField() ?>
                                                    <button class="dropdown-item" type="submit"><i class="fa-solid fa-check me-2"></i><?= gettext('Confirmar pagamento') ?></button>
                                                </form>
                                                <?php if ($c->getProvedor() !== 'manual') : ?>
                                                    <form method="post" action="<?= $acao ?>conferir<?= $sufixo ?>">
                                                        <?= CSRFUtils::getTokenInputField() ?>
                                                        <button class="dropdown-item" type="submit"><i class="fa-solid fa-rotate me-2"></i><?= gettext('Consultar o provedor') ?></button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="post" action="<?= $acao ?>cancelar<?= $sufixo ?>" data-confirm="<?= InputUtils::escapeAttribute(gettext('Cancelar esta contribuição? Ela deixa de aparecer como aguardando pagamento.')) ?>">
                                                    <?= CSRFUtils::getTokenInputField() ?>
                                                    <button class="dropdown-item text-danger" type="submit"><i class="fa-solid fa-ban me-2"></i><?= gettext('Cancelar') ?></button>
                                                </form>
                                            <?php elseif ($situacao === 'paga') : ?>
                                                <?php if ($c->getGrupoLancamento() === null) : ?>
                                                    <form method="post" action="<?= $acao ?>lancar<?= $sufixo ?>">
                                                        <?= CSRFUtils::getTokenInputField() ?>
                                                        <button class="dropdown-item" type="submit"><i class="fa-solid fa-file-invoice-dollar me-2"></i><?= gettext('Lançar no financeiro') ?></button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if ($c->getEmail()) : ?>
                                                    <form method="post" action="<?= $acao ?>recibo<?= $sufixo ?>">
                                                        <?= CSRFUtils::getTokenInputField() ?>
                                                        <button class="dropdown-item" type="submit"><i class="fa-solid fa-envelope me-2"></i><?= $c->getReciboEm() === null ? gettext('Enviar recibo') : gettext('Enviar o recibo de novo') ?></button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if ($c->getComprovante()) : ?>
                                                    <a class="dropdown-item" href="<?= InputUtils::escapeAttribute((string) $c->getComprovante()) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-receipt me-2"></i><?= gettext('Ver comprovante') ?></a>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <a class="dropdown-item" href="<?= $raiz ?>/contribuir/<?= InputUtils::escapeAttribute((string) $c->getCodigo()) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square me-2"></i><?= gettext('Página de pagamento') ?></a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-contribuicoes.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
