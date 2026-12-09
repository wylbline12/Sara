<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Recursos\RecursosService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\CurrencyFormatter;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Recurso $recurso */
/** @var bool $podeGerenciar */
/** @var bool $podeReservar */
/** @var list<array{reserva: \ChurchCRM\model\ChurchCRM\Reserva, recurso: \ChurchCRM\model\ChurchCRM\Recurso}> $proximas */
/** @var list<\ChurchCRM\model\ChurchCRM\Emprestimo> $emprestimos */
/** @var list<\ChurchCRM\model\ChurchCRM\Manutencao> $manutencoes */
/** @var \DateTimeImmutable $agora */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/recursos/' . (int) $recurso->getId();
$sala = $recurso->getTipo() === RecursosService::SALA;
$estados = ['bom' => gettext('Bom'), 'regular' => gettext('Regular'), 'ruim' => gettext('Ruim')];
$aberto = null;
foreach ($emprestimos as $emprestimo) {
    if ($emprestimo->getDevolvidoEm() === null) {
        $aberto = $emprestimo;
    }
}
$hoje = $agora->format('Y-m-d');
$detalhes = array_filter([
    gettext('Local') => InputUtils::escapeHTML((string) $recurso->getLocal()),
    gettext('Categoria') => InputUtils::escapeHTML((string) $recurso->getCategoria()),
    gettext('Lugares') => $recurso->getCapacidade() ? (string) (int) $recurso->getCapacidade() : '',
    gettext('Nº de patrimônio') => InputUtils::escapeHTML((string) $recurso->getPatrimonio()),
    gettext('Estado') => $estados[(string) $recurso->getEstado()] ?? '',
    gettext('Aquisição') => $recurso->getDataAquisicao()?->format('d/m/Y') ?? '',
    gettext('Valor') => $podeGerenciar && $recurso->getValor() !== null ? CurrencyFormatter::format((string) $recurso->getValor()) : '',
    gettext('Folga entre reservas') => (int) $recurso->getFolga() > 0 ? sprintf(gettext('%d min'), (int) $recurso->getFolga()) : '',
], static fn (string $v): bool => $v !== '');
?>

