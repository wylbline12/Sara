<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\Cart;
use ChurchCRM\model\ChurchCRM\FiltroSalvo;
use ChurchCRM\model\ChurchCRM\GroupQuery;
use ChurchCRM\model\ChurchCRM\VolunteerMinistryQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Pessoa\FiltroDePessoas;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/**
 * Filtros de pessoas salvos (SARA). Qualquer pessoa da equipe usa os filtros da igreja ativa;
 * criar, mudar e apagar exige poder editar cadastros.
 */
$app->group('/pessoas/filtros', function (RouteCollectorProxy $group): void {
    $group->get('', 'pessoasFiltrosSalvos');
    $group->get('/opcoes', 'pessoasFiltrosOpcoes');
    $group->post('/previa', 'pessoasFiltroPrevia');
    $group->post('/carrinho', 'pessoasFiltroNoCarrinho');
    $group->post('', 'pessoasSalvarFiltro');
    $group->put('/{id:[0-9]+}', 'pessoasSalvarFiltro');
    $group->delete('/{id:[0-9]+}', 'pessoasExcluirFiltro');
});

function pessoasIgrejaDoFiltro(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === null || $ativa === IgrejaContexto::TODAS ? null : $ativa;
}

function pessoasSemIgreja(Response $response): Response
{
    return SlimUtils::renderErrorJSON($response, gettext('Escolha uma igreja no seletor do topo para usar os filtros dela.'), [], 409);
}

function pessoasPodeEditarFiltros(): bool
{
    return AuthenticationManager::getCurrentUser()->isEditRecordsEnabled();
}

/** @return array<string, mixed> */
function pessoasFiltroParaJson(FiltroDePessoas $servico, FiltroSalvo $filtro): array
{
    $criterios = FiltroDePessoas::criteriosDo($filtro);

    return [
        'id' => (int) $filtro->getId(),
        'nome' => (string) $filtro->getNome(),
        'criterios' => $criterios,
        'resumo' => $servico->descrever($criterios),
    ];
}

function pessoasFiltrosSalvos(Request $request, Response $response): Response
{
    $igrejaId = pessoasIgrejaDoFiltro();
    if ($igrejaId === null) {
        return pessoasSemIgreja($response);
    }
    $servico = new FiltroDePessoas();

    return SlimUtils::renderJSON($response, [
        'filtros' => array_map(static fn (FiltroSalvo $f): array => pessoasFiltroParaJson($servico, $f), $servico->salvos($igrejaId)),
        'podeEditar' => pessoasPodeEditarFiltros(),
    ]);
}

function pessoasFiltrosOpcoes(Request $request, Response $response): Response
{
    $classificacoes = [];
    foreach ((new FiltroDePessoas())->nomesDasClassificacoes() as $id => $nome) {
        $classificacoes[] = ['id' => $id, 'nome' => $nome];
    }
    $grupos = [];
    foreach (GroupQuery::create()->orderByName()->find() as $grupo) {
        $grupos[] = ['id' => (int) $grupo->getId(), 'nome' => (string) $grupo->getName()];
    }
    $ministerios = [];
    foreach (VolunteerMinistryQuery::create()->filterByActive(true)->orderByName()->find() as $ministerio) {
        $ministerios[] = ['id' => (int) $ministerio->getId(), 'nome' => (string) $ministerio->getName()];
    }

    return SlimUtils::renderJSON($response, [
        'classificacoes' => $classificacoes,
        'grupos' => $grupos,
        'ministerios' => $ministerios,
        'periodos' => FiltroDePessoas::PERIODOS,
    ]);
}

function pessoasFiltroPrevia(Request $request, Response $response): Response
{
    if (pessoasIgrejaDoFiltro() === null) {
        return pessoasSemIgreja($response);
    }
    $criterios = FiltroDePessoas::normalizar(((array) $request->getParsedBody())['criterios'] ?? []);
    $servico = new FiltroDePessoas();

    return SlimUtils::renderJSON($response, $servico->resultado($criterios) + [
        'resumo' => $servico->descrever($criterios),
        'limite' => FiltroDePessoas::LIMITE_DA_LISTA,
    ]);
}

function pessoasFiltroNoCarrinho(Request $request, Response $response): Response
{
    if (pessoasIgrejaDoFiltro() === null) {
        return pessoasSemIgreja($response);
    }
    $criterios = FiltroDePessoas::normalizar(((array) $request->getParsedBody())['criterios'] ?? []);
    $resultado = Cart::addPersonArray((new FiltroDePessoas())->ids($criterios));

    return SlimUtils::renderJSON($response, [
        'adicionadas' => count($resultado['added']),
        'jaEstavam' => count($resultado['duplicate']),
        'noCarrinho' => Cart::countPeople(),
    ]);
}

function pessoasSalvarFiltro(Request $request, Response $response, array $args): Response
{
    $igrejaId = pessoasIgrejaDoFiltro();
    if ($igrejaId === null) {
        return pessoasSemIgreja($response);
    }
    if (!pessoasPodeEditarFiltros()) {
        return SlimUtils::renderErrorJSON($response, gettext('Só quem edita cadastros pode salvar filtros.'), [], 403);
    }
    $dados = (array) $request->getParsedBody();
    $servico = new FiltroDePessoas();
    if (isset($args['id']) && $servico->salvo($igrejaId, (int) $args['id']) === null) {
        return SlimUtils::renderErrorJSON($response, gettext('Filtro não encontrado.'), [], 404);
    }
    try {
        $filtro = $servico->salvar(
            $igrejaId,
            isset($args['id']) ? (int) $args['id'] : null,
            (string) ($dados['nome'] ?? ''),
            is_array($dados['criterios'] ?? null) ? $dados['criterios'] : [],
            (int) AuthenticationManager::getCurrentUser()->getId()
        );
    } catch (InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    }

    return SlimUtils::renderJSON($response, ['filtro' => pessoasFiltroParaJson($servico, $filtro)]);
}

function pessoasExcluirFiltro(Request $request, Response $response, array $args): Response
{
    $igrejaId = pessoasIgrejaDoFiltro();
    if ($igrejaId === null) {
        return pessoasSemIgreja($response);
    }
    if (!pessoasPodeEditarFiltros()) {
        return SlimUtils::renderErrorJSON($response, gettext('Só quem edita cadastros pode apagar filtros.'), [], 403);
    }
    if (!(new FiltroDePessoas())->excluir($igrejaId, (int) $args['id'])) {
        return SlimUtils::renderErrorJSON($response, gettext('Filtro não encontrado.'), [], 404);
    }

    return SlimUtils::renderJSON($response, ['ok' => true]);
}
