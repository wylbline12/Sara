<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\PedidoTitular;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\UserQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Privacidade\BaseLegal;
use ChurchCRM\Sara\Privacidade\DadosDoTitular;
use ChurchCRM\Sara\Privacidade\DireitosDoTitular;
use ChurchCRM\Sara\Privacidade\Inventario;
use ChurchCRM\Sara\Privacidade\PedidosDoTitular;
use ChurchCRM\Sara\Privacidade\RegistroDeAcesso;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpForbiddenException;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

// Privacidade (LGPD): pedidos das pessoas sobre os próprios dados, o registro de quem acessou dado
// sensível e o inventário com a base legal de cada uso. Para o administrador, que responde como
// encarregado.
$app->group('/privacidade', function (RouteCollectorProxy $group): void {
    $group->get('', 'privacidadePedidos');
    $group->post('/pedidos', 'privacidadeRegistrarPedido')->add(new CSRFMiddleware());
    $group->get('/pedidos/{pedido:[0-9]+}', 'privacidadePedido');
    $group->post('/pedidos/{pedido:[0-9]+}/responder', 'privacidadeResponder')->add(new CSRFMiddleware());
    $group->post('/pedidos/{pedido:[0-9]+}/reabrir', 'privacidadeReabrir')->add(new CSRFMiddleware());
    $group->get('/pessoa/{pessoa:[0-9]+}/exportar', 'privacidadeExportar');
    $group->post('/pessoa/{pessoa:[0-9]+}/anonimizar', 'privacidadeAnonimizar')->add(new CSRFMiddleware());
    $group->get('/acessos', 'privacidadeAcessos');
    $group->get('/base-legal', 'privacidadeBaseLegal');
    $group->post('/base-legal', 'privacidadeSalvarBaseLegal')->add(new CSRFMiddleware());
    $group->post('/base-legal/modelo', 'privacidadeAdotarModelo')->add(new CSRFMiddleware());
    $group->post('/base-legal/{linha:[0-9]+}', 'privacidadeSalvarBaseLegal')->add(new CSRFMiddleware());
    $group->post('/base-legal/{linha:[0-9]+}/excluir', 'privacidadeExcluirBaseLegal')->add(new CSRFMiddleware());
})->add(function (Request $request, $handler) {
    if (!PedidosDoTitular::podeAtender(AuthenticationManager::getCurrentUser())) {
        throw new HttpForbiddenException($request, gettext('A privacidade é com o administrador, que responde como encarregado.'));
    }

    return $handler->handle($request);
});

/** @return int[]|null null = todas as igrejas */
function privacidadeIgrejas(): array
{
    return [IgrejaContexto::id()];
}

/** @return array<string, mixed> */
function privacidadePagina(string $titulo, string $subtitulo, string $aba, array $trilha = []): array
{
    $flash = FlashService::take();

    return [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'sPageSubtitle' => $subtitulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs(array_merge([[gettext('Admin'), '/admin/'], [gettext('Privacidade'), '/v2/privacidade']], $trilha)),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'aba' => $aba,
        'abertos' => count((new PedidosDoTitular())->fila(privacidadeIgrejas(), true)),
    ];
}

function privacidadeRender(Response $response, string $template, array $dados): Response
{
    return (new PhpRenderer('templates/privacidade/'))->render($response, $template, $dados);
}

function privacidadeRedirecionar(Response $response, string $caminho): Response
{
    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . $caminho);
}

function privacidadePessoaOu404(Request $request, int $id): Person
{
    $pessoa = PersonQuery::create()->findPk($id);
    $igrejas = privacidadeIgrejas();
    if ($pessoa === null || ($igrejas !== null && !in_array((int) $pessoa->getIgrejaId(), $igrejas, true))) {
        throw new HttpNotFoundException($request);
    }

    return $pessoa;
}

function privacidadePedidoOu404(Request $request, array $args): PedidoTitular
{
    return (new PedidosDoTitular())->pedido((int) $args['pedido'], privacidadeIgrejas()) ?? throw new HttpNotFoundException($request);
}

function privacidadePedidos(Request $request, Response $response, array $args = [], array $dados = [], array $erros = []): Response
{
    $encerrados = ($request->getQueryParams()['ver'] ?? '') === 'encerrados';

    return privacidadeRender($response, 'pedidos.php', privacidadePagina(
        gettext('Privacidade'),
        gettext('Pedidos das pessoas sobre os próprios dados (LGPD)'),
        'pedidos'
    ) + [
        'encerrados' => $encerrados,
        'fila' => (new PedidosDoTitular())->fila(privacidadeIgrejas(), !$encerrados),
        'tipos' => DireitosDoTitular::tipos(),
        'situacoes' => DireitosDoTitular::situacoes(),
        'hoje' => new \DateTimeImmutable('today'),
        'dados' => $dados,
        'erros' => $erros,
    ]);
}

