<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Celula;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\Portal\Auth\PortalContext;
use ChurchCRM\Portal\PortalNav;
use ChurchCRM\Portal\PortalTwig;
use ChurchCRM\Sara\Celulas\CelulaService;
use ChurchCRM\Utils\DateTimeUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

/**
 * "Minha célula" no portal do membro (SARA): dia, horário, endereço e quem cuida de cada célula
 * de que a pessoa participa. O líder vê também a situação da semana e manda o relatório do
 * encontro por aqui, sem precisar de acesso ao painel.
 */
$group->group('/celula', function (RouteCollectorProxy $celula): void {
    $celula->get('', function (Request $request, Response $response): Response {
        $pessoa = portalCelulaPessoa($request);
        $servico = new CelulaService();
        $hoje = new DateTimeImmutable();
        $celulas = [];
        foreach ($servico->daPessoa($pessoa) as $c) {
            $celulas[] = portalCelulaResumo($servico, $c, $pessoa, $hoje);
        }

        return PortalTwig::render($response, 'celula/index.html.twig', [
            'pageTitle' => gettext('Minha célula'),
            'celulas' => $celulas,
            'enviado' => isset($request->getQueryParams()['enviado']),
            'cadastrados' => max(0, (int) ($request->getQueryParams()['visitantes'] ?? 0)),
        ], PortalNav::CELULA);
    });

    $celula->get('/{id:[0-9]+}/relatorio', function (Request $request, Response $response, array $args): Response {
        $pessoa = portalCelulaPessoa($request);
        $c = portalCelulaDoLider($request, $pessoa, (int) $args['id']);
        $iso = DateTimeUtils::parseIsoDate($request->getQueryParams()['data'] ?? '', 2000);
        $data = $iso === '' ? CelulaService::encontroDevido((int) $c->getDiaDaSemana(), new DateTimeImmutable()) : new DateTimeImmutable($iso);
        $relatorio = (new CelulaService())->relatorioDoDia($c, $data);

        return portalCelulaRelatorio($response, $c, [
            'data' => $data->format('Y-m-d'),
            'realizada' => $relatorio === null || (bool) $relatorio->getRealizada(),
            'presentes' => $relatorio === null ? [] : (new CelulaService())->presentes($relatorio),
            'outros' => $relatorio === null ? 0 : (int) $relatorio->getVisitantes(),
            'observacao' => (string) ($relatorio?->getObservacao() ?? ''),
            'jaEnviado' => $relatorio !== null,
        ]);
    });

    $celula->post('/{id:[0-9]+}/relatorio', function (Request $request, Response $response, array $args): Response {
        $pessoa = portalCelulaPessoa($request);
        $c = portalCelulaDoLider($request, $pessoa, (int) $args['id']);
        $dados = (array) $request->getParsedBody();
        $iso = DateTimeUtils::parseIsoDate((string) ($dados['data'] ?? ''), 2000);
        $nomes = (array) ($dados['visitante_nome'] ?? []);
        $telefones = (array) ($dados['visitante_telefone'] ?? []);
        $visitantes = [];
        foreach ($nomes as $i => $nome) {
            $visitantes[] = ['nome' => (string) $nome, 'telefone' => (string) ($telefones[$i] ?? '')];
        }
        $estado = [
            'data' => $iso,
            'realizada' => ($dados['realizada'] ?? '1') === '1',
            'presentes' => array_map('intval', (array) ($dados['presentes'] ?? [])),
            'outros' => max(0, (int) ($dados['outros_visitantes'] ?? 0)),
            'observacao' => (string) ($dados['observacao'] ?? ''),
            'visitantes' => $visitantes,
            'consentiram' => ($dados['consentiram'] ?? '') === '1',
        ];

        try {
            if ($iso === '') {
                throw new InvalidArgumentException(gettext('Informe a data do encontro.'));
            }
            $cadastrados = (new CelulaService())->enviarRelatorio(
                $c,
                new DateTimeImmutable($iso),
                $estado['realizada'],
                $estado['presentes'],
                $visitantes,
                $estado['outros'],
                $estado['observacao'],
                $estado['consentiram'],
                (int) $pessoa->getId()
            );
        } catch (InvalidArgumentException $erro) {
            return portalCelulaRelatorio($response->withStatus(400), $c, ['erro' => $erro->getMessage()] + $estado);
        }

        return $response->withStatus(303)->withHeader(
            'Location',
            SystemURLs::getRootPath() . '/portal/celula?enviado=1' . ($cadastrados === [] ? '' : '&visitantes=' . count($cadastrados))
        );
    });
});

