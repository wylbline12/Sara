<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\CSRFUtils;
use ChurchCRM\Utils\InputUtils;

/** @var \ChurchCRM\model\ChurchCRM\Event $evento */
/** @var ?\ChurchCRM\model\ChurchCRM\InscricaoDoEvento $config */
/** @var list<\ChurchCRM\model\ChurchCRM\LoteDeInscricao> $lotes */
/** @var list<\ChurchCRM\model\ChurchCRM\CupomDeInscricao> $cupons */
/** @var array<string, mixed> $dados */
/** @var ?string $erro */
/** @var array<int, string> $fundos */
/** @var bool $pagamentoLigado */
/** @var string $endereco */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';

$raiz = SystemURLs::getRootPath();
$id = (int) $evento->getId();
$comErro = $dados !== [];
$campo = static fn (string $nome, mixed $padrao): string => InputUtils::escapeAttribute((string) ($comErro ? ($dados[$nome] ?? '') : $padrao));
$dataIso = static fn (?\DateTimeInterface $d): string => $d === null ? '' : $d->format('Y-m-d');
$valorBr = static fn (string $v): string => str_replace('.', ',', $v);

$linhasDeLote = [];
if ($comErro) {
    foreach ((array) ($dados['lotes']['nome'] ?? []) as $i => $nome) {
        $linhasDeLote[] = ['id' => $dados['lotes']['id'][$i] ?? '', 'nome' => $nome, 'valor' => $dados['lotes']['valor'][$i] ?? '', 'vagas' => $dados['lotes']['vagas'][$i] ?? '', 'ate' => $dados['lotes']['ate'][$i] ?? '', 'ativo' => $dados['lotes']['ativo'][$i] ?? '1'];
    }
} else {
    foreach ($lotes as $lote) {
        $linhasDeLote[] = ['id' => (int) $lote->getId(), 'nome' => (string) $lote->getNome(), 'valor' => $valorBr((string) $lote->getValor()), 'vagas' => (string) ($lote->getVagas() ?? ''), 'ate' => $dataIso($lote->getAte()), 'ativo' => $lote->getAtivo() ? '1' : '0'];
    }
}
if ($linhasDeLote === []) {
    $linhasDeLote[] = ['id' => '', 'nome' => gettext('Inscrição'), 'valor' => '0,00', 'vagas' => '', 'ate' => '', 'ativo' => '1'];
}
$linhasDeCupom = [];
if ($comErro) {
    foreach ((array) ($dados['cupons']['codigo'] ?? []) as $i => $codigo) {
        $linhasDeCupom[] = ['id' => $dados['cupons']['id'][$i] ?? '', 'codigo' => $codigo, 'tipo' => $dados['cupons']['tipo'][$i] ?? 'percentual', 'desconto' => $dados['cupons']['desconto'][$i] ?? '', 'limite' => $dados['cupons']['limite'][$i] ?? '', 'ativo' => $dados['cupons']['ativo'][$i] ?? '1'];
    }
} else {
    foreach ($cupons as $cupom) {
        $linhasDeCupom[] = ['id' => (int) $cupom->getId(), 'codigo' => (string) $cupom->getCodigo(), 'tipo' => (string) $cupom->getTipo(), 'desconto' => $valorBr((string) $cupom->getDesconto()), 'limite' => (string) ($cupom->getLimite() ?? ''), 'ativo' => $cupom->getAtivo() ? '1' : '0'];
    }
}
$aberta = $comErro ? !empty($dados['aberta']) : (bool) $config?->getAberta();
$fundoEscolhido = (int) ($comErro ? ($dados['fundo'] ?? 0) : ($config?->getFundoId() ?? 0));
$esc = static fn (mixed $v): string => InputUtils::escapeAttribute((string) $v);

