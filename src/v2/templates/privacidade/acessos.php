<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Privacidade\RegistroDeAcesso;
use ChurchCRM\Utils\InputUtils;

/** @var array{de: ?\DateTimeImmutable, ate: ?\DateTimeImmutable, tipo: string, acao: string, usuario: ?int, pessoa: int} $filtros */
/** @var int $pagina */
/** @var array{linhas: list<array{acesso: \ChurchCRM\model\ChurchCRM\AcessoSensivel, usuario: string, pessoa: string}>, total: int} $resultado */
/** @var array<int, string> $usuarios */
/** @var ?\ChurchCRM\model\ChurchCRM\Person $pessoaFiltrada */
/** @var array<string, string> $tiposDeAcesso */
/** @var array<string, string> $acoes */
/** @var array<string, mixed> $consulta */

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
require __DIR__ . '/_abas.php';

$raiz = SystemURLs::getRootPath();
$paginas = max(1, (int) ceil($resultado['total'] / RegistroDeAcesso::POR_PAGINA));
$link = static fn (int $p): string => $raiz . '/v2/privacidade/acessos?' . http_build_query(['pagina' => $p] + $consulta);
?>
<form class="card mb-3" method="get" action="<?= $raiz ?>/v2/privacidade/acessos" id="privacidadeFiltroAcessos">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="acessosDe"><?= gettext('De') ?></label>
                <input type="date" class="form-control" id="acessosDe" name="de" value="<?= $filtros['de']?->format('Y-m-d') ?>">
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="acessosAte"><?= gettext('Até') ?></label>
                <input type="date" class="form-control" id="acessosAte" name="ate" value="<?= $filtros['ate']?->format('Y-m-d') ?>">
            </div>
            <div class="col-sm-6 col-lg-4">
                <label class="form-label" for="acessosTipo"><?= gettext('Tipo') ?></label>
                <select class="form-select" id="acessosTipo" name="tipo">
                    <option value=""><?= gettext('Todos') ?></option>
                    <?php foreach ($tiposDeAcesso as $chave => $rotulo) : ?>
                        <option value="<?= $chave ?>"<?= $filtros['tipo'] === $chave ? ' selected' : '' ?>><?= InputUtils::escapeHTML($rotulo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-lg-4">
                <label class="form-label" for="acessosAcao"><?= gettext('Ação') ?></label>
                <select class="form-select" id="acessosAcao" name="acao">
                    <option value=""><?= gettext('Todas') ?></option>
                    <?php foreach ($acoes as $chave => $rotulo) : ?>
                        <option value="<?= $chave ?>"<?= $filtros['acao'] === $chave ? ' selected' : '' ?>><?= InputUtils::escapeHTML($rotulo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-lg-4">
                <label class="form-label" for="acessosUsuario"><?= gettext('Usuário') ?></label>
                <select class="form-select" id="acessosUsuario" name="usuario">
                    <option value=""><?= gettext('Todos') ?></option>
                    <?php foreach ($usuarios as $id => $nome) : ?>
                        <option value="<?= $id ?>"<?= $filtros['usuario'] === $id ? ' selected' : '' ?>><?= InputUtils::escapeHTML($nome) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-lg-4">
                <label class="form-label" for="acessosPessoa"><?= gettext('Sobre a pessoa') ?></label>
                <select class="form-select person-search" id="acessosPessoa" name="pessoa" data-placeholder="<?= gettext('Digite um nome') ?>">
                    <?php if ($pessoaFiltrada !== null) : ?><option value="<?= (int) $pessoaFiltrada->getId() ?>" selected><?= InputUtils::escapeHTML($pessoaFiltrada->getFullName()) ?></option><?php endif; ?>
                </select>
            </div>
            <div class="col-sm-12 col-lg-4 d-flex gap-2 justify-content-end">
                <a class="btn btn-link" href="<?= $raiz ?>/v2/privacidade/acessos"><?= gettext('Limpar') ?></a>
                <button type="submit" class="btn btn-primary"><?= gettext('Filtrar') ?></button>
            </div>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><?= sprintf(ngettext('%s registro', '%s registros', $resultado['total']), number_format($resultado['total'], 0, ',', '.')) ?></h3>
    </div>
    <?php if ($resultado['linhas'] === []) : ?>
        <div class="card-body text-body-secondary"><?= gettext('Nenhum registro com esses filtros.') ?></div>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table table-vcenter card-table" id="privacidadeAcessos">
                <thead>
                    <tr>
                        <th><?= gettext('Quando') ?></th>
                        <th><?= gettext('Quem') ?></th>
                        <th><?= gettext('Fez') ?></th>
                        <th><?= gettext('Tipo') ?></th>
                        <th><?= gettext('Sobre') ?></th>
                        <th><?= gettext('Detalhe') ?></th>
                        <th><?= gettext('IP') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resultado['linhas'] as ['acesso' => $acesso, 'usuario' => $usuario, 'pessoa' => $pessoa]) : ?>
                        <tr>
                            <td class="text-nowrap"><?= $acesso->getEm()->format('d/m/Y H:i') ?></td>
                            <td><?= InputUtils::escapeHTML($usuario) ?></td>
                            <td><?= InputUtils::escapeHTML($acoes[(string) $acesso->getAcao()] ?? (string) $acesso->getAcao()) ?></td>
                            <td><?= InputUtils::escapeHTML($tiposDeAcesso[(string) $acesso->getTipo()] ?? (string) $acesso->getTipo()) ?></td>
                            <td><?= InputUtils::escapeHTML($pessoa) ?></td>
                            <td class="small"><?= InputUtils::escapeHTML((string) $acesso->getDetalhe()) ?></td>
                            <td class="text-body-secondary small"><?= InputUtils::escapeHTML((string) $acesso->getIp()) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($paginas > 1) : ?>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <span class="text-body-secondary small"><?= sprintf(gettext('Página %d de %d'), $pagina, $paginas) ?></span>
                <div class="btn-group">
                    <a class="btn btn-sm btn-outline-secondary<?= $pagina <= 1 ? ' disabled' : '' ?>" href="<?= $link(max(1, $pagina - 1)) ?>"<?= $pagina <= 1 ? ' aria-disabled="true"' : '' ?>><?= gettext('Anterior') ?></a>
                    <a class="btn btn-sm btn-outline-secondary<?= $pagina >= $paginas ? ' disabled' : '' ?>" href="<?= $link(min($paginas, $pagina + 1)) ?>"<?= $pagina >= $paginas ? ' aria-disabled="true"' : '' ?>><?= gettext('Próxima') ?></a>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<p class="text-body-secondary small mt-3"><?= gettext('Ficam registradas a leitura e as mudanças de anotações pastorais, a leitura da ficha de saúde da Revisão de Vidas, cada criação, mudança e exclusão no financeiro, cada exportação de dados de membros (planilhas, diretório, etiquetas) e cada vez que alguém entra como outra pessoa e sai. O registro não pode ser editado nem apagado por aqui.') ?></p>
<script src="<?= SystemURLs::assetVersioned('/skin/v2/sara-privacidade.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
