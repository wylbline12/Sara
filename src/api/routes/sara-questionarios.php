<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\model\ChurchCRM\Questionario;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Pesquisa\QuestionarioService;
use ChurchCRM\Sara\Pesquisa\ResultadosDoQuestionario;
use ChurchCRM\Sara\Pesquisa\SugestoesDeMinisterio;
use ChurchCRM\Volunteer\VolunteerException;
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
    $group->get('/{id:[0-9]+}/resultados', 'questionariosResultados');
    $group->get('/{id:[0-9]+}/respostas', 'questionariosRespostas');
    $group->get('/{id:[0-9]+}/planilha', 'questionariosPlanilha');
    $group->get('/{id:[0-9]+}/qrcode', 'questionariosQrCode');
    $group->get('/{id:[0-9]+}/sugestoes', 'questionariosSugestoes');
    $group->post('/{id:[0-9]+}/respostas/{resposta:[0-9]+}/ministerio', 'questionariosIncluirNoMinisterio');
    $group->put('/{id:[0-9]+}/respostas/{resposta:[0-9]+}/pessoa', 'questionariosLigarPessoa');
    $group->delete('/{id:[0-9]+}/respostas/{resposta:[0-9]+}', 'questionariosExcluirResposta');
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

/** O questionário da igreja ativa pedido na rota, ou a resposta de erro a devolver. */
function questionarioDaRota(Response $response, array $args): Questionario|Response
{
    $igrejaId = questionariosIgreja();
    if ($igrejaId === null) {
        return questionariosSemIgreja($response);
    }

    return (new QuestionarioService())->questionario($igrejaId, (int) $args['id'])
        ?? SlimUtils::renderErrorJSON($response, gettext('Questionário não encontrado.'), [], 404);
}

function questionariosResultados(Request $request, Response $response, array $args): Response
{
    $questionario = questionarioDaRota($response, $args);
    if ($questionario instanceof Response) {
        return $questionario;
    }
    $filtro = ResultadosDoQuestionario::normalizarFiltro($request->getQueryParams());

    return SlimUtils::renderJSON($response, (new ResultadosDoQuestionario())->painel($questionario, $filtro) + [
        'filtro' => $filtro,
        'limite' => ResultadosDoQuestionario::LIMITE,
        'temMinisterios' => SugestoesDeMinisterio::temMinisterios($questionario),
    ]);
}

function questionariosRespostas(Request $request, Response $response, array $args): Response
{
    $questionario = questionarioDaRota($response, $args);
    if ($questionario instanceof Response) {
        return $questionario;
    }
    $parametros = $request->getQueryParams();

    return SlimUtils::renderJSON($response, (new ResultadosDoQuestionario())->pagina(
        $questionario,
        ResultadosDoQuestionario::normalizarFiltro($parametros),
        (int) ($parametros['pagina'] ?? 1)
    ));
}

function questionariosPlanilha(Request $request, Response $response, array $args): Response
{
    $questionario = questionarioDaRota($response, $args);
    if ($questionario instanceof Response) {
        return $questionario;
    }
    $linhas = (new ResultadosDoQuestionario())->planilha($questionario, ResultadosDoQuestionario::normalizarFiltro($request->getQueryParams()));
    $arquivo = 'respostas-' . $questionario->getSlug() . '-' . date('Y-m-d') . '.csv';
    $response->getBody()->write(ResultadosDoQuestionario::csv($linhas));

    return $response
        ->withHeader('Content-Type', 'text/csv; charset=utf-8')
        ->withHeader('Content-Disposition', 'attachment; filename="' . $arquivo . '"')
        ->withHeader('Cache-Control', 'no-store')
        ->withHeader('X-Content-Type-Options', 'nosniff');
}

function questionariosExcluirResposta(Request $request, Response $response, array $args): Response
{
    $questionario = questionarioDaRota($response, $args);
    if ($questionario instanceof Response) {
        return $questionario;
    }
    if (!(new ResultadosDoQuestionario())->excluir((int) $questionario->getIgrejaId(), (int) $questionario->getId(), (int) $args['resposta'])) {
        return SlimUtils::renderErrorJSON($response, gettext('Resposta não encontrada.'), [], 404);
    }

    return SlimUtils::renderJSON($response, ['ok' => true]);
}

function questionariosQrCode(Request $request, Response $response, array $args): Response
{
    $questionario = questionarioDaRota($response, $args);
    if ($questionario instanceof Response) {
        return $questionario;
    }
    $parametros = $request->getQueryParams();
    $formato = ($parametros['formato'] ?? '') === 'png' ? 'png' : 'svg';
    $qr = (new QuestionarioService())->qrCode($questionario, $formato);
    $response->getBody()->write($qr['conteudo']);
    $response = $response
        ->withHeader('Content-Type', $qr['tipo'])
        ->withHeader('Cache-Control', 'private, no-cache')
        ->withHeader('X-Content-Type-Options', 'nosniff');
    if (isset($parametros['baixar'])) {
        $response = $response->withHeader('Content-Disposition', 'attachment; filename="qrcode-' . $questionario->getSlug() . '.' . $formato . '"');
    }

    return $response;
}

function questionariosSugestoes(Request $request, Response $response, array $args): Response
{
    $questionario = questionarioDaRota($response, $args);
    if ($questionario instanceof Response) {
        return $questionario;
    }

    return SlimUtils::renderJSON($response, ['sugestoes' => (new SugestoesDeMinisterio())->lista($questionario, AuthenticationManager::getCurrentUser())]);
}

function questionariosIncluirNoMinisterio(Request $request, Response $response, array $args): Response
{
    $questionario = questionarioDaRota($response, $args);
    if ($questionario instanceof Response) {
        return $questionario;
    }
    $dados = (array) $request->getParsedBody();
    try {
        $incluida = (new SugestoesDeMinisterio())->incluir($questionario, (int) $args['resposta'], (int) ($dados['ministerio'] ?? 0), AuthenticationManager::getCurrentUser());
    } catch (InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    } catch (VolunteerException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getStatusCode() === 403 ? gettext('Só quem cuida deste ministério pode incluir voluntários nele.') : $erro->getMessage(), [], $erro->getStatusCode());
    }

    return SlimUtils::renderJSON($response, ['incluida' => $incluida]);
}

function questionariosLigarPessoa(Request $request, Response $response, array $args): Response
{
    $questionario = questionarioDaRota($response, $args);
    if ($questionario instanceof Response) {
        return $questionario;
    }
    $dados = (array) $request->getParsedBody();
    try {
        (new SugestoesDeMinisterio())->ligar($questionario, (int) $args['resposta'], (int) ($dados['pessoa'] ?? 0));
    } catch (InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    }

    return SlimUtils::renderJSON($response, ['ok' => true]);
}
