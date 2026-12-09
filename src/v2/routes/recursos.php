<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Recurso;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Recursos\RecursosService;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\Middleware\Request\Auth\ViewEventsRoleAuthMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpForbiddenException;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

// Salas e patrimônio: inventário, reservas sem choque de horário, empréstimos e manutenções.
$app->group('/recursos', function (RouteCollectorProxy $group): void {
    $group->get('', 'recursosInventario');
    $group->get('/agenda', 'recursosAgenda');
    $group->get('/reservar', 'recursosVerReserva');
    $group->post('/reservar', 'recursosReservar')->add(new CSRFMiddleware());
    $group->post('/reserva/{reserva:[0-9]+}/cancelar', 'recursosCancelarReserva')->add(new CSRFMiddleware());
    $group->get('/novo', 'recursosEditar');
    $group->post('/novo', 'recursosSalvar')->add(new CSRFMiddleware());
    $group->get('/{recurso:[0-9]+}', 'recursosFicha');
    $group->get('/{recurso:[0-9]+}/editar', 'recursosEditar');
    $group->post('/{recurso:[0-9]+}/editar', 'recursosSalvar')->add(new CSRFMiddleware());
    $group->post('/{recurso:[0-9]+}/baixa', 'recursosBaixa')->add(new CSRFMiddleware());
    $group->get('/{recurso:[0-9]+}/emprestar', 'recursosVerEmprestimo');
    $group->post('/{recurso:[0-9]+}/emprestar', 'recursosEmprestar')->add(new CSRFMiddleware());
    $group->post('/emprestimo/{emprestimo:[0-9]+}/devolver', 'recursosDevolver')->add(new CSRFMiddleware());
    $group->post('/{recurso:[0-9]+}/manutencao', 'recursosManutencao')->add(new CSRFMiddleware());
    $group->post('/manutencao/{manutencao:[0-9]+}/concluir', 'recursosConcluirManutencao')->add(new CSRFMiddleware());
})->add(ViewEventsRoleAuthMiddleware::class);

function recursosIgreja(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === IgrejaContexto::TODAS ? null : ($ativa ?? IgrejaContexto::SEDE);
}

function recursosIgrejaOu404(Request $request): int
{
    return recursosIgreja() ?? throw new HttpNotFoundException($request);
}

function recursosAutor(): int
{
    return (int) AuthenticationManager::getCurrentUser()->getId();
}

function recursosPodeGerenciar(): bool
{
    return RecursosService::podeGerenciar(AuthenticationManager::getCurrentUser());
}

function recursosPodeReservar(): bool
{
    return RecursosService::podeReservar(AuthenticationManager::getCurrentUser());
}

function recursosExigirGestao(Request $request): void
{
    if (!recursosPodeGerenciar()) {
        throw new HttpForbiddenException($request, gettext('Só quem gerencia o patrimônio altera o inventário.'));
    }
}

function recursosRecurso(Request $request, array $args): Recurso
{
    return (new RecursosService())->recurso(recursosIgrejaOu404($request), (int) $args['recurso']) ?? throw new HttpNotFoundException($request);
}

/** @return array<string, mixed> */
function recursosPagina(string $titulo, string $subtitulo, array $trilha): array
{
    $flash = FlashService::take();

    return [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'sPageSubtitle' => $subtitulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs(array_merge([[gettext('Events'), '/event/dashboard'], [gettext('Salas e patrimônio'), '/v2/recursos']], $trilha)),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'podeGerenciar' => recursosPodeGerenciar(),
        'podeReservar' => recursosPodeReservar(),
    ];
}

function recursosRedirecionar(Response $response, string $caminho): Response
{
    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . $caminho);
}

function recursosRender(Response $response, string $template, array $dados): Response
{
    return (new PhpRenderer('templates/recursos/'))->render($response, $template, $dados);
}

function recursosInventario(Request $request, Response $response): Response
{
    $igreja = recursosIgreja();
    $parametros = $request->getQueryParams();
    $tipo = ($parametros['tipo'] ?? '') === RecursosService::EQUIPAMENTO ? RecursosService::EQUIPAMENTO : RecursosService::SALA;
    $busca = mb_substr(trim((string) ($parametros['busca'] ?? '')), 0, 60);
    $baixados = ($parametros['ver'] ?? '') === 'baixados';
    $servico = new RecursosService();

    return recursosRender($response, 'inventario.php', recursosPagina(
        gettext('Salas e patrimônio'),
        gettext('Inventário, reservas sem choque de horário, empréstimos e manutenções'),
        []
    ) + [
        'semIgreja' => $igreja === null,
        'tipo' => $tipo,
        'busca' => $busca,
        'baixados' => $baixados,
        'itens' => $igreja === null ? [] : $servico->recursos($igreja, $tipo, $busca, $baixados),
        'resumo' => $igreja === null ? null : $servico->resumo($igreja),
        'emprestimos' => $igreja === null ? [] : $servico->emprestimosAbertos($igreja),
    ]);
}

