<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\model\ChurchCRM\IndisponibilidadeQuery;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\VolunteerMinistry;
use ChurchCRM\model\ChurchCRM\VolunteerOccurrence;
use ChurchCRM\model\ChurchCRM\VolunteerOccurrenceQuery;
use ChurchCRM\Sara\Assistente\AssistenteService;
use ChurchCRM\Sara\Assistente\FalhaNoAssistente;
use ChurchCRM\Sara\Escala\ConflitosEntreMinisterios;
use ChurchCRM\Sara\Escala\GeradorDeEscala;
use ChurchCRM\Sara\Escala\Indisponibilidades;
use ChurchCRM\Sara\Escala\MatrizDeEscala;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Slim\Middleware\InputSanitizationMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\Volunteer\Middleware\VolunteerCoordinatorRoleAuthMiddleware;
use ChurchCRM\Volunteer\Middleware\VolunteerMinistryMiddleware;
use ChurchCRM\Volunteer\Middleware\VolunteerOccurrenceMiddleware;
use ChurchCRM\Volunteer\Service\VolunteerAuthorizationService;
use ChurchCRM\Volunteer\Service\VolunteerMinistryService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/**
 * Rotas do SARA sobre as escalas: avisos de indisponibilidade, matriz e gerador automático.
 *
 * Avisos de "não posso servir". O voluntário cuida dos seus em /ministries/me (a pessoa vem
 * da sessão, nunca do corpo). O coordenador vê e registra os das pessoas do banco de
 * voluntários do ministério que coordena, por exemplo quando o aviso chega por telefone.
 */
$app->group('/ministries/me/indisponibilidades', function (RouteCollectorProxy $group): void {
    $group->get('', 'listarMinhasIndisponibilidades');
    $group->post('', 'criarMinhaIndisponibilidade')
        ->add(new InputSanitizationMiddleware(['motivo' => 'text']));
    $group->delete('/{id:[0-9]+}', 'removerMinhaIndisponibilidade');
});

$app->group('/ministries/ministries/{ministryId:[0-9]+}/indisponibilidades', function (RouteCollectorProxy $group): void {
    $group->get('', 'listarIndisponibilidadesDoMinisterio');
    $group->post('', 'criarIndisponibilidadeNoMinisterio')
        ->add(new InputSanitizationMiddleware(['personId' => 'int', 'motivo' => 'text']));
    $group->delete('/{id:[0-9]+}', 'removerIndisponibilidadeNoMinisterio');
})->add(new VolunteerMinistryMiddleware())->add(VolunteerCoordinatorRoleAuthMiddleware::class);

$app->group('/ministries/ministries/{ministryId:[0-9]+}', function (RouteCollectorProxy $group): void {
    $group->get('/matriz', 'matrizDeEscalaDoMinisterio');
    $group->get('/gerador', 'simularGeradorDeEscala');
    $group->get('/gerador/revisao', 'revisarGeradorDeEscalaComIa');
    $group->post('/gerador/publicar', 'publicarGeradorDeEscala');
})->add(new VolunteerMinistryMiddleware())->add(VolunteerCoordinatorRoleAuthMiddleware::class);

$app->get('/ministries/occurrences/{occurrenceId:[0-9]+}/conflitos-da-equipe', 'conflitosDaEquipeDaOcorrencia')
    ->add(new VolunteerOccurrenceMiddleware())->add(VolunteerCoordinatorRoleAuthMiddleware::class);

/**
 * @OA\Get(
 *     path="/ministries/me/indisponibilidades",
 *     operationId="listarMinhasIndisponibilidades",
 *     summary="Meus avisos de indisponibilidade que ainda valem",
 *     tags={"Volunteer"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\Response(response=200, description="{indisponibilidades: [...]}")
 * )
 */
function listarMinhasIndisponibilidades(Request $request, Response $response): Response
{
    $pessoaId = (int) AuthenticationManager::getCurrentUser()->getId();

    return SlimUtils::renderJSON($response, ['indisponibilidades' => (new Indisponibilidades())->daPessoa($pessoaId)]);
}

