<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\CandidatoDaRevisao;
use ChurchCRM\model\ChurchCRM\FichaDaRevisao;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\QuartoDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\RedeDiscipuladoQuery;
use ChurchCRM\model\ChurchCRM\RevisaoDeVidas;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use ChurchCRM\Sara\Rede\RedeDeDiscipulado;
use ChurchCRM\Sara\Revisao\FichaDaRevisaoService;
use ChurchCRM\Sara\Revisao\IndicadoresDaRevisaoService;
use ChurchCRM\Sara\Revisao\InscricaoPeloLinkService;
use ChurchCRM\Sara\Revisao\LogisticaDaRevisaoService;
use ChurchCRM\Sara\Revisao\PagamentoDaRevisaoService;
use ChurchCRM\Sara\Revisao\PosEncontroDaRevisaoService;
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
    $group->get('/indicadores', 'verIndicadoresDaRevisao');
    $group->post('/tarefas/{id:[0-9]+}/concluir', 'concluirTarefaDaRevisao')->add(new CSRFMiddleware());
    $group->get('/{id:[0-9]+}', 'verFunilDaRevisao');
    $group->post('/{id:[0-9]+}', 'salvarRevisao')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/{acao:encerrar|reabrir}', 'encerrarRevisao')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/indicar', 'indicarParaRevisao')->add(new CSRFMiddleware());
    $group->get('/candidato/{id:[0-9]+}', 'verCandidatoDaRevisao');
    $group->get('/{id:[0-9]+}/logistica', 'verLogisticaDaRevisao');
    $group->post('/{id:[0-9]+}/logistica/{acao:quarto|remover-quarto|distribuir|inscrito|servo|ajustar-servo|checkin}', 'alterarLogisticaDaRevisao')->add(new CSRFMiddleware());
    $group->get('/checkin/{codigo:[A-Za-z0-9]{25}}', 'verCheckinDaRevisao');
    $group->post('/checkin/{codigo:[A-Za-z0-9]{25}}', 'fazerCheckinDaRevisao')->add(new CSRFMiddleware());
    $group->post('/candidato/{id:[0-9]+}/{acao:etapa|nota|tarefa|lider|desistir|reabrir|ficha|pagamento|celula|trilha}', 'alterarCandidatoDaRevisao')->add(new CSRFMiddleware());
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
    $posEncontro = hojeDaRevisao() >= (string) $evento->getInicio('Y-m-d')
        ? (new PosEncontroDaRevisaoService($servico))->encaminhamentos((new LogisticaDaRevisaoService($servico))->inscritos($evento))
        : null;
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
        'posEncontro' => $posEncontro,
        'nomes' => $nomes,
        'busca' => $busca,
        'pessoas' => $evento->getEncerrado() ? [] : $servico->pessoasParaIndicar($evento, $busca),
        'lideres' => $lideres,
        'eu' => eu(),
        'inscritos' => $inscritos,
        'restantes' => RevisaoDeVidasService::vagasRestantes($evento->getVagas() === null ? null : (int) $evento->getVagas(), $inscritos),
        'podeGerir' => RevisaoDeVidasService::podeGerir(AuthenticationManager::getCurrentUser()),
        'linkDeInscricao' => rtrim(SystemURLs::getURL(), '/') . '/revisao/inscricao/' . (int) $evento->getId(),
        'inscricaoFechada' => (new InscricaoPeloLinkService($servico))->motivoDeFechadaDa($evento, hojeDaRevisao()),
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
    $ficha = (new FichaDaRevisaoService($servico))->lerFichaDo($candidato);
    $pagamentos = new PagamentoDaRevisaoService($servico);
    $posEncontro = new PosEncontroDaRevisaoService($servico);
    $encaminhar = PosEncontroDaRevisaoService::podeEncaminhar((string) $candidato->getEtapa(), (bool) $candidato->getDesistiu(), $candidato->getCheckinEm() !== null, (string) $evento->getInicio('Y-m-d'), hojeDaRevisao());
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
        'posEncontro' => $encaminhar ? [
            'celulas' => $posEncontro->celulasDa((int) $candidato->getPessoaId()),
            'trilhas' => $posEncontro->trilhasDa((int) $candidato->getPessoaId()),
            'opcoesDeCelula' => $posEncontro->opcoesDeCelula(),
            'opcoesDeTrilha' => $posEncontro->opcoesDeTrilha(),
        ] : null,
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
            'celula' => (function () use ($servico, $candidato, $d): string {
                (new PosEncontroDaRevisaoService($servico))->colocarNaCelula($candidato, (int) ($d['celula'] ?? 0), eu());

                return gettext('A pessoa entrou na célula.');
            })(),
            'trilha' => (function () use ($servico, $candidato, $d): string {
                (new PosEncontroDaRevisaoService($servico))->comecarTrilha($candidato, (int) ($d['trilha'] ?? 0), eu());

                return gettext('A pessoa começou a trilha, com o líder como mentor.');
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

function verLogisticaDaRevisao(Request $request, Response $response, array $args): Response
{
    exigirGestaoDaRevisao($request);
    $servico = new RevisaoDeVidasService();
    $evento = $servico->evento((int) $args['id']) ?? throw new HttpNotFoundException($request);
    $logistica = new LogisticaDaRevisaoService($servico);
    $buscarServo = trim((string) ($request->getQueryParams()['buscarServo'] ?? ''));

    return (new PhpRenderer('templates/revisao/'))->render($response, 'logistica.php', paginaDaRevisao(
        gettext('Logística'),
        (string) $evento->getNome(),
        [[gettext('Revisão de Vidas'), '/v2/revisao'], [(string) $evento->getNome(), '/v2/revisao/' . (int) $evento->getId()], [gettext('Logística')]]
    ) + [
        'evento' => $evento,
        'quartos' => $logistica->quartos($evento),
        'ocupacao' => $logistica->ocupacao($evento),
        'inscritos' => $logistica->inscritos($evento),
        'servos' => $logistica->servos($evento),
        'buscarServo' => $buscarServo,
        'pessoasParaServir' => $logistica->pessoasParaServir($evento, $buscarServo),
    ]);
}

function alterarLogisticaDaRevisao(Request $request, Response $response, array $args): Response
{
    exigirGestaoDaRevisao($request);
    $servico = new RevisaoDeVidasService();
    $evento = $servico->evento((int) $args['id']) ?? throw new HttpNotFoundException($request);
    $logistica = new LogisticaDaRevisaoService($servico);
    $d = (array) $request->getParsedBody();
    $caminho = '/' . (int) $evento->getId() . '/logistica';
    $candidato = static fn (): CandidatoDaRevisao => $servico->candidato((int) ($d['candidato'] ?? 0)) ?? throw new \InvalidArgumentException(gettext('Pessoa não encontrada.'));
    try {
        $sucesso = match ($args['acao']) {
            'quarto' => (function () use ($logistica, $evento, $d): string {
                $logistica->novoQuarto($evento, $d);

                return gettext('Quarto criado.');
            })(),
            'remover-quarto' => (function () use ($logistica, $evento, $d): string {
                $logistica->removerQuarto($evento, (int) ($d['quarto'] ?? 0));

                return gettext('Quarto removido. Quem estava nele ficou sem quarto.');
            })(),
            'distribuir' => (function () use ($logistica, $evento): string {
                $n = $logistica->distribuirSemQuarto($evento);

                return sprintf(ngettext('%d pessoa ganhou quarto.', '%d pessoas ganharam quarto.', $n), $n);
            })(),
            'inscrito' => (function () use ($logistica, $evento, $d, $candidato): string {
                $logistica->ajustarInscrito($evento, $candidato(), $d);

                return gettext('Salvo.');
            })(),
            'servo' => (function () use ($logistica, $evento, $d): string {
                $logistica->novoServo($evento, (int) ($d['pessoa'] ?? 0), (string) ($d['funcao'] ?? ''));

                return gettext('Pessoa adicionada à equipe.');
            })(),
            'ajustar-servo' => (function () use ($logistica, $evento, $d): string {
                $logistica->ajustarServo($evento, (int) ($d['servo'] ?? 0), $d);

                return ($d['remover'] ?? '') === '1' ? gettext('Removido da equipe.') : gettext('Salvo.');
            })(),
            'checkin' => (function () use ($logistica, $candidato): string {
                return $logistica->checkin($candidato(), eu()) ? gettext('Chegada registrada.') : gettext('Esta pessoa já tinha chegado.');
            })(),
        };

        return voltarParaRevisao($response, $caminho, null, $sucesso);
    } catch (\InvalidArgumentException $e) {
        return voltarParaRevisao($response, $caminho, $e->getMessage(), '');
    }
}

/** @return array{ficha: FichaDaRevisao, candidato: CandidatoDaRevisao, evento: RevisaoDeVidas} */
function checkinDaRevisaoOu404(Request $request, RevisaoDeVidasService $servico, string $codigo): array
{
    $ficha = (new FichaDaRevisaoService($servico))->porCodigo($codigo) ?? throw new HttpNotFoundException($request);
    $candidato = $servico->candidato((int) $ficha->getCandidatoId()) ?? throw new HttpNotFoundException($request);
    $evento = $servico->evento((int) $candidato->getRevisaoId()) ?? throw new HttpNotFoundException($request);

    return ['ficha' => $ficha, 'candidato' => $candidato, 'evento' => $evento];
}

function verCheckinDaRevisao(Request $request, Response $response, array $args): Response
{
    exigirGestaoDaRevisao($request);
    $servico = new RevisaoDeVidasService();
    $achado = checkinDaRevisaoOu404($request, $servico, (string) $args['codigo']);
    $pessoa = PersonQuery::create()->findPk((int) $achado['candidato']->getPessoaId());

    return (new PhpRenderer('templates/revisao/'))->render($response, 'checkin.php', paginaDaRevisao(
        gettext('Check-in'),
        (string) $achado['evento']->getNome(),
        [[gettext('Revisão de Vidas'), '/v2/revisao'], [(string) $achado['evento']->getNome(), '/v2/revisao/' . (int) $achado['evento']->getId() . '/logistica'], [gettext('Check-in')]]
    ) + $achado + [
        'pessoa' => $pessoa,
        'codigo' => (string) $args['codigo'],
        'quarto' => $achado['candidato']->getQuartoId() === null ? null : QuartoDaRevisaoQuery::create()->findPk((int) $achado['candidato']->getQuartoId()),
    ]);
}

function fazerCheckinDaRevisao(Request $request, Response $response, array $args): Response
{
    exigirGestaoDaRevisao($request);
    $servico = new RevisaoDeVidasService();
    $achado = checkinDaRevisaoOu404($request, $servico, (string) $args['codigo']);
    if ($achado['candidato']->getEtapa() !== RevisaoDeVidasService::INSCRITO || $achado['candidato']->getDesistiu()) {
        return voltarParaRevisao($response, '/checkin/' . $args['codigo'], gettext('Esta pessoa não está inscrita nesta Revisão.'), '');
    }
    $novo = (new LogisticaDaRevisaoService($servico))->checkin($achado['candidato'], eu());

    return voltarParaRevisao($response, '/checkin/' . $args['codigo'], null, $novo ? gettext('Chegada registrada. Bem-vindo!') : gettext('Esta pessoa já tinha chegado.'));
}

function verIndicadoresDaRevisao(Request $request, Response $response): Response
{
    exigirAcompanhamentoDaRevisao($request);
    $servico = new RevisaoDeVidasService();
    $indicadores = new IndicadoresDaRevisaoService($servico);
    $edicoes = $indicadores->porEdicao();
    $escolhida = (int) ($request->getQueryParams()['revisao'] ?? 0);
    $evento = $escolhida > 0 ? $servico->evento($escolhida) : ($edicoes[0]['evento'] ?? null);
    $redes = $evento === null ? [] : $indicadores->porRede($evento, eu());

    return (new PhpRenderer('templates/revisao/'))->render($response, 'indicadores.php', paginaDaRevisao(
        gettext('Indicadores da Revisão'),
        gettext('Até onde as pessoas chegam no funil, edição por edição, e quais redes trazem mais gente'),
        [[gettext('Revisão de Vidas'), '/v2/revisao'], [gettext('Indicadores')]]
    ) + [
        'edicoes' => $edicoes,
        'evento' => $evento,
        'alcancados' => $evento === null ? [] : IndicadoresDaRevisaoService::alcancados(array_map(static fn (CandidatoDaRevisao $c): string => (string) $c->getEtapa(), $indicadores->candidatos($evento))),
        'redes' => $redes,
        'nomesDasRedes' => RedeDeDiscipulado::nomes(array_values(array_filter(array_keys($redes)))),
    ]);
}
