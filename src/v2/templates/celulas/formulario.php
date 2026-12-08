<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Celulas\CelulaService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var ?\ChurchCRM\model\ChurchCRM\Celula $celula */
/** @var array<int, \ChurchCRM\model\ChurchCRM\Person> $pessoas */
/** @var array<int, string> $origens */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$acao = $celula === null ? $raiz . '/v2/celulas/nova' : $raiz . '/v2/celulas/' . (int) $celula->getId() . '/editar';
$valor = static fn (?string $texto): string => InputUtils::escapeAttribute((string) $texto);
$pessoaSelecionada = static function (?int $id) use ($pessoas): string {
    $pessoa = $id === null ? null : ($pessoas[$id] ?? null);

    return $pessoa === null ? '' : '<option value="' . (int) $pessoa->getId() . '" selected>' . InputUtils::escapeHTML($pessoa->getFullName()) . '</option>';
};
$dia = $celula === null ? 3 : (int) $celula->getDiaDaSemana();
?>

<form method="post" action="<?= $acao ?>" id="celulaFormulario" class="row g-3">
    <?= CSRFUtils::getTokenInputField() ?>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><?= gettext('A célula') ?></h3></div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label required" for="celulaNome"><?= gettext('Nome') ?></label>
                    <input class="form-control" id="celulaNome" name="nome" maxlength="80" required value="<?= $valor($celula?->getNome()) ?>" placeholder="<?= gettext('Ex.: Célula Esperança') ?>">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label required" for="celulaLider"><?= gettext('Líder') ?></label>
                        <select class="form-select person-search" id="celulaLider" name="lider" required data-placeholder="<?= gettext('Digite o nome') ?>">
                            <?= $pessoaSelecionada($celula?->getLiderId()) ?>
                        </select>
                        <div class="form-text"><?= gettext('Com acesso ao sistema, o líder vê a célula e manda o relatório.') ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="celulaAnfitriao"><?= gettext('Anfitrião') ?></label>
                        <select class="form-select person-search" id="celulaAnfitriao" name="anfitriao" data-placeholder="<?= gettext('Quem recebe em casa (opcional)') ?>">
                            <?= $pessoaSelecionada($celula?->getAnfitriaoId()) ?>
                        </select>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label required" for="celulaDia"><?= gettext('Dia do encontro') ?></label>
                        <select class="form-select" id="celulaDia" name="dia" required>
                            <?php for ($d = 1; $d <= 7; $d++) : ?>
                                <option value="<?= $d ?>" <?= $d === $dia ? 'selected' : '' ?>><?= InputUtils::escapeHTML(CelulaService::nomeDoDia($d)) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label required" for="celulaHorario"><?= gettext('Horário') ?></label>
                        <input class="form-control" type="time" id="celulaHorario" name="horario" required value="<?= $valor($celula?->getHorario() ?? '20:00') ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h3 class="card-title"><?= gettext('Onde se encontra') ?></h3></div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label" for="celulaEndereco"><?= gettext('Endereço') ?></label>
                    <input class="form-control" id="celulaEndereco" name="endereco" maxlength="200" value="<?= $valor($celula?->getEndereco()) ?>" placeholder="<?= gettext('Rua e número') ?>">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="celulaBairro"><?= gettext('Bairro') ?></label>
                        <input class="form-control" id="celulaBairro" name="bairro" maxlength="80" value="<?= $valor($celula?->getBairro()) ?>">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="celulaCidade"><?= gettext('Cidade') ?></label>
                        <input class="form-control" id="celulaCidade" name="cidade" maxlength="80" value="<?= $valor($celula?->getCidade()) ?>">
                    </div>
                </div>
                <details id="celulaPosicao" <?= $celula !== null && $celula->getLatitude() !== null ? 'open' : '' ?>>
                    <summary class="text-body-secondary"><?= gettext('Posição no mapa') ?></summary>
                    <p class="form-text mt-2"><?= gettext('O sistema procura o endereço no mapa sozinho. Se ele não achar, cole aqui a latitude e a longitude (no Google Maps, clique com o botão direito sobre a casa).') ?></p>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="celulaLatitude"><?= gettext('Latitude') ?></label>
                            <input class="form-control" id="celulaLatitude" name="latitude" inputmode="decimal" value="<?= $valor($celula?->getLatitude() === null ? '' : (string) $celula->getLatitude()) ?>" placeholder="-23.5505">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="celulaLongitude"><?= gettext('Longitude') ?></label>
                            <input class="form-control" id="celulaLongitude" name="longitude" inputmode="decimal" value="<?= $valor($celula?->getLongitude() === null ? '' : (string) $celula->getLongitude()) ?>" placeholder="-46.6333">
                        </div>
                    </div>
                </details>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><?= gettext('Multiplicação') ?></h3></div>
            <div class="card-body">
                <label class="form-label" for="celulaMae"><?= gettext('Nasceu da célula') ?></label>
                <select class="form-select" id="celulaMae" name="mae">
                    <option value=""><?= gettext('Nenhuma: é uma célula nova') ?></option>
                    <?php foreach ($origens as $id => $nome) : ?>
                        <option value="<?= (int) $id ?>" <?= $celula !== null && (int) $celula->getMaeId() === (int) $id ? 'selected' : '' ?>><?= InputUtils::escapeHTML($nome) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text"><?= gettext('Quando uma célula cresce e se divide, a nova guarda de onde veio.') ?></div>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-body">
                <label class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="noSite" value="1" id="celulaNoSite" <?= $celula?->getNoSite() ? 'checked' : '' ?>>
                    <span class="form-check-label"><?= gettext('Mostrar no site da igreja') ?></span>
                </label>
                <div class="form-text"><?= gettext('O site mostra só o nome, o bairro, o dia e o horário, e um ponto aproximado no mapa. O endereço da casa nunca aparece.') ?></div>
            </div>
        </div>
        <?php if ($celula !== null) : ?>
            <div class="card mt-3">
                <div class="card-body">
                    <label class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="ativa" value="1" id="celulaAtiva" <?= $celula->getAtiva() ? 'checked' : '' ?>>
                        <span class="form-check-label"><?= gettext('Célula ativa') ?></span>
                    </label>
                    <div class="form-text"><?= gettext('Desligue quando a célula parar de se encontrar. O histórico continua guardado.') ?></div>
                </div>
            </div>
        <?php endif; ?>
        <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary flex-fill" type="submit" id="celulaSalvar"><?= gettext('Salvar') ?></button>
            <a class="btn btn-outline-secondary" href="<?= $raiz ?>/v2/celulas<?= $celula === null ? '' : '/' . (int) $celula->getId() ?>"><?= gettext('Cancelar') ?></a>
        </div>
    </div>
</form>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-celulas.min.js') ?>"></script>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