function recursosAgenda(Request $request, Response $response): Response
{
    $igreja = recursosIgreja();
    $parametros = $request->getQueryParams();
    $dia = RecursosService::dia((string) ($parametros['semana'] ?? '')) ?? new \DateTimeImmutable('today');
    $inicio = $dia->modify('-' . ((int) $dia->format('w')) . ' days')->setTime(0, 0);
    $fim = $inicio->modify('+7 days');
    $recursoId = (int) ($parametros['recurso'] ?? 0) > 0 ? (int) $parametros['recurso'] : null;
    $servico = new RecursosService();
    $reservas = $igreja === null ? [] : $servico->agenda($igreja, $inicio, $fim, $recursoId);

    return recursosRender($response, 'agenda.php', recursosPagina(
        gettext('Agenda das salas'),
        gettext('Reservas da semana'),
        [[gettext('Agenda')]]
    ) + [
        'semIgreja' => $igreja === null,
        'inicio' => $inicio,
        'reservas' => $reservas,
        'responsaveis' => $igreja === null ? [] : $servico->nomes($igreja, array_map(fn (array $l) => (int) $l['reserva']->getResponsavelId(), $reservas)),
        'recursos' => $igreja === null ? [] : $servico->reservaveis($igreja),
        'recursoId' => $recursoId,
    ]);
}

function recursosVerReserva(Request $request, Response $response, array $args = [], array $dados = [], array $resultado = []): Response
{
    if (!recursosPodeReservar()) {
        throw new HttpForbiddenException($request, gettext('Você não tem permissão para reservar.'));
    }
    $igreja = recursosIgreja();
    if ($igreja === null) {
        FlashService::set(gettext('Escolha uma igreja no seletor do topo para reservar.'), 'warning');

        return recursosRedirecionar($response, '/v2/recursos');
    }
    $servico = new RecursosService();
    $parametros = $request->getQueryParams();
    if ($dados === []) {
        $evento = (int) ($parametros['evento'] ?? 0) > 0 ? $servico->evento($igreja, (int) $parametros['evento']) : null;
        $data = RecursosService::dia((string) ($parametros['data'] ?? ''));
        $dados = [
            'recurso' => (int) ($parametros['recurso'] ?? 0),
            'evento' => $evento?->getId(),
            'titulo' => $evento?->getTitle() ?? '',
            'data' => $evento?->getStart()?->format('Y-m-d') ?? $data?->format('Y-m-d') ?? '',
            'inicio' => $evento?->getStart()?->format('H:i') ?? '',
            'dataFim' => $evento !== null && $evento->getEnd()?->format('Y-m-d') !== $evento->getStart()?->format('Y-m-d') ? $evento->getEnd()?->format('Y-m-d') : '',
            'fim' => $evento?->getEnd()?->format('H:i') ?? '',
        ];
    }
    $evento = (int) ($dados['evento'] ?? 0) > 0 ? $servico->evento($igreja, (int) $dados['evento']) : null;
    $responsavel = (int) ($dados['responsavel'] ?? 0);

    return recursosRender($response, 'reservar.php', recursosPagina(
        gettext('Nova reserva'),
        gettext('O horário é conferido com as outras reservas, os empréstimos e as manutenções'),
        [[gettext('Agenda'), '/v2/recursos/agenda'], [gettext('Nova reserva')]]
    ) + [
        'dados' => $dados,
        'evento' => $evento,
        'recursos' => $servico->reservaveis($igreja),
        'nomeDoResponsavel' => $responsavel > 0 ? $servico->nomeDaPessoa($igreja, $responsavel) : null,
        'erros' => $resultado['erros'] ?? [],
        'conflitos' => $resultado['conflitos'] ?? [],
        'liberavel' => $resultado['liberavel'] ?? false,
    ]);
}

