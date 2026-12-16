<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\AssinaturaQuery;
use ChurchCRM\Sara\Contribuicao\FalhaNoPagamento;
use ChurchCRM\Sara\Venda\AssinaturaService;
use ChurchCRM\Sara\Venda\EmissorDeLicenca;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpForbiddenException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

$app->group('/assinaturas', function (RouteCollectorProxy $group): void {
    $group->get('', 'verAssinaturas');
    $group->post('', 'criarAssinatura')->add(new CSRFMiddleware());
    $group->post('/ajustes', 'ajustarVenda')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/conferir', 'conferirAssinatura')->add(new CSRFMiddleware());
});

function exigirMaster(Request $request): void
{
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
    foreach (AssinaturaQuery::create()->orderByCliente()->find() as $a) {
        $licenca = null;
        $erro = '';
        try {
            $licenca = AssinaturaService::licencaDe($a, $chave);
        } catch (\InvalidArgumentException $e) {
            $erro = $e->getMessage();
        }
        $linhas[] = ['assinatura' => $a, 'licenca' => $licenca, 'erro' => $erro];
    }

    return (new PhpRenderer('templates/assinaturas/'))->render($response, 'assinaturas.php', [
        'sRootPath'           => SystemURLs::getRootPath(),
        'sPageTitle'          => gettext('Assinaturas dos clientes'),
        'sPageSubtitle'       => gettext('Mensalidades cobradas pelo Mercado Pago e as licenças de cada cliente'),
        'sGlobalMessage'      => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'linhas'              => $linhas,
        'planos'              => array_keys(\ChurchCRM\Sara\Venda\Licenca::MODULOS_DO_PLANO),
        'temToken'            => trim((string) SystemConfig::getValue('sVendaMpToken')) !== '',
        'temSegredo'          => trim((string) SystemConfig::getValue('sVendaMpSegredo')) !== '',
        'temChave'            => EmissorDeLicenca::semente($chave) !== null,
        'enderecoDoAviso'     => rtrim((string) SystemURLs::getURL(), '/') . '/assinaturas/aviso',
    ]);
}

function criarAssinatura(Request $request, Response $response): Response
{
    exigirMaster($request);
    $d = (array) $request->getParsedBody();
    $base = rtrim((string) SystemURLs::getURL(), '/');
    try {
        (new AssinaturaService())->criar(
            (string) ($d['cliente'] ?? ''),
            (string) ($d['email'] ?? ''),
            (string) ($d['plano'] ?? ''),
            (float) str_replace(',', '.', (string) ($d['valor'] ?? '0')),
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
