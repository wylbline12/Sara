<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Extrato;
use ChurchCRM\model\ChurchCRM\Lancamento;
use ChurchCRM\Sara\Financeiro\ConciliacaoService;
use ChurchCRM\Sara\Financeiro\FinanceiroService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\Utils\CurrencyFormatter;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\UploadedFileInterface;
use Slim\Exception\HttpForbiddenException;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

// Financeiro ampliado: contas a pagar e a receber, centros de custo e orçamento, relatório para o
// contador. Para quem cuida das finanças.
$app->group('/financeiro', function (RouteCollectorProxy $group): void {
    $group->get('', 'financeiroContas');
    $group->get('/nova', 'financeiroNova');
    $group->post('/nova', 'financeiroCriar')->add(new CSRFMiddleware());
    $group->get('/centros', 'financeiroCentros');
    $group->post('/centros', 'financeiroSalvarCentro')->add(new CSRFMiddleware());
    $group->post('/centros/{centro:[0-9]+}', 'financeiroSalvarCentro')->add(new CSRFMiddleware());
    $group->post('/orcamento', 'financeiroSalvarOrcamento')->add(new CSRFMiddleware());
    $group->get('/contador', 'financeiroContador');
    $group->get('/conciliacao', 'financeiroConciliacao');
    $group->post('/conciliacao', 'financeiroImportarExtrato')->add(new CSRFMiddleware());
    $group->get('/conciliacao/{extrato:[0-9]+}', 'financeiroExtrato');
    $group->get('/conciliacao/{extrato:[0-9]+}/relatorio', 'financeiroRelatorioDoExtrato');
    $group->post('/conciliacao/{extrato:[0-9]+}/sugestoes', 'financeiroConfirmarSugestoes')->add(new CSRFMiddleware());
    $group->post('/conciliacao/{extrato:[0-9]+}/excluir', 'financeiroExcluirExtrato')->add(new CSRFMiddleware());
    $group->post('/conciliacao/{extrato:[0-9]+}/{item:[0-9]+}/{acao:vincular|lancar|ignorar|desfazer}', 'financeiroAcaoNoExtrato')->add(new CSRFMiddleware());
    $group->get('/{conta:[0-9]+}', 'financeiroConta');
    $group->post('/{conta:[0-9]+}', 'financeiroAtualizar')->add(new CSRFMiddleware());
    $group->post('/{conta:[0-9]+}/{acao:baixar|estornar|cancelar|conferir}', 'financeiroAcao')->add(new CSRFMiddleware());
})->add(function (Request $request, $handler) {
    if (!FinanceiroService::podeUsar(AuthenticationManager::getCurrentUser())) {
        throw new HttpForbiddenException($request, gettext('O financeiro é de quem cuida das finanças.'));
    }

    return $handler->handle($request);
});

function financeiroIgreja(): int
{
    return IgrejaContexto::id();
}

function financeiroIgrejaOu404(Request $request): int
{
    return financeiroIgreja() ?? throw new HttpNotFoundException($request);
}

/** @return array<string, mixed> */
function financeiroPagina(string $titulo, string $subtitulo, array $trilha): array
{
    $flash = FlashService::take();

    return [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'sPageSubtitle' => $subtitulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs(array_merge([[gettext('Finance'), '/finance/'], [gettext('Contas'), '/v2/financeiro']], $trilha)),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'formas' => FinanceiroService::formas(),
        'moeda' => static fn (float|string|null $valor): string => CurrencyFormatter::format((float) $valor),
    ];
}

function financeiroRedirecionar(Response $response, string $caminho): Response
{
    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . $caminho);
}

function financeiroRender(Response $response, string $template, array $dados): Response
{
    return (new PhpRenderer('templates/financeiro/'))->render($response, $template, $dados);
}

function financeiroContaDe(Request $request, array $args): Lancamento
{
    return (new FinanceiroService())->lancamento(financeiroIgrejaOu404($request), (int) $args['conta']) ?? throw new HttpNotFoundException($request);
}

