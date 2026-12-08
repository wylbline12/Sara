<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Event;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Infantil\CheckinInfantilService;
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

// Check-in infantil: a equipe da recepção leva as crianças para a sala com um código de retirada,
// imprime as etiquetas e só entrega a criança a quem mostrar o mesmo código.
$app->group('/infantil', function (RouteCollectorProxy $group): void {
    $group->get('', 'infantilEventos');
    $group->get('/ficha/{pessoa:[0-9]+}', 'infantilVerFicha');
    $group->post('/ficha/{pessoa:[0-9]+}', 'infantilSalvarFicha')->add(new CSRFMiddleware());
    $group->get('/{evento:[0-9]+}', 'infantilEstacao');
    $group->get('/{evento:[0-9]+}/familia/{familia:[0-9]+}', 'infantilVerEntrada');
    $group->get('/{evento:[0-9]+}/visitante', 'infantilVerEntrada');
    $group->post('/{evento:[0-9]+}/entrada', 'infantilEntrar')->add(new CSRFMiddleware());
    $group->get('/{evento:[0-9]+}/etiquetas/{codigo:[A-Z0-9]{4}}', 'infantilEtiquetas');
    $group->get('/{evento:[0-9]+}/retirada', 'infantilVerRetirada');
    $group->post('/{evento:[0-9]+}/saida', 'infantilSair')->add(new CSRFMiddleware());
})->add(ViewEventsRoleAuthMiddleware::class);

function infantilIgreja(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === IgrejaContexto::TODAS ? null : ($ativa ?? IgrejaContexto::SEDE);
}

function infantilEvento(Request $request, array $args): Event
{
    $igreja = infantilIgreja();
    $evento = $igreja === null ? null : (new CheckinInfantilService())->evento($igreja, (int) $args['evento']);

    return $evento ?? throw new HttpNotFoundException($request);
}

function infantilAutor(): int
{
    return (int) AuthenticationManager::getCurrentUser()->getId();
}

function infantilPodeEditarFicha(): bool
{
    return AuthenticationManager::getCurrentUser()->isEditRecordsEnabled();
}

/** @return array<string, mixed> */
function infantilPagina(string $titulo, string $subtitulo, array $trilha): array
{
    $flash = FlashService::take();

    return [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => $titulo,
        'sPageSubtitle' => $subtitulo,
        'aBreadcrumbs' => PageHeader::breadcrumbs(array_merge([[gettext('Events'), '/event/dashboard'], [gettext('Check-in infantil'), '/v2/infantil']], $trilha)),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
    ];
}

function infantilRedirecionar(Response $response, string $caminho): Response
{
    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . $caminho);
}

function infantilEventos(Request $request, Response $response): Response
{
    $igreja = infantilIgreja();
    $eventos = $igreja === null ? [] : (new CheckinInfantilService())->eventosDeHoje($igreja);
    if (count($eventos) === 1 && !isset($request->getQueryParams()['todos'])) {
        return infantilRedirecionar($response, '/v2/infantil/' . (int) $eventos[0]->getId());
    }

    return (new PhpRenderer('templates/infantil/'))->render($response, 'eventos.php', infantilPagina(
        gettext('Check-in infantil'),
        gettext('Entrada com etiqueta e código de retirada, alergias à vista e saída conferida'),
        []
    ) + ['semIgreja' => $igreja === null, 'eventos' => $eventos]);
}

function infantilEstacao(Request $request, Response $response, array $args): Response
{
    $evento = infantilEvento($request, $args);
    $servico = new CheckinInfantilService();
    $busca = mb_substr(trim((string) ($request->getQueryParams()['busca'] ?? '')), 0, 60);
    $aba = ($request->getQueryParams()['aba'] ?? '') === 'sairam' ? 'sairam' : 'sala';

    return (new PhpRenderer('templates/infantil/'))->render($response, 'estacao.php', infantilPagina(
        gettext('Check-in infantil'),
        (string) $evento->getTitle(),
        [[(string) $evento->getTitle()]]
    ) + [
        'evento' => $evento,
        'busca' => $busca,
        'familias' => $busca === '' ? [] : $servico->buscarFamilias((int) $evento->getIgrejaId(), $busca),
        'naSala' => $servico->naSala($evento),
        'sairam' => $aba === 'sairam' ? $servico->jaSairam($evento) : [],
        'aba' => $aba,
        'resumo' => $servico->resumo($evento),
    ]);
}

