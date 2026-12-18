<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\CandidatoDaRevisao;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\RedeDiscipuladoQuery;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use ChurchCRM\Sara\Rede\RedeDeDiscipulado;
use ChurchCRM\Sara\Revisao\FichaDaRevisaoService;
use ChurchCRM\Sara\Revisao\PagamentoDaRevisaoService;
use ChurchCRM\Sara\Revisao\RevisaoDeVidasService;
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

// Revisão de Vidas: as edições do encontro e o funil de consolidação de cada uma. Cada líder vê e
// acompanha as pessoas do seu ramo; o Master e o Pastor veem a igreja toda.
$app->group('/revisao', function (RouteCollectorProxy $group): void {
    $group->get('', 'verRevisoes');
    $group->post('', 'salvarRevisao')->add(new CSRFMiddleware());
    $group->get('/tarefas', 'verTarefasDaRevisao');
    $group->post('/tarefas/{id:[0-9]+}/concluir', 'concluirTarefaDaRevisao')->add(new CSRFMiddleware());
    $group->get('/{id:[0-9]+}', 'verFunilDaRevisao');
    $group->post('/{id:[0-9]+}', 'salvarRevisao')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/{acao:encerrar|reabrir}', 'encerrarRevisao')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/indicar', 'indicarParaRevisao')->add(new CSRFMiddleware());
    $group->get('/candidato/{id:[0-9]+}', 'verCandidatoDaRevisao');
    $group->post('/candidato/{id:[0-9]+}/{acao:etapa|nota|tarefa|lider|desistir|reabrir|ficha|pagamento}', 'alterarCandidatoDaRevisao')->add(new CSRFMiddleware());
});

function exigirAcompanhamentoDaRevisao(Request $request): void
{
    if (!RevisaoDeVidasService::podeAcompanhar(AuthenticationManager::getCurrentUser())) {
        throw new HttpForbiddenException($request);
    }
}

function exigirGestaoDaRevisao(Request $request): void
{
    if (!RevisaoDeVidasService::podeGerir(AuthenticationManager::getCurrentUser())) {
        throw new HttpForbiddenException($request);
    }
}

function eu(): int
{
    return (int) AuthenticationManager::getCurrentUser()->getPersonId();
}

function hojeDaRevisao(): string
{
    return (new \DateTimeImmutable())->format('Y-m-d');
}

function voltarParaRevisao(Response $response, string $caminho, ?string $erro, string $sucesso): Response
{
    $erro === null ? FlashService::set($sucesso) : FlashService::set($erro, 'danger');

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/revisao' . $caminho);
}

/**
 * Líderes que podem acompanhar alguém: quem tem discípulos, mais o próprio usuário, dentro do
 * ramo de quem está escolhendo.
 *
 * @return array<int, string>
 */
function lideresDaRevisao(): array
{
    $ids = [eu()];
    foreach (RedeDiscipuladoQuery::create()->select(['DiscipuladorId'])->distinct()->find()->toArray() as $id) {
        $ids[] = (int) $id;
    }
    $ramo = EscopoDeRede::ids();
    if ($ramo !== null) {
        $ids = array_values(array_intersect($ids, $ramo));
    }
    $nomes = RedeDeDiscipulado::nomes(array_values(array_filter(array_unique($ids))));
    asort($nomes);

    return $nomes;
}

/**
 * Os fundos para lançar os pagamentos e se a contribuição online está ligada.
 *
 * @return array{fundos: array<int, string>, pagamentoOnline: bool}
 */
function fundosDaRevisao(): array
{
    $contribuicoes = new ContribuicaoService();
    $meio = $contribuicoes->meioAtivo(IgrejaContexto::id());

    return ['fundos' => $contribuicoes->fundos($meio), 'pagamentoOnline' => $meio !== null];
}

/** @return array<string, mixed> */
function paginaDaRevisao(string $titulo, string $subtitulo, array $trilha): array
{
    $flash = FlashService::take();

    return [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'sPageSubtitle' => $subtitulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs($trilha),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'hoje' => hojeDaRevisao(),
    ];
}