/**
 * @OA\Post(
 *     path="/ministries/me/indisponibilidades",
 *     operationId="criarMinhaIndisponibilidade",
 *     summary="Avisar que não posso servir",
 *     description="tipo periodo (dataInicio, dataFim), semanal (diaSemana 0 = domingo) ou mensal (diaSemana e ordem 1 a 4, 5 = última). horaInicio e horaFim limitam a parte do dia.",
 *     tags={"Volunteer"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\RequestBody(required=true, @OA\JsonContent(
 *         required={"tipo"},
 *         @OA\Property(property="tipo", type="string", enum={"periodo","semanal","mensal"}),
 *         @OA\Property(property="dataInicio", type="string", format="date"),
 *         @OA\Property(property="dataFim", type="string", format="date"),
 *         @OA\Property(property="diaSemana", type="integer"),
 *         @OA\Property(property="ordem", type="integer"),
 *         @OA\Property(property="horaInicio", type="string", example="18:00"),
 *         @OA\Property(property="horaFim", type="string", example="21:00"),
 *         @OA\Property(property="motivo", type="string")
 *     )),
 *     @OA\Response(response=201, description="{indisponibilidade}"),
 *     @OA\Response(response=400, description="Dados inválidos")
 * )
 */
function criarMinhaIndisponibilidade(Request $request, Response $response): Response
{
    $pessoaId = (int) AuthenticationManager::getCurrentUser()->getId();

    return indisponibilidadeCriar($request, $response, $pessoaId);
}

/**
 * @OA\Delete(
 *     path="/ministries/me/indisponibilidades/{id}",
 *     operationId="removerMinhaIndisponibilidade",
 *     summary="Apagar um aviso meu",
 *     tags={"Volunteer"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=404, description="Não existe ou é de outra pessoa")
 * )
 */
function removerMinhaIndisponibilidade(Request $request, Response $response, array $args): Response
{
    $pessoaId = (int) AuthenticationManager::getCurrentUser()->getId();
    if (!(new Indisponibilidades())->remover((int) $args['id'], $pessoaId)) {
        return SlimUtils::renderErrorJSON($response, gettext('Aviso não encontrado.'), [], 404, null, $request);
    }

    return SlimUtils::renderSuccessJSON($response);
}

/**
 * @OA\Get(
 *     path="/ministries/ministries/{ministryId}/indisponibilidades",
 *     operationId="listarIndisponibilidadesDoMinisterio",
 *     summary="Avisos de indisponibilidade das pessoas do banco de voluntários",
 *     tags={"Volunteer"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\Parameter(name="ministryId", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="{pessoas: [{id, nome}], indisponibilidades: [{..., personId, nome}]}"),
 *     @OA\Response(response=403, description="Não coordena este ministério")
 * )
 */
function listarIndisponibilidadesDoMinisterio(Request $request, Response $response): Response
{
    $pessoas = indisponibilidadePessoasDoBanco($request);
    $servico = new Indisponibilidades();
    $avisos = [];
    foreach ($pessoas as $id => $nome) {
        foreach ($servico->daPessoa($id) as $aviso) {
            $avisos[] = ['personId' => $id, 'nome' => $nome] + $aviso;
        }
    }

    return SlimUtils::renderJSON($response, [
        'pessoas' => array_map(static fn (int $id, string $nome): array => ['id' => $id, 'nome' => $nome], array_keys($pessoas), $pessoas),
        'indisponibilidades' => $avisos,
    ]);
}

/**
 * @OA\Post(
 *     path="/ministries/ministries/{ministryId}/indisponibilidades",
 *     operationId="criarIndisponibilidadeNoMinisterio",
 *     summary="Registrar o aviso de uma pessoa do banco de voluntários",
 *     description="Mesmos campos do aviso do próprio voluntário, mais personId.",
 *     tags={"Volunteer"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\Parameter(name="ministryId", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(required=true, @OA\JsonContent(
 *         required={"personId","tipo"},
 *         @OA\Property(property="personId", type="integer"),
 *         @OA\Property(property="tipo", type="string", enum={"periodo","semanal","mensal"})
 *     )),
 *     @OA\Response(response=201, description="{indisponibilidade}"),
 *     @OA\Response(response=400, description="Dados inválidos"),
 *     @OA\Response(response=404, description="A pessoa não está no banco de voluntários")
 * )
 */
