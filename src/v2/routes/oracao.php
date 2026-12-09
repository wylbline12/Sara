<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\PedidoDeOracao;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Oracao\OracaoService;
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

// Pedidos de oração no painel: só o cuidado pastoral vê todos os pedidos, inclusive os sigilosos,
// e monta a equipe de intercessão. A equipe ora pelo portal.
$app->group('/oracao', function (RouteCollectorProxy $group): void {
    $group->get('', 'oracaoLista');
    $group->get('/novo', 'oracaoNovo');
    $group->post('/novo', 'oracaoRegistrar')->add(new CSRFMiddleware());
    $group->get('/equipe', 'oracaoEquipe');
    $group->post('/equipe', 'oracaoAdicionarIntercessor')->add(new CSRFMiddleware());
    $group->post('/equipe/{intercessor:[0-9]+}/remover', 'oracaoRemoverIntercessor')->add(new CSRFMiddleware());
    $group->get('/{pedido:[0-9]+}', 'oracaoPedido');
    $group->post('/{pedido:[0-9]+}/{acao:responder|encerrar|renovar|privacidade}', 'oracaoAlterar')->add(new CSRFMiddleware());
})->add(function (Request $request, $handler) {
    if (!OracaoService::podeCuidar(AuthenticationManager::getCurrentUser())) {
        throw new HttpForbiddenException($request, gettext('Os pedidos de oração ficam com o cuidado pastoral.'));
    }

    return $handler->handle($request);
});

function oracaoIgreja(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === IgrejaContexto::TODAS ? null : ($ativa ?? IgrejaContexto::SEDE);
}

function oracaoIgrejaOu404(Request $request): int
{
    return oracaoIgreja() ?? throw new HttpNotFoundException($request);
}

/** @return array<string, mixed> */
function oracaoPagina(string $titulo, string $subtitulo, array $trilha): array
{
    $flash = FlashService::take();

    return [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'sPageSubtitle' => $subtitulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs(array_merge([[gettext('Pedidos de oração'), '/v2/oracao']], $trilha)),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'categorias' => OracaoService::categorias(),
    ];
}

function oracaoRedirecionar(Response $response, string $caminho): Response
{
    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . $caminho);
}

function oracaoRender(Response $response, string $template, array $dados): Response
{
    return (new PhpRenderer('templates/oracao/'))->render($response, $template, $dados);
}

function oracaoPedidoDe(Request $request, array $args): PedidoDeOracao
{
    return (new OracaoService())->pedido(oracaoIgrejaOu404($request), (int) $args['pedido']) ?? throw new HttpNotFoundException($request);
}

function oracaoLista(Request $request, Response $response): Response
{
    $igreja = oracaoIgreja();
    $p = $request->getQueryParams();
    $situacao = in_array($p['situacao'] ?? '', [OracaoService::RESPONDIDO, OracaoService::ENCERRADO, 'todos'], true) ? $p['situacao'] : OracaoService::ABERTO;
    $categoria = (string) ($p['categoria'] ?? '');
    $privacidade = (string) ($p['privacidade'] ?? '');
    $busca = mb_substr(trim((string) ($p['busca'] ?? '')), 0, 60);
    $servico = new OracaoService();

    return oracaoRender($response, 'lista.php', oracaoPagina(
        gettext('Pedidos de oração'),
        gettext('Pedidos da igreja, a equipe de intercessão e os testemunhos'),
        []
    ) + [
        'semIgreja' => $igreja === null,
        'situacao' => $situacao,
        'categoria' => $categoria,
        'privacidade' => $privacidade,
        'busca' => $busca,
        'pedidos' => $igreja === null ? [] : $servico->pedidos($igreja, $situacao, $categoria, $privacidade, $busca),
        'resumo' => $igreja === null ? null : $servico->resumo($igreja),
    ]);
}

function oracaoNovo(Request $request, Response $response, array $args = [], array $dados = [], array $erros = []): Response
{
    if (oracaoIgreja() === null) {
        FlashService::set(gettext('Escolha uma igreja no seletor do topo para registrar o pedido.'), 'warning');

        return oracaoRedirecionar($response, '/v2/oracao');
    }
    $pessoa = (int) ($dados['pessoa'] ?? 0);

    return oracaoRender($response, 'novo.php', oracaoPagina(gettext('Novo pedido de oração'), gettext('Recebido por telefone, na saída do culto ou numa visita'), [[gettext('Novo pedido')]]) + [
        'dados' => $dados,
        'erros' => $erros,
        'nomeDaPessoa' => $pessoa > 0 ? ((new OracaoService())->nomes(oracaoIgreja(), [$pessoa])[$pessoa] ?? null) : null,
    ]);
}

