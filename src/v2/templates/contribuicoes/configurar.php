<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var bool $semIgreja */
/** @var ?\ChurchCRM\model\ChurchCRM\MeioDePagamento $meio */
/** @var array<string, mixed> $dados */
/** @var ?string $erro */
/** @var array<int, string> $fundos */
/** @var string $avisoMercadoPago */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$valor = static function (string $campo, ?string $doMeio) use ($dados): string {
    return InputUtils::escapeAttribute((string) (array_key_exists($campo, $dados) ? $dados[$campo] : ($doMeio ?? '')));
};
$provedor = (string) ($dados['provedor'] ?? $meio?->getProvedor() ?? 'manual');
$ativo = $dados !== [] ? !empty($dados['ativo']) : (bool) $meio?->getAtivo();
$marcados = $dados !== []
    ? array_map('intval', (array) ($dados['fundos'] ?? []))
    : array_map('intval', array_filter(explode(',', (string) $meio?->getFundos())));
$temToken = trim((string) $meio?->getMpToken()) !== '';
$temSegredo = trim((string) $meio?->getMpSegredo()) !== '';
?>

<?php if ($semIgreja) : ?>
    <div class="alert alert-info"><?= gettext('Escolha uma igreja no seletor do topo para configurar como ela recebe.') ?></div>