function criarIndisponibilidadeNoMinisterio(Request $request, Response $response): Response
{
    $pessoaId = (int) (((array) $request->getParsedBody())['personId'] ?? 0);
    if (!array_key_exists($pessoaId, indisponibilidadePessoasDoBanco($request))) {
        return SlimUtils::renderErrorJSON($response, gettext('Essa pessoa não está no banco de voluntários deste ministério.'), [], 404, null, $request);
    }

    return indisponibilidadeCriar($request, $response, $pessoaId);
}

/**
 * @OA\Delete(
 *     path="/ministries/ministries/{ministryId}/indisponibilidades/{id}",
 *     operationId="removerIndisponibilidadeNoMinisterio",
 *     summary="Apagar o aviso de uma pessoa do banco de voluntários",
 *     tags={"Volunteer"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\Parameter(name="ministryId", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="OK"),
 *     @OA\Response(response=404, description="Não existe ou a pessoa não é do banco")
 * )
 */
function removerIndisponibilidadeNoMinisterio(Request $request, Response $response, array $args): Response
{
    $aviso = IndisponibilidadeQuery::create()->findPk((int) $args['id']);
    $pessoaId = $aviso === null ? 0 : (int) $aviso->getPessoaId();
    if (!array_key_exists($pessoaId, indisponibilidadePessoasDoBanco($request))
        || !(new Indisponibilidades())->remover((int) $args['id'], $pessoaId)) {
        return SlimUtils::renderErrorJSON($response, gettext('Aviso não encontrado.'), [], 404, null, $request);
    }

    return SlimUtils::renderSuccessJSON($response);
}

function indisponibilidadeCriar(Request $request, Response $response, int $pessoaId): Response
{
    try {
        $aviso = (new Indisponibilidades())->criar(
            $pessoaId,
            (array) $request->getParsedBody(),
            (int) AuthenticationManager::getCurrentUser()->getId()
        );
    } catch (\InvalidArgumentException $e) {
        return SlimUtils::renderErrorJSON($response, $e->getMessage(), [], 400, null, $request);
    }

    return SlimUtils::renderJSON($response, ['indisponibilidade' => $aviso], 201);
}

/** @return array<int, string> id → nome das pessoas do banco de voluntários, por nome */
function indisponibilidadePessoasDoBanco(Request $request): array
{
    /** @var VolunteerMinistry $ministerio */
    $ministerio = $request->getAttribute('volunteerMinistry');
    $ids = (new VolunteerMinistryService())->getPoolPersonIds((int) $ministerio->getId());
    if ($ids === []) {
        return [];
    }

    $pessoas = [];
    foreach (PersonQuery::create()->filterById($ids)->orderByFirstName()->orderByLastName()->find() as $pessoa) {
        $pessoas[(int) $pessoa->getId()] = $pessoa->getFullName();
    }

    return $pessoas;
}

/**
 * @OA\Get(
 *     path="/ministries/ministries/{ministryId}/matriz",
 *     operationId="matrizDeEscalaDoMinisterio",
 *     summary="Pessoa × data do ministério, com tudo o que cada pessoa tem no dia e os conflitos",
 *     description="Colunas: as datas em que o ministério serve. Linhas: o banco de voluntários e quem mais estiver escalado nele. Cada célula traz as escalas da pessoa no dia em qualquer ministério ou igreja, com os conflitos do motor, e o aviso de indisponibilidade quando houver.",
 *     tags={"Volunteer"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\Parameter(name="ministryId", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="de", in="query", required=false, @OA\Schema(type="string", format="date")),
 *     @OA\Parameter(name="semanas", in="query", required=false, @OA\Schema(type="integer", minimum=1, maximum=26)),
 *     @OA\Response(response=200, description="{de, ate, datas, pessoas, resumo}"),
 *     @OA\Response(response=403, description="Não coordena este ministério")
 * )
 */
function matrizDeEscalaDoMinisterio(Request $request, Response $response): Response
{
    /** @var VolunteerMinistry $ministerio */
    $ministerio = $request->getAttribute('volunteerMinistry');
    [$de, $ate] = escalaPeriodoPedido($request);

    return SlimUtils::renderJSON($response, ['de' => $de, 'ate' => $ate] + (new MatrizDeEscala())->montar((int) $ministerio->getId(), $de, $ate));
}

