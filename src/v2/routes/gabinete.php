<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Atendimento;
use ChurchCRM\Sara\Gabinete\Agenda;
use ChurchCRM\Sara\Gabinete\GabineteService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpForbiddenException;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

// Gabinete pastoral: agenda de atendimentos e anotações confidenciais, só para o cuidado pastoral.
$app->group('/gabinete', function (RouteCollectorProxy $group): void {
    $group->get('', 'gabineteAgenda');
    $group->get('/novo', 'gabineteNovo');
    $group->post('/novo', 'gabineteCriar')->add(new CSRFMiddleware());
    $group->get('/pessoa/{pessoa:[0-9]+}', 'gabinetePessoa');
    $group->post('/pessoa/{pessoa:[0-9]+}/anotar', 'gabineteAnotarPessoa')->add(new CSRFMiddleware());
    $group->post('/anotacao/{anotacao:[0-9]+}/{acao:editar|excluir}', 'gabineteMudarAnotacao')->add(new CSRFMiddleware());
    $group->get('/{atendimento:[0-9]+}', 'gabineteAtendimento');
    $group->post('/{atendimento:[0-9]+}/marcar', 'gabineteMarcar')->add(new CSRFMiddleware());
    $group->post('/{atendimento:[0-9]+}/anotar', 'gabineteAnotarAtendimento')->add(new CSRFMiddleware());
    $group->post('/{atendimento:[0-9]+}/{status:realizado|faltou|cancelado|agendado}', 'gabineteStatus')->add(new CSRFMiddleware());
})->add(function (Request $request, $handler) {
    if (!GabineteService::podeAtender(AuthenticationManager::getCurrentUser())) {
        throw new HttpForbiddenException($request, gettext('O gabinete pastoral é só do cuidado pastoral.'));
    }

    return $handler->handle($request);
});

function gabineteIgreja(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === IgrejaContexto::TODAS ? null : ($ativa ?? IgrejaContexto::SEDE);
}

function gabineteIgrejaOu404(Request $request): int
{
    return gabineteIgreja() ?? throw new HttpNotFoundException($request);
}

function gabineteUsuario(): int
{
    return (int) AuthenticationManager::getCurrentUser()->getId();
}

/** @return array<string, mixed> */
function gabinetePagina(string $titulo, string $subtitulo, array $trilha): array
{
    $flash = FlashService::take();

    return [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'sPageSubtitle' => $subtitulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs(array_merge([[gettext('Gabinete pastoral'), '/v2/gabinete']], $trilha)),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'tipos' => GabineteService::tipos(),
        'situacoes' => GabineteService::situacoes(),
        'usuarioId' => gabineteUsuario(),
    ];
}

function gabineteRedirecionar(Response $response, string $caminho): Response
{
    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . $caminho);
}

function gabineteRender(Response $response, string $template, array $dados): Response
{
    return (new PhpRenderer('templates/gabinete/'))->render($response, $template, $dados);
}

function gabineteAtendimentoDe(Request $request, array $args): Atendimento
{
    return (new GabineteService())->atendimento(gabineteIgrejaOu404($request), (int) $args['atendimento']) ?? throw new HttpNotFoundException($request);
}

function gabineteAgenda(Request $request, Response $response): Response
{
    $igreja = gabineteIgreja();
    $p = $request->getQueryParams();
    $dia = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($p['semana'] ?? '')) ? (\DateTimeImmutable::createFromFormat('!Y-m-d', $p['semana']) ?: new \DateTimeImmutable('today')) : new \DateTimeImmutable('today');
    $segunda = Agenda::inicioDaSemana($dia);
    $servico = new GabineteService();
    $pastores = $igreja === null ? [] : $servico->pastores($igreja);
    $filtro = (string) ($p['pastor'] ?? '');
    if ($filtro === '') {
        $filtro = isset($pastores[gabineteUsuario()]) ? (string) gabineteUsuario() : 'todos';
    }
    $pastor = $filtro !== 'todos' && isset($pastores[(int) $filtro]) ? (int) $filtro : null;

    return gabineteRender($response, 'agenda.php', gabinetePagina(
        gettext('Gabinete pastoral'),
        gettext('Agenda de atendimentos, pedidos do portal e anotações confidenciais'),
        []
    ) + [
        'semIgreja' => $igreja === null,
        'segunda' => $segunda,
        'pastores' => $pastores,
        'pastor' => $pastor,
        'semana' => $igreja === null ? [] : $servico->semana($igreja, $segunda, $pastor),
        'solicitacoes' => $igreja === null ? [] : $servico->solicitacoes($igreja),
        'resumo' => $igreja === null ? null : $servico->resumo($igreja, $segunda, $pastor),
    ]);
}

