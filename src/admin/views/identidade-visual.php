<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Identidade\IdentidadeVisual;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

include SystemURLs::getDocumentRoot() . '/Include/Header.php';

$ajudas = [
    'primaria'   => gettext('Botões, links e faixas do painel e do site.'),
    'secundaria' => gettext('Fundo do menu do painel, chamadas e rodapé do site. Vazia segue a primária.'),
    'destaque'   => gettext('Item ativo do menu e sublinhados do site. Vazia segue a primária.'),
];
$nomeDeExibicao = $valores['nomeExibicao'] !== '' ? $valores['nomeExibicao'] : ($nomeDaIgreja !== '' ? $nomeDaIgreja : 'Emauz');
?>

<?php if ($erros !== []): ?>
<div class="alert alert-danger" role="alert">
  <ul class="mb-0">
    <?php foreach ($erros as $erro): ?>
    <li><?= InputUtils::escapeHTML($erro) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<form method="post" action="<?= $sRootPath ?>/admin/identidade-visual" enctype="multipart/form-data" id="identidadeForm"
      data-primaria-padrao="<?= IdentidadeVisual::PRIMARIA_PADRAO ?>">
  <?= CSRFUtils::getTokenInputField() ?>
  <div class="row row-cards">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-header"><h3 class="card-title"><?= gettext('Nome e logo') ?></h3></div>
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label" for="nomeExibicao"><?= gettext('Nome de exibição') ?></label>
            <input type="text" class="form-control" id="nomeExibicao" name="nomeExibicao" maxlength="100"
                   placeholder="<?= InputUtils::escapeAttribute($nomeDaIgreja) ?>"
                   value="<?= InputUtils::escapeAttribute($valores['nomeExibicao']) ?>">
            <div class="form-text"><?= gettext('Aparece no topo do painel e do site quando não há logo, no rodapé do site e no aplicativo do membro. Vazio usa o nome cadastrado da igreja.') ?></div>
          </div>
          <div>
            <span class="form-label"><?= gettext('Logo') ?></span>
            <div class="sara-iv-logo-caixa mb-2">
              <img src="<?= InputUtils::escapeAttribute((string) $logo) ?>" alt="<?= InputUtils::escapeAttribute(gettext('Logo atual')) ?>" class="sara-iv-logo<?= $logo === null ? ' d-none' : '' ?>" id="identidadeLogoAtual">
              <span class="text-body-secondary small<?= $logo === null ? '' : ' d-none' ?>" id="identidadeSemLogo"><?= gettext('Sem logo: o topo mostra o nome de exibição.') ?></span>
            </div>
            <input type="file" class="form-control" id="logo" name="logo" accept="image/png,image/jpeg,image/gif,image/webp" aria-describedby="logoAjuda">
            <div class="form-text" id="logoAjuda"><?= InputUtils::escapeHTML(sprintf(gettext('PNG com fundo transparente, mais largo que alto (até 1200×400; maiores são reduzidas). Limite do servidor: %s.'), $limiteDeEnvio)) ?></div>
            <?php if ($temLogo): ?>
            <label class="form-check mt-2">
              <input class="form-check-input" type="checkbox" name="removerLogo" value="1" id="removerLogo">
              <span class="form-check-label"><?= gettext('Remover a logo atual') ?></span>
            </label>
            <?php endif; ?>
          </div>
          <div class="mt-4">
            <span class="form-label"><?= gettext('Logo para fundo escuro') ?></span>
            <div class="sara-iv-logo-caixa sara-iv-logo-caixa-escura mb-2">
              <img src="<?= InputUtils::escapeAttribute((string) $logoEscura) ?>" alt="<?= InputUtils::escapeAttribute(gettext('Logo atual para fundo escuro')) ?>" class="sara-iv-logo<?= $logoEscura === null ? ' d-none' : '' ?>" id="identidadeLogoEscuraAtual">
              <span class="small<?= $logoEscura === null ? '' : ' d-none' ?>" id="identidadeSemLogoEscura"><?= gettext('Sem esta versão: o tema escuro usa a logo normal.') ?></span>
            </div>
            <input type="file" class="form-control" id="logoEscura" name="logoEscura" accept="image/png,image/jpeg,image/gif,image/webp" aria-describedby="logoEscuraAjuda">
            <div class="form-text" id="logoEscuraAjuda"><?= gettext('A mesma logo em cores claras, para o painel no tema escuro. Mesmo formato e tamanho da logo normal.') ?></div>
            <?php if ($logoEscura !== null): ?>
            <label class="form-check mt-2">
              <input class="form-check-input" type="checkbox" name="removerLogoEscura" value="1" id="removerLogoEscura">
              <span class="form-check-label"><?= gettext('Remover a logo para fundo escuro') ?></span>
            </label>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="card mt-3">
        <div class="card-header"><h3 class="card-title"><?= gettext('Cores') ?></h3></div>
        <div class="card-body">
          <?php foreach (IdentidadeVisual::CAMPOS_DE_COR as $campo): ?>
          <div class="mb-3">
            <label class="form-label" for="<?= $campo ?>"><?= InputUtils::escapeHTML(IdentidadeVisual::rotulo($campo)) ?></label>
            <div class="input-group">
              <input type="color" class="form-control form-control-color sara-iv-cor" data-seletor-de="<?= $campo ?>"
                     value="<?= InputUtils::escapeAttribute($valores[$campo] !== '' ? $valores[$campo] : IdentidadeVisual::PRIMARIA_PADRAO) ?>"
                     aria-label="<?= InputUtils::escapeAttribute(sprintf(gettext('Escolher a %s'), mb_strtolower(IdentidadeVisual::rotulo($campo)))) ?>">
              <input type="text" class="form-control font-monospace" id="<?= $campo ?>" name="<?= $campo ?>" maxlength="7"
                     placeholder="<?= InputUtils::escapeAttribute(gettext('Padrão')) ?>" autocomplete="off" spellcheck="false"
                     value="<?= InputUtils::escapeAttribute($valores[$campo]) ?>" aria-describedby="<?= $campo ?>Ajuda">
              <button type="button" class="btn" data-limpar="<?= $campo ?>"><?= gettext('Padrão') ?></button>
            </div>
            <div class="form-text" id="<?= $campo ?>Ajuda"><?= InputUtils::escapeHTML($ajudas[$campo]) ?></div>
          </div>
          <?php endforeach; ?>
          <div class="form-text"><?= gettext('No painel, quem escolheu uma cor na própria conta continua vendo a sua cor primária.') ?></div>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card sara-iv-previa-cartao">
        <div class="card-header"><h3 class="card-title"><?= gettext('Pré-visualização') ?></h3></div>
        <div class="card-body sara-iv-previa" id="identidadePrevia">
          <p class="text-body-secondary small mb-2"><?= gettext('Painel') ?></p>
          <div class="sara-iv-painel mb-4" aria-hidden="true">
            <div class="sara-iv-menu">
              <span class="sara-iv-marca" data-previa-nome><?= InputUtils::escapeHTML($nomeDeExibicao) ?></span>
              <span class="sara-iv-menu-item"><?= gettext('Pessoas') ?></span>
              <span class="sara-iv-menu-item sara-iv-ativo"><?= gettext('Células') ?></span>
              <span class="sara-iv-menu-item"><?= gettext('Eventos') ?></span>
            </div>
            <div class="sara-iv-conteudo">
              <span class="sara-iv-titulo"><?= gettext('Membros') ?></span>
              <span class="sara-iv-link"><?= gettext('Ver a ficha') ?></span>
              <span class="sara-iv-botao"><?= gettext('Salvar') ?></span>
            </div>
          </div>
          <p class="text-body-secondary small mb-2"><?= gettext('Site') ?></p>
          <div class="sara-iv-site" aria-hidden="true">
            <div class="sara-iv-site-topo">
              <img src="<?= InputUtils::escapeAttribute((string) $logo) ?>" alt="" class="sara-iv-site-logo<?= $logo === null ? ' d-none' : '' ?>" data-previa-logo>
              <span class="sara-iv-site-nome<?= $logo === null ? '' : ' d-none' ?>" data-previa-nome><?= InputUtils::escapeHTML($nomeDeExibicao) ?></span>
              <span class="sara-iv-site-menu"><?= gettext('Cultos') ?></span>
            </div>
            <div class="sara-iv-site-faixa"><?= gettext('Bem-vindo à nossa igreja') ?></div>
            <div class="sara-iv-site-chamada">
              <span><?= gettext('Venha nos visitar') ?></span>
              <span class="sara-iv-site-botao"><?= gettext('Como chegar') ?></span>
            </div>
            <div class="sara-iv-site-rodape" data-previa-nome><?= InputUtils::escapeHTML($nomeDeExibicao) ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="d-flex gap-2 mt-3">
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= gettext('Salvar') ?></button>
    <a class="btn" href="<?= $sRootPath ?>/" target="_blank" rel="noopener"><?= gettext('Ver o site') ?></a>
  </div>
</form>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-identidade-visual.min.js') ?>"></script>

<?php include SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
