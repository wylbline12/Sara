<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Site\ConteudoDoSite;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var array<string, mixed> $dados */
/** @var ?\ChurchCRM\model\ChurchCRM\Event $evento */
/** @var list<\ChurchCRM\model\ChurchCRM\Recurso> $recursos */
/** @var ?string $nomeDoResponsavel */
/** @var list<string> $erros */
/** @var list<\ChurchCRM\Sara\Escala\Conflito> $conflitos */
/** @var bool $liberavel */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$valor = static fn (string $campo): string => (string) ($dados[$campo] ?? '');
$escolhido = (int) ($dados['recurso'] ?? 0);
$rotuloConfirmar = gettext('Reservar mesmo assim');
$justificativa = $valor('justificativa');
?>

<form method="post" action="<?= $raiz ?>/v2/recursos/reservar" id="recursosReservar">
    <?= CSRFUtils::getTokenInputField() ?>
    <?php if ($evento !== null) : ?>
        <input type="hidden" name="evento" value="<?= (int) $evento->getId() ?>">
    <?php endif; ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <?php if ($erros !== []) : ?>
                <div class="alert alert-danger" role="alert">
                    <?php foreach ($erros as $erro) : ?><div><?= InputUtils::escapeHTML($erro) ?></div><?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php require __DIR__ . '/_conflitos.php'; ?>

            <?php if ($recursos === []) : ?>
                <div class="alert alert-info"><?= gettext('Nenhuma sala ou equipamento aceita reservas. Cadastre-os em Salas e patrimônio.') ?></div>
            <?php else : ?>
                <div class="card">
                    <div class="card-body">
                        <?php if ($evento !== null) : ?>
                            <div class="alert alert-info">
                                <i class="fa-solid fa-calendar-day me-1"></i><?= sprintf(gettext('Reserva para o evento %s'), '<strong>' . InputUtils::escapeHTML((string) $evento->getTitle()) . '</strong>') ?>
                                <span class="d-block small"><?= InputUtils::escapeHTML(ConteudoDoSite::quando($evento->getStart(), $evento->getEnd())) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label required" for="reservaRecurso"><?= gettext('Sala ou equipamento') ?></label>
                            <select class="form-select" id="reservaRecurso" name="recurso" required>
                                <option value=""><?= gettext('Escolha…') ?></option>
                                <?php foreach (['sala' => gettext('Salas'), 'equipamento' => gettext('Equipamentos')] as $tipo => $rotulo) :
                                    $doTipo = array_filter($recursos, static fn ($r): bool => $r->getTipo() === $tipo);
                                    if ($doTipo === []) {
                                        continue;
                                    } ?>
                                    <optgroup label="<?= $rotulo ?>">
                                        <?php foreach ($doTipo as $recurso) : ?>
                                            <option value="<?= (int) $recurso->getId() ?>"<?= (int) $recurso->getId() === $escolhido ? ' selected' : '' ?>>
                                                <?= InputUtils::escapeHTML((string) $recurso->getNome()) ?><?= $recurso->getCapacidade() ? ' · ' . sprintf(gettext('%d lugares'), (int) $recurso->getCapacidade()) : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label required" for="reservaTitulo"><?= gettext('Para quê') ?></label>
                            <input class="form-control" id="reservaTitulo" name="titulo" maxlength="150" required value="<?= InputUtils::escapeAttribute($valor('titulo')) ?>" placeholder="<?= gettext('Ensaio do louvor, reunião de líderes…') ?>">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-sm-4">
                                <label class="form-label required" for="reservaData"><?= gettext('Data') ?></label>
                                <input class="form-control" type="date" id="reservaData" name="data" required value="<?= InputUtils::escapeAttribute($valor('data')) ?>">
                            </div>
                            <div class="col-6 col-sm-4">
                                <label class="form-label required" for="reservaInicio"><?= gettext('Início') ?></label>
                                <input class="form-control" type="time" id="reservaInicio" name="inicio" required value="<?= InputUtils::escapeAttribute($valor('inicio')) ?>">
                            </div>
                            <div class="col-6 col-sm-4">
                                <label class="form-label required" for="reservaFim"><?= gettext('Fim') ?></label>
                                <input class="form-control" type="time" id="reservaFim" name="fim" required value="<?= InputUtils::escapeAttribute($valor('fim')) ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="reservaDataFim"><?= gettext('Termina em outro dia?') ?></label>
                            <input class="form-control" type="date" id="reservaDataFim" name="dataFim" value="<?= InputUtils::escapeAttribute($valor('dataFim')) ?>">
                            <div class="form-text"><?= gettext('Deixe em branco quando termina no mesmo dia, como quase sempre.') ?></div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-sm-8">
                                <label class="form-label" for="reservaResponsavel"><?= gettext('Responsável') ?></label>
                                <select class="form-select person-search" id="reservaResponsavel" name="responsavel" data-placeholder="<?= gettext('Buscar pessoa') ?>">
                                    <option value=""></option>
                                    <?php if ($nomeDoResponsavel !== null) : ?>
                                        <option value="<?= (int) $dados['responsavel'] ?>" selected><?= InputUtils::escapeHTML($nomeDoResponsavel) ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label" for="reservaPessoas"><?= gettext('Pessoas esperadas') ?></label>
                                <input class="form-control" type="number" min="1" inputmode="numeric" id="reservaPessoas" name="pessoas" value="<?= InputUtils::escapeAttribute($valor('pessoas')) ?>">
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="reservaObservacao"><?= gettext('Observação') ?></label>
                            <input class="form-control" id="reservaObservacao" name="observacao" maxlength="255" value="<?= InputUtils::escapeAttribute($valor('observacao')) ?>" placeholder="<?= gettext('Montar cadeiras em círculo, ligar o ar…') ?>">
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2">
                        <a class="btn btn-outline-secondary" href="<?= $raiz ?>/v2/recursos/agenda"><?= gettext('Cancelar') ?></a>
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-calendar-check me-1"></i><?= gettext('Conferir e reservar') ?></button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body small text-body-secondary">
                    <p><i class="fa-solid fa-shield-halved me-1 text-primary"></i><?= gettext('Antes de gravar, o horário é conferido com:') ?></p>
                    <ul class="mb-0 ps-3">
                        <li><?= gettext('outras reservas do mesmo item (bloqueia);') ?></li>
                        <li><?= gettext('empréstimos e manutenções (bloqueia);') ?></li>
                        <li><?= gettext('a folga combinada entre reservas, para arrumação (alerta);') ?></li>
                        <li><?= gettext('a capacidade da sala (alerta).') ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</form>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-recursos.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