function verRevisoes(Request $request, Response $response): Response
{
    exigirAcompanhamentoDaRevisao($request);
    $servico = new RevisaoDeVidasService();

    return (new PhpRenderer('templates/revisao/'))->render($response, 'inicio.php', paginaDaRevisao(
        gettext('Revisão de Vidas'),
        gettext('O encontro de três dias e o funil de cada pessoa convidada, do primeiro contato à inscrição'),
        [[gettext('Revisão de Vidas')]]
    ) + [
        'eventos' => $servico->eventos(),
        'contagens' => $servico->contagens(),
        'podeGerir' => RevisaoDeVidasService::podeGerir(AuthenticationManager::getCurrentUser()),
        'vencidas' => $servico->contarTarefasVencidas(eu(), hojeDaRevisao()),
    ] + fundosDaRevisao());
}

function salvarRevisao(Request $request, Response $response, array $args = []): Response
{
    exigirGestaoDaRevisao($request);
    $servico = new RevisaoDeVidasService();
    $evento = isset($args['id']) ? ($servico->evento((int) $args['id']) ?? throw new HttpNotFoundException($request)) : null;
    try {
        $salvo = $servico->salvarEvento($evento, (array) $request->getParsedBody());

        return voltarParaRevisao($response, '/' . (int) $salvo->getId(), null, $evento === null ? gettext('Revisão criada. Agora indique as pessoas.') : gettext('Revisão atualizada.'));
    } catch (\InvalidArgumentException $e) {
        return voltarParaRevisao($response, $evento === null ? '' : '/' . (int) $evento->getId(), $e->getMessage(), '');
    }
}

function encerrarRevisao(Request $request, Response $response, array $args): Response
{
    exigirGestaoDaRevisao($request);
    $servico = new RevisaoDeVidasService();
    $evento = $servico->evento((int) $args['id']) ?? throw new HttpNotFoundException($request);
    $encerrar = $args['acao'] === 'encerrar';
    $servico->encerrar($evento, $encerrar);

    return voltarParaRevisao($response, '/' . (int) $evento->getId(), null, $encerrar ? gettext('Revisão encerrada. O funil fica guardado para consulta.') : gettext('Revisão reaberta.'));
}

function verFunilDaRevisao(Request $request, Response $response, array $args): Response
{
    exigirAcompanhamentoDaRevisao($request);
    $servico = new RevisaoDeVidasService();
    $evento = $servico->evento((int) $args['id']) ?? throw new HttpNotFoundException($request);
    $parametros = $request->getQueryParams();
    $lideres = lideresDaRevisao();
    $lider = ($parametros['meus'] ?? '') === '1' ? eu() : (int) ($parametros['lider'] ?? 0);
    if (!array_key_exists($lider, $lideres)) {
        $lider = 0;
    }
    $busca = trim((string) ($parametros['buscar'] ?? ''));
    $inscritos = $servico->inscritos($evento);
    $quadro = $servico->quadro($evento, $lider === 0 ? null : $lider, hojeDaRevisao());
    $resumo = RevisaoDeVidasService::resumoDoQuadro($quadro);
    $nomes = $lideres + RedeDeDiscipulado::nomes(array_values(array_filter(array_keys($resumo))));
    $porLider = $lider === 0 ? $resumo : [];
    uksort($porLider, static fn (int $a, int $b): int => $a === 0 ? 1 : ($b === 0 ? -1 : strcoll($nomes[$a] ?? '', $nomes[$b] ?? '')));

    return (new PhpRenderer('templates/revisao/'))->render($response, 'funil.php', paginaDaRevisao(
        (string) $evento->getNome(),
        sprintf(gettext('De %s a %s'), $evento->getInicio('d/m/Y'), $evento->getFim('d/m/Y')) . ($evento->getLocal() ? ' · ' . $evento->getLocal() : ''),
        [[gettext('Revisão de Vidas'), '/v2/revisao'], [(string) $evento->getNome()]]
    ) + [
        'evento' => $evento,
        'quadro' => $quadro,
        'lider' => $lider,
        'porLider' => $porLider,
        'nomes' => $nomes,
        'busca' => $busca,
        'pessoas' => $evento->getEncerrado() ? [] : $servico->pessoasParaIndicar($evento, $busca),
        'lideres' => $lideres,
        'eu' => eu(),
        'inscritos' => $inscritos,
        'restantes' => RevisaoDeVidasService::vagasRestantes($evento->getVagas() === null ? null : (int) $evento->getVagas(), $inscritos),
        'podeGerir' => RevisaoDeVidasService::podeGerir(AuthenticationManager::getCurrentUser()),
    ] + fundosDaRevisao());
}

