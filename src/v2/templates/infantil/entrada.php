<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Infantil\CheckinInfantilService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Event $evento */
/** @var ?\ChurchCRM\model\ChurchCRM\Family $familia */
/** @var list<array{pessoa: \ChurchCRM\model\ChurchCRM\Person, ficha: ?\ChurchCRM\model\ChurchCRM\FichaDaCrianca, sala: ?int, naSala: bool}> $criancas */
/** @var list<\ChurchCRM\model\ChurchCRM\Person> $adultos */
/** @var array<int, string> $salas */
/** @var array<string, mixed> $dados */
/** @var ?string $erro */
/** @var bool $podeEditarFicha */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$base = $raiz . '/v2/infantil/' . (int) $evento->getId();
$enviado = $dados !== [];
$escolhidas = array_map('intval', (array) ($dados['criancas'] ?? []));
$responsavel = (int) ($dados['responsavel'] ?? ($adultos === [] ? 0 : $adultos[0]->getId()));
$campo = static fn (string $nome): string => InputUtils::escapeAttribute((string) ($dados[$nome] ?? ''));
$opcoesDeSala = static function (?int $escolhida) use ($salas): string {
    $html = '<option value="">' . gettext('Sem sala') . '</option>';
    foreach ($salas as $id => $nome) {
        $html .= '<option value="' . (int) $id . '"' . ($escolhida === (int) $id ? ' selected' : '') . '>' . InputUtils::escapeHTML($nome) . '</option>';
    }

    return $html;
};
$voltarDaFicha = $familia === null ? '' : '/v2/infantil/' . (int) $evento->getId() . '/familia/' . (int) $familia->getId();
?>

