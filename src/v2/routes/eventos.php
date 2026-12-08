<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Event;
use ChurchCRM\model\ChurchCRM\EventQuery;
use ChurchCRM\model\ChurchCRM\Inscricao;
use ChurchCRM\model\ChurchCRM\InscricaoDoEventoQuery;
use ChurchCRM\model\ChurchCRM\LoteDeInscricaoQuery;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Eventos\InscricaoService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Site\SiteRenderer;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\Middleware\Request\Auth\ViewEventsRoleAuthMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\view\PageHeader;
use Propel\Runtime\ActiveQuery\Criteria;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpForbiddenException;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

// Inscrições em eventos da igreja ativa. Quem cria eventos configura a inscrição (lotes, cupons,
// vagas); quem vê eventos acompanha os inscritos e faz o check-in na entrada.
$app->group('/eventos', function (RouteCollectorProxy $group): void {
    $group->get('/inscricoes', 'verEventosComInscricao');
    $group->get('/{evento:[0-9]+}/inscricao', 'verConfiguracaoDaInscricao');
    $group->post('/{evento:[0-9]+}/inscricao', 'salvarConfiguracaoDaInscricao')->add(new CSRFMiddleware());
    $group->get('/{evento:[0-9]+}/inscritos', 'verInscritos');
    $group->get('/{evento:[0-9]+}/inscritos.csv', 'baixarInscritos');
    $group->get('/checkin/{codigo:[A-Za-z0-9]{25}}', 'verCheckin');
    $group->post('/inscritos/{id:[0-9]+}/{acao:checkin|desfazer|confirmar|cancelar|ingresso}', 'agirNaInscricao')->add(new CSRFMiddleware());
})->add(ViewEventsRoleAuthMiddleware::class);

function igrejaDosEventos(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === IgrejaContexto::TODAS ? null : ($ativa ?? IgrejaContexto::SEDE);
}

function podeConfigurarInscricao(): bool
{
    return AuthenticationManager::getCurrentUser()->isAddEventEnabled();
}

function eventoDaRota(Request $request, array $args): Event
{
    $igreja = igrejaDosEventos();
    $evento = $igreja === null ? null : (new InscricaoService())->evento($igreja, (int) $args['evento']);

    return $evento ?? throw new HttpNotFoundException($request);
}

/** @return array<string, mixed> */
function paginaDeInscricoes(string $titulo, string $subtitulo, array $trilha): array
{
    $flash = FlashService::take();

    return [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'sPageSubtitle' => $subtitulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs(array_merge([[gettext('Events'), '/event/dashboard']], $trilha)),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'podeConfigurar' => podeConfigurarInscricao(),
    ];
}

function verEventosComInscricao(Request $request, Response $response): Response
{
    $igreja = igrejaDosEventos();
    $servico = new InscricaoService();
    $linhas = [];
    if ($igreja !== null) {
        foreach (InscricaoDoEventoQuery::create()->filterByIgrejaId($igreja)->find() as $config) {
            $evento = $servico->evento($igreja, (int) $config->getEventoId());
            if ($evento !== null) {
                $linhas[] = ['evento' => $evento, 'config' => $config, 'resumo' => $servico->resumo($config), 'fechada' => $servico->motivoDeFechada($config, $evento)];
            }
        }
        usort($linhas, static fn (array $a, array $b): int => $b['evento']->getStart() <=> $a['evento']->getStart());
    }
    $proximos = $igreja === null ? [] : IgrejaContexto::semFiltro(fn () => EventQuery::create()
        ->filterByIgrejaId($igreja)
        ->filterByInActive(0)
        ->filterByEnd(new DateTimeImmutable(), Criteria::GREATER_EQUAL)
        ->filterById(array_map(static fn (array $l): int => (int) $l['evento']->getId(), $linhas) ?: [0], Criteria::NOT_IN)
        ->orderByStart()
        ->limit(30)
        ->find());

    return (new PhpRenderer('templates/eventos/'))->render($response, 'inscricoes.php', paginaDeInscricoes(
        gettext('Inscrições em eventos'),
        gettext('Retiros, conferências e encontros com inscrição, lotes, cupons e check-in por QR Code'),
        [[gettext('Inscrições')]]
    ) + [
        'semIgreja' => $igreja === null,
        'linhas' => $linhas,
        'proximos' => $proximos,
    ]);
}

