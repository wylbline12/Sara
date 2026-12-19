<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\AssinaturaQuery;
use ChurchCRM\model\ChurchCRM\InteressadoQuery;
use ChurchCRM\Sara\Contribuicao\FalhaNoPagamento;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Site\SiteService;
use ChurchCRM\Sara\Venda\AssinaturaService;
use ChurchCRM\Sara\Venda\EmissorDeLicenca;
use ChurchCRM\Sara\Venda\Fornecedor;
use ChurchCRM\Sara\Venda\Licenca;
use ChurchCRM\Sara\Venda\SiteDoProduto;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use Propel\Runtime\ActiveQuery\Criteria;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpForbiddenException;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

$app->group('/assinaturas', function (RouteCollectorProxy $group): void {
    $group->get('', 'verAssinaturas');
    $group->get('/site', 'verPreviaDoSite');
    $group->get('/site/privacidade', 'verPreviaDaPrivacidade');
    $group->post('', 'criarAssinatura')->add(new CSRFMiddleware());
    $group->post('/ajustes', 'ajustarVenda')->add(new CSRFMiddleware());
    $group->post('/manual', 'registrarLicencaManual')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/editar', 'editarCliente')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/conferir', 'conferirAssinatura')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/renovar', 'renovarLicenca')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/bloquear', 'bloquearLicenca')->add(new CSRFMiddleware());
    $group->post('/interessados/{id:[0-9]+}/atendido', 'marcarInteressadoAtendido')->add(new CSRFMiddleware());
});

function exigirMaster(Request $request): void
{
    if (!Fornecedor::ativo()) {
        throw new HttpNotFoundException($request);
    }
    if (!AuthenticationManager::getCurrentUser()->isAdmin()) {
        throw new HttpForbiddenException($request);
    }
}

function verAssinaturas(Request $request, Response $response): Response
{
    exigirMaster($request);
    $flash = FlashService::take();
    $chave = (string) SystemConfig::getValue('sVendaChavePrivada');
    $linhas = [];
    $hoje = (new \DateTimeImmutable('today'))->format('Y-m-d');
    $filtro = (string) ($request->getQueryParams()['ver'] ?? '');
    $filtro = in_array($filtro, AssinaturaService::GRUPOS, true) ? $filtro : '';
    $busca = mb_substr(trim((string) ($request->getQueryParams()['busca'] ?? '')), 0, 100);
    $contagem = array_fill_keys(AssinaturaService::GRUPOS, 0);
    $prazos = [];
    foreach (AssinaturaQuery::create()->orderByCliente()->find() as $a) {
        $prazo = AssinaturaService::prazo((string) $a->getSituacao(), $a->getPagaAte('Y-m-d'), $hoje);
        $grupo = AssinaturaService::grupo((string) $a->getSituacao(), $prazo);
        $prazos[] = $prazo;
        foreach (AssinaturaService::GRUPOS as $g) {
            $contagem[$g] += AssinaturaService::noFiltro($g, $grupo) ? 1 : 0;
        }
        $naBusca = $busca === '' || mb_stripos(implode(' ', [$a->getCliente(), $a->getResponsavel(), $a->getEmail(), $a->getDominio()]), $busca) !== false;
        if (!$naBusca || !AssinaturaService::noFiltro($filtro, $grupo)) {
            continue;
        }
        $licenca = null;
        $erro = '';
        try {
            $licenca = AssinaturaService::licencaDe($a, $chave);
        } catch (\InvalidArgumentException $e) {
            $erro = $e->getMessage();
        }
        $linhas[] = ['assinatura' => $a, 'licenca' => $licenca, 'erro' => $erro, 'prazo' => $prazo, 'expira' => AssinaturaService::expiraEm($a->getPagaAte('Y-m-d'))];
    }

    return (new PhpRenderer('templates/assinaturas/'))->render($response, 'assinaturas.php', [
        'sRootPath'           => SystemURLs::getRootPath(),
        'sPageTitle'          => gettext('Licenças dos clientes'),
        'sPageSubtitle'       => gettext('Cada venda é uma instalação independente. Aqui ficam a mensalidade, o vencimento e a licença de cada cliente'),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'linhas'              => $linhas,
        'resumo'              => AssinaturaService::resumo($prazos),
        'contagem'            => $contagem,
        'total'               => count($prazos),
        'filtro'              => $filtro,
        'busca'               => $busca,
        'interessados'        => InteressadoQuery::create()->orderByAtendido()->orderByCriadoEm(Criteria::DESC)->limit(50)->find(),
        'planos'              => Licenca::PLANOS_A_VENDA,
        'dominioDoProduto'    => (string) SystemConfig::getValue('sVendaDominioDoProduto'),
        'siteNoAr'            => SystemConfig::getBooleanValue('bVendaSiteNoAr'),
        'precoEssencial'      => (string) SystemConfig::getValue('sVendaPrecoEssencial'),
        'precoCompleto'       => (string) SystemConfig::getValue('sVendaPrecoCompleto'),
        'whatsapp'            => (string) SystemConfig::getValue('sVendaWhatsApp'),
        'temToken'            => trim((string) SystemConfig::getValue('sVendaMpToken')) !== '',
        'temSegredo'          => trim((string) SystemConfig::getValue('sVendaMpSegredo')) !== '',
        'temChave'            => EmissorDeLicenca::semente($chave) !== null,
        'enderecoDoAviso'     => rtrim((string) SystemURLs::getURL(), '/') . '/assinaturas/aviso',
    ]);
}

