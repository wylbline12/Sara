<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Event;
use ChurchCRM\model\ChurchCRM\Musica;
use ChurchCRM\model\ChurchCRM\MusicaDoCulto;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Louvor\Cifra;
use ChurchCRM\Sara\Louvor\RepertorioService;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\Middleware\Request\Auth\ViewEventsRoleAuthMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpForbiddenException;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

// Repertório do louvor: músicas com cifra, o tom de cada ministro e a lista de cada culto,
// montada ao lado de quem está escalado para ele.
$app->group('/louvor', function (RouteCollectorProxy $group): void {
    $group->get('', 'louvorRepertorio');
    $group->get('/musica/nova', 'louvorEditarMusica');
    $group->post('/musica/nova', 'louvorSalvarMusica')->add(new CSRFMiddleware());
    $group->get('/musica/{musica:[0-9]+}', 'louvorVerMusica');
    $group->get('/musica/{musica:[0-9]+}/editar', 'louvorEditarMusica');
    $group->post('/musica/{musica:[0-9]+}/editar', 'louvorSalvarMusica')->add(new CSRFMiddleware());
    $group->post('/musica/{musica:[0-9]+}/arquivar', 'louvorArquivarMusica')->add(new CSRFMiddleware());
    $group->post('/musica/{musica:[0-9]+}/tom', 'louvorDefinirTom')->add(new CSRFMiddleware());
    $group->get('/cultos', 'louvorCultos');
    $group->get('/culto/{evento:[0-9]+}', 'louvorVerCulto');
    $group->post('/culto/{evento:[0-9]+}', 'louvorAlterarCulto')->add(new CSRFMiddleware());
    $group->get('/culto/{evento:[0-9]+}/cifras', 'louvorCifrasDoCulto');
})->add(ViewEventsRoleAuthMiddleware::class);

function louvorIgreja(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === IgrejaContexto::TODAS ? null : ($ativa ?? IgrejaContexto::SEDE);
}

function louvorPodeEditar(): bool
{
    return RepertorioService::podeEditar(AuthenticationManager::getCurrentUser());
}

function louvorExigirEdicao(Request $request): void
{
    if (!louvorPodeEditar()) {
        throw new HttpForbiddenException($request, gettext('Só a liderança dos ministérios altera o repertório.'));
    }
}

function louvorMusica(Request $request, array $args): Musica
{
    $igreja = louvorIgreja();
    $musica = $igreja === null ? null : (new RepertorioService())->musica($igreja, (int) $args['musica']);

    return $musica ?? throw new HttpNotFoundException($request);
}

function louvorEvento(Request $request, array $args): Event
{
    $igreja = louvorIgreja();
    $evento = $igreja === null ? null : (new RepertorioService())->evento($igreja, (int) $args['evento']);

    return $evento ?? throw new HttpNotFoundException($request);
}

/** @return array<string, mixed> */
function louvorPagina(string $titulo, string $subtitulo, array $trilha): array
{
    $flash = FlashService::take();

    return [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'sPageSubtitle' => $subtitulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs(array_merge([[gettext('Events'), '/event/dashboard'], [gettext('Repertório do louvor'), '/v2/louvor']], $trilha)),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'podeEditar' => louvorPodeEditar(),
    ];
}

function louvorRedirecionar(Response $response, string $caminho): Response
{
    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . $caminho);
}

function louvorRepertorio(Request $request, Response $response): Response
{
    $igreja = louvorIgreja();
    $parametros = $request->getQueryParams();
    $busca = mb_substr(trim((string) ($parametros['busca'] ?? '')), 0, 60);
    $arquivadas = ($parametros['ver'] ?? '') === 'arquivadas';

    return (new PhpRenderer('templates/louvor/'))->render($response, 'repertorio.php', louvorPagina(
        gettext('Repertório do louvor'),
        gettext('Músicas com cifra, tom de cada ministro e a lista de cada culto'),
        []
    ) + [
        'semIgreja' => $igreja === null,
        'busca' => $busca,
        'arquivadas' => $arquivadas,
        'musicas' => $igreja === null ? [] : (new RepertorioService())->musicas($igreja, $busca, $arquivadas),
    ]);
}

