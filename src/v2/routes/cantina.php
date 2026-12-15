<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Sara\Acesso\AcessoService;
use ChurchCRM\Sara\Cantina\CantinaService;
use ChurchCRM\Sara\Cantina\DiaDaCantina;
use ChurchCRM\Sara\Cantina\FiadoDaCantina;
use ChurchCRM\Sara\Cantina\RelatorioDaCantina;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Sara\Cantina\VendaDaCantina;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Rede\EquipeDaRede;
use ChurchCRM\Sara\Rede\RedeDeDiscipulado;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpForbiddenException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

$app->group('/cantina', function (RouteCollectorProxy $group): void {
    $group->get('', 'verCantina');
    $group->post('/produtos', 'salvarProdutoDaCantina')->add(new CSRFMiddleware());
    $group->post('/produtos/{id:[0-9]+}', 'salvarProdutoDaCantina')->add(new CSRFMiddleware());
    $group->post('/produtos/{id:[0-9]+}/remover', 'removerProdutoDaCantina')->add(new CSRFMiddleware());
    $group->post('/dia/abrir', 'abrirDiaDaCantina')->add(new CSRFMiddleware());
    $group->post('/dia/{id:[0-9]+}/fechar', 'fecharDiaDaCantina')->add(new CSRFMiddleware());
    $group->post('/venda', 'registrarVendaDaCantina')->add(new CSRFMiddleware());
    $group->post('/venda/{id:[0-9]+}/cancelar', 'cancelarVendaDaCantina')->add(new CSRFMiddleware());
    $group->get('/cozinha', 'verCozinhaDaCantina');
    $group->get('/relatorio', 'verRelatorioDaCantina');
    $group->post('/venda/{id:[0-9]+}/avancar', 'avancarPedidoDaCantina')->add(new CSRFMiddleware());
    $group->get('/venda/{id:[0-9]+}/comanda', 'comandaDaCantina');
    $group->get('/fiado', 'verFiadoDaCantina');
    $group->post('/fiado/pagamento', 'pagarFiadoDaCantina')->add(new CSRFMiddleware());
    $group->post('/fiado/cliente', 'salvarClienteDoFiado')->add(new CSRFMiddleware());
    $group->post('/fiado/aviso', 'salvarAvisoDoFiado')->add(new CSRFMiddleware());
    $group->post('/equipes', 'salvarEquipeDaCantina')->add(new CSRFMiddleware());
    $group->post('/equipes/{id:[0-9]+}/remover', 'removerEquipeDaCantina')->add(new CSRFMiddleware());
});

function igrejaDaCantina(Request $request): int
{
    if (!AcessoService::podeUsarCantina(AuthenticationManager::getCurrentUser())) {
        throw new HttpForbiddenException($request, gettext('Você não tem acesso à cantina.'));
    }
    $ativa = IgrejaContexto::ativaId();
    if ($ativa === null || $ativa === IgrejaContexto::TODAS) {
        throw new \RuntimeException(gettext('Escolha uma igreja no seletor do topo.'));
    }

    return $ativa;
}

function igrejaDaGestaoDaCantina(Request $request): int
{
    $igreja = igrejaDaCantina($request);
    if (!AcessoService::podeGerirCantina(AuthenticationManager::getCurrentUser())) {
        throw new HttpForbiddenException($request, gettext('Só o pastor e o financeiro veem e gerem toda a cantina.'));
    }

    return $igreja;
}

function voltarParaCantina(Response $response): Response
{
    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/cantina');
}

