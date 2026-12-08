<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Contribuicao;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Contribuicao\FalhaNoPagamento;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Site\SiteRenderer;
use ChurchCRM\Sara\Site\SiteService;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\Middleware\Request\Auth\FinanceRoleAuthMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

// Contribuições online da igreja ativa: a tesouraria acompanha, confirma o PIX manual e configura
// como a igreja recebe (PIX manual, Mercado Pago ou InfinitePay).
$app->group('/contribuicoes', function (RouteCollectorProxy $group): void {
    $group->get('', 'verContribuicoes');
    $group->get('/configurar', 'verConfiguracaoDeContribuicoes');
    $group->post('/configurar', 'salvarConfiguracaoDeContribuicoes')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/{acao:confirmar|cancelar|conferir|lancar|recibo}', 'agirNaContribuicao')->add(new CSRFMiddleware());
})->add(FinanceRoleAuthMiddleware::class);

function igrejaDasContribuicoes(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === IgrejaContexto::TODAS ? null : ($ativa ?? IgrejaContexto::SEDE);
}

/** @return array<string, mixed> */
function paginaDeContribuicoes(string $titulo, string $subtitulo, array $trilha): array
{
    $flash = FlashService::take();

    return [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'sPageSubtitle' => $subtitulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs(array_merge([[gettext('Finance'), '/finance/']], $trilha)),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
    ];
}

/** O endereço público do formulário de contribuição da igreja. */
function enderecoDeContribuir(int $igrejaId): string
{
    $sites = new SiteService();
    $site = $sites->site($igrejaId);
    $temDominio = $site !== null && trim((string) $site->getDominio()) !== '';
    $base = $site !== null ? SiteRenderer::urlBase($site) : SystemURLs::getURL();

    return rtrim($base, '/') . '/contribuir' . (!$temDominio && $igrejaId !== IgrejaContexto::SEDE ? '?igreja=' . $igrejaId : '');
}

function verContribuicoes(Request $request, Response $response): Response
{
    $igreja = igrejaDasContribuicoes();
    $status = (string) ($request->getQueryParams()['status'] ?? '');
    $servico = new ContribuicaoService();
    $meio = $igreja === null ? null : $servico->meio($igreja);

    return (new PhpRenderer('templates/contribuicoes/'))->render($response, 'lista.php', paginaDeContribuicoes(
        gettext('Contribuições online'),
        gettext('Dízimos e ofertas pelo site e pelo portal, com PIX ou cartão'),
        [[gettext('Contribuições online')]]
    ) + [
        'semIgreja' => $igreja === null,
        'status' => $status,
        'lista' => $igreja === null ? ['contribuicoes' => [], 'fundos' => [], 'pessoas' => []] : $servico->lista($igreja, $status),
        'resumo' => $igreja === null ? null : $servico->resumo($igreja),
        'meio' => $meio,
        'ativa' => $igreja !== null && $servico->meioAtivo($igreja) !== null,
        'endereco' => $igreja === null ? '' : enderecoDeContribuir($igreja),
    ]);
}

function verConfiguracaoDeContribuicoes(Request $request, Response $response, array $args = [], array $dados = [], ?string $erro = null): Response
{
    $igreja = igrejaDasContribuicoes();
    $servico = new ContribuicaoService();
    $meio = $igreja === null ? null : $servico->meio($igreja);

    return (new PhpRenderer('templates/contribuicoes/'))->render($response, 'configurar.php', paginaDeContribuicoes(
        gettext('Como a igreja recebe'),
        gettext('Escolha entre PIX com conferência manual, Mercado Pago ou InfinitePay'),
        [[gettext('Contribuições online'), '/v2/contribuicoes'], [gettext('Configurar')]]
    ) + [
        'semIgreja' => $igreja === null,
        'meio' => $meio,
        'dados' => $dados,
        'erro' => $erro,
        'fundos' => $servico->todosOsFundos(),
        'avisoMercadoPago' => $igreja === null ? '' : preg_replace('#/contribuir(\?.*)?$#', '/contribuir/aviso/mercadopago', enderecoDeContribuir($igreja)),
    ]);
}

function salvarConfiguracaoDeContribuicoes(Request $request, Response $response): Response
{
    $igreja = igrejaDasContribuicoes();
    if ($igreja === null) {
        throw new HttpNotFoundException($request);
    }
    $dados = (array) $request->getParsedBody();
    try {
        (new ContribuicaoService())->salvarMeio($igreja, $dados);
    } catch (\InvalidArgumentException $invalido) {
        unset($dados['mpToken'], $dados['mpSegredo']);

        return verConfiguracaoDeContribuicoes($request, $response->withStatus(400), [], $dados, $invalido->getMessage());
    }
    FlashService::set(gettext('Configuração salva.'));

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/contribuicoes');
}

function agirNaContribuicao(Request $request, Response $response, array $args): Response
{
    $igreja = igrejaDasContribuicoes();
    $servico = new ContribuicaoService();
    $contribuicao = $igreja === null ? null : $servico->daIgreja($igreja, (int) $args['id']);
    if (!$contribuicao instanceof Contribuicao) {
        throw new HttpNotFoundException($request);
    }
    $autor = (int) AuthenticationManager::getCurrentUser()->getId();
    try {
        $mensagem = match ($args['acao']) {
            'confirmar' => (function () use ($servico, $contribuicao, $autor): string {
                if ($contribuicao->getStatus() !== 'pendente') {
                    throw new \InvalidArgumentException(gettext('Só uma contribuição aguardando pagamento pode ser confirmada.'));
                }
                $servico->confirmar($contribuicao, $autor);

                return $contribuicao->getGrupoLancamento() !== null
                    ? gettext('Pagamento confirmado e lançado no financeiro.')
                    : gettext('Pagamento confirmado, mas o lançamento no financeiro falhou. Tente "Lançar" de novo.');
            })(),
            'cancelar' => (function () use ($servico, $contribuicao): string {
                $servico->cancelar($contribuicao);

                return gettext('Contribuição cancelada.');
            })(),
            'conferir' => sprintf(gettext('Situação no provedor: %s.'), ContribuicaoService::nomeDoStatus($servico->conferir($contribuicao, true))),
            'lancar' => $servico->lancar($contribuicao, $autor) !== null
                ? gettext('Lançada no financeiro.')
                : gettext('Não foi possível lançar. Confira se o fundo está ativo e veja o registro de erros.'),
            'recibo' => $servico->enviarRecibo($contribuicao, true)
                ? gettext('Recibo enviado.')
                : gettext('O recibo não foi enviado: confira o e-mail da pessoa e as configurações de e-mail do sistema.'),
        };
        FlashService::set($mensagem);
    } catch (\InvalidArgumentException $invalido) {
        FlashService::set($invalido->getMessage(), 'danger');
    } catch (FalhaNoPagamento $falha) {
        FlashService::set(sprintf(gettext('O provedor não respondeu: %s'), $falha->getMessage()), 'danger');
    }
    $status = (string) ($request->getQueryParams()['status'] ?? '');

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/contribuicoes' . ($status !== '' ? '?status=' . rawurlencode($status) : ''));
}