$linhaDeLote = static function (array $l) use ($esc): string {
    ob_start(); ?>
    <tr data-linha>
        <td><input type="hidden" name="lotes[id][]" value="<?= $esc($l['id']) ?>"><input class="form-control" name="lotes[nome][]" maxlength="80" value="<?= $esc($l['nome']) ?>" aria-label="<?= gettext('Nome do lote') ?>" placeholder="<?= gettext('1º lote') ?>"></td>
        <td><div class="input-group"><span class="input-group-text">R$</span><input class="form-control" name="lotes[valor][]" inputmode="decimal" maxlength="12" value="<?= $esc($l['valor']) ?>" aria-label="<?= gettext('Preço') ?>"></div></td>
        <td><input class="form-control" name="lotes[vagas][]" type="number" min="1" step="1" value="<?= $esc($l['vagas']) ?>" aria-label="<?= gettext('Vagas do lote') ?>" placeholder="—"></td>
        <td><input class="form-control" name="lotes[ate][]" type="date" value="<?= $esc($l['ate']) ?>" aria-label="<?= gettext('Vale até') ?>"></td>
        <td>
            <select class="form-select w-auto" name="lotes[ativo][]" aria-label="<?= gettext('Ativo') ?>">
                <option value="1"<?= $l['ativo'] === '1' ? ' selected' : '' ?>><?= gettext('Sim') ?></option>
                <option value="0"<?= $l['ativo'] !== '1' ? ' selected' : '' ?>><?= gettext('Não') ?></option>
            </select>
        </td>
        <td><button type="button" class="btn btn-ghost-danger btn-icon" data-remover title="<?= gettext('Remover') ?>" aria-label="<?= gettext('Remover') ?>"><i class="fa-solid fa-trash-can"></i></button></td>
    </tr>
    <?php return (string) ob_get_clean();
};
$linhaDeCupom = static function (array $c) use ($esc): string {
    ob_start(); ?>
    <tr data-linha>
        <td><input type="hidden" name="cupons[id][]" value="<?= $esc($c['id']) ?>"><input class="form-control text-uppercase" name="cupons[codigo][]" maxlength="30" value="<?= $esc($c['codigo']) ?>" aria-label="<?= gettext('Código do cupom') ?>" placeholder="JOVENS10"></td>
        <td>
            <select class="form-select w-auto" name="cupons[tipo][]" aria-label="<?= gettext('Tipo de desconto') ?>">
                <option value="percentual"<?= $c['tipo'] !== 'valor' ? ' selected' : '' ?>><?= gettext('% do preço') ?></option>
                <option value="valor"<?= $c['tipo'] === 'valor' ? ' selected' : '' ?>><?= gettext('R$ de desconto') ?></option>
            </select>
        </td>
        <td><input class="form-control" name="cupons[desconto][]" inputmode="decimal" maxlength="12" value="<?= $esc($c['desconto']) ?>" aria-label="<?= gettext('Desconto') ?>"></td>
        <td><input class="form-control" name="cupons[limite][]" type="number" min="1" step="1" value="<?= $esc($c['limite']) ?>" aria-label="<?= gettext('Limite de usos') ?>" placeholder="—"></td>
        <td>
            <select class="form-select w-auto" name="cupons[ativo][]" aria-label="<?= gettext('Ativo') ?>">
                <option value="1"<?= $c['ativo'] === '1' ? ' selected' : '' ?>><?= gettext('Sim') ?></option>
                <option value="0"<?= $c['ativo'] !== '1' ? ' selected' : '' ?>><?= gettext('Não') ?></option>
            </select>
        </td>
        <td><button type="button" class="btn btn-ghost-danger btn-icon" data-remover title="<?= gettext('Remover') ?>" aria-label="<?= gettext('Remover') ?>"><i class="fa-solid fa-trash-can"></i></button></td>
    </tr>
    <?php return (string) ob_get_clean();
};
?>