function financeiroMes(string $texto): \DateTimeImmutable
{
    if (preg_match('/^(\d{4})-(\d{2})$/', $texto, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
        return new \DateTimeImmutable(sprintf('%04d-%02d-01', (int) $m[1], (int) $m[2]));
    }

    return new \DateTimeImmutable('first day of this month midnight');
}

/** Volta para a lista de onde a ação veio, desde que seja uma página do financeiro. */
function financeiroVoltar(Request $request, string $padrao): string
{
    $voltar = (string) (((array) $request->getParsedBody())['voltar'] ?? '');

    return preg_match('~^/v2/financeiro(?:[/?][\w\-./?=&%]*)?$~', $voltar) === 1 ? $voltar : $padrao;
}

function financeiroContas(Request $request, Response $response): Response
{
    $igreja = financeiroIgreja();
    $p = $request->getQueryParams();
    $mes = financeiroMes((string) ($p['mes'] ?? ''));
    $aba = in_array($p['aba'] ?? '', ['mes', 'pagas', 'canceladas'], true) ? $p['aba'] : 'abertas';
    $tipo = in_array($p['tipo'] ?? '', [FinanceiroService::PAGAR, FinanceiroService::RECEBER], true) ? $p['tipo'] : '';
    $centro = (int) ($p['centro'] ?? 0);
    $busca = mb_substr(trim((string) ($p['busca'] ?? '')), 0, 60);
    $naoConferidas = ($p['conferir'] ?? '') === '1';
    $servico = new FinanceiroService();

    return financeiroRender($response, 'contas.php', financeiroPagina(
        gettext('Contas a pagar e a receber'),
        gettext('Vencimentos, baixas e conferência com o extrato'),
        []
    ) + [
        'mes' => $mes,
        'aba' => $aba,
        'tipo' => $tipo,
        'centro' => $centro,
        'busca' => $busca,
        'naoConferidas' => $naoConferidas,
        'centros' => $servico->centros($igreja),
        'contas' => $servico->contas($igreja, $aba, $mes, $tipo, $centro, $busca, $naoConferidas),
        'resumo' => $servico->resumo($igreja, $mes),
        'voltar' => '/v2/financeiro' . ($request->getUri()->getQuery() !== '' ? '?' . $request->getUri()->getQuery() : ''),
    ]);
}

function financeiroNova(Request $request, Response $response, array $args = [], array $dados = [], array $erros = []): Response
{
    $igreja = financeiroIgreja();
    $tipo = ($dados['tipo'] ?? $request->getQueryParams()['tipo'] ?? '') === FinanceiroService::RECEBER ? FinanceiroService::RECEBER : FinanceiroService::PAGAR;
    $dados += ['tipo' => $tipo, 'repeticao' => 'unica', 'vencimento' => (new \DateTimeImmutable('today'))->format('Y-m-d')];

    return financeiroRender($response, 'nova.php', financeiroPagina(
        $tipo === FinanceiroService::RECEBER ? gettext('Nova conta a receber') : gettext('Nova conta a pagar'),
        gettext('Uma conta, uma despesa fixa que se repete ou uma compra parcelada'),
        [[gettext('Nova conta')]]
    ) + [
        'dados' => $dados,
        'erros' => $erros,
        'categorias' => FinanceiroService::categorias($tipo),
        'centros' => (new FinanceiroService())->centros($igreja, true),
    ]);
}

function financeiroCriar(Request $request, Response $response): Response
{
    $igreja = financeiroIgrejaOu404($request);
    $dados = (array) $request->getParsedBody();
    $resultado = (new FinanceiroService())->criar($igreja, $dados, (int) AuthenticationManager::getCurrentUser()->getId());
    if ($resultado['erros'] !== []) {
        return financeiroNova($request, $response->withStatus(400), [], $dados, $resultado['erros']);
    }
    $quantas = count($resultado['lancamentos']);
    FlashService::set($quantas > 1 ? sprintf(gettext('%d contas lançadas, uma por mês.'), $quantas) : gettext('Conta lançada.'));
    $primeira = $resultado['lancamentos'][0];

    return financeiroRedirecionar($response, '/v2/financeiro?' . http_build_query(['mes' => $primeira->getVencimento()->format('Y-m'), 'aba' => 'mes']));
}

function financeiroConta(Request $request, Response $response, array $args, array $dados = [], array $erros = [], array $errosBaixa = []): Response
{
    $conta = financeiroContaDe($request, $args);
    $servico = new FinanceiroService();
    $igreja = (int) $conta->getIgrejaId();

    return financeiroRender($response, 'conta.php', financeiroPagina(
        (string) $conta->getDescricao(),
        ($conta->getTipo() === FinanceiroService::RECEBER ? gettext('Conta a receber') : gettext('Conta a pagar')) . ' · ' . sprintf(gettext('vence em %s'), $conta->getVencimento()->format('d/m/Y')),
        [[(string) $conta->getDescricao()]]
    ) + [
        'conta' => $conta,
        'dados' => $dados,
        'erros' => $erros,
        'errosBaixa' => $errosBaixa,
        'categorias' => FinanceiroService::categorias((string) $conta->getTipo()),
        'centros' => $servico->centros($igreja),
        'parcelas' => $servico->parcelasDe($conta),
    ]);
}

function financeiroAtualizar(Request $request, Response $response, array $args): Response
{
    $conta = financeiroContaDe($request, $args);
    if ($conta->getStatus() === FinanceiroService::CANCELADO) {
        throw new HttpNotFoundException($request);
    }
    $dados = (array) $request->getParsedBody();
    $erros = (new FinanceiroService())->atualizar($conta, $dados);
    if ($erros !== []) {
        $conta->reload();

        return financeiroConta($request, $response->withStatus(400), $args, $dados, $erros);
    }
    FlashService::set(gettext('Conta alterada.'));

    return financeiroRedirecionar($response, '/v2/financeiro/' . (int) $conta->getId());
}

function financeiroAcao(Request $request, Response $response, array $args): Response
{
    $conta = financeiroContaDe($request, $args);
    $servico = new FinanceiroService();
    $dados = (array) $request->getParsedBody();
    $pagina = '/v2/financeiro/' . (int) $conta->getId();
    switch ($args['acao']) {
        case 'baixar':
            $erros = $servico->baixar($conta, $dados);
            if ($erros !== []) {
                $conta->reload();

                return financeiroConta($request, $response->withStatus(400), $args, [], [], $erros + ['dados' => $dados]);
            }
            FlashService::set($conta->getTipo() === FinanceiroService::RECEBER ? gettext('Recebimento registrado.') : gettext('Pagamento registrado.'));
            break;
        case 'estornar':
            $servico->estornar($conta);
            FlashService::set(gettext('Baixa desfeita. A conta voltou a ficar em aberto.'));
            break;
        case 'cancelar':
            $quantas = $servico->cancelar($conta, ($dados['seguintes'] ?? '') === '1');
            FlashService::set(sprintf(ngettext('%d conta cancelada.', '%d contas canceladas.', $quantas), $quantas));
            break;
        default:
            $servico->conciliar($conta, ($dados['conferida'] ?? '') === '1');

            return financeiroRedirecionar($response, financeiroVoltar($request, $pagina));
    }

    return financeiroRedirecionar($response, $pagina);
}

function financeiroCentros(Request $request, Response $response): Response
{
    $igreja = financeiroIgreja();
    $ano = (int) ($request->getQueryParams()['ano'] ?? 0);
    $ano = $ano >= 2000 && $ano <= 2100 ? $ano : (int) date('Y');
    $servico = new FinanceiroService();

    return financeiroRender($response, 'centros.php', financeiroPagina(
        gettext('Centros de custo e orçamento'),
        gettext('Para onde vai o dinheiro e quanto cada área pode gastar no ano'),
        [[gettext('Centros de custo')]]
    ) + [
        'ano' => $ano,
        'orcamento' => $servico->orcamento($igreja, $ano),
        'centros' => $servico->centros($igreja),
        'ministerios' => $servico->ministerios($igreja),
    ]);
}

function financeiroSalvarCentro(Request $request, Response $response, array $args = []): Response
{
    $igreja = financeiroIgrejaOu404($request);
    $servico = new FinanceiroService();
    $centro = isset($args['centro']) ? ($servico->centro($igreja, (int) $args['centro']) ?? throw new HttpNotFoundException($request)) : null;
    $erro = $servico->salvarCentro($igreja, (array) $request->getParsedBody(), $centro);
    FlashService::set($erro ?? ($centro === null ? gettext('Centro de custo criado.') : gettext('Centro de custo salvo.')), $erro === null ? 'success' : 'danger');

    return financeiroRedirecionar($response, '/v2/financeiro/centros');
}

function financeiroSalvarOrcamento(Request $request, Response $response): Response
{
    $igreja = financeiroIgrejaOu404($request);
    $dados = (array) $request->getParsedBody();
    $ano = (int) ($dados['ano'] ?? 0);
    if ($ano < 2000 || $ano > 2100) {
        throw new HttpNotFoundException($request);
    }
    $invalidos = (new FinanceiroService())->salvarOrcamento($igreja, $ano, (array) ($dados['orcado'] ?? []));
    FlashService::set(
        $invalidos === [] ? sprintf(gettext('Orçamento de %d salvo.'), $ano) : sprintf(gettext('Valor não entendido em: %s. Os outros foram salvos.'), implode(', ', $invalidos)),
        $invalidos === [] ? 'success' : 'warning'
    );

    return financeiroRedirecionar($response, '/v2/financeiro/centros?ano=' . $ano);
}

function financeiroContador(Request $request, Response $response): Response
{
    $igreja = financeiroIgreja();
    $p = $request->getQueryParams();
    $de = FinanceiroService::data((string) ($p['de'] ?? '')) ?? new \DateTimeImmutable('first day of last month midnight');
    $ate = FinanceiroService::data((string) ($p['ate'] ?? '')) ?? $de->modify('last day of this month');
    if ($ate < $de) {
        [$de, $ate] = [$ate, $de];
    }
    $relatorio = (new FinanceiroService())->relatorio($igreja, $de, $ate);
    if ($relatorio !== null && ($p['formato'] ?? '') === 'csv') {
        return financeiroCsv($response, $relatorio['movimentos'], $de, $ate);
    }

    return financeiroRender($response, 'contador.php', financeiroPagina(
        gettext('Relatório para o contador'),
        gettext('Entradas e saídas do período, prontas para a contabilidade'),
        [[gettext('Relatório para o contador')]]
    ) + [
        'de' => $de,
        'ate' => $ate,
        'relatorio' => $relatorio,
    ]);
}

/** @param list<array<string, string|float>> $movimentos */
function financeiroCsv(Response $response, array $movimentos, \DateTimeImmutable $de, \DateTimeImmutable $ate): Response
{
    $saida = fopen('php://temp', 'r+');
    fwrite($saida, "\xEF\xBB\xBF");
    fputcsv($saida, [gettext('Data'), gettext('Tipo'), gettext('Categoria'), gettext('Centro de custo'), gettext('Descrição'), gettext('Fornecedor ou pagador'), gettext('Documento'), gettext('Forma'), gettext('Valor'), gettext('Conferido com o extrato')], ';', '"', '');
    foreach ($movimentos as $m) {
        fputcsv($saida, [
            (new \DateTimeImmutable((string) $m['data']))->format('d/m/Y'),
            $m['tipo'],
            $m['categoria'],
            $m['centro'],
            financeiroCelula((string) $m['descricao']),
            financeiroCelula((string) $m['parte']),
            financeiroCelula((string) $m['documento']),
            $m['forma'],
            number_format((float) $m['valor'], 2, ',', ''),
            $m['conferido'],
        ], ';', '"', '');
    }
    rewind($saida);
    $response->getBody()->write((string) stream_get_contents($saida));
    fclose($saida);
    $nome = sprintf('financeiro-%s-a-%s.csv', $de->format('Y-m-d'), $ate->format('Y-m-d'));

    return $response
        ->withHeader('Content-Type', 'text/csv; charset=utf-8')
        ->withHeader('Content-Disposition', 'attachment; filename="' . $nome . '"');
}

/** Texto digitado que o Excel leria como fórmula vai com um apóstrofo na frente. */
function financeiroCelula(string $texto): string
{
    return $texto !== '' && in_array($texto[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $texto : $texto;
}

// ----------------------------------------------------------- conciliação bancária

function financeiroExtratoDe(Request $request, array $args): Extrato
{
    return (new ConciliacaoService())->extrato(financeiroIgrejaOu404($request), (int) $args['extrato']) ?? throw new HttpNotFoundException($request);
}

function financeiroConciliacao(Request $request, Response $response, array $args = [], string $erro = ''): Response
{
    return financeiroRender($response, 'conciliacao.php', financeiroPagina(
        gettext('Conciliação bancária'),
        gettext('Importe o extrato do banco e confira com o que foi lançado no sistema'),
        [[gettext('Conciliação bancária')]]
    ) + [
        'extratos' => (new ConciliacaoService())->extratos(financeiroIgreja()),
        'erro' => $erro,
    ]);
}

function financeiroImportarExtrato(Request $request, Response $response): Response
{
    $igreja = financeiroIgrejaOu404($request);
    $arquivo = $request->getUploadedFiles()['extrato'] ?? null;
    if (!$arquivo instanceof UploadedFileInterface || $arquivo->getError() !== UPLOAD_ERR_OK) {
        return financeiroConciliacao($request, $response->withStatus(400), [], gettext('Escolha o arquivo do extrato (OFX ou CSV).'));
    }
    $nome = (string) $arquivo->getClientFilename();
    if (preg_match('/\.(ofx|csv|txt)$/i', $nome) !== 1) {
        return financeiroConciliacao($request, $response->withStatus(400), [], gettext('O arquivo precisa ser OFX ou CSV.'));
    }
    if ((int) $arquivo->getSize() > ConciliacaoService::TAMANHO_MAXIMO) {
        return financeiroConciliacao($request, $response->withStatus(400), [], gettext('O arquivo passa de 5 MB. Exporte um período menor.'));
    }
    $resultado = (new ConciliacaoService())->importar($igreja, $nome, (string) $arquivo->getStream(), (int) AuthenticationManager::getCurrentUser()->getId());
    if ($resultado['extrato'] === null) {
        return financeiroConciliacao($request, $response->withStatus(400), [], (string) $resultado['erro']);
    }
    $mensagem = sprintf(ngettext('%d transação importada.', '%d transações importadas.', $resultado['novas']), $resultado['novas']);
    if ($resultado['repetidas'] > 0) {
        $mensagem .= ' ' . sprintf(ngettext('%d já tinha vindo em outro extrato e ficou de fora.', '%d já tinham vindo em outro extrato e ficaram de fora.', $resultado['repetidas']), $resultado['repetidas']);
    }
    FlashService::set($mensagem);

    return financeiroRedirecionar($response, '/v2/financeiro/conciliacao/' . (int) $resultado['extrato']->getId());
}

function financeiroExtrato(Request $request, Response $response, array $args, array $erros = []): Response
{
    $extrato = financeiroExtratoDe($request, $args);
    $aba = in_array($request->getQueryParams()['aba'] ?? '', [ConciliacaoService::CONCILIADO, ConciliacaoService::IGNORADO, 'todas'], true) ? $request->getQueryParams()['aba'] : ConciliacaoService::PENDENTE;
    $servico = new FinanceiroService();
    $igreja = (int) $extrato->getIgrejaId();

    return financeiroRender($response, 'extrato.php', financeiroPagina(
        sprintf(gettext('Extrato de %s a %s'), $extrato->getInicio()->format('d/m/Y'), $extrato->getFim()->format('d/m/Y')),
        trim(implode(' · ', array_filter([(string) $extrato->getBanco(), (string) $extrato->getConta() !== '' ? sprintf(gettext('conta %s'), $extrato->getConta()) : '', (string) $extrato->getArquivo()]))),
        [[gettext('Conciliação bancária'), '/v2/financeiro/conciliacao'], [$extrato->getFim()->format('m/Y')]]
    ) + [
        'extrato' => $extrato,
        'aba' => $aba,
        'erros' => $erros,
        'conciliacao' => (new ConciliacaoService())->linhas($extrato),
        'categoriasPagar' => FinanceiroService::categorias(FinanceiroService::PAGAR),
        'categoriasReceber' => FinanceiroService::categorias(FinanceiroService::RECEBER),
        'centros' => $servico->centros($igreja, true),
    ]);
}

function financeiroConfirmarSugestoes(Request $request, Response $response, array $args): Response
{
    $extrato = financeiroExtratoDe($request, $args);
    $quantas = (new ConciliacaoService())->confirmarSugestoes($extrato, (int) AuthenticationManager::getCurrentUser()->getId());
    FlashService::set(sprintf(ngettext('%d sugestão confirmada.', '%d sugestões confirmadas.', $quantas), $quantas));

    return financeiroRedirecionar($response, '/v2/financeiro/conciliacao/' . (int) $extrato->getId());
}

function financeiroExcluirExtrato(Request $request, Response $response, array $args): Response
{
    (new ConciliacaoService())->excluir(financeiroExtratoDe($request, $args));
    FlashService::set(gettext('Extrato excluído. As conciliações feitas com ele foram desfeitas.'));

    return financeiroRedirecionar($response, '/v2/financeiro/conciliacao');
}

function financeiroAcaoNoExtrato(Request $request, Response $response, array $args): Response
{
    $extrato = financeiroExtratoDe($request, $args);
    $servico = new ConciliacaoService();
    $item = $servico->item($extrato, (int) $args['item']) ?? throw new HttpNotFoundException($request);
    $dados = (array) $request->getParsedBody();
    $usuario = (int) AuthenticationManager::getCurrentUser()->getId();
    $aba = in_array($dados['aba'] ?? '', [ConciliacaoService::CONCILIADO, ConciliacaoService::IGNORADO, 'todas'], true) ? '?aba=' . $dados['aba'] : '';
    $pagina = '/v2/financeiro/conciliacao/' . (int) $extrato->getId() . $aba . '#linha-' . (int) $item->getId();
    switch ($args['acao']) {
        case 'vincular':
            $erro = $servico->vincular($item, (string) ($dados['candidato'] ?? ''), $usuario);
            FlashService::set($erro ?? gettext('Linha conciliada.'), $erro === null ? 'success' : 'danger');
            break;
        case 'lancar':
            $erros = $servico->lancar($item, $dados, $usuario);
            if ($erros !== []) {
                return financeiroExtrato($request, $response->withStatus(400), $args, [(int) $item->getId() => $erros]);
            }
            FlashService::set(gettext('Lançado no financeiro e conciliado.'));
            break;
        case 'ignorar':
            $servico->ignorar($item, $usuario);
            FlashService::set(gettext('Linha ignorada.'));
            break;
        default:
            $servico->desfazer($item);
            FlashService::set(gettext('Conciliação desfeita. A linha voltou para as pendentes.'));
    }

    return financeiroRedirecionar($response, $pagina);
}

function financeiroRelatorioDoExtrato(Request $request, Response $response, array $args): Response
{
    $extrato = financeiroExtratoDe($request, $args);
    $relatorio = (new ConciliacaoService())->relatorio($extrato);
    if (($request->getQueryParams()['formato'] ?? '') === 'csv') {
        return financeiroCsvDaConciliacao($response, $extrato, $relatorio);
    }

    return financeiroRender($response, 'conciliacao-relatorio.php', financeiroPagina(
        gettext('Relatório de conciliação'),
        sprintf(gettext('Extrato de %s a %s'), $extrato->getInicio()->format('d/m/Y'), $extrato->getFim()->format('d/m/Y')),
        [[gettext('Conciliação bancária'), '/v2/financeiro/conciliacao'], [$extrato->getFim()->format('m/Y'), '/v2/financeiro/conciliacao/' . (int) $extrato->getId()], [gettext('Relatório')]]
    ) + [
        'extrato' => $extrato,
        'relatorio' => $relatorio,
    ]);
}

/** @param array<string, mixed> $relatorio */
function financeiroCsvDaConciliacao(Response $response, Extrato $extrato, array $relatorio): Response
{
    $situacoes = [ConciliacaoService::PENDENTE => gettext('Pendente'), ConciliacaoService::CONCILIADO => gettext('Conciliada'), ConciliacaoService::IGNORADO => gettext('Ignorada')];
    $saida = fopen('php://temp', 'r+');
    fwrite($saida, "\xEF\xBB\xBF");
    fputcsv($saida, [gettext('Data'), gettext('Descrição no banco'), gettext('Documento'), gettext('Valor'), gettext('Situação'), gettext('No sistema')], ';', '"', '');
    foreach ($relatorio['linhas'] as ['item' => $item, 'vinculo' => $vinculo]) {
        fputcsv($saida, [
            $item->getData()->format('d/m/Y'),
            financeiroCelula((string) $item->getDescricao()),
            financeiroCelula((string) $item->getDocumento()),
            number_format((float) $item->getValor(), 2, ',', ''),
            $situacoes[(string) $item->getSituacao()] ?? '',
            $vinculo !== null ? financeiroCelula($vinculo['titulo'] . ' (' . $vinculo['detalhe'] . ')') : '',
        ], ';', '"', '');
    }
    foreach ($relatorio['soNoSistema'] as $c) {
        fputcsv($saida, [
            (new \DateTimeImmutable($c['data']))->format('d/m/Y'),
            '',
            '',
            number_format((float) $c['valor'], 2, ',', ''),
            gettext('Só no sistema'),
            financeiroCelula($c['titulo'] . ' (' . $c['detalhe'] . ')'),
        ], ';', '"', '');
    }
    rewind($saida);
    $response->getBody()->write((string) stream_get_contents($saida));
    fclose($saida);
    $nome = sprintf('conciliacao-%s-a-%s.csv', $extrato->getInicio()->format('Y-m-d'), $extrato->getFim()->format('Y-m-d'));

    return $response
        ->withHeader('Content-Type', 'text/csv; charset=utf-8')
        ->withHeader('Content-Disposition', 'attachment; filename="' . $nome . '"');
}
