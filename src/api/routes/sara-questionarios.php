<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\model\ChurchCRM\Questionario;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Pesquisa\QuestionarioService;
use ChurchCRM\Slim\Middleware\Request\Auth\PesquisasRoleAuthMiddleware;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/** Questionários da igreja ativa (SARA). Exige a permissão Pesquisas e questionários. */
$app->group('/questionarios', function (RouteCollectorProxy $group): void {
    $group->get('', 'questionariosLista');
    $group->post('', 'questionariosSalvar');
    $group->get('/{id:[0-9]+}', 'questionariosVer');
    $group->put('/{id:[0-9]+}', 'questionariosSalvar');
    $group->post('/{id:[0-9]+}/duplicar', 'questionariosDuplicar');
    $group->delete('/{id:[0-9]+}', 'questionariosExcluir');
})->add(PesquisasRoleAuthMiddleware::class);

function questionariosIgreja(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === null || $ativa === IgrejaContexto::TODAS ? null : $ativa;
}

function questionariosSemIgreja(Response $response): Response
{
    return SlimUtils::renderErrorJSON($response, gettext('Escolha uma igreja no seletor do topo para ver os questionários dela.'), [], 409);
}

/** @return array<string, mixed> */
function questionarioParaJson(QuestionarioService $servico, Questionario $questionario, int $respostas, bool $completo): array
{
    $encerraEm = $questionario->getEncerraEm();
    $dados = [
        'id' => (int) $questionario->getId(),
        'titulo' => (string) $questionario->getTitulo(),
        'slug' => (string) $questionario->getSlug(),
        'status' => (string) $questionario->getStatus(),
        'identificacao' => (string) $questionario->getIdentificacao(),
        'encerraEm' => $encerraEm?->format('Y-m-d') ?? '',
        'aceitaRespostas' => QuestionarioService::aceitaRespostas($questionario),
        'respostas' => $respostas,
        'atualizadoEm' => $questionario->getAtualizadoEm()?->format('Y-m-d H:i') ?? '',
        'link' => $servico->link($questionario),
    ];
    if ($completo) {
        $dados += [
            'descricao' => (string) ($questionario->getDescricao() ?? ''),
            'agradecimento' => (string) ($questionario->getAgradecimento() ?? ''),
            'perguntas' => QuestionarioService::perguntasDo($questionario),
        ];
    }

    return $dados;
}

function questionariosLista(Request $request, Response $response): Response
{
    $igrejaId = questionariosIgreja();
    if ($igrejaId === null) {
        return questionariosSemIgreja($response);
    }
    $servico = new QuestionarioService();
    $lista = [];
    foreach ($servico->lista($igrejaId) as $item) {
        $lista[] = questionarioParaJson($servico, $item['questionario'], $item['respostas'], false);
    }

    return SlimUtils::renderJSON($response, ['questionarios' => $lista]);
}

function questionariosVer(Request $request, Response $response, array $args): Response
{
    $igrejaId = questionariosIgreja();
    if ($igrejaId === null) {
        return questionariosSemIgreja($response);
    }
    $servico = new QuestionarioService();
    $questionario = $servico->questionario($igrejaId, (int) $args['id']);
    if ($questionario === null) {
        return SlimUtils::renderErrorJSON($response, gettext('Questionário não encontrado.'), [], 404);
    }

    return SlimUtils::renderJSON($response, ['questionario' => questionarioParaJson(
        $servico,
        $questionario,
        $servico->contagem($igrejaId)[(int) $questionario->getId()] ?? 0,
        true
    )]);
}

function questionariosSalvar(Request $request, Response $response, array $args): Response
{
    $igrejaId = questionariosIgreja();
    if ($igrejaId === null) {
        return questionariosSemIgreja($response);
    }
    $servico = new QuestionarioService();
    $id = isset($args['id']) ? (int) $args['id'] : null;
    if ($id !== null && $servico->questionario($igrejaId, $id) === null) {
        return SlimUtils::renderErrorJSON($response, gettext('Questionário não encontrado.'), [], 404);
    }
    try {
        $questionario = $servico->salvar($igrejaId, $id, (array) $request->getParsedBody(), (int) AuthenticationManager::getCurrentUser()->getId());
    } catch (InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    }

    return SlimUtils::renderJSON($response, ['questionario' => questionarioParaJson(
        $servico,
        $questionario,
        $servico->contagem($igrejaId)[(int) $questionario->getId()] ?? 0,
        true
    )]);
}

function questionariosDuplicar(Request $request, Response $response, array $args): Response
{
    $igrejaId = questionariosIgreja();
    if ($igrejaId === null) {
        return questionariosSemIgreja($response);
    }
    $servico = new QuestionarioService();
    if ($servico->questionario($igrejaId, (int) $args['id']) === null) {
        return SlimUtils::renderErrorJSON($response, gettext('Questionário não encontrado.'), [], 404);
    }
    $copia = $servico->duplicar($igrejaId, (int) $args['id'], (int) AuthenticationManager::getCurrentUser()->getId());

    return SlimUtils::renderJSON($response, ['questionario' => questionarioParaJson($servico, $copia, 0, false)]);
}

function questionariosExcluir(Request $request, Response $response, array $args): Response
{
    $igrejaId = questionariosIgreja();
    if ($igrejaId === null) {
        return questionariosSemIgreja($response);
    }
    if (!(new QuestionarioService())->excluir($igrejaId, (int) $args['id'])) {
        return SlimUtils::renderErrorJSON($response, gettext('Questionário não encontrado.'), [], 404);
    }

    return SlimUtils::renderJSON($response, ['ok' => true]);
}