<form method="post" action="<?= $raiz ?>/v2/eventos/<?= $id ?>/inscricao" id="inscricaoConfig" autocomplete="off">
    <?= CSRFUtils::getTokenInputField() ?>
    <?php if ($erro !== null) : ?>
        <div class="alert alert-danger" role="alert"><?= InputUtils::escapeHTML($erro) ?></div>
    <?php endif; ?>

    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title"><?= gettext('Inscrição') ?></h3></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="aberta" value="1" id="inscricaoAberta"<?= $aberta ? ' checked' : '' ?>>
                        <span class="form-check-label"><?= gettext('Inscrições abertas') ?></span>
                    </label>
                    <div class="form-text"><?= gettext('Endereço para divulgar:') ?> <a href="<?= InputUtils::escapeAttribute($endereco) ?>" target="_blank" rel="noopener"><?= InputUtils::escapeHTML($endereco) ?></a></div>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="inscricaoVagas"><?= gettext('Vagas no total') ?></label>
                    <input class="form-control" type="number" min="1" step="1" id="inscricaoVagas" name="vagas" value="<?= $campo('vagas', $config?->getVagas() ?? '') ?>" placeholder="<?= gettext('Sem limite') ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="inscricaoEncerra"><?= gettext('Inscrições até') ?></label>
                    <input class="form-control" type="date" id="inscricaoEncerra" name="encerraEm" value="<?= $campo('encerraEm', $dataIso($config?->getEncerraEm())) ?>">
                    <div class="form-text"><?= gettext('Em branco: até o fim do evento.') ?></div>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="inscricaoFundo"><?= gettext('Fundo das inscrições pagas') ?></label>
                    <select class="form-select" id="inscricaoFundo" name="fundo">
                        <option value=""><?= gettext('Escolha…') ?></option>
                        <?php foreach ($fundos as $fundoId => $nome) : ?>
                            <option value="<?= (int) $fundoId ?>"<?= $fundoEscolhido === (int) $fundoId ? ' selected' : '' ?>><?= InputUtils::escapeHTML($nome) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">
                        <?= $pagamentoLigado
                            ? gettext('O pagamento usa a contribuição online da igreja e é lançado neste fundo.')
                            : gettext('A contribuição online está desligada: só lotes gratuitos podem ser abertos. Ligue-a em Finanças → Contribuições online.') ?>
                    </div>
                </div>
                <div class="col-12 col-lg-6">
                    <label class="form-label" for="inscricaoDescricao"><?= gettext('Texto da página de inscrição') ?> <span class="text-body-secondary"><?= gettext('opcional') ?></span></label>
                    <textarea class="form-control" id="inscricaoDescricao" name="descricao" rows="4" maxlength="5000"><?= InputUtils::escapeHTML((string) ($comErro ? ($dados['descricao'] ?? '') : ($config?->getDescricao() ?? ''))) ?></textarea>
                </div>
                <div class="col-12 col-lg-6">
                    <label class="form-label" for="inscricaoInstrucoes"><?= gettext('Instruções no ingresso') ?> <span class="text-body-secondary"><?= gettext('opcional') ?></span></label>
                    <textarea class="form-control" id="inscricaoInstrucoes" name="instrucoes" rows="4" maxlength="2000" placeholder="<?= gettext('O que levar, horário de chegada, estacionamento…') ?>"><?= InputUtils::escapeHTML((string) ($comErro ? ($dados['instrucoes'] ?? '') : ($config?->getInstrucoes() ?? ''))) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">
            <h3 class="card-title"><?= gettext('Lotes') ?></h3>
            <div class="card-actions"><button type="button" class="btn btn-sm btn-outline-primary" data-adicionar="inscricaoLotes"><i class="fa-solid fa-plus me-1"></i><?= gettext('Adicionar lote') ?></button></div>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table" id="inscricaoLotes">
                <thead><tr><th><?= gettext('Nome') ?></th><th><?= gettext('Preço') ?></th><th><?= gettext('Vagas') ?></th><th><?= gettext('Vale até') ?></th><th><?= gettext('Ativo') ?></th><th class="w-1"></th></tr></thead>
                <tbody>
                    <?php foreach ($linhasDeLote as $l) : ?><?= $linhaDeLote($l) ?><?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer text-body-secondary small"><?= gettext('Preço zero é gratuito. Cada lote vale até a data e enquanto tiver vagas; a pessoa escolhe entre os lotes disponíveis (ex.: inteira e meia, ou 1º e 2º lote).') ?></div>
        <template id="inscricaoLotesModelo"><?= $linhaDeLote(['id' => '', 'nome' => '', 'valor' => '', 'vagas' => '', 'ate' => '', 'ativo' => '1']) ?></template>
    </div>

    <div class="card mb-3">
        <div class="card-header">
            <h3 class="card-title"><?= gettext('Cupons de desconto') ?></h3>
            <div class="card-actions"><button type="button" class="btn btn-sm btn-outline-primary" data-adicionar="inscricaoCupons"><i class="fa-solid fa-plus me-1"></i><?= gettext('Adicionar cupom') ?></button></div>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table" id="inscricaoCupons">
                <thead><tr><th><?= gettext('Código') ?></th><th><?= gettext('Tipo') ?></th><th><?= gettext('Desconto') ?></th><th><?= gettext('Limite de usos') ?></th><th><?= gettext('Ativo') ?></th><th class="w-1"></th></tr></thead>
                <tbody>
                    <?php foreach ($linhasDeCupom as $c) : ?><?= $linhaDeCupom($c) ?><?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <template id="inscricaoCuponsModelo"><?= $linhaDeCupom(['id' => '', 'codigo' => '', 'tipo' => 'percentual', 'desconto' => '', 'limite' => '', 'ativo' => '1']) ?></template>
    </div>

    <div class="card">
        <div class="card-body d-flex flex-wrap gap-2 justify-content-end">
            <a class="btn btn-link" href="<?= $raiz ?>/v2/eventos/inscricoes"><?= gettext('Voltar') ?></a>
            <?php if ($config !== null) : ?><a class="btn btn-outline-secondary" href="<?= $raiz ?>/v2/eventos/<?= $id ?>/inscritos"><?= gettext('Ver inscritos') ?></a><?php endif; ?>
            <button class="btn btn-primary" type="submit"><?= gettext('Salvar') ?></button>
        </div>
    </div>
</form>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-inscricoes.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
