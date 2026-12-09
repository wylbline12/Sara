<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var bool $podeGerenciar */
/** @var bool $podeReservar */
/** @var \DateTimeImmutable $inicio */
/** @var list<array{reserva: \ChurchCRM\model\ChurchCRM\Reserva, recurso: \ChurchCRM\model\ChurchCRM\Recurso}> $reservas */
/** @var array<int, string> $responsaveis */
/** @var list<\ChurchCRM\model\ChurchCRM\Recurso> $recursos */
/** @var ?int $recursoId */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$eu = (int) AuthenticationManager::getCurrentUser()->getId();
$diasDaSemana = [gettext('Domingo'), gettext('Segunda'), gettext('Terça'), gettext('Quarta'), gettext('Quinta'), gettext('Sexta'), gettext('Sábado')];
$link = static fn (\DateTimeImmutable $dia): string => $raiz . '/v2/recursos/agenda?' . http_build_query(array_filter(['semana' => $dia->format('Y-m-d'), 'recurso' => $recursoId]));
$hoje = (new \DateTimeImmutable('today'))->format('Y-m-d');
$porDia = [];
foreach ($reservas as $linha) {
    $dia = $linha['reserva']->getInicio()->format('Y-m-d');
    $porDia[$dia < $inicio->format('Y-m-d') ? $inicio->format('Y-m-d') : $dia][] = $linha;
}
?>

<div id="recursosAgenda">
    <?php if ($semIgreja) : ?>
        <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para ver a agenda.') ?></div>
    <?php else : ?>
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <div class="btn-group" role="group" aria-label="<?= gettext('Semana') ?>">
                <a class="btn btn-outline-secondary" href="<?= $link($inicio->modify('-7 days')) ?>" title="<?= gettext('Semana anterior') ?>"><i class="fa-solid fa-chevron-left"></i><span class="visually-hidden"><?= gettext('Semana anterior') ?></span></a>
                <a class="btn btn-outline-secondary" href="<?= $link(new \DateTimeImmutable('today')) ?>"><?= gettext('Esta semana') ?></a>
                <a class="btn btn-outline-secondary" href="<?= $link($inicio->modify('+7 days')) ?>" title="<?= gettext('Próxima semana') ?>"><i class="fa-solid fa-chevron-right"></i><span class="visually-hidden"><?= gettext('Próxima semana') ?></span></a>
            </div>
            <h3 class="m-0 text-nowrap"><?= $inicio->format('d/m') ?> – <?= $inicio->modify('+6 days')->format('d/m/Y') ?></h3>
            <form method="get" class="d-flex gap-2">
                <input type="hidden" name="semana" value="<?= $inicio->format('Y-m-d') ?>">
                <select class="form-select" name="recurso" aria-label="<?= gettext('Filtrar por sala ou equipamento') ?>" data-recursos-filtro>
                    <option value=""><?= gettext('Todas as salas e equipamentos') ?></option>
                    <?php foreach ($recursos as $recurso) : ?>
                        <option value="<?= (int) $recurso->getId() ?>"<?= (int) $recurso->getId() === $recursoId ? ' selected' : '' ?>><?= InputUtils::escapeHTML((string) $recurso->getNome()) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-outline-secondary"><?= gettext('Filtrar') ?></button>
            </form>
        </div>

        <div class="card">
            <div class="list-group list-group-flush">
                <?php for ($i = 0; $i < 7; $i++) :
                    $dia = $inicio->modify("+{$i} days");
                    $chave = $dia->format('Y-m-d'); ?>
                    <div class="list-group-item<?= $chave === $hoje ? ' bg-primary-lt' : '' ?>">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong><?= $diasDaSemana[(int) $dia->format('w')] ?>, <?= $dia->format('d/m') ?></strong>
                            <?php if ($podeReservar) : ?>
                                <a class="btn btn-sm btn-ghost-primary" href="<?= $raiz ?>/v2/recursos/reservar?<?= http_build_query(array_filter(['data' => $chave, 'recurso' => $recursoId])) ?>"><i class="fa-solid fa-plus me-1"></i><?= gettext('Reservar') ?></a>
                            <?php endif; ?>
                        </div>
                        <?php if (empty($porDia[$chave])) : ?>
                            <div class="small text-body-secondary"><?= gettext('Nenhuma reserva.') ?></div>
                        <?php else : ?>
                            <?php foreach ($porDia[$chave] as ['reserva' => $reserva, 'recurso' => $recurso]) :
                                $mesmoDia = $reserva->getInicio()->format('Y-m-d') === $reserva->getFim()->format('Y-m-d'); ?>
                                <div class="d-flex flex-wrap align-items-start gap-2 py-2 border-top">
                                    <span class="badge bg-primary-lt text-nowrap"><?= $reserva->getInicio()->format($reserva->getInicio()->format('Y-m-d') === $chave ? 'H:i' : 'd/m H:i') ?>–<?= $reserva->getFim()->format($mesmoDia ? 'H:i' : 'd/m H:i') ?></span>
                                    <span class="flex-fill min-w-0">
                                        <span class="d-block fw-medium"><?= InputUtils::escapeHTML((string) $reserva->getTitulo()) ?></span>
                                        <span class="d-block small text-body-secondary">
                                            <a href="<?= $raiz ?>/v2/recursos/<?= (int) $recurso->getId() ?>"><?= InputUtils::escapeHTML((string) $recurso->getNome()) ?></a>
                                            <?php if ($reserva->getResponsavelId() && isset($responsaveis[(int) $reserva->getResponsavelId()])) : ?> · <?= InputUtils::escapeHTML($responsaveis[(int) $reserva->getResponsavelId()]) ?><?php endif; ?>
                                            <?php if ($reserva->getPessoas()) : ?> · <?= sprintf(gettext('%d pessoas'), (int) $reserva->getPessoas()) ?><?php endif; ?>
                                            <?php if ($reserva->getObservacao()) : ?> · <?= InputUtils::escapeHTML((string) $reserva->getObservacao()) ?><?php endif; ?>
                                        </span>
                                        <?php if ($reserva->getJustificativa()) : ?>
                                            <span class="d-block small text-danger"><i class="fa-solid fa-unlock me-1"></i><?= sprintf(gettext('Liberada com choque: %s'), InputUtils::escapeHTML((string) $reserva->getJustificativa())) ?></span>
                                        <?php endif; ?>
                                    </span>
                                    <?php if ($podeGerenciar || (int) $reserva->getCriadaPor() === $eu) : ?>
                                        <form method="post" action="<?= $raiz ?>/v2/recursos/reserva/<?= (int) $reserva->getId() ?>/cancelar" data-confirm="<?= InputUtils::escapeAttribute(sprintf(gettext('Cancelar a reserva %s?'), $reserva->getTitulo())) ?>">
                                            <?= CSRFUtils::getTokenInputField() ?>
                                            <button type="submit" class="btn btn-sm btn-ghost-danger"><?= gettext('Cancelar') ?></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-recursos.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
