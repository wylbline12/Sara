<?php

use ChurchCRM\Utils\InputUtils;

$linhas = array_values(array_filter($pastores, static fn (array $p): bool => (int) ($p['id'] ?? 0) > 0 || trim((string) ($p['nome'] ?? '')) !== ''));
for ($i = 0; $i < $novasLinhasPastor; $i++) {
    $linhas[] = ['id' => 0, 'funcao' => count($linhas) === 1 ? 'pastora' : 'pastor', 'nome' => '', 'sobrenome' => '', 'email' => '', 'celular' => ''];
}
$escapar = static fn (mixed $v): string => InputUtils::escapeAttribute((string) $v);
?>
<p class="text-body-secondary"><?= gettext('Quem lidera a igreja: pastor, pastora e quantos mais precisar. O primeiro da lista é o pastor titular. Todos entram no cadastro de pessoas.') ?></p>
<div class="table-responsive">
    <table class="table table-vcenter" id="onboardingPastores">
        <thead>
            <tr>
                <th><?= gettext('Função') ?></th>
                <th><?= gettext('Nome') ?></th>
                <th><?= gettext('Sobrenome') ?></th>
                <th><?= gettext('E-mail') ?></th>
                <th><?= gettext('Celular') ?></th>
                <th class="w-1"><span class="visually-hidden"><?= gettext('Remover') ?></span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($linhas as $i => $p) :
                $id = (int) ($p['id'] ?? 0);
                $prefixo = 'pastores[' . $i . ']';
                $rotulo = $id > 0 ? trim((string) $p['nome'] . ' ' . (string) $p['sobrenome']) : sprintf(gettext('Pastor %d'), $i + 1);
                ?>
            <tr data-pastor="<?= $id ?>">
                <td>
                    <input type="hidden" name="<?= $prefixo ?>[id]" value="<?= $id ?>">
                    <select class="form-select" name="<?= $prefixo ?>[funcao]" aria-label="<?= $escapar(sprintf(gettext('Função de %s'), $rotulo)) ?>">
                        <?php foreach ($funcoes as $chave => $nomeDaFuncao) : ?>
                        <option value="<?= $chave ?>"<?= ($p['funcao'] ?? 'pastor') === $chave ? ' selected' : '' ?>><?= InputUtils::escapeHTML($nomeDaFuncao) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td><input type="text" class="form-control" name="<?= $prefixo ?>[nome]" maxlength="50" autocomplete="off" aria-label="<?= $escapar(sprintf(gettext('Nome de %s'), $rotulo)) ?>" value="<?= $escapar($p['nome'] ?? '') ?>"></td>
                <td><input type="text" class="form-control" name="<?= $prefixo ?>[sobrenome]" maxlength="50" autocomplete="off" aria-label="<?= $escapar(sprintf(gettext('Sobrenome de %s'), $rotulo)) ?>" value="<?= $escapar($p['sobrenome'] ?? '') ?>"></td>
                <td><input type="email" class="form-control" name="<?= $prefixo ?>[email]" maxlength="100" autocomplete="off" aria-label="<?= $escapar(sprintf(gettext('E-mail de %s'), $rotulo)) ?>" value="<?= $escapar($p['email'] ?? '') ?>"></td>
                <td><input type="tel" class="form-control" name="<?= $prefixo ?>[celular]" maxlength="30" autocomplete="off" aria-label="<?= $escapar(sprintf(gettext('Celular de %s'), $rotulo)) ?>" value="<?= $escapar($p['celular'] ?? '') ?>"></td>
                <td>
                    <?php if ($id > 0) : ?>
                    <label class="form-check mb-0 text-nowrap">
                        <input class="form-check-input" type="checkbox" name="<?= $prefixo ?>[remover]" value="1"<?= ($p['remover'] ?? '') === '1' ? ' checked' : '' ?>>
                        <span class="form-check-label"><?= gettext('Tirar da lista') ?></span>
                    </label>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="form-text"><?= gettext('Precisa de mais linhas? Salve e volte a este passo. Tirar da lista não apaga a pessoa do cadastro. Para ele ou ela entrar no sistema, crie o acesso depois em Acessos.') ?></div>