function louvorVerMusica(Request $request, Response $response, array $args): Response
{
    $musica = louvorMusica($request, $args);
    $servico = new RepertorioService();
    $original = (string) $musica->getTom();
    $pedido = Cifra::normalizarTom((string) ($request->getQueryParams()['tom'] ?? ''));
    $tom = $original !== '' && $pedido !== '' && Cifra::ehMenor($pedido) === Cifra::ehMenor($original) ? $pedido : $original;

    return (new PhpRenderer('templates/louvor/'))->render($response, 'musica.php', louvorPagina(
        (string) $musica->getTitulo(),
        (string) $musica->getArtista(),
        [[(string) $musica->getTitulo()]]
    ) + [
        'musica' => $musica,
        'tom' => $tom,
        'cifra' => Cifra::linhas($original === '' ? (string) $musica->getCifra() : Cifra::transpor((string) $musica->getCifra(), $original, $tom)),
        'tonsDosMinistros' => $servico->tonsDosMinistros($musica),
        'ministros' => $servico->ministrosDaIgreja((int) $musica->getIgrejaId()),
    ]);
}

function louvorEditarMusica(Request $request, Response $response, array $args, array $dados = [], array $erros = []): Response
{
    louvorExigirEdicao($request);
    $musica = isset($args['musica']) ? louvorMusica($request, $args) : null;
    if ($musica === null && louvorIgreja() === null) {
        FlashService::set(gettext('Escolha uma igreja no seletor do topo para cadastrar músicas.'), 'warning');

        return louvorRedirecionar($response, '/v2/louvor');
    }
    $titulo = $musica === null ? gettext('Nova música') : sprintf(gettext('Editar %s'), $musica->getTitulo());
    $trilha = $musica === null ? [[$titulo]] : [[(string) $musica->getTitulo(), '/v2/louvor/musica/' . (int) $musica->getId()], [gettext('Editar')]];

    return (new PhpRenderer('templates/louvor/'))->render($response, 'musica-editar.php', louvorPagina($titulo, gettext('Cifra em texto: acordes na linha de cima ou entre colchetes'), $trilha) + [
        'musica' => $musica,
        'dados' => $dados,
        'erros' => $erros,
        'tons' => array_merge(Cifra::tons('C'), Cifra::tons('Am')),
    ]);
}

function louvorSalvarMusica(Request $request, Response $response, array $args): Response
{
    louvorExigirEdicao($request);
    $musica = isset($args['musica']) ? louvorMusica($request, $args) : null;
    $igreja = $musica === null ? louvorIgreja() : (int) $musica->getIgrejaId();
    if ($igreja === null) {
        throw new HttpNotFoundException($request);
    }
    $dados = (array) $request->getParsedBody();
    $resultado = (new RepertorioService())->salvarMusica($igreja, $musica, $dados);
    if ($resultado['erros'] !== []) {
        return louvorEditarMusica($request, $response->withStatus(400), $args, $dados, $resultado['erros']);
    }
    FlashService::set(gettext('Música salva.'));

    return louvorRedirecionar($response, '/v2/louvor/musica/' . (int) $resultado['musica']->getId());
}

function louvorArquivarMusica(Request $request, Response $response, array $args): Response
{
    louvorExigirEdicao($request);
    $musica = louvorMusica($request, $args);
    $arquivar = (bool) $musica->getAtiva();
    (new RepertorioService())->arquivar($musica, $arquivar);
    FlashService::set($arquivar ? gettext('Música arquivada. Ela não aparece mais para montar listas.') : gettext('Música reativada.'));

    return louvorRedirecionar($response, '/v2/louvor/musica/' . (int) $musica->getId());
}

function louvorDefinirTom(Request $request, Response $response, array $args): Response
{
    louvorExigirEdicao($request);
    $musica = louvorMusica($request, $args);
    $dados = (array) $request->getParsedBody();
    $tom = (string) ($dados['tom'] ?? '');
    $ok = (new RepertorioService())->definirTom($musica, (int) ($dados['pessoa'] ?? 0), $tom);
    if (!$ok && trim($tom) !== '') {
        FlashService::set(gettext('Escolha o ministro e um tom válido.'), 'danger');
    } else {
        FlashService::set(trim($tom) === '' ? gettext('Tom do ministro removido.') : gettext('Tom do ministro salvo.'));
    }

    return louvorRedirecionar($response, '/v2/louvor/musica/' . (int) $musica->getId());
}

function louvorCultos(Request $request, Response $response): Response
{
    $igreja = louvorIgreja();

    return (new PhpRenderer('templates/louvor/'))->render($response, 'cultos.php', louvorPagina(
        gettext('Listas dos cultos'),
        gettext('Escolha o culto para montar a lista com quem está escalado'),
        [[gettext('Cultos')]]
    ) + [
        'semIgreja' => $igreja === null,
        'cultos' => $igreja === null ? ['proximos' => [], 'recentes' => []] : (new RepertorioService())->cultos($igreja),
    ]);
}