<?php else : ?>
<form method="post" action="<?= $raiz ?>/v2/contribuicoes/configurar" id="contribuicoesConfig" autocomplete="off">
    <?= CSRFUtils::getTokenInputField() ?>
    <?php if ($erro !== null) : ?>
        <div class="alert alert-danger" role="alert"><?= InputUtils::escapeHTML($erro) ?></div>
    <?php endif; ?>

    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title"><?= gettext('Como receber') ?></h3></div>
        <div class="card-body">
            <div class="form-selectgroup form-selectgroup-boxes d-flex flex-column flex-lg-row gap-2" id="contribuicoesProvedor">
                <?php foreach ([
                    'manual' => [gettext('PIX com conferência manual'), gettext('Gera o QR Code com a chave PIX da igreja. Sem taxa; a tesouraria confere o extrato e confirma cada pagamento.')],
                    'mercadopago' => ['Mercado Pago', gettext('PIX com confirmação automática pela conta Mercado Pago da igreja. Cobra a taxa do Mercado Pago.')],
                    'infinitepay' => ['InfinitePay', gettext('Link de pagamento com PIX ou cartão, confirmado automaticamente. Cobra a taxa da InfinitePay.')],
                ] as $chave => [$nome, $descricao]) : ?>
                    <label class="form-selectgroup-item flex-fill">
                        <input type="radio" name="provedor" value="<?= $chave ?>" class="form-selectgroup-input"<?= $provedor === $chave ? ' checked' : '' ?>>
                        <span class="form-selectgroup-label d-flex align-items-start p-3 text-start h-100">
                            <span class="me-3"><span class="form-selectgroup-check"></span></span>
                            <span>
                                <strong class="d-block mb-1"><?= InputUtils::escapeHTML($nome) ?></strong>
                                <span class="text-body-secondary small"><?= $descricao ?></span>
                            </span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card mb-3" data-provedor="manual">
        <div class="card-header"><h3 class="card-title"><?= gettext('Chave PIX da igreja') ?></h3></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="pixChave"><?= gettext('Chave PIX') ?></label>
                    <input class="form-control" id="pixChave" name="pixChave" maxlength="77" value="<?= $valor('pixChave', $meio?->getPixChave()) ?>" placeholder="<?= gettext('CNPJ, e-mail, telefone ou chave aleatória') ?>">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="pixNome"><?= gettext('Nome de quem recebe') ?></label>
                    <input class="form-control" id="pixNome" name="pixNome" maxlength="25" value="<?= $valor('pixNome', $meio?->getPixNome()) ?>">
                    <div class="form-text"><?= gettext('Como está no banco, até 25 letras.') ?></div>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="pixCidade"><?= gettext('Cidade') ?></label>
                    <input class="form-control" id="pixCidade" name="pixCidade" maxlength="15" value="<?= $valor('pixCidade', $meio?->getPixCidade()) ?>">
                </div>
            </div>
            <p class="text-body-secondary small mt-3 mb-0"><?= gettext('Cada contribuição leva um código próprio no PIX, que aparece no extrato e ajuda a tesouraria a conferir.') ?></p>
        </div>
    </div>

    <div class="card mb-3" data-provedor="mercadopago">
        <div class="card-header"><h3 class="card-title"><?= gettext('Conta Mercado Pago') ?></h3></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="mpToken"><?= gettext('Access Token de produção') ?></label>
                    <input class="form-control" type="password" id="mpToken" name="mpToken" maxlength="255" autocomplete="new-password" placeholder="<?= $temToken ? gettext('Já informado; deixe em branco para manter') : 'APP_USR-...' ?>">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="mpSegredo"><?= gettext('Assinatura secreta dos avisos') ?> <span class="text-body-secondary"><?= gettext('opcional') ?></span></label>
                    <input class="form-control" type="password" id="mpSegredo" name="mpSegredo" maxlength="255" autocomplete="new-password" placeholder="<?= $temSegredo ? gettext('Já informada; deixe em branco para manter') : '' ?>">
                </div>
            </div>
            <div class="text-body-secondary small mt-3">
                <?= gettext('No painel de desenvolvedor do Mercado Pago, crie uma aplicação, copie o Access Token de produção e, em Webhooks, cadastre o endereço abaixo com o evento "Pagamentos". A assinatura secreta aparece nessa mesma tela.') ?>
                <div class="input-group mt-2">
                    <input type="text" class="form-control" id="avisoMercadoPago" value="<?= InputUtils::escapeAttribute($avisoMercadoPago) ?>" readonly aria-label="<?= gettext('Endereço dos avisos') ?>">
                    <button class="btn btn-outline-secondary" type="button" data-copiar="avisoMercadoPago"><i class="fa-regular fa-copy me-1"></i><?= gettext('Copiar') ?></button>
                </div>
            </div>
            <?php if ($temToken) : ?>
                <label class="form-check mt-3 mb-0">
                    <input class="form-check-input" type="checkbox" name="apagarMercadoPago" value="1">
                    <span class="form-check-label"><?= gettext('Apagar o token e a assinatura guardados') ?></span>
                </label>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-3" data-provedor="infinitepay">
        <div class="card-header"><h3 class="card-title"><?= gettext('Conta InfinitePay') ?></h3></div>
        <div class="card-body">
            <label class="form-label" for="infiniteTag"><?= gettext('InfiniteTag') ?></label>
            <div class="input-group">
                <span class="input-group-text">$</span>
                <input class="form-control" id="infiniteTag" name="infiniteTag" maxlength="80" value="<?= $valor('infiniteTag', $meio?->getInfiniteTag()) ?>" placeholder="minhaigreja">
            </div>
            <div class="form-text"><?= gettext('O nome de usuário da conta da igreja no aplicativo da InfinitePay, sem o cifrão.') ?></div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title"><?= gettext('Para quem contribui') ?></h3></div>
        <div class="card-body">
            <div class="mb-3">
                <div class="form-label"><?= gettext('Destinos que a pessoa pode escolher') ?></div>
                <div class="d-flex flex-wrap gap-3">
                    <?php foreach ($fundos as $id => $nome) : ?>
                        <label class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="fundos[]" value="<?= (int) $id ?>"<?= in_array((int) $id, $marcados, true) ? ' checked' : '' ?>>
                            <span class="form-check-label"><?= InputUtils::escapeHTML($nome) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="form-text"><?= gettext('Sem nenhum marcado, todos os fundos ativos aparecem.') ?></div>
            </div>
            <div>
                <label class="form-label" for="agradecimento"><?= gettext('Mensagem de agradecimento') ?> <span class="text-body-secondary"><?= gettext('opcional') ?></span></label>
                <textarea class="form-control" id="agradecimento" name="agradecimento" rows="3" maxlength="1000"><?= InputUtils::escapeHTML((string) ($dados['agradecimento'] ?? $meio?->getAgradecimento() ?? '')) ?></textarea>
                <div class="form-text"><?= gettext('Aparece depois do pagamento e no recibo enviado por e-mail.') ?></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body d-flex flex-wrap gap-3 align-items-center">
            <label class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" name="ativo" value="1" id="contribuicoesAtivo"<?= $ativo ? ' checked' : '' ?>>
                <span class="form-check-label"><?= gettext('Contribuição online ligada no site e no portal') ?></span>
            </label>
            <div class="ms-md-auto d-flex gap-2">
                <a class="btn btn-link" href="<?= $raiz ?>/v2/contribuicoes"><?= gettext('Voltar') ?></a>
                <button class="btn btn-primary" type="submit"><?= gettext('Salvar') ?></button>
            </div>
        </div>
    </div>
</form>
<?php endif; ?>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-contribuicoes.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
