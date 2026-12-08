<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\Questionario;
use ChurchCRM\model\ChurchCRM\RespostaDoQuestionarioQuery;
use ChurchCRM\Portal\Auth\PortalContext;
use ChurchCRM\Portal\PortalNav;
use ChurchCRM\Portal\PortalTwig;
use ChurchCRM\Sara\Pesquisa\QuestionarioService;
use Propel\Runtime\ActiveQuery\Criteria;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

/**
 * Questionários no portal do membro (SARA): os abertos da igreja da pessoa e a página para
 * responder. Respondida aqui, a resposta fica ligada à ficha de quem entrou, salvo num
 * questionário anônimo. Num questionário "só membros", responder de novo troca a resposta anterior.
 */
$group->group('/questionarios', function (RouteCollectorProxy $questionarios): void {
    $questionarios->get('', function (Request $request, Response $response): Response {
        $pessoa = portalQuestionariosPessoa($request);
        $lista = [];
        foreach ((new QuestionarioService())->paraMembro($pessoa) as $item) {
            $q = $item['questionario'];
            $encerraEm = $q->getEncerraEm();
            $lista[] = [
                'id' => (int) $q->getId(),
                'titulo' => (string) $q->getTitulo(),
                'descricao' => mb_strimwidth(trim(preg_replace('/\s+/u', ' ', (string) ($q->getDescricao() ?? '')) ?? ''), 0, 180, '…'),
                'perguntas' => count(QuestionarioService::perguntasDo($q)),
                'anonimo' => $q->getIdentificacao() === QuestionarioService::ANONIMO,
                'encerraEm' => $encerraEm?->format('d/m/Y') ?? '',
                'respondidaEm' => $item['respondidaEm']?->format('d/m/Y') ?? '',
            ];
        }

        return PortalTwig::render($response, 'questionarios/index.html.twig', [
            'pageTitle' => gettext('Questionários'),
            'questionarios' => $lista,
        ], PortalNav::QUESTIONARIOS);
    });

    $questionarios->get('/{id:[0-9]+}', function (Request $request, Response $response, array $args): Response {
        $pessoa = portalQuestionariosPessoa($request);
        $questionario = portalQuestionarioDaRota($request, $pessoa, (int) $args['id']);
        $anterior = $questionario->getIdentificacao() === QuestionarioService::ANONIMO ? null : RespostaDoQuestionarioQuery::create()
            ->filterByQuestionarioId((int) $questionario->getId())
            ->filterByPessoaId((int) $pessoa->getId())
            ->orderByCriadoEm(Criteria::DESC)
            ->findOne();
        $valores = [];
        if ($anterior !== null && $questionario->getIdentificacao() === QuestionarioService::MEMBRO) {
            $dadas = json_decode((string) $anterior->getRespostas(), true);
            $valores = is_array($dadas) ? $dadas : [];
        }

        return portalQuestionarioPagina($response, $questionario, $pessoa, [
            'enviado' => isset($request->getQueryParams()['enviado']),
            'respondidaEm' => $anterior?->getCriadoEm()?->format('d/m/Y') ?? '',
            'valores' => $valores,
        ]);
    });

    $questionarios->post('/{id:[0-9]+}', function (Request $request, Response $response, array $args): Response {
        $pessoa = portalQuestionariosPessoa($request);
        $questionario = portalQuestionarioDaRota($request, $pessoa, (int) $args['id']);
        $dados = (array) $request->getParsedBody();
        try {
            (new QuestionarioService())->receber($questionario, $dados, $pessoa);
        } catch (InvalidArgumentException $erro) {
            return portalQuestionarioPagina($response->withStatus(400), $questionario, $pessoa, [
                'erro' => $erro->getMessage(),
                'valores' => is_array($dados['r'] ?? null) ? $dados['r'] : [],
                'semIdentificar' => !empty($dados['semIdentificar']),
            ]);
        }

        return $response->withStatus(303)->withHeader('Location', SystemURLs::getRootPath() . '/portal/questionarios/' . (int) $questionario->getId() . '?enviado=1');
    });
});

function portalQuestionariosPessoa(Request $request): Person
{
    return PortalContext::person() ?? throw new HttpNotFoundException($request);
}

function portalQuestionarioDaRota(Request $request, Person $pessoa, int $id): Questionario
{
    return (new QuestionarioService())->abertoParaMembro($pessoa, $id) ?? throw new HttpNotFoundException($request);
}

/** @param array<string, mixed> $estado */
function portalQuestionarioPagina(Response $response, Questionario $questionario, Person $pessoa, array $estado): Response
{
    $encerraEm = $questionario->getEncerraEm();

    return PortalTwig::render($response, 'questionarios/responder.html.twig', $estado + [
        'pageTitle' => (string) $questionario->getTitulo(),
        'q' => [
            'id' => (int) $questionario->getId(),
            'titulo' => (string) $questionario->getTitulo(),
            'descricao' => (string) ($questionario->getDescricao() ?? ''),
            'perguntas' => QuestionarioService::perguntasParaResponder($questionario),
            'identificacao' => (string) $questionario->getIdentificacao(),
            'aberto' => QuestionarioService::aceitaRespostas($questionario),
            'encerraEm' => $encerraEm?->format('d/m/Y') ?? '',
            'agradecimento' => (string) ($questionario->getAgradecimento() ?? ''),
        ],
        'pessoa' => $pessoa->getFullName(),
        'erro' => null,
        'enviado' => false,
        'respondidaEm' => '',
        'valores' => [],
        'semIdentificar' => false,
    ], PortalNav::QUESTIONARIOS);
}