function gabineteNovo(Request $request, Response $response, array $args = [], array $dados = [], array $erros = [], ?string $conflito = null): Response
{
    $igreja = gabineteIgreja();
    if ($igreja === null) {
        FlashService::set(gettext('Escolha uma igreja no seletor do topo para marcar o atendimento.'), 'warning');

        return gabineteRedirecionar($response, '/v2/gabinete');
    }
    $servico = new GabineteService();
    $p = $request->getQueryParams();
    $dados += [
        'pastor' => (string) gabineteUsuario(),
        'data' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($p['data'] ?? '')) ? $p['data'] : '',
        'duracao' => '60',
        'tipo' => 'aconselhamento',
        'pessoa' => (string) (int) ($p['pessoa'] ?? 0),
    ];
    $pessoa = (int) $dados['pessoa'];

    return gabineteRender($response, 'novo.php', gabinetePagina(gettext('Marcar atendimento'), gettext('Aconselhamento, visita ou conversa com o pastor'), [[gettext('Marcar atendimento')]]) + [
        'dados' => $dados,
        'erros' => $erros,
        'conflito' => $conflito,
        'pastores' => $servico->pastores($igreja),
        'nomeDaPessoa' => $pessoa > 0 ? ($servico->nomes($igreja, [$pessoa])[$pessoa] ?? null) : null,
    ]);
}

function gabineteCriar(Request $request, Response $response): Response
{
    $igreja = gabineteIgrejaOu404($request);
    $dados = (array) $request->getParsedBody();
    $resultado = (new GabineteService())->marcar($igreja, $dados, gabineteUsuario());
    if ($resultado['atendimento'] === null) {
        return gabineteNovo($request, $response->withStatus($resultado['conflito'] !== null ? 409 : 400), [], $dados, $resultado['erros'], $resultado['conflito']);
    }
    FlashService::set(gettext('Atendimento marcado.'));

    return gabineteRedirecionar($response, '/v2/gabinete/' . (int) $resultado['atendimento']->getId());
}

function gabineteAtendimento(Request $request, Response $response, array $args = [], array $dados = [], array $erros = [], ?string $conflito = null): Response
{
    $atendimento = gabineteAtendimentoDe($request, $args);
    $servico = new GabineteService();
    $igreja = (int) $atendimento->getIgrejaId();
    $nome = $servico->nomeDe($igreja, $atendimento);
    $inicio = $atendimento->getInicio();

    return gabineteRender($response, 'atendimento.php', gabinetePagina(
        sprintf(gettext('Atendimento de %s'), $nome),
        (GabineteService::tipos()[(string) $atendimento->getTipo()] ?? '') . ($inicio !== null ? ' · ' . $inicio->format('d/m/Y H:i') : ''),
        [[$nome]]
    ) + [
        'atendimento' => $atendimento,
        'nome' => $nome,
        'pastores' => $servico->pastores($igreja),
        'dados' => $dados,
        'erros' => $erros,
        'conflito' => $conflito,
        'anotacoes' => $servico->anotacoes($igreja, gabineteUsuario(), $atendimento->getPessoaId(), (int) $atendimento->getId()),
    ]);
}

function gabineteMarcar(Request $request, Response $response, array $args): Response
{
    $atendimento = gabineteAtendimentoDe($request, $args);
    $dados = (array) $request->getParsedBody();
    $resultado = (new GabineteService())->marcar((int) $atendimento->getIgrejaId(), $dados, gabineteUsuario(), $atendimento);
    if ($resultado['atendimento'] === null) {
        $atendimento->reload();

        return gabineteAtendimento($request, $response->withStatus($resultado['conflito'] !== null ? 409 : 400), $args, $dados, $resultado['erros'], $resultado['conflito']);
    }
    FlashService::set(gettext('Horário salvo.'));

    return gabineteRedirecionar($response, '/v2/gabinete/' . (int) $atendimento->getId());
}

