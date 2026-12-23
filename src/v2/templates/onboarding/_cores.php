<?php

use ChurchCRM\Sara\Identidade\IdentidadeVisual;
use ChurchCRM\Utils\InputUtils;

$ajudas = [
    'primaria'   => gettext('Botões, links e faixas do painel e do site.'),
    'secundaria' => gettext('Menu do painel, chamadas e rodapé do site.'),
    'destaque'   => gettext('Item ativo do menu e sublinhados do site.'),
];
?>
<p class="text-body-secondary"><?= gettext('As cores valem no painel e no site da igreja. Cada usuário ainda pode escolher a própria cor do painel.') ?></p>
<div class="row g-3">
    <?php foreach (IdentidadeVisual::CAMPOS_DE_COR as $campo) :
        $cor = IdentidadeVisual::cor($enviado[$campo] ?? null) ?? $cores[$campo];
        ?>
    <div class="col-md-4">
        <label class="form-label" for="<?= $campo ?>"><?= InputUtils::escapeHTML(IdentidadeVisual::rotulo($campo)) ?></label>
        <input type="color" class="form-control form-control-color w-100" id="<?= $campo ?>" name="<?= $campo ?>" value="<?= InputUtils::escapeAttribute($cor) ?>" aria-describedby="<?= $campo ?>Ajuda">
        <div class="form-text" id="<?= $campo ?>Ajuda"><?= InputUtils::escapeHTML($ajudas[$campo]) ?></div>
    </div>
    <?php endforeach; ?>
</div>
<div class="form-text mt-3"><?= gettext('Nome de exibição, logo para fundo escuro e mais ajustes ficam em Admin → Identidade visual.') ?></div>