function infantilVerEntrada(Request $request, Response $response, array $args, array $dados = [], ?string $erro = null): Response
{
    $evento = infantilEvento($request, $args);
    $servico = new CheckinInfantilService();
    $igreja = (int) $evento->getIgrejaId();
    $familia = isset($args['familia']) ? ($servico->familia($igreja, (int) $args['familia']) ?? throw new HttpNotFoundException($request)) : null;
    $salas = $servico->salas($igreja);
    $criancas = [];
    if ($familia !== null) {
        $naSala = $servico->pessoasNaSala($evento);
        foreach ($servico->criancas($familia) as $pessoa) {
            $id = (int) $pessoa->getId();
            $criancas[] = [
                'pessoa' => $pessoa,
                'ficha' => $servico->ficha($id),
                'sala' => $servico->salaDaCrianca($id, $salas),
                'naSala' => in_array($id, $naSala, true),
            ];
        }
    }

    return (new PhpRenderer('templates/infantil/'))->render($response, 'entrada.php', infantilPagina(
        $familia === null ? gettext('Criança visitante') : sprintf(gettext('Família %s'), $familia->getName()),
        (string) $evento->getTitle(),
        [[(string) $evento->getTitle(), '/v2/infantil/' . (int) $evento->getId()], [gettext('Entrada')]]
    ) + [
        'evento' => $evento,
        'familia' => $familia,
        'criancas' => $criancas,
        'adultos' => $familia === null ? [] : $servico->adultos($familia),
        'salas' => $salas,
        'dados' => $dados,
        'erro' => $erro,
        'podeEditarFicha' => infantilPodeEditarFicha(),
    ]);
}

function infantilEntrar(Request $request, Response $response, array $args): Response
{
    $evento = infantilEvento($request, $args);
    $servico = new CheckinInfantilService();
    $dados = (array) $request->getParsedBody();
    $igreja = (int) $evento->getIgrejaId();
    $familia = empty($dados['familia']) ? null : $servico->familia($igreja, (int) $dados['familia']);
    $argsDaTela = $args + ($familia === null ? [] : ['familia' => (int) $familia->getId()]);
    $sala = static fn (mixed $valor): ?int => (int) $valor > 0 ? (int) $valor : null;
    try {
        $criancas = [];
        $responsavelId = null;
        if ($familia !== null) {
            $daFamilia = [];
            foreach ($servico->criancas($familia) as $pessoa) {
                $daFamilia[(int) $pessoa->getId()] = $pessoa;
            }
            foreach ((array) ($dados['criancas'] ?? []) as $id) {
                $pessoa = $daFamilia[(int) $id] ?? null;
                if ($pessoa instanceof Person) {
                    $criancas[] = ['pessoa' => $pessoa, 'nome' => $pessoa->getFullName(), 'sala' => $sala($dados['sala'][(int) $id] ?? 0)];
                }
            }
            $adulto = (int) ($dados['responsavel'] ?? 0);
            $adultos = [];
            foreach ($servico->adultos($familia) as $pessoa) {
                $adultos[(int) $pessoa->getId()] = $pessoa;
            }
            if (isset($adultos[$adulto])) {
                $responsavelId = $adulto;
                $nomeDoResponsavel = $adultos[$adulto]->getFullName();
                $telefone = trim((string) ($dados['telefone'] ?? '')) ?: $adultos[$adulto]->getBestPhone();
            } else {
                $nomeDoResponsavel = (string) ($dados['outroResponsavel'] ?? '');
                $telefone = (string) ($dados['telefone'] ?? '');
            }
        } else {
            $nome = trim((string) ($dados['nome'] ?? ''));
            $criancas[] = ['pessoa' => null, 'nome' => $nome, 'sala' => $sala($dados['salaVisitante'] ?? 0), 'alergias' => (string) ($dados['alergias'] ?? ''), 'cuidados' => (string) ($dados['cuidados'] ?? '')];
            $nomeDoResponsavel = (string) ($dados['outroResponsavel'] ?? '');
            $telefone = (string) ($dados['telefone'] ?? '');
        }
        $codigo = $servico->entrar($evento, $criancas, $nomeDoResponsavel, $telefone, $responsavelId, infantilAutor());
    } catch (InvalidArgumentException $invalido) {
        return infantilVerEntrada($request, $response->withStatus(400), $argsDaTela, $dados, $invalido->getMessage());
    }

    return infantilRedirecionar($response, '/v2/infantil/' . (int) $evento->getId() . '/etiquetas/' . $codigo);
}

function infantilEtiquetas(Request $request, Response $response, array $args): Response
{
    $evento = infantilEvento($request, $args);
    $criancas = (new CheckinInfantilService())->porCodigo($evento, (string) $args['codigo'], false);
    if ($criancas === []) {
        throw new HttpNotFoundException($request);
    }

    return (new PhpRenderer('templates/infantil/'))->render($response, 'etiquetas.php', [
        'sRootPath' => SystemURLs::getRootPath(),
        'evento' => $evento,
        'criancas' => $criancas,
        'codigo' => (string) $args['codigo'],
        'formato' => ($request->getQueryParams()['formato'] ?? '') === 'a4' ? 'a4' : 'etiqueta',
    ]);
}

