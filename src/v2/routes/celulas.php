<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\ChurchMetaData;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Celula;
use ChurchCRM\Sara\Celulas\CelulaService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\view\PageHeader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpForbiddenException;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

// Células da igreja ativa. A equipe de cadastros cuida de todas; o líder vê a sua célula,
// cuida dos participantes e manda o relatório semanal.
$app->group('/celulas', function (RouteCollectorProxy $group): void {
    $group->get('', 'verCelulas');
    $group->get('/mapa', 'verMapaDasCelulas');
    $group->get('/nova', 'verFormularioDeCelula');
    $group->post('/nova', 'salvarCelula')->add(new CSRFMiddleware());
    $group->get('/{id:[0-9]+}', 'verCelula');
    $group->get('/{id:[0-9]+}/editar', 'verFormularioDeCelula');
    $group->post('/{id:[0-9]+}/editar', 'salvarCelula')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/participantes', 'incluirNaCelula')->add(new CSRFMiddleware());
    $group->post('/{id:[0-9]+}/participantes/{pessoa:[0-9]+}/remover', 'tirarDaCelula')->add(new CSRFMiddleware());
    $group->get('/{id:[0-9]+}/relatorio', 'verRelatorioDaCelula');
    $group->post('/{id:[0-9]+}/relatorio', 'enviarRelatorioDaCelula')->add(new CSRFMiddleware());
});

function igrejaDasCelulas(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === IgrejaContexto::TODAS ? null : ($ativa ?? IgrejaContexto::SEDE);
}

function equipeDeCelulas(): bool
{
    return AuthenticationManager::getCurrentUser()->isEditRecordsEnabled();
}

function pessoaLogada(): int
{
    return (int) AuthenticationManager::getCurrentUser()->getId();
}

function voltarParaCelulas(Response $response, string $caminho, ?string $erro, string $sucesso): Response
{
    $erro === null ? FlashService::set($sucesso) : FlashService::set($erro, 'danger');

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/v2/celulas' . $caminho);
}

/** A célula da rota, quando quem pede pode cuidar dela. */
function celulaDaRota(Request $request, array $args): Celula
{
    $igreja = igrejaDasCelulas();
    $celula = $igreja === null ? null : (new CelulaService())->celula($igreja, (int) $args['id']);
    if ($celula === null) {
        throw new HttpNotFoundException($request);
    }
    if (!CelulaService::podeCuidar($celula, pessoaLogada(), equipeDeCelulas())) {
        throw new HttpForbiddenException($request);
    }

    return $celula;
}

function exigirEquipeDeCelulas(Request $request): void
{
    if (!equipeDeCelulas()) {
        throw new HttpForbiddenException($request);
    }
}

/** @return array<string, mixed> */
function paginaDeCelulas(string $titulo, string $subtitulo, array $trilha): array
{
    $flash = FlashService::take();

    return [
        'sRootPath'     => SystemURLs::getRootPath(),
        'sPageTitle'    => $titulo,
        'sPageSubtitle' => $subtitulo,
        'aBreadcrumbs'  => PageHeader::breadcrumbs(array_merge([[gettext('Pessoas'), '/people/dashboard']], $trilha)),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
        'equipe'        => equipeDeCelulas(),
    ];
}

function verCelulas(Request $request, Response $response): Response
{
    $igreja = igrejaDasCelulas();
    $equipe = equipeDeCelulas();
    if (!$equipe && ($igreja === null || !CelulaService::lideraAlguma($igreja, pessoaLogada()))) {
        throw new HttpForbiddenException($request);
    }
    $inativas = $equipe && ($request->getQueryParams()['inativas'] ?? '') === '1';
    $servico = new CelulaService();
    $lista = $igreja === null ? [] : $servico->lista($igreja, $equipe ? null : pessoaLogada(), $inativas);
    $equipes = $igreja === null ? [] : \ChurchCRM\Sara\Rede\EquipeDaRede::visiveis($igreja, \ChurchCRM\Authentication\AuthenticationManager::getCurrentUser());
    $equipePedida = \ChurchCRM\Sara\Rede\EquipeDaRede::pedida($equipes, $request->getQueryParams()['equipe'] ?? null);
    if ($igreja !== null && $equipePedida !== null) {
        $doTime = \ChurchCRM\Sara\Rede\EquipeDaRede::idsDaEquipe($igreja, $equipePedida);
        $lista = array_values(array_filter($lista, static fn (array $linha): bool => in_array((int) $linha['celula']->getLiderId(), $doTime, true)));
    }

    return (new PhpRenderer('templates/celulas/'))->render($response, 'lista.php', paginaDeCelulas(
        gettext('Células'),
        gettext('Os pequenos grupos da igreja: onde e quando se encontram, quem participa e como foi cada semana'),
        [[gettext('Células')]]
    ) + [
        'semIgreja' => $igreja === null,
        'lista'     => $lista,
        'resumo'    => $servico->resumo($lista),
        'inativas'  => $inativas,
        'equipes'   => $equipes,
        'equipePedida' => $equipePedida,
    ]);
}

