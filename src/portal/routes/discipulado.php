<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\Portal\Auth\PortalContext;
use ChurchCRM\Portal\PortalNav;
use ChurchCRM\Portal\PortalTwig;
use ChurchCRM\Sara\Discipulado\DiscipuladoService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

/**
 * "Meu discipulado" no portal do membro (SARA): as trilhas que a pessoa percorre, as etapas já
 * concluídas, a próxima, quem a acompanha e o certificado de cada trilha concluída.
 */
$group->group('/discipulado', function (RouteCollectorProxy $discipulado): void {
    $discipulado->get('', function (Request $request, Response $response): Response {
        $pessoa = portalDiscipuladoPessoa($request);
        $servico = new DiscipuladoService();
        $igreja = (int) $pessoa->getIgrejaId();
        $linhas = array_values(array_filter($servico->daPessoa($igreja, (int) $pessoa->getId()), fn (array $l): bool => $l['caminhada']->getStatus() !== DiscipuladoService::DESISTIU));
        $mentores = $servico->nomes($igreja, array_map(fn (array $l): int => (int) $l['caminhada']->getMentorId(), $linhas));
        $trilhas = [];
        foreach ($linhas as ['caminhada' => $caminhada, 'trilha' => $trilha, 'progresso' => $progresso]) {
            $feitas = [];
            foreach ($servico->passos($caminhada) as $passo) {
                $feitas[(int) $passo->getEtapaId()] = $passo->getConcluidoEm()->format('d/m/Y');
            }
            $etapas = [];
            foreach ($servico->etapas($trilha) as $etapa) {
                $id = (int) $etapa->getId();
                $etapas[] = [
                    'nome' => (string) $etapa->getNome(),
                    'descricao' => (string) $etapa->getDescricao(),
                    'feitaEm' => $feitas[$id] ?? null,
                    'proxima' => $id === $progresso->proxima(),
                ];
            }
            $concluida = $caminhada->getStatus() === DiscipuladoService::CONCLUIDA;
            $trilhas[] = [
                'id' => (int) $caminhada->getId(),
                'nome' => (string) $trilha->getNome(),
                'descricao' => (string) $trilha->getDescricao(),
                'status' => (string) $caminhada->getStatus(),
                'feitas' => $progresso->feitas(),
                'total' => $progresso->total(),
                'percentual' => $concluida ? 100 : $progresso->percentual(),
                'mentor' => $mentores[(int) $caminhada->getMentorId()] ?? null,
                'concluidaEm' => $caminhada->getConcluidaEm()?->format('d/m/Y'),
                'certificado' => $concluida && $trilha->getCertificado(),
                'etapas' => $etapas,
            ];
        }

        return PortalTwig::render($response, 'discipulado/index.html.twig', [
            'pageTitle' => gettext('Meu discipulado'),
            'trilhas' => $trilhas,
        ], PortalNav::DISCIPULADO);
    });

    $discipulado->get('/{id:[0-9]+}/certificado', function (Request $request, Response $response, array $args): Response {
        $pessoa = portalDiscipuladoPessoa($request);
        $servico = new DiscipuladoService();
        $caminhada = $servico->caminhada((int) $pessoa->getIgrejaId(), (int) $args['id']);
        if ($caminhada === null || (int) $caminhada->getPessoaId() !== (int) $pessoa->getId() || $caminhada->getStatus() !== DiscipuladoService::CONCLUIDA) {
            throw new HttpNotFoundException($request);
        }
        $trilha = $servico->trilha((int) $caminhada->getIgrejaId(), (int) $caminhada->getTrilhaId());
        if ($trilha === null || !$trilha->getCertificado()) {
            throw new HttpNotFoundException($request);
        }

        return (new PhpRenderer(SystemURLs::getDocumentRoot() . '/v2/templates/discipulado/'))->render($response, 'certificado.php', [
            'caminhada' => $caminhada,
            'trilha' => $trilha,
            'pessoa' => $servico->nomeDaPessoa((int) $caminhada->getIgrejaId(), (int) $pessoa->getId()) ?? '',
            'igreja' => $servico->igrejaDoCertificado((int) $caminhada->getIgrejaId()),
            'voltar' => SystemURLs::getRootPath() . '/portal/discipulado',
        ]);
    });
});

function portalDiscipuladoPessoa(Request $request): Person
{
    return PortalContext::person() ?? throw new HttpNotFoundException($request);
}
