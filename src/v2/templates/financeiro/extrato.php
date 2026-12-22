<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Financeiro\ConciliacaoService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Extrato $extrato */
/** @var string $aba */
/** @var array<int, array<string, string>> $erros */
/** @var array{linhas: list<array{item: \ChurchCRM\model\ChurchCRM\ExtratoItem, sugestao: ?string, candidatos: array<string, int>, vinculo: ?array<string, mixed>}>, candidatos: array<string, array<string, mixed>>} $conciliacao */
/** @var array<string, string> $categoriasPagar */
/** @var array<string, string> $categoriasReceber */
/** @var list<array{centro: \ChurchCRM\model\ChurchCRM\CentroDeCusto, ministerio: string}> $centros */
/** @var \Closure $moeda */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/financeiro/conciliacao/' . (int) $extrato->getId();
$linhas = $conciliacao['linhas'];
$candidatos = $conciliacao['candidatos'];
$contagem = [ConciliacaoService::PENDENTE => 0, ConciliacaoService::CONCILIADO => 0, ConciliacaoService::IGNORADO => 0];
$sugestoes = 0;
foreach ($linhas as $linha) {
    $contagem[(string) $linha['item']->getSituacao()]++;
    $sugestoes += $linha['sugestao'] !== null ? 1 : 0;
}
$abas = [
    ConciliacaoService::PENDENTE => [gettext('Pendentes'), $contagem[ConciliacaoService::PENDENTE]],
    ConciliacaoService::CONCILIADO => [gettext('Conciliadas'), $contagem[ConciliacaoService::CONCILIADO]],
    ConciliacaoService::IGNORADO => [gettext('Ignoradas'), $contagem[ConciliacaoService::IGNORADO]],
    'todas' => [gettext('Todas'), count($linhas)],
];
$visiveis = array_values(array_filter($linhas, static fn (array $l): bool => $aba === 'todas' || $l['item']->getSituacao() === $aba));
$campoAba = $aba !== ConciliacaoService::PENDENTE ? '<input type="hidden" name="aba" value="' . InputUtils::escapeAttribute($aba) . '">' : '';
$linkDoVinculo = static function (array $v) use ($raiz): string {
    return $v['tipo'] === 'deposito' ? $raiz . '/finance/deposit/' . (int) $v['id'] : $raiz . '/v2/financeiro/' . (int) $v['id'];
};
$rotuloDoCandidato = static function (array $c) use ($moeda): string {
    return $c['titulo'] . ' · ' . $c['detalhe'] . ' · ' . $moeda(abs((float) $c['valor']));
};
?>
<link rel="stylesheet" href="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.css') ?>">