function verMapaDasCelulas(Request $request, Response $response): Response
{
    $igreja = igrejaDasCelulas();
    $equipe = equipeDeCelulas();
    if (!$equipe && ($igreja === null || !CelulaService::lideraAlguma($igreja, pessoaLogada()))) {
        throw new HttpForbiddenException($request);
    }
    $servico = new CelulaService();
    $lista = $igreja === null ? [] : $servico->lista($igreja, $equipe ? null : pessoaLogada());

    return (new PhpRenderer('templates/celulas/'))->render($response, 'mapa.php', paginaDeCelulas(
        gettext('Mapa das células'),
        gettext('Onde cada célula se encontra'),
        [[gettext('Células'), '/v2/celulas'], [gettext('Mapa')]]
    ) + [
        'mapa'       => [
            'pontos'    => $servico->noMapa($lista),
            'igreja'    => ChurchMetaData::hasChurchLocation()
                ? ['nome' => ChurchMetaData::getChurchName(), 'lat' => (float) ChurchMetaData::getChurchLatitude(), 'lng' => (float) ChurchMetaData::getChurchLongitude()]
                : null,
            'zoom'      => max(1, SystemConfig::getIntValue('iMapZoom') ?: 12),
            'url'       => SystemURLs::getRootPath() . '/v2/celulas/',
        ],
        'semPosicao' => array_values(array_filter($lista, static fn (array $item): bool => $item['celula']->getLatitude() === null)),
    ]);
}

function verFormularioDeCelula(Request $request, Response $response, array $args): Response
{
    exigirEquipeDeCelulas($request);
    $igreja = igrejaDasCelulas();
    if ($igreja === null) {
        return voltarParaCelulas($response, '', gettext('Escolha uma igreja no topo da página para cadastrar células.'), '');
    }
    $celula = isset($args['id']) ? celulaDaRota($request, $args) : null;
    $servico = new CelulaService();
    $pessoas = $celula === null ? [] : $servico->pessoas([(int) $celula->getLiderId(), (int) $celula->getAnfitriaoId()]);
    $titulo = $celula === null ? gettext('Nova célula') : sprintf(gettext('Editar %s'), $celula->getNome());
    $trilha = $celula === null
        ? [[gettext('Células'), '/v2/celulas'], [gettext('Nova')]]
        : [[gettext('Células'), '/v2/celulas'], [(string) $celula->getNome(), '/v2/celulas/' . $celula->getId()], [gettext('Editar')]];

    return (new PhpRenderer('templates/celulas/'))->render($response, 'formulario.php', paginaDeCelulas(
        $titulo,
        gettext('Dia, horário, endereço e quem lidera'),
        $trilha
    ) + [
        'celula'  => $celula,
        'pessoas' => $pessoas,
        'origens' => $servico->opcoesDeOrigem($igreja, $celula),
    ]);
}

function salvarCelula(Request $request, Response $response, array $args): Response
{
    exigirEquipeDeCelulas($request);
    $igreja = igrejaDasCelulas();
    if ($igreja === null) {
        return voltarParaCelulas($response, '', gettext('Escolha uma igreja no topo da página para cadastrar células.'), '');
    }
    $celula = isset($args['id']) ? celulaDaRota($request, $args) : null;
    $dados = (array) $request->getParsedBody();
    if ($celula !== null) {
        $dados['ativa'] = ($dados['ativa'] ?? '') === '1';
    }
    try {
        $celula = (new CelulaService())->salvar($igreja, $celula, $dados);
    } catch (InvalidArgumentException $e) {
        return voltarParaCelulas($response, isset($args['id']) ? '/' . $args['id'] . '/editar' : '/nova', $e->getMessage(), '');
    }
    $semMapa = $celula->getEndereco() !== null && $celula->getLatitude() === null
        ? ' ' . gettext('O endereço não foi encontrado no mapa; informe a latitude e a longitude para a célula aparecer nele.')
        : '';

    return voltarParaCelulas($response, '/' . $celula->getId(), null, gettext('Célula salva.') . $semMapa);
}

function verCelula(Request $request, Response $response, array $args): Response
{
    $celula = celulaDaRota($request, $args);
    $servico = new CelulaService();
    $participantes = $servico->participantes($celula);
    $relatorios = $servico->relatorios($celula);
    $busca = trim((string) ($request->getQueryParams()['buscar'] ?? ''));
    $mae = $celula->getMaeId() === null ? null : $servico->celula((int) $celula->getIgrejaId(), (int) $celula->getMaeId());
    $pessoas = $servico->pessoas([(int) $celula->getLiderId(), (int) $celula->getAnfitriaoId()]);
    $autores = $servico->pessoas(array_map(static fn ($r): int => (int) $r->getAutorId(), $relatorios));

    return (new PhpRenderer('templates/celulas/'))->render($response, 'ficha.php', paginaDeCelulas(
        (string) $celula->getNome(),
        sprintf(gettext('%1$s às %2$s'), CelulaService::nomeDoDia((int) $celula->getDiaDaSemana()), $celula->getHorario()),
        [[gettext('Células'), '/v2/celulas'], [(string) $celula->getNome()]]
    ) + [
        'celula'        => $celula,
        'lider'         => $pessoas[(int) $celula->getLiderId()] ?? null,
        'anfitriao'     => $pessoas[(int) $celula->getAnfitriaoId()] ?? null,
        'participantes' => $participantes,
        'relatorios'    => $relatorios,
        'autores'       => $autores,
        'busca'         => $busca,
        'candidatos'    => $servico->candidatos($celula, $busca),
        'mae'           => $mae,
        'filhas'        => $servico->filhas($celula),
        'encontro'      => CelulaService::encontroDevido((int) $celula->getDiaDaSemana(), new DateTimeImmutable()),
    ]);
}