function verPreviaDoSite(Request $request, Response $response): Response
{
    exigirMaster($request);
    $response->getBody()->write(SiteDoProduto::pagina(previaDoSite()));

    return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
}

function verPreviaDaPrivacidade(Request $request, Response $response): Response
{
    exigirMaster($request);
    $response->getBody()->write(SiteDoProduto::privacidade(previaDoSite()));

    return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
}

/** @return array{inicio:string,privacidade:string} */
function previaDoSite(): array
{
    $base = SystemURLs::getRootPath() . '/v2/assinaturas/site';

    return ['inicio' => $base, 'privacidade' => $base . '/privacidade'];
}

function criarAssinatura(Request $request, Response $response): Response
{
    exigirMaster($request);
    $d = (array) $request->getParsedBody();
    $base = rtrim((string) SystemURLs::getURL(), '/');
    try {
        (new AssinaturaService())->criar(
            (string) ($d['cliente'] ?? ''),
            (string) ($d['responsavel'] ?? ''),
            (string) ($d['email'] ?? ''),
            (string) ($d['telefone'] ?? ''),
            (string) ($d['plano'] ?? ''),
            valorEmReais($d),
            (string) ($d['dominio'] ?? ''),
            $base . '/v2/assinaturas',
            str_starts_with($base, 'https://') ? $base . '/assinaturas/aviso' : ''
        );
        FlashService::set(gettext('Assinatura criada. Envie o link de autorização ao cliente.'));
    } catch (\InvalidArgumentException | FalhaNoPagamento $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return SlimUtils::renderRedirect($response, $base . '/v2/assinaturas');
}

function ajustarVenda(Request $request, Response $response): Response
{
    exigirMaster($request);
    $d = (array) $request->getParsedBody();
    $dominioDoProduto = IgrejaContexto::normalizarEndereco((string) ($d['dominio'] ?? ''));
    $dominioDaIgreja = (string) ((new SiteService())->site(IgrejaContexto::id())?->getDominio() ?? '');
    if ($dominioDoProduto !== '' && $dominioDoProduto === IgrejaContexto::normalizarEndereco($dominioDaIgreja)) {
        FlashService::set(gettext('Esse endereço já é o do site da igreja. Use um endereço só para o site de divulgação do Emauz, para os dois não se misturarem.'), 'danger');

        return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/assinaturas');
    }
    foreach (['token' => 'sVendaMpToken', 'segredo' => 'sVendaMpSegredo', 'chave' => 'sVendaChavePrivada'] as $campo => $config) {
        $valor = trim((string) ($d[$campo] ?? ''));
        if ($valor !== '') {
            if ($config === 'sVendaChavePrivada' && EmissorDeLicenca::semente($valor) === null) {
                FlashService::set(gettext('A chave privada não é válida. Cole o texto inteiro do arquivo .pem.'), 'danger');

                return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/assinaturas');
            }
            SystemConfig::setValue($config, $valor);
        }
    }
    foreach (['dominio' => 'sVendaDominioDoProduto', 'precoEssencial' => 'sVendaPrecoEssencial', 'precoCompleto' => 'sVendaPrecoCompleto', 'whatsapp' => 'sVendaWhatsApp'] as $campo => $config) {
        if (array_key_exists($campo, $d)) {
            $valor = mb_substr(trim((string) $d[$campo]), 0, 190);
            SystemConfig::setValue($config, $config === 'sVendaDominioDoProduto' ? IgrejaContexto::normalizarEndereco($valor) : $valor);
        }
    }
    SystemConfig::setValue('bVendaSiteNoAr', ($d['siteNoAr'] ?? '') === '1' ? '1' : '0');
    FlashService::set(gettext('Ajustes salvos.'));

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/assinaturas');
}

function conferirAssinatura(Request $request, Response $response, array $args): Response
{
    exigirMaster($request);
    $a = AssinaturaQuery::create()->findPk((int) $args['id']);
    try {
        if ($a !== null && $a->getMpId() !== null) {
            (new AssinaturaService())->conferirAssinatura((string) $a->getMpId());
            FlashService::set(gettext('Situação conferida no Mercado Pago.'));
        }
    } catch (FalhaNoPagamento $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/assinaturas');
}

function voltarParaLicencas(Response $response): Response
{
    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/assinaturas');
}

function registrarLicencaManual(Request $request, Response $response): Response
{
    exigirMaster($request);
    $d = (array) $request->getParsedBody();
    try {
        (new AssinaturaService())->registrarManual(
            (string) ($d['cliente'] ?? ''),
            (string) ($d['responsavel'] ?? ''),
            (string) ($d['email'] ?? ''),
            (string) ($d['telefone'] ?? ''),
            (string) ($d['plano'] ?? ''),
            valorEmReais($d),
            (string) ($d['dominio'] ?? ''),
            (string) ($d['pagaAte'] ?? ''),
            (string) ($d['observacao'] ?? '')
        );
        FlashService::set(gettext('Licença registrada. Copie o texto da licença e cole na tela Licença e plano do cliente.'));
    } catch (\InvalidArgumentException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaLicencas($response);
}

function valorEmReais(array $d): float
{
    $valor = trim((string) ($d['valor'] ?? '0'));

    return (float) (str_contains($valor, ',') ? str_replace(',', '.', str_replace('.', '', $valor)) : $valor);
}

function editarCliente(Request $request, Response $response, array $args): Response
{
    exigirMaster($request);
    $a = AssinaturaQuery::create()->findPk((int) $args['id']) ?? throw new HttpNotFoundException($request);
    $d = (array) $request->getParsedBody();
    try {
        (new AssinaturaService())->editar(
            $a,
            (string) ($d['cliente'] ?? ''),
            (string) ($d['responsavel'] ?? ''),
            (string) ($d['email'] ?? ''),
            (string) ($d['telefone'] ?? ''),
            (string) ($d['plano'] ?? ''),
            valorEmReais($d),
            (string) ($d['dominio'] ?? ''),
            (string) ($d['observacao'] ?? '')
        );
        FlashService::set(gettext('Dados do cliente salvos. Se trocou o nome ou o plano, envie o novo texto da licença ao cliente.'));
    } catch (\InvalidArgumentException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaLicencas($response);
}

function renovarLicenca(Request $request, Response $response, array $args): Response
{
    exigirMaster($request);
    $a = AssinaturaQuery::create()->findPk((int) $args['id']) ?? throw new HttpNotFoundException($request);
    try {
        (new AssinaturaService())->renovar($a, (string) (((array) $request->getParsedBody())['pagaAte'] ?? ''));
        FlashService::set(gettext('Licença renovada. Envie o novo texto da licença ao cliente.'));
    } catch (\InvalidArgumentException $e) {
        FlashService::set($e->getMessage(), 'danger');
    }

    return voltarParaLicencas($response);
}

function bloquearLicenca(Request $request, Response $response, array $args): Response
{
    exigirMaster($request);
    $a = AssinaturaQuery::create()->findPk((int) $args['id']) ?? throw new HttpNotFoundException($request);
    $bloquear = (((array) $request->getParsedBody())['bloquear'] ?? '') === '1';
    (new AssinaturaService())->bloquear($a, $bloquear);
    FlashService::set($bloquear
        ? gettext('Licença bloqueada. A licença que o cliente já tem vale até o vencimento dela; nenhuma nova será emitida.')
        : gettext('Licença desbloqueada.'));

    return voltarParaLicencas($response);
}

function marcarInteressadoAtendido(Request $request, Response $response, array $args): Response
{
    exigirMaster($request);
    $interessado = InteressadoQuery::create()->findPk((int) $args['id']) ?? throw new HttpNotFoundException($request);
    $interessado->setAtendido(true)->save();
    FlashService::set(gettext('Contato marcado como atendido.'));

    return voltarParaLicencas($response);
}
