<?php

use ChurchCRM\Utils\InputUtils;

/** Seletor "Equipe" das telas de células e visitantes. Usa $equipes e $equipePedida da tela. */
if (!empty($equipes)) : ?>
<form method="get" class="row g-2 align-items-end mb-3">
  <?php foreach ($_GET as $chave => $valor) : if ($chave === 'equipe' || !is_scalar($valor)) { continue; } ?>
    <input type="hidden" name="<?= InputUtils::escapeAttribute((string) $chave) ?>" value="<?= InputUtils::escapeAttribute((string) $valor) ?>">
  <?php endforeach; ?>
  <div class="col-12 col-sm-6 col-lg-4">
    <label class="form-label" for="filtroEquipe"><?= gettext('Equipe') ?></label>
    <select class="form-select" id="filtroEquipe" name="equipe">
      <option value=""><?= gettext('Todas as equipes') ?></option>
      <?php foreach ($equipes as $eq) : ?>
        <option value="<?= (int) $eq['lider'] ?>"<?= (int) $equipePedida === (int) $eq['lider'] ? ' selected' : '' ?>><?= InputUtils::escapeHTML($eq['nome']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-auto"><button class="btn btn-primary" type="submit"><?= gettext('Filtrar') ?></button></div>
</form>
<?php endif;