function infantilVerRetirada(Request $request, Response $response, array $args, ?string $erro = null): Response
{
    $evento = infantilEvento($request, $args);
    $servico = new CheckinInfantilService();
    $codigoDigitado = (string) ($request->getQueryParams()['codigo'] ?? ($request->getParsedBody()['codigo'] ?? ''));
    $codigo = CheckinInfantilService::normalizarCodigo($codigoDigitado);
    $criancas = $servico->porCodigo($evento, $codigo);
    if ($criancas === [] && $erro === null) {
        $digitado = mb_strtoupper(mb_substr(trim($codigoDigitado), 0, 10));
        FlashService::set($digitado === ''
            ? gettext('Digite o código de 4 caracteres da etiqueta do responsável.')
            : sprintf(gettext('Nenhuma criança na sala com o código %s. Confira a etiqueta.'), $digitado), 'danger');

        return infantilRedirecionar($response, '/v2/infantil/' . (int) $evento->getId());
    }
    $autorizados = [];
    foreach ($criancas as $checkin) {
        $autorizados[(int) $checkin->getId()] = $servico->autorizados($checkin);
    }
    $fotos = [];
    foreach ($criancas as $checkin) {
        if ($checkin->getPessoaId() !== null) {
            $pessoa = IgrejaContexto::semFiltro(fn () => PersonQuery::create()->findPk((int) $checkin->getPessoaId()));
            if ($pessoa !== null && $pessoa->getPhoto()->hasUploadedPhoto()) {
                $fotos[(int) $checkin->getId()] = $pessoa->getPhoto()->getPhotoURI();
            }
        }
    }

    return (new PhpRenderer('templates/infantil/'))->render($response, 'retirada.php', infantilPagina(
        gettext('Retirada'),
        (string) $evento->getTitle(),
        [[(string) $evento->getTitle(), '/v2/infantil/' . (int) $evento->getId()], [gettext('Retirada')]]
    ) + [
        'evento' => $evento,
        'codigo' => $codigo,
        'criancas' => $criancas,
        'autorizados' => $autorizados,
        'fotos' => $fotos,
        'erro' => $erro,
    ]);
}

function infantilSair(Request $request, Response $response, array $args): Response
{
    $evento = infantilEvento($request, $args);
    $dados = (array) $request->getParsedBody();
    try {
        $saiu = (new CheckinInfantilService())->sair(
            $evento,
            (string) ($dados['codigo'] ?? ''),
            array_map('intval', (array) ($dados['criancas'] ?? [])),
            (string) ($dados['retiradoPor'] ?? ''),
            infantilAutor()
        );
    } catch (InvalidArgumentException $invalido) {
        return infantilVerRetirada($request->withQueryParams(['codigo' => (string) ($dados['codigo'] ?? '')]), $response->withStatus(400), $args, $invalido->getMessage());
    }
    FlashService::set(sprintf(
        ngettext('%1$s saiu com %2$s.', '%1$s saíram com %2$s.', count($saiu)),
        implode(', ', array_map(static fn ($c): string => (string) $c->getNome(), $saiu)),
        trim((string) $dados['retiradoPor'])
    ));

    return infantilRedirecionar($response, '/v2/infantil/' . (int) $evento->getId());
}

function infantilPessoa(Request $request, array $args): Person
{
    $igreja = infantilIgreja();
    $pessoa = $igreja === null ? null : IgrejaContexto::semFiltro(fn () => PersonQuery::create()->filterByIgrejaId($igreja)->findPk((int) $args['pessoa']));

    return $pessoa ?? throw new HttpNotFoundException($request);
}

function infantilVerFicha(Request $request, Response $response, array $args, array $dados = [], ?string $erro = null): Response
{
    if (!infantilPodeEditarFicha()) {
        throw new HttpForbiddenException($request);
    }
    $pessoa = infantilPessoa($request, $args);
    $voltar = (string) ($request->getQueryParams()['voltar'] ?? ($dados['voltar'] ?? ''));

    return (new PhpRenderer('templates/infantil/'))->render($response, 'ficha.php', infantilPagina(
        gettext('Ficha da criança'),
        $pessoa->getFullName(),
        [[gettext('Ficha')]]
    ) + [
        'pessoa' => $pessoa,
        'ficha' => (new CheckinInfantilService())->ficha((int) $pessoa->getId()),
        'dados' => $dados,
        'erro' => $erro,
        'voltar' => preg_match('#^/v2/infantil/[0-9]+/familia/[0-9]+$#', $voltar) === 1 ? $voltar : '',
    ]);
}

function infantilSalvarFicha(Request $request, Response $response, array $args): Response
{
    if (!infantilPodeEditarFicha()) {
        throw new HttpForbiddenException($request);
    }
    $pessoa = infantilPessoa($request, $args);
    $dados = (array) $request->getParsedBody();
    (new CheckinInfantilService())->salvarFicha($pessoa, $dados, infantilAutor());
    FlashService::set(sprintf(gettext('Ficha de %s salva.'), $pessoa->getFullName()));
    $voltar = (string) ($dados['voltar'] ?? '');

    return infantilRedirecionar($response, preg_match('#^/v2/infantil/[0-9]+/familia/[0-9]+$#', $voltar) === 1 ? $voltar : '/people/view/' . (int) $pessoa->getId());
}