<div id="financeiroExtrato">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <div class="text-body-secondary">
            <?= sprintf(ngettext('%d linha no extrato', '%d linhas no extrato', count($linhas)), count($linhas)) ?>
            <?php if ($extrato->getSaldo() !== null) : ?>
                · <?= gettext('saldo final no banco') ?> <span class="fw-medium financeiro-valor"><?= $moeda((float) $extrato->getSaldo()) ?></span>
            <?php endif; ?>
        </div>
        <div class="btn-list ms-auto">
            <?php if ($sugestoes > 0) : ?>
                <form method="post" action="<?= $base ?>/sugestoes" class="m-0">
                    <?= CSRFUtils::getTokenInputField() ?>
                    <button type="submit" class="btn btn-success" id="conciliacaoConfirmarTodas"><i class="fa-solid fa-check-double me-1"></i><?= sprintf(ngettext('Confirmar %d sugestão', 'Confirmar as %d sugestões', $sugestoes), $sugestoes) ?></button>
                </form>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="<?= $base ?>/relatorio" id="conciliacaoRelatorio"><i class="fa-solid fa-file-lines me-1"></i><?= gettext('Relatório') ?></a>
            <form method="post" action="<?= $base ?>/excluir" class="m-0" data-confirm="<?= InputUtils::escapeAttribute(gettext('Excluir este extrato? As conciliações feitas com ele serão desfeitas e as contas baixadas por ele voltam a ficar em aberto.')) ?>">
                <?= CSRFUtils::getTokenInputField() ?>
                <button type="submit" class="btn btn-ghost-danger" id="conciliacaoExcluir"><i class="fa-solid fa-trash me-1"></i><?= gettext('Excluir extrato') ?></button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs">
                <?php foreach ($abas as $valor => [$rotulo, $quantas]) : ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $aba === $valor ? ' active' : '' ?>" href="<?= $base . ($valor === ConciliacaoService::PENDENTE ? '' : '?aba=' . $valor) ?>">
                            <?= $rotulo ?> <span class="badge bg-secondary-lt ms-1"><?= $quantas ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php if ($visiveis === []) : ?>
            <div class="card-body text-center text-body-secondary py-5" id="conciliacaoNada">
                <i class="fa-solid fa-circle-check fa-2x mb-3 d-block text-success"></i>
                <?= $aba === ConciliacaoService::PENDENTE ? gettext('Tudo conferido: nenhuma linha pendente neste extrato.') : gettext('Nenhuma linha aqui.') ?>
            </div>
        <?php else : ?>
            <div class="list-group list-group-flush" id="conciliacaoLinhas">
                <?php foreach ($visiveis as ['item' => $item, 'sugestao' => $sugestao, 'candidatos' => $daLinha, 'vinculo' => $vinculo]) :
                    $id = (int) $item->getId();
                    $valor = (float) $item->getValor();
                    $acao = $base . '/' . $id;
                    $errosDaLinha = $erros[$id] ?? [];
                    $outros = array_diff_key($daLinha, $sugestao !== null ? [$sugestao => true] : []); ?>
                    <div class="list-group-item conciliacao-linha" id="linha-<?= $id ?>" data-situacao="<?= InputUtils::escapeAttribute((string) $item->getSituacao()) ?>">
                        <div class="d-flex gap-3 align-items-start">
                            <div class="text-nowrap text-body-secondary small pt-1"><?= $item->getData()->format('d/m/Y') ?></div>
                            <div class="flex-fill min-w-0">
                                <div class="fw-medium text-break"><?= InputUtils::escapeHTML((string) $item->getDescricao()) ?: '<span class="text-body-secondary">' . gettext('Sem descrição') . '</span>' ?></div>
                                <?php if ((string) $item->getDocumento() !== '') : ?><div class="small text-body-secondary"><?= gettext('Documento') ?> <?= InputUtils::escapeHTML((string) $item->getDocumento()) ?></div><?php endif; ?>
                            </div>
                            <div class="text-end text-nowrap fw-bold financeiro-valor <?= $valor > 0 ? 'text-success' : '' ?>"><?= $valor > 0 ? '+' : '' ?><?= $moeda($valor) ?></div>
                        </div>

                        <?php if ($item->getSituacao() === ConciliacaoService::CONCILIADO) : ?>
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                <span class="badge bg-success-lt"><i class="fa-solid fa-check me-1"></i><?= gettext('Conciliada') ?></span>
                                <?php if ($vinculo !== null) : ?>
                                    <a class="small" href="<?= $linkDoVinculo($vinculo) ?>"><?= InputUtils::escapeHTML($vinculo['titulo']) ?></a>
                                    <span class="small text-body-secondary"><?= InputUtils::escapeHTML($vinculo['detalhe']) ?></span>
                                    <?php if ($item->getBaixou()) : ?><span class="badge bg-azure-lt"><?= gettext('baixa feita pela conciliação') ?></span><?php endif; ?>
                                <?php endif; ?>
                                <form method="post" action="<?= $acao ?>/desfazer" class="m-0 ms-auto">
                                    <?= CSRFUtils::getTokenInputField() ?><?= $campoAba ?>
                                    <button type="submit" class="btn btn-sm btn-ghost-secondary"><i class="fa-solid fa-rotate-left me-1"></i><?= gettext('Desfazer') ?></button>
                                </form>
                            </div>
                        <?php elseif ($item->getSituacao() === ConciliacaoService::IGNORADO) : ?>
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                <span class="badge bg-secondary-lt"><?= gettext('Ignorada') ?></span>
                                <form method="post" action="<?= $acao ?>/desfazer" class="m-0 ms-auto">
                                    <?= CSRFUtils::getTokenInputField() ?><?= $campoAba ?>
                                    <button type="submit" class="btn btn-sm btn-ghost-secondary"><i class="fa-solid fa-rotate-left me-1"></i><?= gettext('Desfazer') ?></button>
                                </form>
                            </div>
                        <?php else : ?>
                            <?php if ($sugestao !== null) : ?>
                                <form method="post" action="<?= $acao ?>/vincular" class="conciliacao-sugestao d-flex flex-wrap align-items-center gap-2 mt-2 p-2 rounded bg-primary-lt">
                                    <?= CSRFUtils::getTokenInputField() ?><?= $campoAba ?>
                                    <input type="hidden" name="candidato" value="<?= InputUtils::escapeAttribute($sugestao) ?>">
                                    <i class="fa-solid fa-wand-magic-sparkles text-primary"></i>
                                    <div class="min-w-0 flex-fill small">
                                        <span class="text-body-secondary"><?= gettext('Sugestão:') ?></span>
                                        <span class="fw-medium"><?= InputUtils::escapeHTML((string) $candidatos[$sugestao]['titulo']) ?></span>
                                        <span class="text-body-secondary">· <?= InputUtils::escapeHTML((string) $candidatos[$sugestao]['detalhe']) ?></span>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-success" data-conciliacao-confirmar><i class="fa-solid fa-check me-1"></i><?= gettext('Confirmar') ?></button>
                                </form>
                            <?php else : ?>
                                <div class="small text-body-secondary mt-2"><?= gettext('Nada no sistema com este valor e data próxima.') ?></div>
                            <?php endif; ?>

                            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                <?php if ($outros !== []) : ?>
                                    <form method="post" action="<?= $acao ?>/vincular" class="d-flex flex-wrap gap-2 m-0 flex-fill conciliacao-escolha">
                                        <?= CSRFUtils::getTokenInputField() ?><?= $campoAba ?>
                                        <select class="form-select form-select-sm flex-fill" name="candidato" aria-label="<?= gettext('Outro lançamento do mesmo valor') ?>">
                                            <?php foreach (array_keys($outros) as $chave) : ?>
                                                <option value="<?= InputUtils::escapeAttribute((string) $chave) ?>"><?= InputUtils::escapeHTML($rotuloDoCandidato($candidatos[$chave])) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary"><?= gettext('Vincular') ?></button>
                                    </form>
                                <?php endif; ?>
                                <div class="btn-list ms-auto">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#lancar-<?= $id ?>" aria-expanded="<?= $errosDaLinha !== [] ? 'true' : 'false' ?>" aria-controls="lancar-<?= $id ?>">
                                        <i class="fa-solid fa-circle-plus me-1"></i><?= $valor > 0 ? gettext('Lançar entrada') : gettext('Lançar despesa') ?>
                                    </button>
                                    <form method="post" action="<?= $acao ?>/ignorar" class="m-0">
                                        <?= CSRFUtils::getTokenInputField() ?><?= $campoAba ?>
                                        <button type="submit" class="btn btn-sm btn-ghost-secondary" title="<?= gettext('Não precisa conferir (transferência entre contas próprias, aplicação, estorno do banco)') ?>"><?= gettext('Ignorar') ?></button>
                                    </form>
                                </div>
                            </div>

                            <form method="post" action="<?= $acao ?>/lancar" class="collapse mt-2<?= $errosDaLinha !== [] ? ' show' : '' ?>" id="lancar-<?= $id ?>">
                                <?= CSRFUtils::getTokenInputField() ?><?= $campoAba ?>
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-5">
                                        <label class="form-label small" for="descricao-<?= $id ?>"><?= gettext('Descrição') ?></label>
                                        <input type="text" class="form-control form-control-sm<?= isset($errosDaLinha['descricao']) ? ' is-invalid' : '' ?>" id="descricao-<?= $id ?>" name="descricao" maxlength="150" value="<?= InputUtils::escapeAttribute(mb_substr((string) $item->getDescricao(), 0, 150)) ?>">
                                        <?php if (isset($errosDaLinha['descricao'])) : ?><div class="invalid-feedback"><?= InputUtils::escapeHTML($errosDaLinha['descricao']) ?></div><?php endif; ?>
                                    </div>
                                    <div class="col-sm-6 col-md-3">
                                        <label class="form-label small" for="categoria-<?= $id ?>"><?= gettext('Categoria') ?></label>
                                        <select class="form-select form-select-sm" id="categoria-<?= $id ?>" name="categoria">
                                            <?php foreach ($valor > 0 ? $categoriasReceber : $categoriasPagar as $chave => $nome) : ?>
                                                <option value="<?= InputUtils::escapeAttribute($chave) ?>" <?= $chave === 'outros' ? 'selected' : '' ?>><?= InputUtils::escapeHTML($nome) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-sm-6 col-md-2">
                                        <label class="form-label small" for="centro-<?= $id ?>"><?= gettext('Centro de custo') ?></label>
                                        <select class="form-select form-select-sm" id="centro-<?= $id ?>" name="centro">
                                            <option value=""><?= gettext('Nenhum') ?></option>
                                            <?php foreach ($centros as ['centro' => $c]) : ?>
                                                <option value="<?= (int) $c->getId() ?>"><?= InputUtils::escapeHTML((string) $c->getNome()) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2 d-grid">
                                        <button type="submit" class="btn btn-sm btn-primary"><?= gettext('Lançar') ?></button>
                                    </div>
                                </div>
                                <?php foreach (array_diff_key($errosDaLinha, ['descricao' => true]) as $mensagem) : ?>
                                    <div class="text-danger small mt-1"><?= InputUtils::escapeHTML($mensagem) ?></div>
                                <?php endforeach; ?>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-financeiro.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