function portalCelulaPessoa(Request $request): Person
{
    return PortalContext::person() ?? throw new HttpNotFoundException($request);
}

/** Só o líder manda o relatório pelo portal; para qualquer outra pessoa a página não existe. */
function portalCelulaDoLider(Request $request, Person $pessoa, int $id): Celula
{
    $celula = (new CelulaService())->celula((int) $pessoa->getIgrejaId(), $id);
    if ($celula === null || !$celula->getAtiva() || !CelulaService::podeCuidar($celula, (int) $pessoa->getId(), false)) {
        throw new HttpNotFoundException($request);
    }

    return $celula;
}

/** @return array<string, mixed> */
function portalCelulaResumo(CelulaService $servico, Celula $celula, Person $pessoa, DateTimeImmutable $hoje): array
{
    $dia = (int) $celula->getDiaDaSemana();
    $lideres = $servico->pessoas(array_values(array_filter([(int) $celula->getLiderId(), (int) $celula->getAnfitriaoId()])));
    $lider = $lideres[(int) $celula->getLiderId()] ?? null;
    $anfitriao = $lideres[(int) $celula->getAnfitriaoId()] ?? null;
    $endereco = implode(', ', array_filter([
        trim((string) $celula->getEndereco()),
        trim((string) $celula->getBairro()),
        trim((string) $celula->getCidade()),
    ]));
    $resumo = [
        'id' => (int) $celula->getId(),
        'nome' => (string) $celula->getNome(),
        'quando' => sprintf(gettext('%1$s, às %2$s'), CelulaService::nomeDoDia($dia), (string) $celula->getHorario()),
        'endereco' => $endereco,
        'comoChegar' => $endereco === '' ? '' : 'https://www.openstreetmap.org/search?query=' . rawurlencode($endereco),
        'lider' => $lider?->getFullName() ?? '',
        'anfitriao' => $anfitriao !== null && $anfitriao !== $lider ? $anfitriao->getFullName() : '',
        'participantes' => count($servico->participantes($celula)),
        'souLider' => CelulaService::podeCuidar($celula, (int) $pessoa->getId(), false),
    ];
    if (!$resumo['souLider']) {
        return $resumo;
    }

    $relatorios = $servico->relatorios($celula, 4);
    $devido = CelulaService::encontroDevido($dia, $hoje);
    $resumo['situacao'] = CelulaService::situacaoDaSemana($dia, ($relatorios[0] ?? null)?->getData(), $celula->getCriadaEm(), $hoje);
    $resumo['devido'] = $devido->format('Y-m-d');
    $resumo['devidoTexto'] = DateTimeUtils::formatWithMonthNames($devido, 'j M');
    $resumo['relatorios'] = array_map(static fn ($r): array => [
        'data' => $r->getData()->format('Y-m-d'),
        'dataTexto' => DateTimeUtils::formatWithMonthNames($r->getData(), 'j M'),
        'realizada' => (bool) $r->getRealizada(),
        'presentes' => (int) $r->getPresentes(),
        'visitantes' => (int) $r->getVisitantes(),
    ], $relatorios);

    return $resumo;
}

/** @param array<string, mixed> $estado */
function portalCelulaRelatorio(Response $response, Celula $celula, array $estado): Response
{
    $servico = new CelulaService();

    return PortalTwig::render($response, 'celula/relatorio.html.twig', $estado + [
        'pageTitle' => gettext('Relatório do encontro'),
        'celula' => [
            'id' => (int) $celula->getId(),
            'nome' => (string) $celula->getNome(),
            'quando' => sprintf(gettext('%1$s, às %2$s'), mb_strtolower(CelulaService::nomeDoDia((int) $celula->getDiaDaSemana())), (string) $celula->getHorario()),
        ],
        'participantes' => array_map(static fn (Person $p): array => ['id' => (int) $p->getId(), 'nome' => $p->getFullName()], $servico->participantes($celula)),
        'hoje' => (new DateTimeImmutable())->format('Y-m-d'),
        'erro' => null,
        'jaEnviado' => false,
        'visitantes' => [],
        'consentiram' => false,
    ], PortalNav::CELULA);
}