function indicarParaRevisao(Request $request, Response $response, array $args): Response
{
    exigirAcompanhamentoDaRevisao($request);
    $servico = new RevisaoDeVidasService();
    $evento = $servico->evento((int) $args['id']) ?? throw new HttpNotFoundException($request);
    $d = (array) $request->getParsedBody();
    $lider = (int) ($d['lider'] ?? 0);
    if (!array_key_exists($lider, lideresDaRevisao())) {
        $lider = eu();
    }
    try {
        $candidato = $servico->indicar($evento, (int) ($d['pessoa'] ?? 0), $lider, eu());

        return voltarParaRevisao($response, '/candidato/' . (int) $candidato->getId(), null, gettext('Pessoa indicada. A primeira tarefa já está na lista do líder.'));
    } catch (\InvalidArgumentException $e) {
        return voltarParaRevisao($response, '/' . (int) $evento->getId(), $e->getMessage(), '');
    }
}

function candidatoDaRevisaoOu404(Request $request, RevisaoDeVidasService $servico, int $id): CandidatoDaRevisao
{
    return $servico->candidato($id) ?? throw new HttpNotFoundException($request);
}

function verCandidatoDaRevisao(Request $request, Response $response, array $args): Response
{
    exigirAcompanhamentoDaRevisao($request);
    $servico = new RevisaoDeVidasService();
    $candidato = candidatoDaRevisaoOu404($request, $servico, (int) $args['id']);
    $evento = $servico->evento((int) $candidato->getRevisaoId()) ?? throw new HttpNotFoundException($request);
    $pessoa = PersonQuery::create()->findPk((int) $candidato->getPessoaId());
    $historico = $servico->historicoDo($candidato);
    $ficha = (new FichaDaRevisaoService($servico))->fichaDo($candidato);
    $pagamentos = new PagamentoDaRevisaoService($servico);
    $autores = RedeDeDiscipulado::nomes(array_values(array_filter(array_map(static fn ($h): int => (int) $h->getAutorId(), $historico))));
    $lideres = lideresDaRevisao();
    if ($candidato->getLiderId() !== null && !isset($lideres[(int) $candidato->getLiderId()])) {
        $lideres += RedeDeDiscipulado::nomes([(int) $candidato->getLiderId()]);
    }

    return (new PhpRenderer('templates/revisao/'))->render($response, 'candidato.php', paginaDaRevisao(
        $pessoa === null ? gettext('Pessoa') : $pessoa->getFullName(),
        (string) $evento->getNome(),
        [[gettext('Revisão de Vidas'), '/v2/revisao'], [(string) $evento->getNome(), '/v2/revisao/' . (int) $evento->getId()], [$pessoa === null ? '' : $pessoa->getFullName()]]
    ) + [
        'evento' => $evento,
        'candidato' => $candidato,
        'pessoa' => $pessoa,
        'tarefas' => $servico->tarefasDo($candidato),
        'ficha' => $ficha,
        'pagamento' => $pagamentos->situacaoDo($candidato, $evento),
        'pagamentos' => $pagamentos->pagos($candidato),
        'pagamentoOnline' => $pagamentos->podePagarOnline($evento),
        'meuNome' => (string) PersonQuery::create()->findPk(eu())?->getFirstName(),
        'linkDaFicha' => $ficha === null ? '' : rtrim(SystemURLs::getURL(), '/') . '/revisao/ficha/' . $ficha->getCodigo(),
        'historico' => $historico,
        'autores' => $autores,
        'lideres' => $lideres,
    ]);
}

