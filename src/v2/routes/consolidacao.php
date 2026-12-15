<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Acompanhamento;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\RespostaDoSiteQuery;
use ChurchCRM\Sara\Consolidacao\ConsolidacaoService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\Middleware\Request\Auth\EditRecordsRoleAuthMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\view\PageHeader;
use Propel\Runtime\ActiveQuery\Criteria;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

// Consolidação de visitantes: o quadro por etapa e a ficha de cada pessoa acompanhada.
// Quem cuida de cadastros (editar registros) acompanha os visitantes da igreja ativa.
$app->group('/consolidacao', function (RouteCollectorProxy $group): void {
    $group->get('', 'verQuadroDeConsolidacao');
    $group->post('/iniciar', 'iniciarAcompanhamento')->add(new CSRFMiddleware());
    $group->get('/{id:[0-9]+}', 'verAcompanhamento');
    $group->post('/{id:[0-9]+}/{acao:contato|ajustar|etapa|encerrar|reabrir}', 'alterarAcompanhamento')->add(new CSRFMiddleware());
})->add(EditRecordsRoleAuthMiddleware::class);

function igrejaDaConsolidacao(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === IgrejaContexto::TODAS ? null : ($ativa ?? IgrejaContexto::SEDE);
}

function voltarParaConsolidacao(Response $response, string $caminho, ?string $erro, string $sucesso): Response
{
    $erro === null ? FlashService::set($sucesso) : FlashService::set($erro, 'danger');

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/consolidacao' . $caminho);
}

function verQuadroDeConsolidacao(Request $request, Response $response): Response
{
    $igreja = igrejaDaConsolidacao();
    $parametros = $request->getQueryParams();
    $usuario = (int) AuthenticationManager::getCurrentUser()->getId();
    $meus = ($parametros['meus'] ?? '') === '1';
    $busca = trim((string) ($parametros['buscar'] ?? ''));
    $servico = new ConsolidacaoService();
    $flash = FlashService::take();
    $equipes = $igreja === null ? [] : \ChurchCRM\Sara\Rede\EquipeDaRede::visiveis($igreja, AuthenticationManager::getCurrentUser());
    $equipePedida = \ChurchCRM\Sara\Rede\EquipeDaRede::pedida($equipes, $parametros['equipe'] ?? null);
    $quadro = $igreja === null ? [] : $servico->quadro($igreja, $meus ? $usuario : null);
    if ($igreja !== null && $equipePedida !== null) {
        $doTime = \ChurchCRM\Sara\Rede\EquipeDaRede::idsDaEquipe($igreja, $equipePedida);
        foreach ($quadro as $etapa => $linhas) {
            $quadro[$etapa] = array_values(array_filter($linhas, static fn (array $l): bool => in_array((int) $l['acompanhamento']->getResponsavelId(), $doTime, true)));
        }
    }

    return (new PhpRenderer('templates/consolidacao/'))->render($response, 'quadro.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => gettext('Consolidação'),
        'sPageSubtitle' => gettext('Cada visitante acompanhado até se tornar membro: quem cuida, quando falar de novo e o que já foi conversado'),
        'aBreadcrumbs'  => PageHeader::breadcrumbs([[gettext('Pessoas'), '/people/dashboard'], [gettext('Consolidação')]]),
        'semIgreja'     => $igreja === null,
        'quadro'        => $quadro,
        'equipes'       => $equipes,
        'equipePedida'  => $equipePedida,
        'responsaveis'  => $igreja === null ? [] : array_column($servico->responsaveis($igreja), 'nome', 'id'),
        'meus'          => $meus,
        'busca'         => $busca,
        'candidatos'    => $igreja === null ? [] : $servico->candidatos($igreja, $busca),
        'novosDoSite'   => $igreja === null ? 0 : RespostaDoSiteQuery::create()->filterByIgrejaId($igreja)->filterByTipo('visitante')->filterByPessoaId(null, Criteria::ISNULL)->count(),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
    ]);
}

function iniciarAcompanhamento(Request $request, Response $response): Response
{
    $igreja = igrejaDaConsolidacao();
    $pessoaId = (int) (((array) $request->getParsedBody())['pessoa'] ?? 0);
    $pessoa = $igreja === null ? null : IgrejaContexto::semFiltro(fn () => PersonQuery::create()->filterByIgrejaId($igreja)->findOneById($pessoaId));
    if ($pessoa === null) {
        return voltarParaConsolidacao($response, '', gettext('Pessoa não encontrada nesta igreja.'), '');
    }
    $acompanhamento = (new ConsolidacaoService())->iniciar($igreja, $pessoa, (int) AuthenticationManager::getCurrentUser()->getId());

    return voltarParaConsolidacao($response, '/' . $acompanhamento->getId(), null, sprintf(gettext('%s entrou no acompanhamento.'), $pessoa->getFullName()));
}

