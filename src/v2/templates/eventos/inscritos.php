<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Eventos\InscricaoService;
use ChurchCRM\Sara\Site\ConteudoDoSite;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\CurrencyFormatter;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Event $evento */
/** @var \ChurchCRM\model\ChurchCRM\InscricaoDoEvento $config */
/** @var list<array{inscricao: \ChurchCRM\model\ChurchCRM\Inscricao, lote: string, cupom: string}> $lista */
/** @var array{confirmadas: int, pendentes: int, presentes: int, arrecadado: float, vagas: ?int} $resumo */
/** @var string $status */
/** @var string $busca */
/** @var ?string $fechada */
/** @var string $endereco */
/** @var bool $podeConfigurar */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$id = (int) $evento->getId();
$base = $raiz . '/v2/eventos/' . $id . '/inscritos';
$consulta = array_filter(['status' => $status, 'busca' => $busca], static fn (string $v): bool => $v !== '');
$voltar = $consulta === [] ? '' : '?' . http_build_query($consulta);
$filtros = [
    '' => gettext('Todas'),
    InscricaoService::CONFIRMADA => gettext('Confirmadas'),
    InscricaoService::PENDENTE => gettext('Aguardando'),
    'presentes' => gettext('Presentes'),
    InscricaoService::CANCELADA => gettext('Canceladas'),
];
$cores = [InscricaoService::CONFIRMADA => 'bg-green-lt', InscricaoService::PENDENTE => 'bg-yellow-lt', InscricaoService::CANCELADA => 'bg-secondary-lt'];
$acao = static fn (int $inscricaoId, string $nome, string $rotulo, string $icone, string $classe, ?string $confirmar = null) => sprintf(
    '<form method="post" action="%s/v2/eventos/inscritos/%d/%s"%s>%s<input type="hidden" name="voltar" value="%s"><button class="dropdown-item%s" type="submit"><i class="fa-solid %s me-2"></i>%s</button></form>',
    $raiz,
    $inscricaoId,
    $nome,
    $confirmar === null ? '' : ' data-confirm="' . InputUtils::escapeAttribute($confirmar) . '"',
    CSRFUtils::getTokenInputField(),
    InputUtils::escapeAttribute($voltar),
    $classe,
    $icone,
    $rotulo
);
?>