function verConfiguracaoDaInscricao(Request $request, Response $response, array $args, array $dados = [], ?string $erro = null): Response
{
    if (!podeConfigurarInscricao()) {
        throw new HttpForbiddenException($request);
    }
    $evento = eventoDaRota($request, $args);
    $servico = new InscricaoService();
    $config = $servico->doEvento((int) $evento->getId());
    $contribuicoes = new ContribuicaoService();

    return (new PhpRenderer('templates/eventos/'))->render($response, 'inscricao.php', paginaDeInscricoes(
        gettext('Inscrição do evento'),
        (string) $evento->getTitle(),
        [[gettext('Inscrições'), '/v2/eventos/inscricoes'], [(string) $evento->getTitle()]]
    ) + [
        'evento' => $evento,
        'config' => $config,
        'lotes' => $config === null ? [] : $servico->lotes($config),
        'cupons' => $config === null ? [] : $servico->cupons($config),
        'dados' => $dados,
        'erro' => $erro,
        'fundos' => $contribuicoes->todosOsFundos(),
        'pagamentoLigado' => $contribuicoes->meioAtivo((int) $evento->getIgrejaId()) !== null,
        'endereco' => rtrim(SiteRenderer::urlDaIgreja((int) $evento->getIgrejaId()), '/') . '/inscricao/' . (int) $evento->getId(),
    ]);
}

function salvarConfiguracaoDaInscricao(Request $request, Response $response, array $args): Response
{
    if (!podeConfigurarInscricao()) {
        throw new HttpForbiddenException($request);
    }
    $evento = eventoDaRota($request, $args);
    $dados = (array) $request->getParsedBody();
    try {
        (new InscricaoService())->salvar($evento, $dados);
    } catch (InvalidArgumentException $invalido) {
        return verConfiguracaoDaInscricao($request, $response->withStatus(400), $args, $dados, $invalido->getMessage());
    }
    FlashService::set(gettext('Inscrição salva.'));

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/eventos/' . (int) $evento->getId() . '/inscritos');
}

function verInscritos(Request $request, Response $response, array $args): Response
{
    $evento = eventoDaRota($request, $args);
    $servico = new InscricaoService();
    $config = $servico->doEvento((int) $evento->getId());
    if ($config === null) {
        if (podeConfigurarInscricao()) {
            return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/eventos/' . (int) $evento->getId() . '/inscricao');
        }
        FlashService::set(gettext('Este evento não tem inscrição.'), 'warning');

        return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/eventos/inscricoes');
    }
    $filtros = $request->getQueryParams();
    $status = (string) ($filtros['status'] ?? '');
    $busca = mb_substr(trim((string) ($filtros['busca'] ?? '')), 0, 100);

    return (new PhpRenderer('templates/eventos/'))->render($response, 'inscritos.php', paginaDeInscricoes(
        gettext('Inscritos'),
        (string) $evento->getTitle(),
        [[gettext('Inscrições'), '/v2/eventos/inscricoes'], [(string) $evento->getTitle()]]
    ) + [
        'evento' => $evento,
        'config' => $config,
        'lista' => $servico->lista($config, $status, $busca),
        'resumo' => $servico->resumo($config),
        'status' => $status,
        'busca' => $busca,
        'fechada' => $servico->motivoDeFechada($config, $evento),
        'endereco' => rtrim(SiteRenderer::urlDaIgreja((int) $evento->getIgrejaId()), '/') . '/inscricao/' . (int) $evento->getId(),
    ]);
}

function baixarInscritos(Request $request, Response $response, array $args): Response
{
    $evento = eventoDaRota($request, $args);
    $servico = new InscricaoService();
    $config = $servico->doEvento((int) $evento->getId()) ?? throw new HttpNotFoundException($request);
    $saida = fopen('php://temp', 'r+');
    fwrite($saida, "\xEF\xBB\xBF");
    fputcsv($saida, [gettext('Nome'), gettext('E-mail'), gettext('Telefone'), gettext('Lote'), gettext('Cupom'), gettext('Valor'), gettext('Situação'), gettext('Inscrito em'), gettext('Check-in')], ';', '"', '');
    foreach ($servico->lista($config, (string) ($request->getQueryParams()['status'] ?? '')) as $linha) {
        $i = $linha['inscricao'];
        fputcsv($saida, array_map(static fn (string $campo): string => preg_match('/^[=+\-@]/', $campo) === 1 ? "'" . $campo : $campo, [
            (string) $i->getNome(),
            (string) $i->getEmail(),
            (string) $i->getTelefone(),
            $linha['lote'],
            $linha['cupom'],
            number_format((float) $i->getValor(), 2, ',', ''),
            InscricaoService::nomeDoStatus((string) $i->getStatus()),
            (string) $i->getCriadaEm()?->format('d/m/Y H:i'),
            (string) $i->getCheckinEm()?->format('d/m/Y H:i'),
        ]), ';', '"', '');
    }
    rewind($saida);
    $response->getBody()->write((string) stream_get_contents($saida));
    $nome = 'inscritos-' . (int) $evento->getId() . '.csv';

    return $response
        ->withHeader('Content-Type', 'text/csv; charset=utf-8')
        ->withHeader('Content-Disposition', 'attachment; filename="' . $nome . '"');
}