function recursosReservar(Request $request, Response $response): Response
{
    if (!recursosPodeReservar()) {
        throw new HttpForbiddenException($request, gettext('Você não tem permissão para reservar.'));
    }
    $igreja = recursosIgrejaOu404($request);
    $dados = (array) $request->getParsedBody();
    $resultado = (new RecursosService())->reservar($igreja, $dados, recursosAutor(), recursosPodeGerenciar());
    if ($resultado['reserva'] === null) {
        unset($dados['confirmar']);

        return recursosVerReserva($request, $response->withStatus($resultado['erros'] === [] ? 409 : 400), [], $dados, $resultado);
    }
    $reserva = $resultado['reserva'];
    FlashService::set($reserva->getJustificativa() === null ? gettext('Reserva feita.') : gettext('Reserva feita apesar do choque de horário; a justificativa ficou registrada.'));

    return recursosRedirecionar($response, '/v2/recursos/agenda?semana=' . $reserva->getInicio()->format('Y-m-d') . '&recurso=' . (int) $reserva->getRecursoId());
}

function recursosCancelarReserva(Request $request, Response $response, array $args): Response
{
    $servico = new RecursosService();
    $reserva = $servico->reserva(recursosIgrejaOu404($request), (int) $args['reserva']) ?? throw new HttpNotFoundException($request);
    if (!recursosPodeGerenciar() && (int) $reserva->getCriadaPor() !== recursosAutor()) {
        throw new HttpForbiddenException($request, gettext('Só quem fez a reserva ou quem gerencia o patrimônio pode cancelá-la.'));
    }
    $servico->cancelar($reserva, recursosAutor());
    FlashService::set(gettext('Reserva cancelada.'));

    return recursosRedirecionar($response, '/v2/recursos/agenda?semana=' . $reserva->getInicio()->format('Y-m-d'));
}

function recursosFicha(Request $request, Response $response, array $args): Response
{
    $recurso = recursosRecurso($request, $args);
    $servico = new RecursosService();
    $proximas = $servico->proximasReservas($recurso);

    return recursosRender($response, 'ficha.php', recursosPagina(
        (string) $recurso->getNome(),
        $recurso->getTipo() === RecursosService::SALA ? gettext('Sala') : gettext('Equipamento'),
        [[(string) $recurso->getNome()]]
    ) + [
        'recurso' => $recurso,
        'proximas' => $proximas,
        'emprestimos' => $servico->emprestimosDoRecurso($recurso),
        'manutencoes' => $servico->manutencoesDoRecurso($recurso),
        'agora' => new \DateTimeImmutable(),
    ]);
}

function recursosEditar(Request $request, Response $response, array $args, array $dados = [], array $erros = []): Response
{
    recursosExigirGestao($request);
    $recurso = isset($args['recurso']) ? recursosRecurso($request, $args) : null;
    if ($recurso === null && recursosIgreja() === null) {
        FlashService::set(gettext('Escolha uma igreja no seletor do topo para cadastrar.'), 'warning');

        return recursosRedirecionar($response, '/v2/recursos');
    }
    $tipo = $recurso?->getTipo() ?? (($request->getQueryParams()['tipo'] ?? $dados['tipo'] ?? '') === RecursosService::EQUIPAMENTO ? RecursosService::EQUIPAMENTO : RecursosService::SALA);
    $titulo = $recurso !== null ? sprintf(gettext('Editar %s'), $recurso->getNome()) : ($tipo === RecursosService::SALA ? gettext('Nova sala') : gettext('Novo equipamento'));
    $trilha = $recurso === null ? [[$titulo]] : [[(string) $recurso->getNome(), '/v2/recursos/' . (int) $recurso->getId()], [gettext('Editar')]];

    return recursosRender($response, 'editar.php', recursosPagina($titulo, '', $trilha) + [
        'recurso' => $recurso,
        'tipo' => $tipo,
        'dados' => $dados,
        'erros' => $erros,
    ]);
}

function recursosSalvar(Request $request, Response $response, array $args): Response
{
    recursosExigirGestao($request);
    $recurso = isset($args['recurso']) ? recursosRecurso($request, $args) : null;
    $igreja = $recurso === null ? recursosIgrejaOu404($request) : (int) $recurso->getIgrejaId();
    $dados = (array) $request->getParsedBody();
    $resultado = (new RecursosService())->salvarRecurso($igreja, $recurso, $dados);
    if ($resultado['erros'] !== []) {
        return recursosEditar($request, $response->withStatus(400), $args, $dados, $resultado['erros']);
    }
    FlashService::set(gettext('Salvo.'));

    return recursosRedirecionar($response, '/v2/recursos/' . (int) $resultado['recurso']->getId());
}

function recursosBaixa(Request $request, Response $response, array $args): Response
{
    recursosExigirGestao($request);
    $recurso = recursosRecurso($request, $args);
    $baixa = (bool) $recurso->getAtivo();
    (new RecursosService())->darBaixa($recurso, $baixa);
    FlashService::set($baixa ? gettext('Baixa registrada. O item sai do inventário em uso e não aceita reservas.') : gettext('Item de volta ao inventário.'));

    return recursosRedirecionar($response, '/v2/recursos/' . (int) $recurso->getId());
}