function privacidadeRegistrarPedido(Request $request, Response $response): Response
{
    $dados = (array) $request->getParsedBody();
    $pessoaId = (int) ($dados['pessoa'] ?? 0);
    $pessoa = $pessoaId > 0 ? PersonQuery::create()->findPk($pessoaId) : null;
    $igrejas = privacidadeIgrejas();
    if ($pessoa === null || ($igrejas !== null && !in_array((int) $pessoa->getIgrejaId(), $igrejas, true))) {
        return privacidadePedidos($request, $response->withStatus(400), [], $dados, ['pessoa' => gettext('Escolha a pessoa que fez o pedido.')]);
    }
    $resultado = (new PedidosDoTitular())->registrar($pessoa, $dados, PedidosDoTitular::PAINEL);
    if ($resultado['erros'] !== []) {
        return privacidadePedidos($request, $response->withStatus(400), [], $dados, $resultado['erros']);
    }
    FlashService::set(sprintf(gettext('Pedido registrado. Prazo para responder: %s.'), $resultado['pedido']->getPrazo()->format('d/m/Y')));

    return privacidadeRedirecionar($response, '/v2/privacidade/pedidos/' . (int) $resultado['pedido']->getId());
}

function privacidadePedido(Request $request, Response $response, array $args, array $erros = []): Response
{
    $pedido = privacidadePedidoOu404($request, $args);
    $pessoa = PersonQuery::create()->findPk((int) $pedido->getPessoaId());
    $atendente = $pedido->getAtendidoPor() !== null ? PersonQuery::create()->findPk((int) $pedido->getAtendidoPor()) : null;

    return privacidadeRender($response, 'pedido.php', privacidadePagina(
        DireitosDoTitular::tipos()[(string) $pedido->getTipo()] ?? gettext('Pedido'),
        $pessoa?->getFullName() ?? '',
        'pedidos',
        [[gettext('Pedido')]]
    ) + [
        'pedido' => $pedido,
        'pessoa' => $pessoa,
        'atendente' => $atendente?->getFullName(),
        'impedimento' => $pessoa !== null ? (new DadosDoTitular())->impedimento($pessoa) : null,
        'outros' => $pessoa !== null ? array_filter((new PedidosDoTitular())->daPessoa((int) $pessoa->getId()), static fn (PedidoTitular $p): bool => (int) $p->getId() !== (int) $pedido->getId()) : [],
        'tipos' => DireitosDoTitular::tipos(),
        'situacoes' => DireitosDoTitular::situacoes(),
        'hoje' => new \DateTimeImmutable('today'),
        'erros' => $erros,
        'dados' => (array) $request->getParsedBody(),
    ]);
}

function privacidadeResponder(Request $request, Response $response, array $args): Response
{
    $pedido = privacidadePedidoOu404($request, $args);
    $dados = (array) $request->getParsedBody();
    $erros = (new PedidosDoTitular())->responder($pedido, (string) ($dados['status'] ?? ''), (string) ($dados['resposta'] ?? ''), AuthenticationManager::getCurrentUser());
    if ($erros !== []) {
        return privacidadePedido($request, $response->withStatus(400), $args, $erros);
    }
    FlashService::set(gettext('Resposta registrada. A pessoa recebe um aviso no aplicativo.'));

    return privacidadeRedirecionar($response, '/v2/privacidade');
}

function privacidadeReabrir(Request $request, Response $response, array $args): Response
{
    $pedido = privacidadePedidoOu404($request, $args);
    (new PedidosDoTitular())->reabrir($pedido);
    FlashService::set(gettext('Pedido reaberto.'), 'info');

    return privacidadeRedirecionar($response, '/v2/privacidade/pedidos/' . (int) $pedido->getId());
}