function verCantina(Request $request, Response $response): Response
{
    $flash = FlashService::take();
    $erro = '';
    try {
        igrejaDaCantina($request);
    } catch (\RuntimeException $e) {
        $erro = $e->getMessage();
    }
    $pessoas = [];
    if ($erro === '') {
        foreach (PersonQuery::create()->orderByLastName()->limit(500)->find() as $pessoa) {
            $pessoas[(int) $pessoa->getId()] = $pessoa->getFullName();
        }
    }

    $igreja = $erro === '' ? igrejaDaCantina($request) : 0;
    $hoje = new \DateTimeImmutable();
    $diaAberto = $erro === '' ? DiaDaCantina::aberto($igreja) : null;
    $gestao = $erro === '' && AcessoService::podeGerirCantina(AuthenticationManager::getCurrentUser());
    $ultimosDias = [];
    $totaisDosDias = [];
    if ($erro === '') {
        $eu = (int) AuthenticationManager::getCurrentUser()->getPersonId();
        $ultimosDias = DiaDaCantina::ultimos($igreja, 10, $gestao ? null : array_merge([$eu], RedeDeDiscipulado::ramo($igreja, $eu)));
        foreach ($ultimosDias as $dia) {
            $totaisDosDias[(int) $dia->getId()] = VendaDaCantina::resumo(VendaDaCantina::doDia($igreja, $dia))['total'];
        }
    }

    return (new PhpRenderer('templates/cantina/'))->render($response, 'inicio.php', [
        'sRootPath'           => SystemURLs::getRootPath(),
        'sPageTitle'          => gettext('Cantina'),
        'sPageSubtitle'       => gettext('Produtos à venda e a equipe responsável em cada dia'),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'erro'                => $erro,
        'produtos'            => $erro === '' ? CantinaService::produtos() : [],
        'equipes'             => $erro === '' ? CantinaService::equipes() : [],
        'dias'                => CantinaService::dias(),
        'pessoas'             => $pessoas,
        'diaAberto'          => $diaAberto,
        'cardapio'           => $diaAberto !== null ? DiaDaCantina::cardapio($diaAberto) : [],
        'vendasDoDia'       => $diaAberto !== null ? VendaDaCantina::doDia($igreja, $diaAberto) : [],
        'equipesDaRede'     => $erro === '' ? EquipeDaRede::visiveis($igreja, AuthenticationManager::getCurrentUser()) : [],
        'equipeSugerida'     => $erro === '' ? DiaDaCantina::equipeSugerida($hoje) : '',
        'ultimosDias'        => $ultimosDias,
        'totaisDosDias'      => $totaisDosDias,
        'gestao'             => $gestao,
    ]);
}

