<?php

use ChurchCRM\Utils\InputUtils;

$linhas = array_values(array_filter($cultos, static fn (array $c): bool => (int) ($c['id'] ?? 0) > 0 || trim((string) ($c['nome'] ?? '')) !== ''));
for ($i = 0; $i < $novasLinhas; $i++) {
    $linhas[] = ['id' => 0, 'nome' => '', 'dia' => 'Sunday', 'hora' => ''];
}
?>
<p class="text-body-secondary"><?= gettext('Os cultos e reuniões que se repetem toda semana. Eles viram os horários de culto do site e os tipos de evento da chamada.') ?></p>
<div class="table-responsive">
    <table class="table table-vcenter" id="onboardingCultos">
        <thead>
            <tr>
                <th><?= gettext('Nome') ?></th>
                <th><?= gettext('Dia') ?></th>
                <th><?= gettext('Horário') ?></th>
                <th class="w-1"><span class="visually-hidden"><?= gettext('Remover') ?></span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($linhas as $i => $culto) :
                $id = (int) ($culto['id'] ?? 0);
                $prefixo = 'cultos[' . $i . ']';
                $rotulo = $id > 0 ? (string) $culto['nome'] : sprintf(gettext('Novo culto %d'), $i + 1);
                ?>
            <tr data-culto="<?= $id ?>">
                <td>
                    <input type="hidden" name="<?= $prefixo ?>[id]" value="<?= $id ?>">
                    <input type="text" class="form-control" name="<?= $prefixo ?>[nome]" maxlength="100"
                           placeholder="<?= InputUtils::escapeAttribute($id > 0 ? '' : gettext('Ex.: Culto da família')) ?>"
                           aria-label="<?= InputUtils::escapeAttribute(gettext('Nome')) ?>"
                           value="<?= InputUtils::escapeAttribute((string) ($culto['nome'] ?? '')) ?>">
                </td>
                <td>
                    <select class="form-select" name="<?= $prefixo ?>[dia]" aria-label="<?= InputUtils::escapeAttribute(sprintf(gettext('Dia de %s'), $rotulo)) ?>">
                        <?php foreach ($dias as $chave => $nomeDoDia) : ?>
                        <option value="<?= $chave ?>"<?= ($culto['dia'] ?? '') === $chave ? ' selected' : '' ?>><?= InputUtils::escapeHTML($nomeDoDia) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td>
                    <input type="time" class="form-control" name="<?= $prefixo ?>[hora]" aria-label="<?= InputUtils::escapeAttribute(sprintf(gettext('Horário de %s'), $rotulo)) ?>"
                           value="<?= InputUtils::escapeAttribute((string) ($culto['hora'] ?? '')) ?>">
                </td>
                <td>
                    <?php if ($id > 0) : ?>
                    <label class="form-check mb-0 text-nowrap">
                        <input class="form-check-input" type="checkbox" name="<?= $prefixo ?>[remover]" value="1"<?= ($culto['remover'] ?? '') === '1' ? ' checked' : '' ?>>
                        <span class="form-check-label"><?= gettext('Remover') ?></span>
                    </label>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="form-text"><?= gettext('Precisa de mais linhas? Salve e volte a este passo. Eventos mensais ou anuais ficam em Eventos → Tipos de evento.') ?></div>