function gabineteStatus(Request $request, Response $response, array $args): Response
{
    $atendimento = gabineteAtendimentoDe($request, $args);
    if ((new GabineteService())->mudarStatus($atendimento, $args['status'])) {
        FlashService::set(match ($args['status']) {
            GabineteService::REALIZADO => gettext('Atendimento marcado como realizado.'),
            GabineteService::FALTOU => gettext('Registrado que a pessoa não compareceu.'),
            GabineteService::CANCELADO => gettext('Atendimento cancelado.'),
            default => gettext('Atendimento voltou para a agenda.'),
        });
    } else {
        FlashService::set(gettext('Essa mudança não vale para este atendimento.'), 'warning');
    }

    return gabineteRedirecionar($response, '/v2/gabinete/' . (int) $atendimento->getId());
}

function gabineteAnotarAtendimento(Request $request, Response $response, array $args): Response
{
    $atendimento = gabineteAtendimentoDe($request, $args);
    $dados = (array) $request->getParsedBody();
    $erro = (new GabineteService())->anotar((int) $atendimento->getIgrejaId(), gabineteUsuario(), $atendimento->getPessoaId(), (int) $atendimento->getId(), (string) ($dados['texto'] ?? ''), (string) ($dados['sigilo'] ?? ''));
    FlashService::set($erro ?? gettext('Anotação guardada.'), $erro === null ? 'success' : 'danger');

    return gabineteRedirecionar($response, '/v2/gabinete/' . (int) $atendimento->getId() . '#anotacoes');
}

function gabinetePessoa(Request $request, Response $response, array $args): Response
{
    $igreja = gabineteIgrejaOu404($request);
    $pessoa = (int) $args['pessoa'];
    $servico = new GabineteService();
    $nome = $servico->nomes($igreja, [$pessoa])[$pessoa] ?? throw new HttpNotFoundException($request);

    return gabineteRender($response, 'pessoa.php', gabinetePagina(
        $nome,
        gettext('Histórico no gabinete pastoral'),
        [[$nome]]
    ) + [
        'pessoaId' => $pessoa,
        'nome' => $nome,
        'atendimentos' => $servico->daPessoa($igreja, $pessoa),
        'anotacoes' => $servico->anotacoes($igreja, gabineteUsuario(), $pessoa),
    ]);
}

function gabineteAnotarPessoa(Request $request, Response $response, array $args): Response
{
    $igreja = gabineteIgrejaOu404($request);
    $pessoa = (int) $args['pessoa'];
    $servico = new GabineteService();
    if (!isset($servico->nomes($igreja, [$pessoa])[$pessoa])) {
        throw new HttpNotFoundException($request);
    }
    $dados = (array) $request->getParsedBody();
    $erro = $servico->anotar($igreja, gabineteUsuario(), $pessoa, null, (string) ($dados['texto'] ?? ''), (string) ($dados['sigilo'] ?? ''));
    FlashService::set($erro ?? gettext('Anotação guardada.'), $erro === null ? 'success' : 'danger');

    return gabineteRedirecionar($response, '/v2/gabinete/pessoa/' . $pessoa . '#anotacoes');
}

function gabineteMudarAnotacao(Request $request, Response $response, array $args): Response
{
    $servico = new GabineteService();
    $anotacao = $servico->anotacaoDoAutor(gabineteIgrejaOu404($request), gabineteUsuario(), (int) $args['anotacao']) ?? throw new HttpNotFoundException($request);
    $destino = $anotacao->getAtendimentoId() !== null ? '/v2/gabinete/' . (int) $anotacao->getAtendimentoId() : '/v2/gabinete/pessoa/' . (int) $anotacao->getPessoaId();
    if ($args['acao'] === 'excluir') {
        $servico->excluirAnotacao($anotacao);
        FlashService::set(gettext('Anotação apagada.'));
    } else {
        $dados = (array) $request->getParsedBody();
        $erro = $servico->editarAnotacao($anotacao, (string) ($dados['texto'] ?? ''), (string) ($dados['sigilo'] ?? ''));
        FlashService::set($erro ?? gettext('Anotação alterada.'), $erro === null ? 'success' : 'danger');
    }

    return gabineteRedirecionar($response, $destino . '#anotacoes');
}