<div class="row g-3" id="recursosFicha">
    <div class="col-lg-4">
        <?php if (!$recurso->getAtivo()) : ?>
            <div class="alert alert-warning"><?= gettext('Item baixado: não aparece no inventário em uso e não aceita reservas nem empréstimos.') ?></div>
        <?php endif; ?>
        <div class="card mb-3">
            <div class="card-body">
                <?php if ($recurso->getDescricao()) : ?>
                    <p><?= InputUtils::escapeHTML((string) $recurso->getDescricao()) ?></p>
                <?php endif; ?>
                <dl class="row mb-0">
                    <?php foreach ($detalhes as $rotulo => $valor) : ?>
                        <dt class="col-6"><?= $rotulo ?></dt>
                        <dd class="col-6"><?= $valor ?></dd>
                    <?php endforeach; ?>
                    <dt class="col-6"><?= gettext('Aceita reserva') ?></dt>
                    <dd class="col-6"><?= $recurso->getReservavel() ? gettext('Sim') : gettext('Não') ?></dd>
                    <?php if (!$sala) : ?>
                        <dt class="col-6"><?= gettext('Sai emprestado') ?></dt>
                        <dd class="col-6"><?= $recurso->getEmprestavel() ? gettext('Sim') : gettext('Não') ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
            <?php if ($podeGerenciar || ($podeReservar && $recurso->getAtivo() && $recurso->getReservavel())) : ?>
                <div class="card-footer d-flex flex-wrap gap-2">
                    <?php if ($podeReservar && $recurso->getAtivo() && $recurso->getReservavel()) : ?>
                        <a class="btn btn-primary flex-fill" href="<?= $raiz ?>/v2/recursos/reservar?recurso=<?= (int) $recurso->getId() ?>"><i class="fa-solid fa-calendar-plus me-1"></i><?= gettext('Reservar') ?></a>
                    <?php endif; ?>
                    <?php if ($podeGerenciar) : ?>
                        <a class="btn btn-outline-secondary flex-fill" href="<?= $base ?>/editar"><i class="fa-solid fa-pen me-1"></i><?= gettext('Editar') ?></a>
                        <form method="post" action="<?= $base ?>/baixa" class="flex-fill"<?= $recurso->getAtivo() ? ' data-confirm="' . InputUtils::escapeAttribute(sprintf(gettext('Dar baixa em %s? Ele sai do inventário em uso.'), $recurso->getNome())) . '"' : '' ?>>
                            <?= CSRFUtils::getTokenInputField() ?>
                            <button type="submit" class="btn btn-outline-secondary w-100"><?= $recurso->getAtivo() ? '<i class="fa-solid fa-box-archive me-1"></i>' . gettext('Dar baixa') : '<i class="fa-solid fa-rotate-left me-1"></i>' . gettext('Voltar ao inventário') ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!$sala) : ?>
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title"><?= gettext('Empréstimo') ?></h3></div>
                <?php if ($aberto !== null) :
                    $atrasado = $aberto->getPrevistoPara() < $agora; ?>
                    <div class="card-body">
                        <div class="fw-medium"><?= InputUtils::escapeHTML((string) $aberto->getNome()) ?></div>
                        <?php if ($aberto->getTelefone()) : ?><div class="small"><?= InputUtils::escapeHTML((string) $aberto->getTelefone()) ?></div><?php endif; ?>
                        <div class="small text-body-secondary"><?= sprintf(gettext('Saiu em %s'), $aberto->getSaida()->format('d/m/Y H:i')) ?></div>
                        <div class="small <?= $atrasado ? 'text-danger fw-medium' : 'text-body-secondary' ?>"><?= sprintf($atrasado ? gettext('Devolução atrasada desde %s') : gettext('Volta até %s'), $aberto->getPrevistoPara()->format('d/m/Y H:i')) ?></div>
                        <?php if ($aberto->getObservacao()) : ?><div class="small mt-1"><?= InputUtils::escapeHTML((string) $aberto->getObservacao()) ?></div><?php endif; ?>
                    </div>
                    <?php if ($podeGerenciar) : ?>
                        <form class="card-footer" method="post" action="<?= $raiz ?>/v2/recursos/emprestimo/<?= (int) $aberto->getId() ?>/devolver">
                            <?= CSRFUtils::getTokenInputField() ?>
                            <label class="form-label" for="recursosEstadoVolta"><?= gettext('Voltou em que estado?') ?></label>
                            <select class="form-select mb-2" id="recursosEstadoVolta" name="estado">
                                <?php foreach ($estados as $chave => $rotulo) : ?>
                                    <option value="<?= $chave ?>"<?= $chave === $recurso->getEstado() ? ' selected' : '' ?>><?= $rotulo ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-success w-100"><?= gettext('Registrar devolução') ?></button>
                        </form>
                    <?php endif; ?>
                <?php else : ?>
                    <div class="card-body small text-body-secondary"><?= $recurso->getEmprestavel() ? gettext('Está na igreja.') : gettext('Este item não sai emprestado.') ?></div>
                    <?php if ($podeGerenciar && $recurso->getEmprestavel() && $recurso->getAtivo()) : ?>
                        <div class="card-footer"><a class="btn btn-outline-primary w-100" href="<?= $base ?>/emprestar"><i class="fa-solid fa-hand-holding me-1"></i><?= gettext('Emprestar') ?></a></div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title me-auto"><?= gettext('Próximas reservas') ?></h3>
                <a class="btn btn-sm btn-ghost-primary" href="<?= $raiz ?>/v2/recursos/agenda?recurso=<?= (int) $recurso->getId() ?>"><?= gettext('Ver agenda') ?></a>
            </div>
            <?php if ($proximas === []) : ?>
                <div class="card-body small text-body-secondary"><?= gettext('Nenhuma reserva marcada.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($proximas as ['reserva' => $reserva]) : ?>
                        <div class="list-group-item d-flex gap-3 align-items-center">
                            <span class="badge bg-primary-lt text-nowrap"><?= $reserva->getInicio()->format('d/m H:i') ?>–<?= $reserva->getFim()->format($reserva->getInicio()->format('Y-m-d') === $reserva->getFim()->format('Y-m-d') ? 'H:i' : 'd/m H:i') ?></span>
                            <span class="flex-fill"><?= InputUtils::escapeHTML((string) $reserva->getTitulo()) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title"><?= gettext('Manutenções') ?></h3></div>
            <?php if ($manutencoes === []) : ?>
                <div class="card-body small text-body-secondary"><?= gettext('Nenhuma manutenção registrada.') ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($manutencoes as $manutencao) :
                        $emAndamento = $manutencao->getInicio()->format('Y-m-d') <= $hoje && ($manutencao->getFim() === null || $manutencao->getFim()->format('Y-m-d') >= $hoje); ?>
                        <div class="list-group-item">
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <span class="flex-fill min-w-0">
                                    <span class="d-block fw-medium"><?= InputUtils::escapeHTML((string) $manutencao->getDescricao()) ?></span>
                                    <span class="d-block small text-body-secondary">
                                        <?= $manutencao->getInicio()->format('d/m/Y') ?><?= $manutencao->getFim() ? ' – ' . $manutencao->getFim()->format('d/m/Y') : ' – ' . gettext('sem previsão') ?>
                                        <?php if ($manutencao->getFornecedor()) : ?> · <?= InputUtils::escapeHTML((string) $manutencao->getFornecedor()) ?><?php endif; ?>
                                        <?php if ($podeGerenciar && $manutencao->getCusto() !== null) : ?> · <?= CurrencyFormatter::format((string) $manutencao->getCusto()) ?><?php endif; ?>
                                    </span>
                                </span>
                                <?php if ($emAndamento) : ?><span class="badge bg-warning-lt"><?= gettext('Em andamento') ?></span><?php endif; ?>
                            </div>
                            <?php if ($podeGerenciar && $manutencao->getFim() === null) : ?>
                                <form class="row g-2 align-items-end mt-1" method="post" action="<?= $raiz ?>/v2/recursos/manutencao/<?= (int) $manutencao->getId() ?>/concluir">
                                    <?= CSRFUtils::getTokenInputField() ?>
                                    <div class="col-6 col-sm-4">
                                        <label class="form-label small" for="manutencaoFim<?= (int) $manutencao->getId() ?>"><?= gettext('Concluída em') ?></label>
                                        <input class="form-control form-control-sm" type="date" id="manutencaoFim<?= (int) $manutencao->getId() ?>" name="fim" required value="<?= $hoje ?>">
                                    </div>
                                    <div class="col-6 col-sm-4">
                                        <label class="form-label small" for="manutencaoCusto<?= (int) $manutencao->getId() ?>"><?= gettext('Custo (R$)') ?></label>
                                        <input class="form-control form-control-sm" id="manutencaoCusto<?= (int) $manutencao->getId() ?>" name="custo" inputmode="decimal" value="<?= $manutencao->getCusto() !== null ? InputUtils::escapeAttribute(number_format((float) $manutencao->getCusto(), 2, ',', '.')) : '' ?>">
                                    </div>
                                    <div class="col-sm-4"><button type="submit" class="btn btn-sm btn-success w-100"><?= gettext('Concluir') ?></button></div>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($podeGerenciar && $recurso->getAtivo()) : ?>
                <form class="card-footer" method="post" action="<?= $base ?>/manutencao" id="recursosNovaManutencao">
                    <?= CSRFUtils::getTokenInputField() ?>
                    <div class="row g-2">
                        <div class="col-md-12">
                            <label class="form-label" for="manutencaoDescricao"><?= gettext('Registrar manutenção') ?></label>
                            <input class="form-control" id="manutencaoDescricao" name="descricao" maxlength="255" required placeholder="<?= gettext('Troca da lâmpada do projetor, pintura…') ?>">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small" for="manutencaoInicio"><?= gettext('Início') ?></label>
                            <input class="form-control" type="date" id="manutencaoInicio" name="inicio" required value="<?= $hoje ?>">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small" for="manutencaoFimNova"><?= gettext('Fim') ?></label>
                            <input class="form-control" type="date" id="manutencaoFimNova" name="fim">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small" for="manutencaoFornecedor"><?= gettext('Quem faz') ?></label>
                            <input class="form-control" id="manutencaoFornecedor" name="fornecedor" maxlength="100">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small" for="manutencaoCusto"><?= gettext('Custo (R$)') ?></label>
                            <input class="form-control" id="manutencaoCusto" name="custo" inputmode="decimal">
                        </div>
                    </div>
                    <div class="form-text"><?= gettext('Sem data de fim, o item fica parado e não aceita reservas nem empréstimos até a manutenção ser concluída.') ?></div>
                    <button type="submit" class="btn btn-outline-primary mt-2"><?= gettext('Registrar') ?></button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (!$sala && $emprestimos !== []) : ?>
            <div class="card">
                <div class="card-header"><h3 class="card-title"><?= gettext('Histórico de empréstimos') ?></h3></div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th><?= gettext('Quem levou') ?></th><th><?= gettext('Saída') ?></th><th><?= gettext('Devolução') ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($emprestimos as $emprestimo) : ?>
                                <tr>
                                    <td><?= InputUtils::escapeHTML((string) $emprestimo->getNome()) ?></td>
                                    <td class="text-nowrap small"><?= $emprestimo->getSaida()->format('d/m/Y') ?></td>
                                    <td class="text-nowrap small"><?= $emprestimo->getDevolvidoEm() ? $emprestimo->getDevolvidoEm()->format('d/m/Y') : '<span class="badge bg-azure-lt">' . gettext('Com a pessoa') . '</span>' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-recursos.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