function louvorVerCulto(Request $request, Response $response, array $args, ?string $erro = null): Response
{
    $evento = louvorEvento($request, $args);
    $servico = new RepertorioService();
    $lista = $servico->lista($evento);
    $itens = $servico->itens($lista);
    $naLista = array_map(fn (array $item) => (int) $item['musica']->getId(), $itens);
    $disponiveis = array_values(array_filter(
        $servico->musicas((int) $evento->getIgrejaId()),
        fn (array $linha) => !in_array((int) $linha['musica']->getId(), $naLista, true)
    ));

    return (new PhpRenderer('templates/louvor/'))->render($response, 'culto.php', louvorPagina(
        (string) $evento->getTitle(),
        gettext('Lista de músicas do culto'),
        [[gettext('Cultos'), '/v2/louvor/cultos'], [(string) $evento->getTitle()]]
    ) + [
        'evento' => $evento,
        'lista' => $lista,
        'itens' => $itens,
        'escalados' => $servico->escalados($evento),
        'ministros' => $servico->ministrosSugeridos($evento),
        'disponiveis' => $disponiveis,
        'erro' => $erro,
        'maximo' => RepertorioService::MAXIMO_NA_LISTA,
    ]);
}

function louvorAlterarCulto(Request $request, Response $response, array $args): Response
{
    louvorExigirEdicao($request);
    $evento = louvorEvento($request, $args);
    $servico = new RepertorioService();
    $dados = (array) $request->getParsedBody();
    $autor = (int) AuthenticationManager::getCurrentUser()->getId();
    $ministro = (int) ($dados['ministro'] ?? 0) > 0 ? (int) $dados['ministro'] : null;
    $acao = (string) ($dados['acao'] ?? '');
    $item = static fn (): MusicaDoCulto => $servico->item($evento, (int) ($dados['item'] ?? 0)) ?? throw new HttpNotFoundException($request);
    $erro = null;

    switch ($acao) {
        case 'adicionar':
            $musica = $servico->musica((int) $evento->getIgrejaId(), (int) ($dados['musica'] ?? 0));
            $erro = $musica === null
                ? gettext('Escolha uma música do repertório.')
                : $servico->adicionar($evento, $musica, $ministro, (string) ($dados['tom'] ?? ''), $autor);
            break;
        case 'alterar':
            $erro = $servico->alterarItem($evento, $item(), $ministro, (string) ($dados['tom'] ?? ''), (string) ($dados['observacao'] ?? ''), $autor);
            break;
        case 'subir':
        case 'descer':
            $servico->mover($evento, $item(), $acao === 'subir' ? -1 : 1, $autor);
            break;
        case 'remover':
            $servico->remover($evento, $item(), $autor);
            break;
        case 'observacoes':
            $servico->salvarObservacoes($evento, (string) ($dados['observacoes'] ?? ''), $autor);
            break;
        default:
            throw new HttpNotFoundException($request);
    }
    if ($erro !== null) {
        return louvorVerCulto($request, $response->withStatus(400), $args, $erro);
    }
    if ($acao === 'adicionar' || $acao === 'alterar' || $acao === 'observacoes') {
        FlashService::set($acao === 'adicionar' ? gettext('Música adicionada à lista.') : gettext('Lista salva.'));
    }

    return louvorRedirecionar($response, '/v2/louvor/culto/' . (int) $evento->getId());
}

function louvorCifrasDoCulto(Request $request, Response $response, array $args): Response
{
    $evento = louvorEvento($request, $args);
    $servico = new RepertorioService();
    $lista = $servico->lista($evento);
    $musicas = [];
    foreach ($servico->itens($lista) as $item) {
        $musica = $item['musica'];
        $original = (string) $musica->getTom();
        $cifra = (string) $musica->getCifra();
        $musicas[] = $item + [
            'cifra' => Cifra::linhas($original !== '' && $item['tom'] !== '' ? Cifra::transpor($cifra, $original, $item['tom']) : $cifra),
        ];
    }

    return (new PhpRenderer('templates/louvor/'))->render($response, 'cifras.php', [
        'evento' => $evento,
        'lista' => $lista,
        'musicas' => $musicas,
    ]);
}