/**
 * @OA\Get(
 *     path="/ministries/ministries/{ministryId}/gerador",
 *     operationId="simularGeradorDeEscala",
 *     summary="Simular o preenchimento automático das vagas do ministério",
 *     description="Para cada vaga abaixo do mínimo, escolhe entre o banco de voluntários qualificado quem não tem bloqueio no motor de conflitos, com menos escalas recentes e já marcadas, menos alertas e que serviu há mais tempo. Não grava nada.",
 *     tags={"Volunteer"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\Parameter(name="ministryId", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="de", in="query", required=false, @OA\Schema(type="string", format="date")),
 *     @OA\Parameter(name="semanas", in="query", required=false, @OA\Schema(type="integer", minimum=1, maximum=26)),
 *     @OA\Response(response=200, description="{de, ate, assistente, propostas, lacunas, carga, semanasDeHistorico}"),
 *     @OA\Response(response=403, description="Não coordena este ministério")
 * )
 */
function simularGeradorDeEscala(Request $request, Response $response): Response
{
    /** @var VolunteerMinistry $ministerio */
    $ministerio = $request->getAttribute('volunteerMinistry');
    [$de, $ate] = escalaPeriodoPedido($request);

    return SlimUtils::renderJSON($response, ['de' => $de, 'ate' => $ate, 'assistente' => AssistenteService::ativo()] + (new GeradorDeEscala())->simular((int) $ministerio->getId(), $de, $ate));
}

/**
 * @OA\Get(
 *     path="/ministries/ministries/{ministryId}/gerador/revisao",
 *     operationId="revisarGeradorDeEscalaComIa",
 *     summary="Revisão com IA da simulação do gerador",
 *     description="Refaz a simulação do período e pede ao assistente com IA um resumo, os pontos a conferir e uma mensagem para a equipe. Não grava nada.",
 *     tags={"Volunteer"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\Parameter(name="ministryId", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="de", in="query", required=false, @OA\Schema(type="string", format="date")),
 *     @OA\Parameter(name="semanas", in="query", required=false, @OA\Schema(type="integer", minimum=1, maximum=26)),
 *     @OA\Response(response=200, description="{resumo, atencao, mensagem}"),
 *     @OA\Response(response=400, description="Nada a revisar"),
 *     @OA\Response(response=503, description="Assistente desligado ou indisponível")
 * )
 */
function revisarGeradorDeEscalaComIa(Request $request, Response $response): Response
{
    /** @var VolunteerMinistry $ministerio */
    $ministerio = $request->getAttribute('volunteerMinistry');
    [$de, $ate] = escalaPeriodoPedido($request);
    $simulacao = (new GeradorDeEscala())->simular((int) $ministerio->getId(), $de, $ate);
    try {
        $revisao = (new AssistenteService())->revisaoDeEscala((string) $ministerio->getName(), $de, $ate, $simulacao);
    } catch (\InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    } catch (FalhaNoAssistente $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 503);
    }

    return SlimUtils::renderJSON($response, $revisao);
}

/**
 * @OA\Post(
 *     path="/ministries/ministries/{ministryId}/gerador/publicar",
 *     operationId="publicarGeradorDeEscala",
 *     summary="Gravar as propostas escolhidas da simulação",
 *     description="Cada proposta vira uma escala pendente de resposta, com as mesmas checagens de uma escala manual. O que mudou desde a simulação é recusado e listado em falhas, sem desfazer as demais.",
 *     tags={"Volunteer"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\Parameter(name="ministryId", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(required=true, @OA\JsonContent(
 *         required={"propostas"},
 *         @OA\Property(property="propostas", type="array", @OA\Items(
 *             @OA\Property(property="ocorrenciaId", type="integer"),
 *             @OA\Property(property="posicaoId", type="integer"),
 *             @OA\Property(property="pessoaId", type="integer")
 *         ))
 *     )),
 *     @OA\Response(response=200, description="{publicadas, falhas}"),
 *     @OA\Response(response=400, description="Nenhuma proposta")
 * )
 */
