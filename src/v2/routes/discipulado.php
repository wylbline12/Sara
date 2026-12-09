<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Caminhada;
use ChurchCRM\model\ChurchCRM\Trilha;
use ChurchCRM\model\ChurchCRM\TrilhaQuery;
use ChurchCRM\Sara\Discipulado\DiscipuladoService;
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

// Trilhas de discipulado: quem cuida das pessoas monta as trilhas e acompanha todos; o mentor
// acompanha só quem caminha com ele e registra as etapas que essas pessoas concluem.
$app->group('/discipulado', function (RouteCollectorProxy $group): void {
    $group->get('', 'discipuladoInicio');
    $group->get('/conferir', 'discipuladoConferir');
    $group->get('/nova', 'discipuladoEditar');
    $group->post('/nova', 'discipuladoSalvar')->add(new CSRFMiddleware());
    $group->get('/{trilha:[0-9]+}', 'discipuladoTrilha');
    $group->get('/{trilha:[0-9]+}/editar', 'discipuladoEditar');
    $group->post('/{trilha:[0-9]+}/editar', 'discipuladoSalvar')->add(new CSRFMiddleware());
    $group->post('/{trilha:[0-9]+}/arquivar', 'discipuladoArquivar')->add(new CSRFMiddleware());
    $group->post('/{trilha:[0-9]+}/inscrever', 'discipuladoInscrever')->add(new CSRFMiddleware());
    $group->get('/caminhada/{caminhada:[0-9]+}', 'discipuladoCaminhada');
    $group->get('/caminhada/{caminhada:[0-9]+}/certificado', 'discipuladoCertificado');
    $group->post('/caminhada/{caminhada:[0-9]+}/etapa/{etapa:[0-9]+}/{acao:concluir|desfazer}', 'discipuladoEtapa')->add(new CSRFMiddleware());
    $group->post('/caminhada/{caminhada:[0-9]+}/{acao:pausar|retomar|desistir}', 'discipuladoStatus')->add(new CSRFMiddleware());
    $group->post('/caminhada/{caminhada:[0-9]+}/ajustar', 'discipuladoAjustar')->add(new CSRFMiddleware());
});

function discipuladoIgreja(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === IgrejaContexto::TODAS ? null : ($ativa ?? IgrejaContexto::SEDE);
}

function discipuladoIgrejaOu404(Request $request): int
{
    return discipuladoIgreja() ?? throw new HttpNotFoundException($request);
}

function discipuladoEu(): int
{
    return (int) AuthenticationManager::getCurrentUser()->getId();
}

function discipuladoPodeGerenciar(): bool
{
    return DiscipuladoService::podeGerenciar(AuthenticationManager::getCurrentUser());
}

function discipuladoExigirGestao(Request $request): void
{
    if (!discipuladoPodeGerenciar()) {
        throw new HttpForbiddenException($request, gettext('Só quem cuida do cadastro de pessoas monta e altera as trilhas.'));
    }
}

function discipuladoTrilhaDe(Request $request, array $args): Trilha
{
    return (new DiscipuladoService())->trilha(discipuladoIgrejaOu404($request), (int) $args['trilha']) ?? throw new HttpNotFoundException($request);
}

/** A caminhada, se quem pede cuida das pessoas ou é o mentor dela. */
function discipuladoCaminhadaDe(Request $request, array $args): Caminhada
{
    $caminhada = (new DiscipuladoService())->caminhada(discipuladoIgrejaOu404($request), (int) $args['caminhada']) ?? throw new HttpNotFoundException($request);
    if (!discipuladoPodeGerenciar() && (int) $caminhada->getMentorId() !== discipuladoEu()) {
        throw new HttpNotFoundException($request);
    }

    return $caminhada;
}

/** @return array<string, mixed> */
function discipuladoPagina(string $titulo, string $subtitulo, array $trilha): array
{
    $flash = FlashService::take();

    return [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'sPageSubtitle' => $subtitulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs(array_merge([[gettext('Discipulado'), '/v2/discipulado']], $trilha)),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'podeGerenciar' => discipuladoPodeGerenciar(),
    ];
}