function alterarCandidatoDaRevisao(Request $request, Response $response, array $args): Response
{
    exigirAcompanhamentoDaRevisao($request);
    $servico = new RevisaoDeVidasService();
    $candidato = candidatoDaRevisaoOu404($request, $servico, (int) $args['id']);
    $d = (array) $request->getParsedBody();
    $caminho = '/candidato/' . (int) $candidato->getId();
    try {
        $sucesso = match ($args['acao']) {
            'etapa' => (function () use ($servico, $candidato, $d): string {
                $servico->mover($candidato, (string) ($d['etapa'] ?? ''), eu());

                return sprintf(gettext('Etapa: %s. A próxima tarefa já está na lista.'), RevisaoDeVidasService::nomeDaEtapa((string) $candidato->getEtapa()));
            })(),
            'nota' => (function () use ($servico, $candidato, $d): string {
                $servico->anotar($candidato, (string) ($d['nota'] ?? ''), (string) ($d['proximoContato'] ?? ''), eu());

                return gettext('Anotado.');
            })(),
            'tarefa' => (function () use ($servico, $candidato, $d): string {
                $servico->novaTarefa($candidato, (string) ($d['titulo'] ?? ''), (string) ($d['vence'] ?? ''));

                return gettext('Tarefa criada.');
            })(),
            'lider' => (function () use ($servico, $candidato, $d): string {
                $lider = (int) ($d['lider'] ?? 0);
                if ($lider !== 0 && !array_key_exists($lider, lideresDaRevisao())) {
                    throw new \InvalidArgumentException(gettext('Escolha um líder da sua equipe.'));
                }
                $servico->trocarLider($candidato, $lider, eu());

                return gettext('Líder atualizado. As tarefas abertas passaram para ele.');
            })(),
            'desistir' => (function () use ($servico, $candidato, $d): string {
                $servico->desistir($candidato, (string) ($d['motivo'] ?? ''), eu());

                return gettext('Marcado como "não vai desta vez".');
            })(),
            'ficha' => (function () use ($servico, $candidato): string {
                (new FichaDaRevisaoService($servico))->linkDa($candidato);

                return gettext('Link da ficha pronto. Envie para a pessoa preencher.');
            })(),
            'pagamento' => (function () use ($servico, $candidato, $d): string {
                $evento = $servico->evento((int) $candidato->getRevisaoId()) ?? throw new \InvalidArgumentException(gettext('Revisão não encontrada.'));
                $forma = (string) ($d['forma'] ?? '');
                (new PagamentoDaRevisaoService($servico))->registrarAMao($candidato, $evento, $d['valor'] ?? '', $forma, eu());

                return $candidato->getEtapa() === RevisaoDeVidasService::INSCRITO ? gettext('Pagamento registrado. A inscrição está paga.') : gettext('Pagamento registrado.');
            })(),
            'reabrir' => (function () use ($servico, $candidato): string {
                $servico->reabrir($candidato, eu());

                return gettext('A pessoa voltou para o funil.');
            })(),
        };

        return voltarParaRevisao($response, $caminho, null, $sucesso);
    } catch (\InvalidArgumentException $e) {
        return voltarParaRevisao($response, $caminho, $e->getMessage(), '');
    }
}

function verTarefasDaRevisao(Request $request, Response $response): Response
{
    exigirAcompanhamentoDaRevisao($request);
    $servico = new RevisaoDeVidasService();
    $ramo = EscopoDeRede::ids();
    $temEquipe = $ramo === null || count($ramo) > 1;
    $equipe = $temEquipe && ($request->getQueryParams()['equipe'] ?? '') === '1';
    $tarefas = $equipe ? $servico->tarefasAbertasDaEquipe(eu(), $ramo) : $servico->tarefasAbertasDe(eu());
    $responsaveis = $equipe ? RedeDeDiscipulado::nomes(array_values(array_unique(array_map(static fn (array $item): int => (int) $item['tarefa']->getResponsavelId(), $tarefas)))) : [];

    return (new PhpRenderer('templates/revisao/'))->render($response, 'tarefas.php', paginaDaRevisao(
        $equipe ? gettext('Tarefas da minha equipe') : gettext('Minhas tarefas da Revisão'),
        $equipe ? gettext('O que os líderes abaixo de você têm para fazer até a Revisão de Vidas') : gettext('O que fazer por cada pessoa que você acompanha até a Revisão de Vidas'),
        [[gettext('Revisão de Vidas'), '/v2/revisao'], [$equipe ? gettext('Tarefas da equipe') : gettext('Minhas tarefas')]]
    ) + [
        'tarefas' => $tarefas,
        'equipe' => $equipe,
        'temEquipe' => $temEquipe,
        'responsaveis' => $responsaveis,
        'meuNome' => (string) PersonQuery::create()->findPk(eu())?->getFirstName(),
    ]);
}

function concluirTarefaDaRevisao(Request $request, Response $response, array $args): Response
{
    exigirAcompanhamentoDaRevisao($request);
    $candidato = (new RevisaoDeVidasService())->concluirTarefa((int) $args['id'], eu());
    if ($candidato === null) {
        throw new HttpNotFoundException($request);
    }
    $voltar = (string) (((array) $request->getParsedBody())['voltar'] ?? '');

    $caminho = match ($voltar) {
        'tarefas' => '/tarefas',
        'equipe' => '/tarefas?equipe=1',
        default => '/candidato/' . (int) $candidato->getId(),
    };

    return voltarParaRevisao($response, $caminho, null, gettext('Tarefa feita.'));
}