function publicarGeradorDeEscala(Request $request, Response $response): Response
{
    /** @var VolunteerMinistry $ministerio */
    $ministerio = $request->getAttribute('volunteerMinistry');
    $propostas = ((array) $request->getParsedBody())['propostas'] ?? null;
    if (!is_array($propostas) || $propostas === [] || count($propostas) > GeradorDeEscala::MAX_PUBLICAR) {
        return SlimUtils::renderErrorJSON($response, gettext('Escolha ao menos uma proposta para publicar.'), [], 400, null, $request);
    }
    $limpas = [];
    foreach ($propostas as $proposta) {
        if (is_array($proposta)) {
            $limpas[] = [
                'ocorrenciaId' => (int) ($proposta['ocorrenciaId'] ?? 0),
                'posicaoId' => (int) ($proposta['posicaoId'] ?? 0),
                'pessoaId' => (int) ($proposta['pessoaId'] ?? 0),
            ];
        }
    }

    return SlimUtils::renderJSON($response, (new GeradorDeEscala())->publicar((int) $ministerio->getId(), $limpas, AuthenticationManager::getCurrentUser()));
}

/** @return array{0: string, 1: string} de e até (ISO) a partir de ?de= e ?semanas= */
function escalaPeriodoPedido(Request $request): array
{
    $parametros = $request->getQueryParams();
    $de = DateTimeUtils::parseIsoDate($parametros['de'] ?? '', 2000);
    if ($de === '') {
        $de = DateTimeUtils::getTodayDate();
    }
    $semanas = max(1, min(MatrizDeEscala::MAX_SEMANAS, (int) ($parametros['semanas'] ?? 8)));

    return [$de, (new \DateTimeImmutable($de))->modify('+' . ($semanas * 7 - 1) . ' days')->format('Y-m-d')];
}

/**
 * @OA\Get(
 *     path="/ministries/occurrences/{occurrenceId}/conflitos-da-equipe",
 *     operationId="conflitosDaEquipeDaOcorrencia",
 *     summary="Quem desta ocorrência também está escalado em outro ministério no mesmo horário",
 *     description="Olha as escalas que já existem. Mesmo horário segue a severidade da regra de sobreposição; mesmo dia sem horário para comparar é só alerta. podeAbrir diz se quem pediu coordena a outra ocorrência.",
 *     tags={"Volunteer"},
 *     security={{"ApiKeyAuth":{}}},
 *     @OA\Parameter(name="occurrenceId", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="{conflitos: [{pessoaId, pessoa, data, severidade, mesmoHorario, escalas: [{ocorrenciaId, ministerioId, descricao, posicao, status, podeAbrir}]}]}"),
 *     @OA\Response(response=403, description="Sem permissão para esta ocorrência")
 * )
 */
function conflitosDaEquipeDaOcorrencia(Request $request, Response $response): Response
{
    /** @var VolunteerOccurrence $ocorrencia */
    $ocorrencia = $request->getAttribute('volunteerOccurrence');
    $usuario = AuthenticationManager::getCurrentUser();
    $autorizacao = new VolunteerAuthorizationService();
    if (!$autorizacao->canManageOccurrence($usuario, $ocorrencia)) {
        return SlimUtils::renderErrorJSON($response, gettext('Not authorized for this occurrence'), [], 403, null, $request);
    }

    $conflitos = (new ConflitosEntreMinisterios())->nasOcorrencias([(int) $ocorrencia->getId()]);
    $outras = [];
    foreach ($conflitos as &$conflito) {
        foreach ($conflito['escalas'] as &$escala) {
            $id = $escala['ocorrenciaId'];
            if (!array_key_exists($id, $outras)) {
                $outra = $id === (int) $ocorrencia->getId() ? $ocorrencia : VolunteerOccurrenceQuery::create()->findPk($id);
                $outras[$id] = $outra !== null && $autorizacao->canManageOccurrence($usuario, $outra);
            }
            $escala['podeAbrir'] = $outras[$id];
        }
        unset($escala);
    }
    unset($conflito);

    return SlimUtils::renderJSON($response, ['conflitos' => $conflitos]);
}
