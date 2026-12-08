<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

$_igrejasIds = IgrejaContexto::idsAcessiveis() ?? [];
$_igrejaAtiva = IgrejaContexto::ativaId();
$_ehAdmin = $currentUser->isAdmin();

if (count($_igrejasIds) > 1 || $_ehAdmin):
    $_igrejas = IgrejaQuery::create()->filterById($_igrejasIds)->orderByOrdem()->orderById()->find();
    $_nomeAtiva = gettext('Todas as igrejas');
    foreach ($_igrejas as $_igreja) {
        if ($_igreja->getId() === $_igrejaAtiva) {
            $_nomeAtiva = $_igreja->getNome();
        }
    }
    $_voltar = $_SERVER['REQUEST_URI'] ?? '';
    ?>
<div class="nav-item dropdown me-2" id="igrejaSeletor">
  <a class="nav-link d-flex align-items-center gap-2 px-2" data-bs-toggle="dropdown" href="#" role="button"
     aria-label="<?= InputUtils::escapeAttribute(gettext('Igreja ativa')) ?>">
    <i class="fa-solid fa-church" aria-hidden="true"></i>
    <span class="d-none d-md-inline text-truncate igreja-seletor-nome"><?= InputUtils::escapeHTML($_nomeAtiva) ?></span>
    <i class="fa-solid fa-chevron-down small" aria-hidden="true"></i>
  </a>
  <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
    <h6 class="dropdown-header"><?= gettext('Ver dados de') ?></h6>
    <form method="post" action="<?= SystemURLs::getRootPath() ?>/v2/igreja-ativa">
      <?= CSRFUtils::getTokenInputField() ?>
      <input type="hidden" name="voltar" value="<?= InputUtils::escapeAttribute($_voltar) ?>">
      <?php if (count($_igrejasIds) > 1): ?>
      <button type="submit" name="igreja" value="<?= IgrejaContexto::TODAS ?>"
              class="dropdown-item<?= $_igrejaAtiva === IgrejaContexto::TODAS ? ' active' : '' ?>">
        <i class="fa-solid fa-layer-group me-2" aria-hidden="true"></i><?= gettext('Todas as igrejas') ?>
      </button>
      <?php endif; ?>
      <?php foreach ($_igrejas as $_igreja): ?>
      <button type="submit" name="igreja" value="<?= (int) $_igreja->getId() ?>"
              class="dropdown-item<?= $_igreja->getId() === $_igrejaAtiva ? ' active' : '' ?>">
        <i class="fa-solid <?= $_igreja->getTipo() === 'sede' ? 'fa-church' : 'fa-house-chimney' ?> me-2" aria-hidden="true"></i>
        <?= InputUtils::escapeHTML($_igreja->getNome()) ?>
      </button>
      <?php endforeach; ?>
    </form>
    <?php if ($_ehAdmin): ?>
    <div class="dropdown-divider"></div>
    <a class="dropdown-item" href="<?= SystemURLs::getRootPath() ?>/admin/igrejas">
      <i class="fa-solid fa-gear me-2" aria-hidden="true"></i><?= gettext('Gerenciar igrejas') ?>
    </a>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