function salvarProdutoDaCantina(Request $request, Response $response, array $args = []): Response
{
    try {
        $igreja = igrejaDaGestaoDaCantina($request);
        CantinaService::salvarProduto($igreja, isset($args['id']) ? (int) $args['id'] : null, (array) $request->getParsedBody());
        FlashService::set(gettext('Produto salvo.'));
    } catch (\InvalidArgumentException | \RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaCantina($response);
}

function removerProdutoDaCantina(Request $request, Response $response, array $args): Response
{
    try {
        CantinaService::removerProduto(igrejaDaGestaoDaCantina($request), (int) $args['id']);
        FlashService::set(gettext('Produto removido.'));
    } catch (\RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaCantina($response);
}

function salvarEquipeDaCantina(Request $request, Response $response): Response
{
    try {
        CantinaService::salvarEquipe(igrejaDaGestaoDaCantina($request), (array) $request->getParsedBody());
        FlashService::set(gettext('Equipe do dia salva.'));
    } catch (\InvalidArgumentException | \RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaCantina($response);
}

function removerEquipeDaCantina(Request $request, Response $response, array $args): Response
{
    try {
        CantinaService::removerEquipe(igrejaDaGestaoDaCantina($request), (int) $args['id']);
        FlashService::set(gettext('Equipe do dia removida.'));
    } catch (\RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaCantina($response);
}

function abrirDiaDaCantina(Request $request, Response $response): Response
{
    try {
        $igreja = igrejaDaCantina($request);
        $dadosDoDia = (array) $request->getParsedBody();
        if ((int) ($dadosDoDia['lider'] ?? 0) > 0 && !in_array((int) $dadosDoDia['lider'], array_column(EquipeDaRede::visiveis($igreja, AuthenticationManager::getCurrentUser()), 'lider'), true)) {
            throw new \InvalidArgumentException(gettext('Escolha uma equipe da sua rede.'));
        }
        DiaDaCantina::abrir($igreja, (int) AuthenticationManager::getCurrentUser()->getId(), $dadosDoDia, new \DateTimeImmutable(), (int) AuthenticationManager::getCurrentUser()->getPersonId());
        FlashService::set(gettext('Dia da cantina aberto.'));
    } catch (\InvalidArgumentException | \RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaCantina($response);
}

function fecharDiaDaCantina(Request $request, Response $response, array $args): Response
{
    try {
        $dados = (array) $request->getParsedBody();
        DiaDaCantina::fechar(igrejaDaCantina($request), (int) $args['id'], (string) ($dados['caixa'] ?? ''), new \DateTimeImmutable());
        FlashService::set(gettext('Dia da cantina fechado.'));
    } catch (\InvalidArgumentException | \RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaCantina($response);
}

function registrarVendaDaCantina(Request $request, Response $response): Response
{
    try {
        $igreja = igrejaDaCantina($request);
        $dia = DiaDaCantina::aberto($igreja);
        if ($dia === null) {
            throw new \InvalidArgumentException(gettext('Abra o dia da cantina antes de vender.'));
        }
        $venda = VendaDaCantina::registrar($igreja, (int) AuthenticationManager::getCurrentUser()->getId(), $dia, (array) $request->getParsedBody(), new \DateTimeImmutable());
        FlashService::set(sprintf(gettext('Venda %d registrada: R$ %s.'), $venda->getNumero(), number_format((float) $venda->getTotal(), 2, ',', '.')));
    } catch (\InvalidArgumentException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaCantina($response);
}

function cancelarVendaDaCantina(Request $request, Response $response, array $args): Response
{
    try {
        VendaDaCantina::cancelar(igrejaDaCantina($request), (int) $args['id']);
        FlashService::set(gettext('Venda cancelada.'));
    } catch (\InvalidArgumentException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaCantina($response);
}

function voltarParaFiado(Response $response): Response
{
    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/cantina/fiado');
}

function verFiadoDaCantina(Request $request, Response $response): Response
{
    $flash = FlashService::take();
    $erro = '';
    $igreja = 0;
    try {
        $igreja = igrejaDaGestaoDaCantina($request);
    } catch (\RuntimeException $e) {
        $erro = $e->getMessage();
    }
    $aviso = $erro === '' ? FiadoDaCantina::aviso($igreja) : null;
    $contas = [];
    if ($erro === '') {
        foreach (FiadoDaCantina::emAberto($igreja) as $conta) {
            $cliente = FiadoDaCantina::cliente($igreja, $conta['cliente']);
            $fone = $cliente !== null ? $cliente->getTelefone() : null;
            $naoCobrar = $cliente !== null && $cliente->getNaoCobrar();
            $conta['telefone'] = $fone;
            $conta['naoCobrar'] = $naoCobrar;
            $conta['whatsapp'] = ($fone !== null && !$naoCobrar)
                ? FiadoDaCantina::linkWhatsApp($fone, FiadoDaCantina::mensagemDoCliente($igreja, $conta, $aviso))
                : null;
            $contas[] = $conta;
        }
    }

    return (new PhpRenderer('templates/cantina/'))->render($response, 'fiado.php', [
        'sRootPath'           => SystemURLs::getRootPath(),
        'sPageTitle'          => gettext('Fiado da cantina'),
        'sPageSubtitle'       => gettext('Quem ainda deve, pagamentos e cobrança por WhatsApp'),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'erro'                => $erro,
        'contas'              => $contas,
        'aviso'               => $aviso,
        'modeloPadrao'        => FiadoDaCantina::MODELO_PADRAO,
    ]);
}

function pagarFiadoDaCantina(Request $request, Response $response): Response
{
    try {
        $d = (array) $request->getParsedBody();
        FiadoDaCantina::registrarPagamento(igrejaDaGestaoDaCantina($request), (int) AuthenticationManager::getCurrentUser()->getId(), (string) ($d['cliente'] ?? ''), (string) ($d['valor'] ?? ''), (string) ($d['forma'] ?? ''), new \DateTimeImmutable());
        FlashService::set(gettext('Pagamento registrado.'));
    } catch (\InvalidArgumentException | \RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaFiado($response);
}

function salvarClienteDoFiado(Request $request, Response $response): Response
{
    try {
        $d = (array) $request->getParsedBody();
        FiadoDaCantina::salvarCliente(igrejaDaGestaoDaCantina($request), (string) ($d['cliente'] ?? ''), (string) ($d['telefone'] ?? ''), !empty($d['nao_cobrar']));
        FlashService::set(gettext('Cliente salvo.'));
    } catch (\InvalidArgumentException | \RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaFiado($response);
}

function salvarAvisoDoFiado(Request $request, Response $response): Response
{
    try {
        FiadoDaCantina::salvarAviso(igrejaDaGestaoDaCantina($request), (array) $request->getParsedBody());
        FlashService::set(gettext('Mensagem de cobrança salva.'));
    } catch (\InvalidArgumentException | \RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaFiado($response);
}

function verCozinhaDaCantina(Request $request, Response $response): Response
{
    $flash = FlashService::take();
    $erro = '';
    $igreja = 0;
    try {
        $igreja = igrejaDaCantina($request);
    } catch (\RuntimeException $e) {
        $erro = $e->getMessage();
    }
    $pedidos = [];
    $gestao = $erro === '' && AcessoService::podeGerirCantina(AuthenticationManager::getCurrentUser());
    $diaAberto = $erro === '' ? DiaDaCantina::aberto($igreja) : null;
    $somenteDia = $gestao ? null : ($diaAberto !== null ? (int) $diaAberto->getId() : 0);
    $andamento = $erro !== '' || $somenteDia === 0 ? [] : VendaDaCantina::emAndamento($igreja, $somenteDia);
    foreach ($andamento as $venda) {
        $pedidos[] = ['venda' => $venda, 'itens' => VendaDaCantina::itens($venda), 'proximo' => VendaDaCantina::proximoStatus($venda->getTipo(), $venda->getStatus())];
    }

    return (new PhpRenderer('templates/cantina/'))->render($response, 'cozinha.php', [
        'sRootPath'           => SystemURLs::getRootPath(),
        'sPageTitle'          => gettext('Pedidos e cozinha'),
        'sPageSubtitle'       => gettext('Retiradas e entregas em andamento'),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'erro'                => $erro,
        'pedidos'             => $pedidos,
    ]);
}

function avancarPedidoDaCantina(Request $request, Response $response, array $args): Response
{
    try {
        $igreja = igrejaDaCantina($request);
        $dia = DiaDaCantina::aberto($igreja);
        $somenteDia = AcessoService::podeGerirCantina(AuthenticationManager::getCurrentUser()) ? null : ($dia !== null ? (int) $dia->getId() : 0);
        VendaDaCantina::avancar($igreja, (int) $args['id'], $somenteDia);
    } catch (\InvalidArgumentException | \RuntimeException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/cantina/cozinha');
}

function comandaDaCantina(Request $request, Response $response, array $args): Response
{
    $igreja = igrejaDaCantina($request);
    $venda = \ChurchCRM\model\ChurchCRM\CantinaVendaQuery::create()->filterByIgrejaId($igreja)->filterById((int) $args['id'])->findOne();
    $aberto = DiaDaCantina::aberto($igreja);
    $doDiaAberto = $venda !== null && $aberto !== null && (int) $venda->getDiaId() === (int) $aberto->getId();
    if ($venda === null || (!$doDiaAberto && !AcessoService::podeGerirCantina(AuthenticationManager::getCurrentUser()))) {
        throw new \Slim\Exception\HttpNotFoundException($request);
    }

    return (new PhpRenderer('templates/cantina/'))->render($response, 'comanda.php', [
        'venda' => $venda,
        'itens' => VendaDaCantina::itens($venda),
        'dia'   => $venda->getDia(),
        'aviso' => FiadoDaCantina::aviso($igreja),
        'imprimir' => ($request->getQueryParams()['imprimir'] ?? '') === '1',
    ]);
}

function verRelatorioDaCantina(Request $request, Response $response): Response
{
    $erro = '';
    $igreja = 0;
    try {
        $igreja = igrejaDaCantina($request);
    } catch (\RuntimeException $e) {
        $erro = $e->getMessage();
    }
    $consulta = $request->getQueryParams();
    $hoje = new \DateTimeImmutable();
    $de = DateTimeUtils::parseIsoDate($consulta['de'] ?? null) ?: $hoje->format('Y-m-01');
    $ate = DateTimeUtils::parseIsoDate($consulta['ate'] ?? null) ?: $hoje->format('Y-m-d');
    if ($ate < $de) {
        [$de, $ate] = [$ate, $de];
    }
    $resumo = null;
    if ($erro === '') {
        $gestao = AcessoService::podeGerirCantina(AuthenticationManager::getCurrentUser());
        $eu = (int) AuthenticationManager::getCurrentUser()->getPersonId();
        $lideres = $gestao ? null : array_merge([$eu], RedeDeDiscipulado::ramo($igreja, $eu));
        $resumo = RelatorioDaCantina::agregar(RelatorioDaCantina::carregar($igreja, $de, $ate, $lideres));
    }

    return (new PhpRenderer('templates/cantina/'))->render($response, 'relatorio.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => gettext('Relatório da cantina'),
        'sPageSubtitle' => gettext('Vendas por produto, equipe e dia'),
        'erro'          => $erro,
        'de'            => $de,
        'ate'           => $ate,
        'resumo'        => $resumo,
        'formas'        => VendaDaCantina::formas(),
    ]);
}