function incluirNaCelula(Request $request, Response $response, array $args): Response
{
    $celula = celulaDaRota($request, $args);
    try {
        $pessoa = (new CelulaService())->adicionarParticipante($celula, (int) (((array) $request->getParsedBody())['pessoa'] ?? 0));
    } catch (InvalidArgumentException $e) {
        return voltarParaCelulas($response, '/' . $celula->getId(), $e->getMessage(), '');
    }

    return voltarParaCelulas($response, '/' . $celula->getId(), null, sprintf(gettext('%s agora participa da célula.'), $pessoa->getFullName()));
}

function tirarDaCelula(Request $request, Response $response, array $args): Response
{
    $celula = celulaDaRota($request, $args);
    try {
        (new CelulaService())->removerParticipante($celula, (int) $args['pessoa']);
    } catch (InvalidArgumentException $e) {
        return voltarParaCelulas($response, '/' . $celula->getId(), $e->getMessage(), '');
    }

    return voltarParaCelulas($response, '/' . $celula->getId(), null, gettext('Participante removido da célula.'));
}

function verRelatorioDaCelula(Request $request, Response $response, array $args): Response
{
    $celula = celulaDaRota($request, $args);
    $servico = new CelulaService();
    $iso = DateTimeUtils::parseIsoDate($request->getQueryParams()['data'] ?? '', 2000);
    $data = $iso === '' ? CelulaService::ultimoEncontro((int) $celula->getDiaDaSemana(), new DateTimeImmutable()) : new DateTimeImmutable($iso);
    $relatorio = $servico->relatorioDoDia($celula, $data);

    return (new PhpRenderer('templates/celulas/'))->render($response, 'relatorio.php', paginaDeCelulas(
        gettext('Relatório do encontro'),
        (string) $celula->getNome(),
        [[gettext('Células'), '/v2/celulas'], [(string) $celula->getNome(), '/v2/celulas/' . $celula->getId()], [gettext('Relatório')]]
    ) + [
        'celula'        => $celula,
        'data'          => $data,
        'relatorio'     => $relatorio,
        'presentes'     => $relatorio === null ? [] : $servico->presentes($relatorio),
        'participantes' => $servico->participantes($celula),
    ]);
}

function enviarRelatorioDaCelula(Request $request, Response $response, array $args): Response
{
    $celula = celulaDaRota($request, $args);
    $dados = (array) $request->getParsedBody();
    $iso = DateTimeUtils::parseIsoDate($dados['data'] ?? '', 2000);
    $voltar = '/' . $celula->getId() . '/relatorio' . ($iso === '' ? '' : '?data=' . $iso);
    if ($iso === '') {
        return voltarParaCelulas($response, $voltar, gettext('Informe a data do encontro.'), '');
    }
    $nomes = (array) ($dados['visitante_nome'] ?? []);
    $telefones = (array) ($dados['visitante_telefone'] ?? []);
    $visitantes = [];
    foreach ($nomes as $i => $nome) {
        $visitantes[] = ['nome' => (string) $nome, 'telefone' => (string) ($telefones[$i] ?? '')];
    }

    try {
        $cadastrados = (new CelulaService())->enviarRelatorio(
            $celula,
            new DateTimeImmutable($iso),
            ($dados['realizada'] ?? '1') === '1',
            array_map('intval', (array) ($dados['presentes'] ?? [])),
            $visitantes,
            (int) ($dados['outros_visitantes'] ?? 0),
            (string) ($dados['observacao'] ?? ''),
            ($dados['consentiram'] ?? '') === '1',
            pessoaLogada()
        );
    } catch (InvalidArgumentException $e) {
        return voltarParaCelulas($response, $voltar, $e->getMessage(), '');
    }
    $mensagem = gettext('Relatório enviado. Obrigado!');
    if ($cadastrados !== []) {
        $mensagem .= ' ' . sprintf(
            ngettext('%d visitante foi cadastrado e entrou na consolidação.', '%d visitantes foram cadastrados e entraram na consolidação.', count($cadastrados)),
            count($cadastrados)
        );
    }

    return voltarParaCelulas($response, '/' . $celula->getId(), null, $mensagem);
}