function privacidadeExportar(Request $request, Response $response, array $args): Response
{
    $pessoa = privacidadePessoaOu404($request, (int) $args['pessoa']);
    $json = json_encode((new DadosDoTitular())->exportar($pessoa, false), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    $response->getBody()->write((string) $json);

    return $response
        ->withHeader('Content-Type', 'application/json; charset=utf-8')
        ->withHeader('Content-Disposition', 'attachment; filename="dados-pessoa-' . (int) $pessoa->getId() . '.json"')
        ->withHeader('Cache-Control', 'no-store');
}

function privacidadeAnonimizar(Request $request, Response $response, array $args): Response
{
    $pessoa = privacidadePessoaOu404($request, (int) $args['pessoa']);
    $dados = (array) $request->getParsedBody();
    $voltar = (int) ($dados['pedido'] ?? 0) > 0 ? '/v2/privacidade/pedidos/' . (int) $dados['pedido'] : '/v2/privacidade';
    $servico = new DadosDoTitular();
    $impedimento = $servico->impedimento($pessoa);
    if ($impedimento !== null) {
        FlashService::set($impedimento, 'danger');

        return privacidadeRedirecionar($response, $voltar);
    }
    if (($dados['confirmo'] ?? '') !== '1') {
        FlashService::set(gettext('Marque a confirmação: a anonimização não pode ser desfeita.'), 'warning');

        return privacidadeRedirecionar($response, $voltar);
    }
    $servico->anonimizar($pessoa);
    FlashService::set(gettext('Dados da pessoa anonimizados. Contribuições e pagamentos foram mantidos, como a lei exige.'));

    return privacidadeRedirecionar($response, $voltar);
}

function privacidadeData(mixed $texto): ?\DateTimeImmutable
{
    $iso = DateTimeUtils::parseIsoDate((string) $texto);

    return $iso === '' ? null : new \DateTimeImmutable($iso);
}

function privacidadeAcessos(Request $request, Response $response): Response
{
    $p = $request->getQueryParams();
    $filtros = [
        'de' => privacidadeData($p['de'] ?? ''),
        'ate' => privacidadeData($p['ate'] ?? ''),
        'tipo' => array_key_exists((string) ($p['tipo'] ?? ''), RegistroDeAcesso::tipos()) ? (string) $p['tipo'] : '',
        'acao' => array_key_exists((string) ($p['acao'] ?? ''), RegistroDeAcesso::acoes()) ? (string) $p['acao'] : '',
        'usuario' => is_numeric($p['usuario'] ?? null) ? (int) $p['usuario'] : null,
        'pessoa' => (int) ($p['pessoa'] ?? 0),
    ];
    $pagina = max(1, (int) ($p['pagina'] ?? 1));
    $usuarios = [];
    foreach (UserQuery::create()->find() as $usuario) {
        $nome = $usuario->getPerson()?->getFullName() ?? $usuario->getUserName();
        $usuarios[(int) $usuario->getId()] = $nome;
    }
    asort($usuarios, SORT_LOCALE_STRING);
    $usuarios = [RegistroDeAcesso::SISTEMA => gettext('Sistema (sem usuário)')] + $usuarios;
    $pessoaFiltrada = $filtros['pessoa'] > 0 ? PersonQuery::create()->findPk($filtros['pessoa']) : null;

    return privacidadeRender($response, 'acessos.php', privacidadePagina(
        gettext('Auditoria'),
        gettext('Quem leu ou mudou dado sensível, mexeu no financeiro, exportou dados de membros ou entrou como outra pessoa'),
        'acessos',
        [[gettext('Auditoria')]]
    ) + [
        'filtros' => $filtros,
        'pagina' => $pagina,
        'resultado' => RegistroDeAcesso::consultar($filtros, privacidadeIgrejas(), $pagina),
        'usuarios' => $usuarios,
        'pessoaFiltrada' => $pessoaFiltrada,
        'tiposDeAcesso' => RegistroDeAcesso::tipos(),
        'acoes' => RegistroDeAcesso::acoes(),
        'consulta' => $p,
    ]);
}

function privacidadeBaseLegal(Request $request, Response $response, array $args = [], array $erros = [], ?int $editando = null, array $dados = []): Response
{
    $inventario = new Inventario();

    return privacidadeRender($response, 'base-legal.php', privacidadePagina(
        gettext('Base legal'),
        gettext('Para que a rede usa os dados e com qual base legal (LGPD, arts. 7, 11 e 37)'),
        'base-legal',
        [[gettext('Base legal')]]
    ) + [
        'linhas' => $inventario->linhas(),
        'personalizado' => $inventario->personalizado(),
        'bases' => BaseLegal::todas(),
        'erros' => $erros,
        'editando' => $editando ?? (int) ($request->getQueryParams()['editar'] ?? 0),
        'dados' => $dados,
    ]);
}

function privacidadeSalvarBaseLegal(Request $request, Response $response, array $args): Response
{
    $id = isset($args['linha']) ? (int) $args['linha'] : null;
    $dados = (array) $request->getParsedBody();
    $erros = (new Inventario())->salvar($id, $dados);
    if ($erros !== []) {
        return privacidadeBaseLegal($request, $response->withStatus(400), [], $erros, $id ?? 0, $dados);
    }
    FlashService::set(gettext('Inventário salvo.'));

    return privacidadeRedirecionar($response, '/v2/privacidade/base-legal');
}

function privacidadeAdotarModelo(Request $request, Response $response): Response
{
    (new Inventario())->adotarModelo();
    FlashService::set(gettext('Modelo adotado. Agora dá para editar cada linha.'));

    return privacidadeRedirecionar($response, '/v2/privacidade/base-legal');
}

function privacidadeExcluirBaseLegal(Request $request, Response $response, array $args): Response
{
    (new Inventario())->excluir((int) $args['linha']);
    FlashService::set(gettext('Linha removida do inventário.'), 'info');

    return privacidadeRedirecionar($response, '/v2/privacidade/base-legal');
}
