<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Brasil\Telefone;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
$raiz = SystemURLs::getRootPath();
$situacoes = ['pendente' => [gettext('Aguardando o cliente autorizar'), 'warning'], 'ativa' => [gettext('Ativa'), 'success'], 'suspensa' => [gettext('Suspensa'), 'danger'], 'cancelada' => [gettext('Cancelada'), 'secondary'], 'bloqueada' => [gettext('Bloqueada'), 'dark']];
$prazos = [
    'em-dia' => [gettext('Em dia'), 'success'],
    'vencendo' => [gettext('Vence em até 15 dias'), 'warning'],
    'vencida' => [gettext('Vencida'), 'danger'],
    'sem-pagamento' => [gettext('Nada pago ainda'), 'secondary'],
    'bloqueada' => [gettext('Bloqueadas'), 'dark'],
];
$formas = ['mercadopago' => gettext('Mercado Pago'), 'manual' => gettext('Manual')];
$filtros = [
    '' => [gettext('Todas'), $total],
    'ativa' => [gettext('Ativas'), $contagem['ativa']],
    'vencendo' => [gettext('Vencendo'), $contagem['vencendo']],
    'expirada' => [gettext('Expiradas'), $contagem['expirada']],
    'suspensa' => [gettext('Suspensas'), $contagem['suspensa']],
    'pendente' => [gettext('Pendentes'), $contagem['pendente']],
];
$dataBr = static fn (?string $iso): string => $iso ? (new \DateTimeImmutable($iso))->format('d/m/Y') : '';
?>
<div class="row row-cards mb-3" id="resumoDasLicencas">
  <?php foreach ($prazos as $chave => [$rotulo, $cor]) : ?>
    <div class="col-6 col-md">
      <div class="card card-sm">
        <div class="card-body">
          <div class="subheader"><?= InputUtils::escapeHTML($rotulo) ?></div>
          <div class="h2 mb-0 text-<?= $cor ?>"><?= (int) ($resumo[$chave] ?? 0) ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row row-cards">
  <div class="col-lg-8">
    <div class="card" id="assinaturas">
      <div class="card-header flex-wrap gap-2">
        <h3 class="card-title me-auto"><?= gettext('Clientes') ?></h3>
        <form method="get" action="<?= $raiz ?>/v2/assinaturas" class="d-flex gap-2" role="search">
          <?php if ($filtro !== '') : ?><input type="hidden" name="ver" value="<?= InputUtils::escapeAttribute($filtro) ?>"><?php endif; ?>
          <input class="form-control form-control-sm" type="search" name="busca" id="buscaCliente" value="<?= InputUtils::escapeAttribute($busca) ?>" placeholder="<?= InputUtils::escapeAttribute(gettext('Igreja, responsável, e-mail ou endereço')) ?>" aria-label="<?= InputUtils::escapeAttribute(gettext('Buscar cliente')) ?>">
          <button class="btn btn-sm btn-outline-secondary" type="submit"><?= gettext('Buscar') ?></button>
        </form>
      </div>
      <div class="card-body border-bottom py-2">
        <ul class="nav nav-pills flex-wrap gap-1" id="filtroDasLicencas">
          <?php foreach ($filtros as $chave => [$rotulo, $qtd]) : $params = array_filter(['ver' => $chave, 'busca' => $busca], static fn ($v): bool => $v !== ''); ?>
            <li class="nav-item">
              <a class="nav-link py-1 px-2<?= $filtro === $chave ? ' active' : '' ?>" href="<?= $raiz ?>/v2/assinaturas<?= $params !== [] ? '?' . InputUtils::escapeAttribute(http_build_query($params)) : '' ?>"<?= $filtro === $chave ? ' aria-current="page"' : '' ?>><?= InputUtils::escapeHTML($rotulo) ?> <span class="badge bg-secondary-lt ms-1"><?= (int) $qtd ?></span></a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php if ($linhas === []) : ?>
        <div class="card-body text-secondary"><?= $total === 0 ? gettext('Nenhuma licença ainda.') : gettext('Nenhum cliente neste filtro.') ?></div>
      <?php endif; ?>
      <?php foreach ($linhas as $l) : $a = $l['assinatura']; $id = (int) $a->getId(); [$rotulo, $cor] = $situacoes[$a->getSituacao()] ?? [$a->getSituacao(), 'secondary']; [$rotuloPrazo, $corPrazo] = $prazos[$l['prazo']] ?? ['', 'secondary']; ?>
        <div class="card-body border-top">
          <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
              <strong><?= InputUtils::escapeHTML((string) $a->getCliente()) ?></strong>
              <span class="text-secondary"> · <?= InputUtils::escapeHTML(ucfirst((string) $a->getPlano())) ?> · R$ <?= InputUtils::escapeHTML(number_format((float) $a->getValor(), 2, ',', '.')) ?> · <?= InputUtils::escapeHTML($formas[$a->getForma()] ?? (string) $a->getForma()) ?></span>
              <?php if ($a->getResponsavel() || $a->getTelefone()) : ?>
                <div>
                  <?= InputUtils::escapeHTML((string) $a->getResponsavel()) ?>
                  <?php if ($a->getTelefone()) : ?>
                    <?= $a->getResponsavel() ? ' · ' : '' ?><a href="https://wa.me/<?= InputUtils::escapeAttribute((string) $a->getTelefone()) ?>" target="_blank" rel="noopener"><?= InputUtils::escapeHTML(Telefone::formatar((string) $a->getTelefone())) ?></a>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
              <div class="text-secondary"><?= InputUtils::escapeHTML((string) $a->getEmail()) ?><?= $a->getDominio() ? ' · ' . InputUtils::escapeHTML((string) $a->getDominio()) : '' ?></div>
              <?php if ($a->getObservacao()) : ?><div class="text-secondary small"><?= InputUtils::escapeHTML((string) $a->getObservacao()) ?></div><?php endif; ?>
            </div>
            <div class="text-end">
              <span class="badge bg-<?= $cor ?>-lt"><?= InputUtils::escapeHTML($rotulo) ?></span>
              <?php if ($l['prazo'] !== 'bloqueada') : ?><span class="badge bg-<?= $corPrazo ?>-lt"><?= InputUtils::escapeHTML($rotuloPrazo) ?></span><?php endif; ?>
              <div class="text-secondary"><?= $a->getPagaAte('Y-m-d') ? gettext('Pago até') . ' ' . InputUtils::escapeHTML($a->getPagaAte('d/m/Y')) : gettext('Nada pago ainda') ?></div>
              <?php if ($a->getAtivadaEm('Y-m-d')) : ?><div class="text-secondary small"><?= gettext('Ativada em') ?> <?= InputUtils::escapeHTML($a->getAtivadaEm('d/m/Y')) ?></div><?php endif; ?>
              <?php if ($l['expira'] !== null && $l['prazo'] !== 'bloqueada') : ?><div class="text-secondary small"><?= gettext('Licença vale até') ?> <?= InputUtils::escapeHTML($dataBr($l['expira'])) ?></div><?php endif; ?>
            </div>
          </div>
          <?php if ($a->getLink() && $a->getSituacao() === 'pendente') : ?>
            <label class="form-label mt-2" for="link<?= $id ?>"><?= gettext('Link para o cliente autorizar a cobrança') ?></label>
            <input class="form-control" id="link<?= $id ?>" readonly value="<?= InputUtils::escapeAttribute((string) $a->getLink()) ?>">
          <?php endif; ?>
          <?php if ($l['licenca'] !== null) : ?>
            <label class="form-label mt-2" for="lic<?= $id ?>"><?= gettext('Licença atual (cole na tela Licença e plano do cliente)') ?></label>
            <textarea class="form-control font-monospace" id="lic<?= $id ?>" rows="3" readonly><?= InputUtils::escapeHTML($l['licenca']) ?></textarea>
          <?php elseif ($l['erro'] !== '') : ?>
            <div class="form-text text-danger"><?= InputUtils::escapeHTML($l['erro']) ?></div>
          <?php endif; ?>
          <div class="d-flex flex-wrap gap-2 mt-2 align-items-end">
            <form method="post" class="d-flex gap-2 align-items-end" action="<?= $raiz ?>/v2/assinaturas/<?= $id ?>/renovar">
              <?= CSRFUtils::getTokenInputField() ?>
              <div>
                <label class="form-label small mb-1" for="pagaAte<?= $id ?>"><?= gettext('Pago até') ?></label>
                <input class="form-control form-control-sm" type="date" id="pagaAte<?= $id ?>" name="pagaAte" value="<?= InputUtils::escapeAttribute((string) $a->getPagaAte('Y-m-d')) ?>" required>
              </div>
              <button class="btn btn-sm btn-outline-primary" type="submit"><?= gettext('Renovar') ?></button>
            </form>
            <form method="post" action="<?= $raiz ?>/v2/assinaturas/<?= $id ?>/bloquear">
              <?= CSRFUtils::getTokenInputField() ?>
              <?php if ($a->getSituacao() === 'bloqueada') : ?>
                <input type="hidden" name="bloquear" value="0">
                <button class="btn btn-sm btn-outline-success" type="submit"><?= gettext('Desbloquear') ?></button>
              <?php else : ?>
                <input type="hidden" name="bloquear" value="1">
                <button class="btn btn-sm btn-outline-danger" type="submit"><?= gettext('Bloquear') ?></button>
              <?php endif; ?>
            </form>
            <?php if ($a->getMpId() !== null) : ?>
              <form method="post" action="<?= $raiz ?>/v2/assinaturas/<?= $id ?>/conferir">
                <?= CSRFUtils::getTokenInputField() ?>
                <button class="btn btn-sm btn-outline-secondary" type="submit"><?= gettext('Conferir no Mercado Pago') ?></button>
              </form>
            <?php endif; ?>
            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#editar<?= $id ?>" aria-expanded="false" aria-controls="editar<?= $id ?>"><?= gettext('Editar dados') ?></button>
          </div>
          <form method="post" action="<?= $raiz ?>/v2/assinaturas/<?= $id ?>/editar" class="collapse mt-3" id="editar<?= $id ?>">
            <?= CSRFUtils::getTokenInputField() ?>
            <div class="row g-2">
              <div class="col-md-6"><label class="form-label required" for="eCliente<?= $id ?>"><?= gettext('Cliente (igreja)') ?></label><input class="form-control" id="eCliente<?= $id ?>" name="cliente" maxlength="150" required value="<?= InputUtils::escapeAttribute((string) $a->getCliente()) ?>"></div>
              <div class="col-md-6"><label class="form-label" for="eResponsavel<?= $id ?>"><?= gettext('Responsável') ?></label><input class="form-control" id="eResponsavel<?= $id ?>" name="responsavel" maxlength="100" value="<?= InputUtils::escapeAttribute((string) $a->getResponsavel()) ?>"></div>
              <div class="col-md-6"><label class="form-label required" for="eEmail<?= $id ?>"><?= gettext('E-mail do responsável') ?></label><input class="form-control" type="email" id="eEmail<?= $id ?>" name="email" maxlength="100" required value="<?= InputUtils::escapeAttribute((string) $a->getEmail()) ?>"></div>
              <div class="col-md-6"><label class="form-label" for="eTelefone<?= $id ?>"><?= gettext('Telefone ou WhatsApp') ?></label><input class="form-control" id="eTelefone<?= $id ?>" name="telefone" maxlength="20" inputmode="tel" value="<?= InputUtils::escapeAttribute($a->getTelefone() ? Telefone::formatar((string) $a->getTelefone()) : '') ?>"></div>
              <div class="col-md-4">
                <label class="form-label required" for="ePlano<?= $id ?>"><?= gettext('Plano') ?></label>
                <select class="form-select" id="ePlano<?= $id ?>" name="plano">
                  <?php foreach ($planos as $p) : ?><option value="<?= InputUtils::escapeAttribute($p) ?>"<?= $p === $a->getPlano() ? ' selected' : '' ?>><?= InputUtils::escapeHTML(ucfirst($p)) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4"><label class="form-label required" for="eValor<?= $id ?>"><?= gettext('Valor mensal (R$)') ?></label><input class="form-control" id="eValor<?= $id ?>" name="valor" inputmode="decimal" required value="<?= InputUtils::escapeAttribute(number_format((float) $a->getValor(), 2, ',', '')) ?>"<?= $a->getForma() !== 'manual' ? ' readonly aria-describedby="eValorAjuda' . $id . '"' : '' ?>><?php if ($a->getForma() !== 'manual') : ?><div class="form-text" id="eValorAjuda<?= $id ?>"><?= gettext('O valor da assinatura muda no Mercado Pago.') ?></div><?php endif; ?></div>
              <div class="col-md-4"><label class="form-label" for="eDominio<?= $id ?>"><?= gettext('Endereço do sistema do cliente') ?></label><input class="form-control" id="eDominio<?= $id ?>" name="dominio" maxlength="190" value="<?= InputUtils::escapeAttribute((string) $a->getDominio()) ?>"></div>
              <div class="col-12"><label class="form-label" for="eObservacao<?= $id ?>"><?= gettext('Observação') ?></label><input class="form-control" id="eObservacao<?= $id ?>" name="observacao" maxlength="255" value="<?= InputUtils::escapeAttribute((string) $a->getObservacao()) ?>"></div>
            </div>
            <button class="btn btn-sm btn-primary mt-2" type="submit"><?= gettext('Salvar dados') ?></button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card mt-3" id="interessados">
      <div class="card-header"><h3 class="card-title"><?= gettext('Pedidos de contato do site do produto') ?></h3></div>
      <?php if (count($interessados) === 0) : ?>
        <div class="card-body text-secondary"><?= $dominioDoProduto === '' ? gettext('Informe o endereço do site do produto nos ajustes para receber pedidos de contato.') : gettext('Nenhum pedido de contato ainda.') ?></div>
      <?php endif; ?>
      <?php foreach ($interessados as $i) : ?>
        <div class="card-body border-top<?= $i->getAtendido() ? ' text-secondary' : '' ?>">
          <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
              <strong><?= InputUtils::escapeHTML((string) $i->getNome()) ?></strong> · <?= InputUtils::escapeHTML((string) $i->getIgreja()) ?><?= $i->getCidade() ? ' · ' . InputUtils::escapeHTML((string) $i->getCidade()) : '' ?>
              <div><?= InputUtils::escapeHTML(trim($i->getTelefone() . ' ' . $i->getEmail())) ?></div>
              <?php if ($i->getMensagem()) : ?><div class="text-secondary small"><?= nl2br(InputUtils::escapeHTML((string) $i->getMensagem())) ?></div><?php endif; ?>
            </div>
            <div class="text-end">
              <div class="text-secondary small"><?= InputUtils::escapeHTML((string) $i->getCriadoEm('d/m/Y H:i')) ?></div>
              <?php if ($i->getAtendido()) : ?>
                <span class="badge bg-success-lt"><?= gettext('Atendido') ?></span>
              <?php else : ?>
                <form method="post" action="<?= $raiz ?>/v2/assinaturas/interessados/<?= (int) $i->getId() ?>/atendido">
                  <?= CSRFUtils::getTokenInputField() ?>
                  <button class="btn btn-sm btn-outline-primary" type="submit"><?= gettext('Marcar como atendido') ?></button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card" id="novaLicencaManual">
      <div class="card-header"><h3 class="card-title"><?= gettext('Nova licença (PIX, boleto ou combinado)') ?></h3></div>
      <form method="post" action="<?= $raiz ?>/v2/assinaturas/manual" class="card-body">
        <?= CSRFUtils::getTokenInputField() ?>
        <div class="mb-3"><label class="form-label required" for="mCliente"><?= gettext('Cliente (igreja)') ?></label><input class="form-control" id="mCliente" name="cliente" maxlength="150" required></div>
        <div class="mb-3"><label class="form-label" for="mResponsavel"><?= gettext('Responsável') ?></label><input class="form-control" id="mResponsavel" name="responsavel" maxlength="100"></div>
        <div class="mb-3"><label class="form-label required" for="mEmail"><?= gettext('E-mail do responsável') ?></label><input class="form-control" type="email" id="mEmail" name="email" maxlength="100" required></div>
        <div class="mb-3"><label class="form-label" for="mTelefone"><?= gettext('Telefone ou WhatsApp') ?></label><input class="form-control" id="mTelefone" name="telefone" maxlength="20" inputmode="tel" placeholder="(11) 98765-4321"></div>
        <div class="mb-3">
          <label class="form-label required" for="mPlano"><?= gettext('Plano') ?></label>
          <select class="form-select" id="mPlano" name="plano">
            <?php foreach ($planos as $p) : ?><option value="<?= InputUtils::escapeAttribute($p) ?>"><?= InputUtils::escapeHTML(ucfirst($p)) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3"><label class="form-label required" for="mValor"><?= gettext('Valor mensal (R$)') ?></label><input class="form-control" id="mValor" name="valor" inputmode="decimal" placeholder="99,00" required></div>
        <div class="mb-3"><label class="form-label required" for="mPagaAte"><?= gettext('Pago até') ?></label><input class="form-control" type="date" id="mPagaAte" name="pagaAte" required></div>
        <div class="mb-3"><label class="form-label" for="mDominio"><?= gettext('Endereço do sistema do cliente') ?></label><input class="form-control" id="mDominio" name="dominio" maxlength="190" placeholder="igrejax.emauz.com.br"></div>
        <div class="mb-3"><label class="form-label" for="mObservacao"><?= gettext('Observação') ?></label><input class="form-control" id="mObservacao" name="observacao" maxlength="255"></div>
        <button class="btn btn-primary" type="submit" <?= $temChave ? '' : 'disabled' ?>><?= gettext('Registrar licença') ?></button>
        <?php if (!$temChave) : ?><div class="form-text text-danger"><?= gettext('Cole a chave privada de licenças nos ajustes primeiro.') ?></div><?php endif; ?>
      </form>
    </div>

    <div class="card mt-3" id="novaAssinatura">
      <div class="card-header"><h3 class="card-title"><?= gettext('Nova assinatura no Mercado Pago') ?></h3></div>
      <form method="post" action="<?= $raiz ?>/v2/assinaturas" class="card-body">
        <?= CSRFUtils::getTokenInputField() ?>
        <div class="mb-3"><label class="form-label required" for="cliente"><?= gettext('Cliente (igreja)') ?></label><input class="form-control" id="cliente" name="cliente" maxlength="150" required></div>
        <div class="mb-3"><label class="form-label" for="responsavel"><?= gettext('Responsável') ?></label><input class="form-control" id="responsavel" name="responsavel" maxlength="100"></div>
        <div class="mb-3"><label class="form-label required" for="email"><?= gettext('E-mail de quem paga') ?></label><input class="form-control" type="email" id="email" name="email" maxlength="100" required></div>
        <div class="mb-3"><label class="form-label" for="telefone"><?= gettext('Telefone ou WhatsApp') ?></label><input class="form-control" id="telefone" name="telefone" maxlength="20" inputmode="tel" placeholder="(11) 98765-4321"></div>
        <div class="mb-3">
          <label class="form-label required" for="plano"><?= gettext('Plano') ?></label>
          <select class="form-select" id="plano" name="plano">
            <?php foreach ($planos as $p) : ?><option value="<?= InputUtils::escapeAttribute($p) ?>"><?= InputUtils::escapeHTML(ucfirst($p)) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3"><label class="form-label required" for="valor"><?= gettext('Valor mensal (R$)') ?></label><input class="form-control" id="valor" name="valor" inputmode="decimal" placeholder="99,00" required></div>
        <div class="mb-3"><label class="form-label" for="dominio"><?= gettext('Endereço do sistema do cliente') ?></label><input class="form-control" id="dominio" name="dominio" maxlength="190" placeholder="igrejax.emauz.com.br"></div>
        <button class="btn btn-primary" type="submit" <?= $temToken ? '' : 'disabled' ?>><?= gettext('Criar e gerar o link') ?></button>
        <?php if (!$temToken) : ?><div class="form-text text-danger"><?= gettext('Configure o Access Token abaixo primeiro.') ?></div><?php endif; ?>
      </form>
    </div>

    <div class="card mt-3" id="ajustesDaVenda">
      <div class="card-header"><h3 class="card-title"><?= gettext('Ajustes da venda') ?></h3></div>
      <form method="post" action="<?= $raiz ?>/v2/assinaturas/ajustes" class="card-body" autocomplete="off">
        <?= CSRFUtils::getTokenInputField() ?>
        <div class="mb-3">
          <label class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="siteNoAr" value="1" <?= $siteNoAr ? 'checked' : '' ?>>
            <span class="form-check-label"><?= gettext('Site de divulgação no ar') ?></span>
          </label>
          <div class="form-text"><?= gettext('Desligado, o endereço do produto abre o login do sistema, como numa instalação de cliente.') ?> <a href="<?= $raiz ?>/v2/assinaturas/site" target="_blank" rel="noopener"><?= gettext('Ver a prévia do site') ?></a></div>
        </div>
        <div class="mb-3"><label class="form-label" for="dominioProduto"><?= gettext('Endereço do site do produto') ?></label><input class="form-control" id="dominioProduto" name="dominio" maxlength="190" placeholder="emauz.com.br" value="<?= InputUtils::escapeAttribute($dominioDoProduto) ?>"></div>
        <div class="row">
          <div class="col-6 mb-3"><label class="form-label" for="precoEssencial"><?= gettext('Preço Essencial') ?></label><input class="form-control" id="precoEssencial" name="precoEssencial" maxlength="30" placeholder="R$ 99" value="<?= InputUtils::escapeAttribute($precoEssencial) ?>"></div>
          <div class="col-6 mb-3"><label class="form-label" for="precoCompleto"><?= gettext('Preço Completo') ?></label><input class="form-control" id="precoCompleto" name="precoCompleto" maxlength="30" placeholder="R$ 199" value="<?= InputUtils::escapeAttribute($precoCompleto) ?>"></div>
        </div>
        <div class="mb-3"><label class="form-label" for="whatsappVenda"><?= gettext('WhatsApp de contato') ?></label><input class="form-control" id="whatsappVenda" name="whatsapp" maxlength="20" inputmode="tel" value="<?= InputUtils::escapeAttribute($whatsapp) ?>"></div>
        <div class="mb-3"><label class="form-label" for="token"><?= gettext('Access Token do Mercado Pago') ?> <?= $temToken ? '✓' : '' ?></label><input class="form-control" type="password" id="token" name="token" autocomplete="new-password" placeholder="<?= $temToken ? '••••••••' : '' ?>"></div>
        <div class="mb-3"><label class="form-label" for="segredo"><?= gettext('Assinatura secreta dos avisos') ?> <?= $temSegredo ? '✓' : '' ?></label><input class="form-control" type="password" id="segredo" name="segredo" autocomplete="new-password" placeholder="<?= $temSegredo ? '••••••••' : '' ?>"></div>
        <div class="mb-3"><label class="form-label" for="chave"><?= gettext('Chave privada de licenças (.pem)') ?> <?= $temChave ? '✓' : '' ?></label><textarea class="form-control font-monospace" id="chave" name="chave" rows="3" autocomplete="off"></textarea></div>
        <button class="btn btn-primary" type="submit"><?= gettext('Salvar ajustes') ?></button>
        <div class="form-text mt-3"><?= gettext('Deixe em branco o token, o segredo e a chave que não quer trocar. No painel do Mercado Pago, cadastre este endereço para os avisos:') ?> <code><?= InputUtils::escapeHTML($enderecoDoAviso) ?></code></div>
      </form>
    </div>
  </div>
</div>
<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