function recursosVerEmprestimo(Request $request, Response $response, array $args, array $dados = [], array $resultado = []): Response
{
    recursosExigirGestao($request);
    $recurso = recursosRecurso($request, $args);
    $agora = new \DateTimeImmutable();
    $dados += [
        'saida' => $agora->format('Y-m-d'),
        'saidaHora' => $agora->format('H:i'),
        'previsto' => $agora->modify('+7 days')->format('Y-m-d'),
        'previstoHora' => '18:00',
    ];
    $pessoa = (int) ($dados['pessoa'] ?? 0);

    return recursosRender($response, 'emprestar.php', recursosPagina(
        sprintf(gettext('Emprestar %s'), $recurso->getNome()),
        gettext('A saída é conferida com as reservas e as manutenções do item'),
        [[(string) $recurso->getNome(), '/v2/recursos/' . (int) $recurso->getId()], [gettext('Emprestar')]]
    ) + [
        'recurso' => $recurso,
        'dados' => $dados,
        'nomeDaPessoa' => $pessoa > 0 ? (new RecursosService())->nomeDaPessoa((int) $recurso->getIgrejaId(), $pessoa) : null,
        'erros' => $resultado['erros'] ?? [],
        'conflitos' => $resultado['conflitos'] ?? [],
        'liberavel' => $resultado['liberavel'] ?? false,
    ]);
}

function recursosEmprestar(Request $request, Response $response, array $args): Response
{
    recursosExigirGestao($request);
    $recurso = recursosRecurso($request, $args);
    $dados = (array) $request->getParsedBody();
    $resultado = (new RecursosService())->emprestar($recurso, $dados, recursosAutor(), true);
    if ($resultado['emprestimo'] === null) {
        unset($dados['confirmar']);

        return recursosVerEmprestimo($request, $response->withStatus($resultado['erros'] === [] ? 409 : 400), $args, $dados, $resultado);
    }
    FlashService::set(sprintf(gettext('Empréstimo para %s registrado.'), $resultado['emprestimo']->getNome()));

    return recursosRedirecionar($response, '/v2/recursos/' . (int) $recurso->getId());
}

function recursosDevolver(Request $request, Response $response, array $args): Response
{
    recursosExigirGestao($request);
    $servico = new RecursosService();
    $igreja = recursosIgrejaOu404($request);
    $emprestimo = $servico->emprestimo($igreja, (int) $args['emprestimo']) ?? throw new HttpNotFoundException($request);
    $recurso = $servico->recurso($igreja, (int) $emprestimo->getRecursoId()) ?? throw new HttpNotFoundException($request);
    if ($emprestimo->getDevolvidoEm() === null) {
        $servico->devolver($emprestimo, $recurso, (string) (((array) $request->getParsedBody())['estado'] ?? ''), recursosAutor());
        FlashService::set(gettext('Devolução registrada.'));
    }
    $voltar = (string) (((array) $request->getParsedBody())['voltar'] ?? '');

    return recursosRedirecionar($response, $voltar === 'inventario' ? '/v2/recursos?tipo=equipamento' : '/v2/recursos/' . (int) $recurso->getId());
}

function recursosManutencao(Request $request, Response $response, array $args): Response
{
    recursosExigirGestao($request);
    $recurso = recursosRecurso($request, $args);
    $erros = (new RecursosService())->registrarManutencao($recurso, (array) $request->getParsedBody(), recursosAutor());
    FlashService::set($erros === [] ? gettext('Manutenção registrada.') : implode(' ', $erros), $erros === [] ? 'success' : 'danger');

    return recursosRedirecionar($response, '/v2/recursos/' . (int) $recurso->getId());
}

function recursosConcluirManutencao(Request $request, Response $response, array $args): Response
{
    recursosExigirGestao($request);
    $servico = new RecursosService();
    $manutencao = $servico->manutencao(recursosIgrejaOu404($request), (int) $args['manutencao']) ?? throw new HttpNotFoundException($request);
    $dados = (array) $request->getParsedBody();
    $erros = $servico->concluirManutencao($manutencao, (string) ($dados['fim'] ?? ''), (string) ($dados['custo'] ?? ''));
    FlashService::set($erros === [] ? gettext('Manutenção concluída.') : implode(' ', $erros), $erros === [] ? 'success' : 'danger');

    return recursosRedirecionar($response, '/v2/recursos/' . (int) $manutencao->getRecursoId());
}