function discipuladoRedirecionar(Response $response, string $caminho): Response
{
    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . $caminho);
}

function discipuladoRender(Response $response, string $template, array $dados): Response
{
    return (new PhpRenderer('templates/discipulado/'))->render($response, $template, $dados);
}

function discipuladoInicio(Request $request, Response $response): Response
{
    $igreja = discipuladoIgreja();
    $gestor = discipuladoPodeGerenciar();
    if (!$gestor && ($igreja === null || !DiscipuladoService::eMentor($igreja, discipuladoEu()))) {
        throw new HttpForbiddenException($request, gettext('O discipulado fica com quem cuida das pessoas e com os mentores.'));
    }
    $arquivadas = ($request->getQueryParams()['ver'] ?? '') === 'arquivadas';
    $servico = new DiscipuladoService();

    return discipuladoRender($response, 'inicio.php', discipuladoPagina(
        gettext('Discipulado'),
        gettext('Trilhas com etapas, quem caminha em cada uma e quem acompanha'),
        []
    ) + [
        'semIgreja' => $igreja === null,
        'arquivadas' => $arquivadas,
        'trilhas' => $igreja === null || !$gestor ? [] : $servico->trilhas($igreja, $arquivadas),
        'discipulos' => $igreja === null ? [] : $servico->discipulos($igreja, discipuladoEu()),
    ]);
}

function discipuladoConferir(Request $request, Response $response): Response
{
    discipuladoExigirGestao($request);
    $igreja = discipuladoIgrejaOu404($request);
    $codigo = mb_substr(trim((string) ($request->getQueryParams()['codigo'] ?? '')), 0, 20);
    $servico = new DiscipuladoService();
    $caminhada = $codigo === '' ? null : $servico->conferir($igreja, $codigo);
    if ($caminhada !== null) {
        return discipuladoRedirecionar($response, '/v2/discipulado/caminhada/' . (int) $caminhada->getId());
    }
    FlashService::set($codigo === '' ? gettext('Digite o código impresso no certificado.') : gettext('Nenhum certificado desta igreja tem esse código.'), 'warning');

    return discipuladoRedirecionar($response, '/v2/discipulado');
}

function discipuladoTrilha(Request $request, Response $response, array $args, array $dados = [], array $erros = []): Response
{
    discipuladoExigirGestao($request);
    $trilha = discipuladoTrilhaDe($request, $args);
    $parametros = $request->getQueryParams();
    $situacao = in_array($parametros['situacao'] ?? '', DiscipuladoService::STATUS, true) ? $parametros['situacao'] : '';
    $busca = mb_substr(trim((string) ($parametros['busca'] ?? '')), 0, 60);
    $servico = new DiscipuladoService();

    return discipuladoRender($response, 'trilha.php', discipuladoPagina(
        (string) $trilha->getNome(),
        $trilha->getAtiva() ? gettext('Trilha de discipulado') : gettext('Trilha arquivada'),
        [[(string) $trilha->getNome()]]
    ) + [
        'trilha' => $trilha,
        'etapas' => $servico->etapas($trilha),
        'funil' => $servico->funil($trilha),
        'caminhando' => $servico->caminhando($trilha),
        'caminhadas' => $servico->caminhadas($trilha, $situacao, $busca),
        'situacao' => $situacao,
        'busca' => $busca,
        'dados' => $dados,
        'erros' => $erros,
        'nomes' => $servico->nomes((int) $trilha->getIgrejaId(), [(int) ($dados['pessoa'] ?? 0), (int) ($dados['mentor'] ?? 0)]),
    ]);
}