function verCheckin(Request $request, Response $response, array $args): Response
{
    $igreja = igrejaDosEventos();
    $servico = new InscricaoService();
    $inscricao = $servico->porCodigo((string) $args['codigo']);
    $config = $inscricao === null ? null : InscricaoDoEventoQuery::create()->findPk((int) $inscricao->getInscricaoId());
    $evento = $config === null ? null : $servico->evento((int) $config->getIgrejaId(), (int) $config->getEventoId());
    $outraIgreja = $inscricao !== null && $igreja !== null && (int) $inscricao->getIgrejaId() !== $igreja;

    return (new PhpRenderer('templates/eventos/'))->render($response, 'checkin.php', paginaDeInscricoes(
        gettext('Check-in'),
        $evento === null ? '' : (string) $evento->getTitle(),
        [[gettext('Inscrições'), '/v2/eventos/inscricoes'], [gettext('Check-in')]]
    ) + [
        'inscricao' => $outraIgreja ? null : $inscricao,
        'outraIgreja' => $outraIgreja,
        'evento' => $evento,
        'lote' => $inscricao === null ? '' : (string) LoteDeInscricaoQuery::create()->findPk((int) $inscricao->getLoteId())?->getNome(),
    ]);
}

function agirNaInscricao(Request $request, Response $response, array $args): Response
{
    $igreja = igrejaDosEventos();
    $servico = new InscricaoService();
    $inscricao = $igreja === null ? null : $servico->daIgreja($igreja, (int) $args['id']);
    if (!$inscricao instanceof Inscricao) {
        throw new HttpNotFoundException($request);
    }
    if (in_array($args['acao'], ['confirmar', 'cancelar'], true) && !podeConfigurarInscricao()) {
        throw new HttpForbiddenException($request);
    }
    $autor = (int) AuthenticationManager::getCurrentUser()->getId();
    try {
        $mensagem = match ($args['acao']) {
            'checkin' => match ($servico->checkin($inscricao, $autor)) {
                'ok' => sprintf(gettext('Check-in de %s feito.'), $inscricao->getNome()),
                'repetido' => sprintf(gettext('%1$s já tinha feito check-in às %2$s.'), $inscricao->getNome(), $inscricao->getCheckinEm()?->format('H:i')),
                default => throw new InvalidArgumentException(sprintf(gettext('A inscrição de %s não está confirmada: confira o pagamento antes de liberar a entrada.'), $inscricao->getNome())),
            },
            'desfazer' => (function () use ($servico, $inscricao): string {
                $servico->desfazerCheckin($inscricao);

                return gettext('Check-in desfeito.');
            })(),
            'confirmar' => (function () use ($servico, $inscricao): string {
                $servico->confirmar($inscricao);

                return sprintf(gettext('Inscrição de %s confirmada.'), $inscricao->getNome());
            })(),
            'cancelar' => (function () use ($servico, $inscricao): string {
                $servico->cancelar($inscricao);

                return sprintf(gettext('Inscrição de %s cancelada; a vaga foi liberada.'), $inscricao->getNome());
            })(),
            'ingresso' => $servico->enviarIngresso($inscricao, null, true)
                ? gettext('Ingresso enviado por e-mail.')
                : gettext('O ingresso não foi enviado: confira o e-mail da pessoa e as configurações de e-mail do sistema.'),
        };
        FlashService::set($mensagem);
    } catch (InvalidArgumentException $invalido) {
        FlashService::set($invalido->getMessage(), 'danger');
    }
    $volta = (string) ($request->getParsedBody()['voltar'] ?? '');
    $config = InscricaoDoEventoQuery::create()->findPk((int) $inscricao->getInscricaoId());
    $destino = $volta === 'checkin'
        ? '/v2/eventos/checkin/' . $inscricao->getCodigo()
        : '/v2/eventos/' . (int) $config?->getEventoId() . '/inscritos' . (preg_match('/^\?[A-Za-z0-9=&%_.+-]*$/', $volta) === 1 ? $volta : '');

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . $destino);
}