function acompanhamentoDaRota(Request $request, array $args): Acompanhamento
{
    $igreja = igrejaDaConsolidacao();
    $acompanhamento = $igreja === null ? null : (new ConsolidacaoService())->acompanhamento($igreja, (int) $args['id']);

    return $acompanhamento ?? throw new HttpNotFoundException($request);
}

function verAcompanhamento(Request $request, Response $response, array $args): Response
{
    $acompanhamento = acompanhamentoDaRota($request, $args);
    $servico = new ConsolidacaoService();
    $pessoa = IgrejaContexto::semFiltro(fn () => PersonQuery::create()->findPk($acompanhamento->getPessoaId()));
    if ($pessoa === null) {
        throw new HttpNotFoundException($request);
    }
    $historico = $servico->historico($acompanhamento);
    $autores = [];
    $ids = array_values(array_unique(array_filter(array_map(static fn ($c): int => (int) $c->getAutorId(), $historico))));
    if ($ids !== []) {
        foreach (IgrejaContexto::semFiltro(fn () => PersonQuery::create()->filterById($ids, Criteria::IN)->find()) as $autor) {
            $autores[(int) $autor->getId()] = $autor->getFullName();
        }
    }
    $flash = FlashService::take();

    return (new PhpRenderer('templates/consolidacao/'))->render($response, 'ficha.php', [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => $pessoa->getFullName(),
        'sPageSubtitle' => sprintf(gettext('Acompanhamento desde %s'), DateTimeUtils::formatDate($acompanhamento->getCriadoEm())),
        'aBreadcrumbs'  => PageHeader::breadcrumbs([[gettext('Pessoas'), '/people/dashboard'], [gettext('Consolidação'), '/v2/consolidacao'], [$pessoa->getFullName()]]),
        'acompanhamento' => $acompanhamento,
        'pessoa'        => $pessoa,
        'historico'     => $historico,
        'autores'       => $autores,
        'responsaveis'  => $servico->responsaveis((int) $acompanhamento->getIgrejaId()),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
    ]);
}

function alterarAcompanhamento(Request $request, Response $response, array $args): Response
{
    $acompanhamento = acompanhamentoDaRota($request, $args);
    $servico = new ConsolidacaoService();
    $dados = (array) $request->getParsedBody();
    $autor = (int) AuthenticationManager::getCurrentUser()->getId();
    $data = static function (string $campo) use ($dados): ?DateTimeImmutable {
        $iso = DateTimeUtils::parseIsoDate($dados[$campo] ?? '', 2000);

        return $iso === '' ? null : new DateTimeImmutable($iso);
    };

    try {
        switch ($args['acao']) {
            case 'contato':
                $servico->registrarContato($acompanhamento, (string) ($dados['tipo'] ?? ''), (string) ($dados['nota'] ?? ''), $data('proximo'), $autor);
                $mensagem = gettext('Contato registrado.');
                break;
            case 'ajustar':
                $responsavel = (int) ($dados['responsavel'] ?? 0);
                $servico->ajustar((int) $acompanhamento->getIgrejaId(), $acompanhamento, $responsavel > 0 ? $responsavel : null, $data('proximo'));
                $mensagem = gettext('Acompanhamento atualizado.');
                break;
            case 'etapa':
                $servico->mudarEtapa($acompanhamento, (string) ($dados['etapa'] ?? ''), $autor);
                $mensagem = $acompanhamento->getEtapa() === 'membro'
                    ? gettext('Que alegria! A pessoa agora é membro, e a ficha dela foi atualizada.')
                    : sprintf(gettext('Etapa: %s.'), ConsolidacaoService::nomeDaEtapa((string) $acompanhamento->getEtapa()));
                break;
            case 'encerrar':
                $servico->encerrar($acompanhamento, (string) ($dados['motivo'] ?? ''), $autor);
                $mensagem = gettext('Acompanhamento encerrado.');
                break;
            default:
                $servico->reabrir($acompanhamento, $autor);
                $mensagem = gettext('Acompanhamento reaberto.');
        }
    } catch (InvalidArgumentException $e) {
        return voltarParaConsolidacao($response, '/' . $acompanhamento->getId(), $e->getMessage(), '');
    }

    return voltarParaConsolidacao($response, '/' . $acompanhamento->getId(), null, $mensagem);
}