function discipuladoEditar(Request $request, Response $response, array $args, array $dados = [], array $erros = []): Response
{
    discipuladoExigirGestao($request);
    $trilha = isset($args['trilha']) ? discipuladoTrilhaDe($request, $args) : null;
    if ($trilha === null && discipuladoIgreja() === null) {
        FlashService::set(gettext('Escolha uma igreja no seletor do topo para criar a trilha.'), 'warning');

        return discipuladoRedirecionar($response, '/v2/discipulado');
    }
    $titulo = $trilha === null ? gettext('Nova trilha') : sprintf(gettext('Editar %s'), $trilha->getNome());
    $caminho = $trilha === null ? [[$titulo]] : [[(string) $trilha->getNome(), '/v2/discipulado/' . (int) $trilha->getId()], [gettext('Editar')]];
    $etapas = $dados !== []
        ? DiscipuladoService::etapasDoFormulario($dados)
        : array_map(fn ($e): array => ['id' => (int) $e->getId(), 'nome' => (string) $e->getNome(), 'descricao' => (string) $e->getDescricao()], $trilha === null ? [] : (new DiscipuladoService())->etapas($trilha));

    return discipuladoRender($response, 'editar.php', discipuladoPagina($titulo, gettext('As etapas valem na ordem em que aparecem'), $caminho) + [
        'trilha' => $trilha,
        'dados' => $dados,
        'etapas' => $etapas,
        'erros' => $erros,
    ]);
}

function discipuladoSalvar(Request $request, Response $response, array $args): Response
{
    discipuladoExigirGestao($request);
    $trilha = isset($args['trilha']) ? discipuladoTrilhaDe($request, $args) : null;
    $igreja = $trilha === null ? discipuladoIgrejaOu404($request) : (int) $trilha->getIgrejaId();
    $dados = (array) $request->getParsedBody();
    $resultado = (new DiscipuladoService())->salvarTrilha($igreja, $trilha, $dados);
    if ($resultado['erros'] !== []) {
        return discipuladoEditar($request, $response->withStatus(400), $args, $dados, $resultado['erros']);
    }
    FlashService::set(gettext('Trilha salva.'));

    return discipuladoRedirecionar($response, '/v2/discipulado/' . (int) $resultado['trilha']->getId());
}

function discipuladoArquivar(Request $request, Response $response, array $args): Response
{
    discipuladoExigirGestao($request);
    $trilha = discipuladoTrilhaDe($request, $args);
    $arquivar = (bool) $trilha->getAtiva();
    (new DiscipuladoService())->arquivar($trilha, $arquivar);
    FlashService::set($arquivar ? gettext('Trilha arquivada. Quem já caminhava nela continua no histórico.') : gettext('Trilha de volta.'));

    return discipuladoRedirecionar($response, '/v2/discipulado/' . (int) $trilha->getId());
}

function discipuladoInscrever(Request $request, Response $response, array $args): Response
{
    discipuladoExigirGestao($request);
    $trilha = discipuladoTrilhaDe($request, $args);
    $dados = (array) $request->getParsedBody();
    $resultado = (new DiscipuladoService())->inscrever($trilha, $dados, discipuladoEu());
    if ($resultado['erros'] !== []) {
        return discipuladoTrilha($request->withQueryParams([]), $response->withStatus(400), $args, $dados, $resultado['erros']);
    }
    FlashService::set(gettext('Caminhada iniciada.'));

    return discipuladoRedirecionar($response, '/v2/discipulado/caminhada/' . (int) $resultado['caminhada']->getId());
}

function discipuladoCaminhada(Request $request, Response $response, array $args): Response
{
    $caminhada = discipuladoCaminhadaDe($request, $args);
    $servico = new DiscipuladoService();
    $trilha = TrilhaQuery::create()->findPk((int) $caminhada->getTrilhaId());
    $igreja = (int) $caminhada->getIgrejaId();
    $passos = [];
    foreach ($servico->passos($caminhada) as $passo) {
        $passos[(int) $passo->getEtapaId()] = $passo;
    }
    $nomes = $servico->nomes($igreja, [(int) $caminhada->getPessoaId(), (int) $caminhada->getMentorId(), ...array_map(fn ($p): int => (int) $p->getRegistradoPor(), $passos)]);
    $pessoa = $nomes[(int) $caminhada->getPessoaId()] ?? gettext('Pessoa removida');
    $gestor = discipuladoPodeGerenciar();

    return discipuladoRender($response, 'caminhada.php', discipuladoPagina(
        $pessoa,
        (string) $trilha->getNome(),
        $gestor ? [[(string) $trilha->getNome(), '/v2/discipulado/' . (int) $trilha->getId()], [$pessoa]] : [[$pessoa]]
    ) + [
        'caminhada' => $caminhada,
        'trilha' => $trilha,
        'pessoa' => $pessoa,
        'nomes' => $nomes,
        'etapas' => $servico->etapas($trilha, true),
        'passos' => $passos,
        'progresso' => $servico->progresso($caminhada, $trilha),
        'outras' => array_values(array_filter($servico->daPessoa($igreja, (int) $caminhada->getPessoaId()), fn (array $l): bool => (int) $l['caminhada']->getId() !== (int) $caminhada->getId())),
    ]);
}