<div id="inscritos">
    <div class="row row-cards mb-3">
        <div class="col-6 col-lg-3">
            <div class="card card-sm"><div class="card-body">
                <div class="text-body-secondary small"><?= gettext('Confirmadas') ?></div>
                <div class="h2 mb-0"><?= (int) $resumo['confirmadas'] ?></div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card card-sm"><div class="card-body">
                <div class="text-body-secondary small"><?= gettext('Aguardando pagamento') ?></div>
                <div class="h2 mb-0"><?= (int) $resumo['pendentes'] ?></div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card card-sm"><div class="card-body">
                <div class="text-body-secondary small"><?= gettext('Presentes') ?></div>
                <div class="h2 mb-0"><?= (int) $resumo['presentes'] ?></div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card card-sm"><div class="card-body">
                <div class="text-body-secondary small"><?= gettext('Arrecadado') ?></div>
                <div class="h2 mb-0"><?= InputUtils::escapeHTML(CurrencyFormatter::format($resumo['arrecadado'])) ?></div>
            </div></div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap align-items-center gap-2">
            <div class="me-auto">
                <div class="fw-medium"><?= InputUtils::escapeHTML(ConteudoDoSite::quando($evento->getStart(), $evento->getEnd())) ?></div>
                <div class="text-body-secondary small">
                    <?php if ($fechada === null) : ?>
                        <span class="badge bg-green-lt me-1"><?= gettext('Inscrições abertas') ?></span>
                    <?php else : ?>
                        <span class="badge bg-secondary-lt me-1"><?= InputUtils::escapeHTML($fechada) ?></span>
                    <?php endif; ?>
                    <?= $resumo['vagas'] === null ? gettext('Sem limite de vagas') : sprintf(ngettext('%d vaga restante', '%d vagas restantes', $resumo['vagas']), $resumo['vagas']) ?>
                </div>
            </div>
            <button type="button" class="btn btn-outline-secondary" data-copiar="<?= InputUtils::escapeAttribute($endereco) ?>"><i class="fa-regular fa-copy me-1"></i><?= gettext('Copiar link') ?></button>
            <button type="button" class="btn btn-outline-secondary d-none" id="lerQr"><i class="fa-solid fa-qrcode me-1"></i><?= gettext('Ler QR Code') ?></button>
            <a class="btn btn-outline-secondary" href="<?= $base ?>.csv<?= $status === '' ? '' : '?status=' . rawurlencode($status) ?>"><i class="fa-solid fa-file-csv me-1"></i>CSV</a>
            <?php if ($podeConfigurar) : ?>
                <a class="btn btn-primary" href="<?= $raiz ?>/v2/eventos/<?= $id ?>/inscricao"><i class="fa-solid fa-gear me-1"></i><?= gettext('Configurar') ?></a>
            <?php endif; ?>
        </div>
        <div class="card-body border-top d-none" id="leitor">
            <video class="w-100 rounded" id="leitorVideo" muted playsinline></video>
            <div class="form-text"><?= gettext('Aponte a câmera para o QR Code do ingresso.') ?></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header flex-wrap gap-2">
            <ul class="nav nav-pills">
                <?php foreach ($filtros as $valor => $rotulo) : ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $status === (string) $valor ? ' active' : '' ?>" href="<?= $base . ($valor === '' ? '' : '?status=' . rawurlencode((string) $valor)) ?>"><?= $rotulo ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <form class="ms-md-auto" method="get" action="<?= $base ?>" role="search">
                <?php if ($status !== '') : ?><input type="hidden" name="status" value="<?= InputUtils::escapeAttribute($status) ?>"><?php endif; ?>
                <div class="input-group">
                    <input class="form-control" type="search" name="busca" value="<?= InputUtils::escapeAttribute($busca) ?>" placeholder="<?= gettext('Nome, e-mail ou código') ?>" aria-label="<?= gettext('Buscar inscrito') ?>">
                    <button class="btn btn-icon" type="submit" aria-label="<?= gettext('Buscar') ?>"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
            </form>
        </div>
        <?php if ($lista === []) : ?>
            <div class="card-body text-center text-body-secondary py-5"><?= $busca === '' ? gettext('Nenhuma inscrição por aqui ainda.') : gettext('Nenhum inscrito encontrado.') ?></div>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-vcenter card-table" id="inscritosTabela">
                    <thead>
                        <tr>
                            <th><?= gettext('Nome') ?></th>
                            <th class="d-none d-md-table-cell"><?= gettext('Lote') ?></th>
                            <th class="text-end d-none d-sm-table-cell"><?= gettext('Valor') ?></th>
                            <th><?= gettext('Situação') ?></th>
                            <th class="w-1"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lista as $linha) :
                            $i = $linha['inscricao'];
                            $iid = (int) $i->getId();
                            $situacao = (string) $i->getStatus();
                            $presente = $i->getCheckinEm() !== null;
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-medium"><?= InputUtils::escapeHTML((string) $i->getNome()) ?></div>
                                    <div class="text-body-secondary small text-break"><?= InputUtils::escapeHTML((string) $i->getEmail()) ?><?= $i->getTelefone() ? ' · ' . InputUtils::escapeHTML((string) $i->getTelefone()) : '' ?></div>
                                </td>
                                <td class="d-none d-md-table-cell">
                                    <?= InputUtils::escapeHTML($linha['lote']) ?>
                                    <?php if ($linha['cupom'] !== '') : ?><div class="text-body-secondary small"><?= gettext('Cupom') ?> <?= InputUtils::escapeHTML($linha['cupom']) ?></div><?php endif; ?>
                                </td>
                                <td class="text-end d-none d-sm-table-cell text-nowrap"><?= InputUtils::escapeHTML(InscricaoService::preco((float) $i->getValor())) ?></td>
                                <td>
                                    <?php if ($presente) : ?>
                                        <span class="badge bg-blue-lt"><i class="fa-solid fa-check me-1"></i><?= sprintf(gettext('Presente %s'), $i->getCheckinEm()->format('H:i')) ?></span>
                                    <?php else : ?>
                                        <span class="badge <?= $cores[$situacao] ?? 'bg-secondary-lt' ?>"><?= $situacao === InscricaoService::PENDENTE ? gettext('Aguardando') : InputUtils::escapeHTML(InscricaoService::nomeDoStatus($situacao)) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <div class="d-flex gap-1 justify-content-end">
                                        <?php if ($situacao === InscricaoService::CONFIRMADA && !$presente) : ?>
                                            <form method="post" action="<?= $raiz ?>/v2/eventos/inscritos/<?= $iid ?>/checkin">
                                                <?= CSRFUtils::getTokenInputField() ?>
                                                <input type="hidden" name="voltar" value="<?= InputUtils::escapeAttribute($voltar) ?>">
                                                <button class="btn btn-sm btn-success" type="submit"><i class="fa-solid fa-door-open"></i><span class="d-none d-md-inline ms-1"><?= gettext('Check-in') ?></span></button>
                                            </form>
                                        <?php endif; ?>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-ghost-secondary btn-icon" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= gettext('Mais ações') ?>"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                                            <div class="dropdown-menu dropdown-menu-end">
                                                <a class="dropdown-item" href="<?= $raiz ?>/v2/eventos/checkin/<?= InputUtils::escapeAttribute((string) $i->getCodigo()) ?>"><i class="fa-solid fa-ticket-simple me-2"></i><?= gettext('Ver ingresso') ?></a>
                                                <?php if ($presente) : ?>
                                                    <?= $acao($iid, 'desfazer', gettext('Desfazer check-in'), 'fa-rotate-left', '') ?>
                                                <?php endif; ?>
                                                <?php if ($situacao === InscricaoService::CONFIRMADA) : ?>
                                                    <?= $acao($iid, 'ingresso', gettext('Reenviar ingresso'), 'fa-envelope', '') ?>
                                                <?php endif; ?>
                                                <?php if ($podeConfigurar && $situacao === InscricaoService::PENDENTE) : ?>
                                                    <?= $acao($iid, 'confirmar', gettext('Confirmar pagamento'), 'fa-circle-check', '', sprintf(gettext('Confirmar a inscrição de %s? Faça isso só depois de ver o pagamento.'), $i->getNome())) ?>
                                                <?php endif; ?>
                                                <?php if ($podeConfigurar && $situacao !== InscricaoService::CANCELADA) : ?>
                                                    <?= $acao($iid, 'cancelar', gettext('Cancelar inscrição'), 'fa-ban', ' text-danger', sprintf(gettext('Cancelar a inscrição de %s? A vaga volta a ficar livre. Se já pagou, o reembolso é feito à parte.'), $i->getNome())) ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-inscricoes.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
