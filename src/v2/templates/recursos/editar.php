<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Recursos\RecursosService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var ?\ChurchCRM\model\ChurchCRM\Recurso $recurso */
/** @var string $tipo */
/** @var array<string, mixed> $dados */
/** @var list<string> $erros */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$sala = $tipo === RecursosService::SALA;
$acao = $recurso === null ? $raiz . '/v2/recursos/novo' : $raiz . '/v2/recursos/' . (int) $recurso->getId() . '/editar';
$voltar = $recurso === null ? $raiz . '/v2/recursos?tipo=' . $tipo : $raiz . '/v2/recursos/' . (int) $recurso->getId();
$enviado = $dados !== [];
$valor = static fn (string $campo, mixed $atual): string => (string) ($enviado ? ($dados[$campo] ?? '') : ($atual ?? ''));
$marcado = static fn (string $campo, bool $atual): bool => $enviado ? !empty($dados[$campo]) : $atual;
$estadoAtual = $valor('estado', $recurso?->getEstado() ?? 'bom');
$valorAtual = $recurso?->getValor() !== null ? number_format((float) $recurso->getValor(), 2, ',', '.') : null;
?>

<form method="post" action="<?= $acao ?>" id="recursosEditar">
    <?= CSRFUtils::getTokenInputField() ?>
    <input type="hidden" name="tipo" value="<?= $tipo ?>">
    <?php if ($erros !== []) : ?>
        <div class="alert alert-danger" role="alert">
            <?php foreach ($erros as $erro) : ?><div><?= InputUtils::escapeHTML($erro) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><?= $sala ? gettext('Sala') : gettext('Equipamento') ?></h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label required" for="recursoNome"><?= gettext('Nome') ?></label>
                        <input class="form-control" id="recursoNome" name="nome" maxlength="100" required value="<?= InputUtils::escapeAttribute($valor('nome', $recurso?->getNome())) ?>" placeholder="<?= $sala ? gettext('Sala 3, Auditório, Templo') : gettext('Projetor Epson, Caixa de som JBL') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="recursoDescricao"><?= gettext('Descrição') ?></label>
                        <input class="form-control" id="recursoDescricao" name="descricao" maxlength="255" value="<?= InputUtils::escapeAttribute($valor('descricao', $recurso?->getDescricao())) ?>">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="recursoCategoria"><?= gettext('Categoria') ?></label>
                            <input class="form-control" id="recursoCategoria" name="categoria" maxlength="60" value="<?= InputUtils::escapeAttribute($valor('categoria', $recurso?->getCategoria())) ?>" placeholder="<?= $sala ? gettext('Sala de aula, auditório') : gettext('Som, vídeo, cozinha') ?>">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="recursoLocal"><?= gettext('Local') ?></label>
                            <input class="form-control" id="recursoLocal" name="local" maxlength="100" value="<?= InputUtils::escapeAttribute($valor('local', $recurso?->getLocal())) ?>" placeholder="<?= gettext('Prédio anexo, 2º andar') ?>">
                        </div>
                    </div>
                    <?php if ($sala) : ?>
                        <div class="mb-3">
                            <label class="form-label" for="recursoCapacidade"><?= gettext('Lugares') ?></label>
                            <input class="form-control" type="number" min="1" max="30000" inputmode="numeric" id="recursoCapacidade" name="capacidade" value="<?= InputUtils::escapeAttribute($valor('capacidade', $recurso?->getCapacidade())) ?>">
                            <div class="form-text"><?= gettext('Avisa quando a reserva espera mais gente do que cabe.') ?></div>
                        </div>
                    <?php endif; ?>
                    <label class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="reservavel" value="1"<?= $marcado('reservavel', $recurso?->getReservavel() ?? true) ? ' checked' : '' ?>>
                        <span class="form-check-label"><?= gettext('Aceita reservas') ?></span>
                    </label>
                    <?php if (!$sala) : ?>
                        <label class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="emprestavel" value="1"<?= $marcado('emprestavel', $recurso?->getEmprestavel() ?? false) ? ' checked' : '' ?>>
                            <span class="form-check-label"><?= gettext('Pode sair emprestado') ?></span>
                        </label>
                    <?php endif; ?>
                    <div class="mt-2">
                        <label class="form-label" for="recursoFolga"><?= gettext('Folga entre reservas (minutos)') ?></label>
                        <input class="form-control" type="number" min="0" max="720" inputmode="numeric" id="recursoFolga" name="folga" value="<?= InputUtils::escapeAttribute($valor('folga', $recurso?->getFolga() ?? 0)) ?>">
                        <div class="form-text"><?= gettext('Tempo para arrumar ou limpar entre um uso e outro. Reservas mais coladas recebem um alerta.') ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><?= gettext('Patrimônio') ?></h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="recursoPatrimonio"><?= gettext('Nº de patrimônio') ?></label>
                        <input class="form-control" id="recursoPatrimonio" name="patrimonio" maxlength="40" value="<?= InputUtils::escapeAttribute($valor('patrimonio', $recurso?->getPatrimonio())) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="recursoEstado"><?= gettext('Estado de conservação') ?></label>
                        <select class="form-select" id="recursoEstado" name="estado">
                            <?php foreach (['bom' => gettext('Bom'), 'regular' => gettext('Regular'), 'ruim' => gettext('Ruim')] as $chave => $rotulo) : ?>
                                <option value="<?= $chave ?>"<?= $chave === $estadoAtual ? ' selected' : '' ?>><?= $rotulo ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <label class="form-label" for="recursoAquisicao"><?= gettext('Aquisição') ?></label>
                            <input class="form-control" type="date" id="recursoAquisicao" name="aquisicao" value="<?= InputUtils::escapeAttribute($valor('aquisicao', $recurso?->getDataAquisicao()?->format('Y-m-d'))) ?>">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="recursoValor"><?= gettext('Valor (R$)') ?></label>
                            <input class="form-control" id="recursoValor" name="valor" inputmode="decimal" value="<?= InputUtils::escapeAttribute($valor('valor', $valorAtual)) ?>" placeholder="1.250,00">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-3">
        <a class="btn btn-outline-secondary" href="<?= $voltar ?>"><?= gettext('Cancelar') ?></a>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i><?= gettext('Salvar') ?></button>
    </div>
</form>

<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