function oracaoRegistrar(Request $request, Response $response): Response
{
    $igreja = oracaoIgrejaOu404($request);
    $dados = (array) $request->getParsedBody();
    $resultado = (new OracaoService())->registrar($igreja, $dados, OracaoService::PAINEL, (int) AuthenticationManager::getCurrentUser()->getId());
    if ($resultado['erros'] !== []) {
        return oracaoNovo($request, $response->withStatus(400), [], $dados, $resultado['erros']);
    }
    FlashService::set($resultado['pedido']->getPrivacidade() === OracaoService::PASTORAL
        ? gettext('Pedido registrado. Ele fica só com o cuidado pastoral.')
        : gettext('Pedido registrado e enviado à equipe de intercessão.'));

    return oracaoRedirecionar($response, '/v2/oracao/' . (int) $resultado['pedido']->getId());
}

function oracaoPedido(Request $request, Response $response, array $args): Response
{
    $pedido = oracaoPedidoDe($request, $args);
    $servico = new OracaoService();
    $igreja = (int) $pedido->getIgrejaId();
    $nome = $pedido->getPessoaId() !== null ? ($servico->nomes($igreja, [(int) $pedido->getPessoaId()])[(int) $pedido->getPessoaId()] ?? gettext('Pessoa removida')) : (string) $pedido->getNome();

    return oracaoRender($response, 'pedido.php', oracaoPagina(
        sprintf(gettext('Pedido de %s'), $nome),
        (OracaoService::categorias()[(string) $pedido->getCategoria()] ?? '') . ' · ' . $pedido->getCriadoEm()->format('d/m/Y'),
        [[$nome]]
    ) + [
        'pedido' => $pedido,
        'nome' => $nome,
        'quemOrou' => $servico->quemOrou($pedido),
    ]);
}

function oracaoAlterar(Request $request, Response $response, array $args): Response
{
    $pedido = oracaoPedidoDe($request, $args);
    $servico = new OracaoService();
    $dados = (array) $request->getParsedBody();
    switch ($args['acao']) {
        case 'responder':
            $servico->responder($pedido, (string) ($dados['testemunho'] ?? ''));
            FlashService::set(gettext('Pedido marcado como respondido. Glória a Deus!'));
            break;
        case 'encerrar':
            $servico->encerrar($pedido);
            FlashService::set(gettext('Pedido encerrado. A equipe não ora mais por ele.'));
            break;
        case 'renovar':
            $servico->renovar($pedido);
            FlashService::set(sprintf(gettext('A equipe volta a orar por este pedido por mais %d dias.'), OracaoService::VALIDADE_DIAS));
            break;
        default:
            $servico->mudarPrivacidade($pedido, (string) ($dados['privacidade'] ?? ''), ($dados['anonimo'] ?? '') === '1');
            FlashService::set(gettext('Privacidade alterada.'));
    }

    return oracaoRedirecionar($response, '/v2/oracao/' . (int) $pedido->getId());
}

function oracaoEquipe(Request $request, Response $response): Response
{
    $igreja = oracaoIgreja();

    return oracaoRender($response, 'equipe.php', oracaoPagina(
        gettext('Equipe de intercessão'),
        gettext('Quem recebe os pedidos no portal e ora por eles'),
        [[gettext('Equipe de intercessão')]]
    ) + [
        'semIgreja' => $igreja === null,
        'intercessores' => $igreja === null ? [] : (new OracaoService())->intercessores($igreja),
    ]);
}

function oracaoAdicionarIntercessor(Request $request, Response $response): Response
{
    $igreja = oracaoIgrejaOu404($request);
    $erro = (new OracaoService())->adicionarIntercessor($igreja, (int) (((array) $request->getParsedBody())['pessoa'] ?? 0));
    FlashService::set($erro ?? gettext('Pessoa adicionada à equipe. Ela passa a ver os pedidos no portal.'), $erro === null ? 'success' : 'danger');

    return oracaoRedirecionar($response, '/v2/oracao/equipe');
}

function oracaoRemoverIntercessor(Request $request, Response $response, array $args): Response
{
    (new OracaoService())->removerIntercessor(oracaoIgrejaOu404($request), (int) $args['intercessor']);
    FlashService::set(gettext('Pessoa retirada da equipe.'));

    return oracaoRedirecionar($response, '/v2/oracao/equipe');
}