function discipuladoEtapa(Request $request, Response $response, array $args): Response
{
    $caminhada = discipuladoCaminhadaDe($request, $args);
    $servico = new DiscipuladoService();
    $dados = (array) $request->getParsedBody();
    if ($args['acao'] === 'concluir') {
        $erro = $servico->concluirEtapa($caminhada, (int) $args['etapa'], DiscipuladoService::dia((string) ($dados['data'] ?? '')), (string) ($dados['observacao'] ?? ''), discipuladoEu());
        if ($erro !== null) {
            FlashService::set($erro, 'danger');
        } else {
            FlashService::set($caminhada->getStatus() === DiscipuladoService::CONCLUIDA ? gettext('Última etapa registrada: trilha concluída!') : gettext('Etapa registrada.'));
        }
    } else {
        $servico->desfazerEtapa($caminhada, (int) $args['etapa']);
        FlashService::set(gettext('Etapa desmarcada.'));
    }

    return discipuladoRedirecionar($response, '/v2/discipulado/caminhada/' . (int) $caminhada->getId());
}

function discipuladoStatus(Request $request, Response $response, array $args): Response
{
    $caminhada = discipuladoCaminhadaDe($request, $args);
    if ($args['acao'] !== 'pausar' && !discipuladoPodeGerenciar()) {
        throw new HttpForbiddenException($request, gettext('Retomar ou encerrar uma caminhada fica com quem cuida das pessoas.'));
    }
    $erro = (new DiscipuladoService())->mudarStatus($caminhada, (string) $args['acao']);
    FlashService::set($erro ?? match ($args['acao']) {
        'pausar' => gettext('Caminhada pausada.'),
        'retomar' => gettext('Caminhada retomada.'),
        default => gettext('Desistência registrada.'),
    }, $erro === null ? 'success' : 'danger');

    return discipuladoRedirecionar($response, '/v2/discipulado/caminhada/' . (int) $caminhada->getId());
}

function discipuladoAjustar(Request $request, Response $response, array $args): Response
{
    discipuladoExigirGestao($request);
    $caminhada = discipuladoCaminhadaDe($request, $args);
    $erro = (new DiscipuladoService())->ajustar($caminhada, (array) $request->getParsedBody());
    FlashService::set($erro ?? gettext('Salvo.'), $erro === null ? 'success' : 'danger');

    return discipuladoRedirecionar($response, '/v2/discipulado/caminhada/' . (int) $caminhada->getId());
}

function discipuladoCertificado(Request $request, Response $response, array $args): Response
{
    $caminhada = discipuladoCaminhadaDe($request, $args);
    $trilha = TrilhaQuery::create()->findPk((int) $caminhada->getTrilhaId());
    if ($caminhada->getStatus() !== DiscipuladoService::CONCLUIDA || !$trilha->getCertificado()) {
        throw new HttpNotFoundException($request);
    }

    return discipuladoRender($response, 'certificado.php', [
        'caminhada' => $caminhada,
        'trilha' => $trilha,
        'pessoa' => (new DiscipuladoService())->nomeDaPessoa((int) $caminhada->getIgrejaId(), (int) $caminhada->getPessoaId()) ?? '',
        'igreja' => (new DiscipuladoService())->igrejaDoCertificado((int) $caminhada->getIgrejaId()),
        'voltar' => SystemURLs::getRootPath() . '/v2/discipulado/caminhada/' . (int) $caminhada->getId(),
    ]);
}