<form method="post" action="<?= $base ?>/entrada" id="infantilEntrada" autocomplete="off">
    <?= CSRFUtils::getTokenInputField() ?>
    <?php if ($familia !== null) : ?><input type="hidden" name="familia" value="<?= (int) $familia->getId() ?>"><?php endif; ?>
    <?php if ($erro !== null) : ?>
        <div class="alert alert-danger" role="alert"><?= InputUtils::escapeHTML($erro) ?></div>
    <?php endif; ?>

    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title"><?= $familia === null ? gettext('Criança') : gettext('Quem vai para a sala') ?></h3></div>
        <?php if ($familia !== null) : ?>
            <?php if ($criancas === []) : ?>
                <div class="card-body text-body-secondary"><?= sprintf(gettext('Nenhuma criança de até %d anos nesta família.'), CheckinInfantilService::IDADE_MAXIMA) ?></div>
            <?php else : ?>
                <div class="list-group list-group-flush" id="infantilCriancas">
                    <?php foreach ($criancas as $c) :
                        $p = $c['pessoa'];
                        $id = (int) $p->getId();
                        $marcada = $enviado ? in_array($id, $escolhidas, true) : !$c['naSala'];
                        $salaEscolhida = $enviado ? ((int) ($dados['sala'][$id] ?? 0) ?: null) : $c['sala'];
                        $idade = $p->getNumericAge();
                        ?>
                        <div class="list-group-item">
                            <div class="row g-2 align-items-center">
                                <div class="col-12 col-md-6">
                                    <label class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="criancas[]" value="<?= $id ?>"<?= $marcada && !$c['naSala'] ? ' checked' : '' ?><?= $c['naSala'] ? ' disabled' : '' ?>>
                                        <span class="form-check-label fw-medium"><?= InputUtils::escapeHTML($p->getFullName()) ?></span>
                                        <?php if ($idade !== null) : ?><span class="text-body-secondary small ms-1"><?= sprintf(ngettext('%d ano', '%d anos', $idade), $idade) ?></span><?php endif; ?>
                                        <?php if ($c['naSala']) : ?><span class="badge bg-green-lt ms-1"><?= gettext('Já está na sala') ?></span><?php endif; ?>
                                    </label>
                                    <div class="small ms-4">
                                        <?php if ($c['ficha']?->getAlergias()) : ?>
                                            <span class="text-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i><?= InputUtils::escapeHTML((string) $c['ficha']->getAlergias()) ?></span>
                                        <?php elseif ($c['ficha'] === null) : ?>
                                            <span class="text-body-secondary"><?= gettext('Sem ficha de cuidados') ?></span>
                                        <?php else : ?>
                                            <span class="text-body-secondary"><?= gettext('Sem alergias informadas') ?></span>
                                        <?php endif; ?>
                                        <?php if ($podeEditarFicha) : ?>
                                            · <a href="<?= $raiz ?>/v2/infantil/ficha/<?= $id ?>?voltar=<?= rawurlencode($voltarDaFicha) ?>"><?= $c['ficha'] === null ? gettext('Preencher ficha') : gettext('Editar ficha') ?></a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <select class="form-select" name="sala[<?= $id ?>]" aria-label="<?= InputUtils::escapeAttribute(sprintf(gettext('Sala de %s'), $p->getFirstName())) ?>"<?= $c['naSala'] ? ' disabled' : '' ?>><?= $opcoesDeSala($salaEscolhida) ?></select>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else : ?>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label required" for="infantilNome"><?= gettext('Nome da criança') ?></label>
                        <input class="form-control" id="infantilNome" name="nome" maxlength="100" required value="<?= $campo('nome') ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="infantilSala"><?= gettext('Sala') ?></label>
                        <select class="form-select" id="infantilSala" name="salaVisitante"><?= $opcoesDeSala(((int) ($dados['salaVisitante'] ?? 0)) ?: null) ?></select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="infantilAlergias"><?= gettext('Alergias') ?> <span class="text-body-secondary"><?= gettext('opcional') ?></span></label>
                        <input class="form-control" id="infantilAlergias" name="alergias" maxlength="500" value="<?= $campo('alergias') ?>" placeholder="<?= gettext('Amendoim, lactose, dipirona…') ?>">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="infantilCuidados"><?= gettext('Cuidados') ?> <span class="text-body-secondary"><?= gettext('opcional') ?></span></label>
                        <input class="form-control" id="infantilCuidados" name="cuidados" maxlength="500" value="<?= $campo('cuidados') ?>" placeholder="<?= gettext('Usa fralda, toma remédio às 19h…') ?>">
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title"><?= gettext('Quem está deixando') ?></h3></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <?php if ($adultos !== []) : ?>
                        <div class="list-group" id="infantilResponsaveis">
                            <?php foreach ($adultos as $adulto) : ?>
                                <label class="list-group-item d-flex gap-2 align-items-center">
                                    <input class="form-check-input m-0" type="radio" name="responsavel" value="<?= (int) $adulto->getId() ?>"<?= $responsavel === (int) $adulto->getId() ? ' checked' : '' ?>>
                                    <span><?= InputUtils::escapeHTML($adulto->getFullName()) ?><span class="d-block small text-body-secondary"><?= InputUtils::escapeHTML($adulto->getBestPhone()) ?></span></span>
                                </label>
                            <?php endforeach; ?>
                            <label class="list-group-item d-flex gap-2 align-items-center">
                                <input class="form-check-input m-0" type="radio" name="responsavel" value="0"<?= $responsavel === 0 ? ' checked' : '' ?>>
                                <span><?= gettext('Outra pessoa') ?></span>
                            </label>
                        </div>
                    <?php else : ?>
                        <input type="hidden" name="responsavel" value="0">
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-6">
                    <div class="mb-3" id="infantilOutro">
                        <label class="form-label" for="infantilOutroResponsavel"><?= gettext('Nome de quem está deixando') ?></label>
                        <input class="form-control" id="infantilOutroResponsavel" name="outroResponsavel" maxlength="100" value="<?= $campo('outroResponsavel') ?>">
                    </div>
                    <label class="form-label" for="infantilTelefone"><?= gettext('Telefone para chamar durante o culto') ?></label>
                    <input class="form-control" id="infantilTelefone" name="telefone" type="tel" maxlength="30" value="<?= $campo('telefone') ?>" placeholder="<?= gettext('Em branco: o celular cadastrado') ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body d-flex flex-wrap gap-2 justify-content-end">
            <a class="btn btn-link" href="<?= $base ?>"><?= gettext('Voltar') ?></a>
            <button class="btn btn-success" type="submit"<?= $familia !== null && $criancas === [] ? ' disabled' : '' ?>><i class="fa-solid fa-print me-1"></i><?= gettext('Fazer a entrada e imprimir etiquetas') ?></button>
        </div>
    </div>
</form>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-infantil.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
