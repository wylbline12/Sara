<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\Sara\Identidade\IdentidadeVisual;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Igreja\IgrejaService;
use ChurchCRM\Sara\Onboarding\CultosSemanais;
use ChurchCRM\Sara\Onboarding\Onboarding;
use ChurchCRM\Sara\Onboarding\PastorTitular;
use ChurchCRM\Sara\Onboarding\ServidorDeEmail;
use ChurchCRM\Service\DashboardLandingService;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Service\SystemService;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\UploadedFileInterface;
use Slim\Exception\HttpNotFoundException;
use Slim\Views\PhpRenderer;

/** As telas do assistente de configuração inicial, um passo por vez. */
class OnboardingController
{
    public static function inicio(Request $request, Response $response): Response
    {
        return SlimUtils::renderRedirect($response, self::url(Onboarding::primeiroPendente(Onboarding::situacao())));
    }

    /** @param array{passo: string} $args */
    public static function ver(Request $request, Response $response, array $args): Response
    {
        $passo = self::passo($request, $args);
        $flash = FlashService::take() ?? [];

        return self::render($response, $passo, [], [], $flash);
    }

    /** @param array{passo: string} $args */
    public static function salvar(Request $request, Response $response, array $args): Response
    {
        $passo = self::passo($request, $args);
        $dados = (array) $request->getParsedBody();
        $erros = match ($passo) {
            'igreja' => self::salvarIgreja($dados, $request->getUploadedFiles()['logo'] ?? null),
            'cultos' => CultosSemanais::salvar($dados['cultos'] ?? []),
            'pastor' => PastorTitular::salvarLista($dados['pastores'] ?? [], (int) AuthenticationManager::getCurrentUser()->getId()),
            'email'  => ServidorDeEmail::salvar($dados),
            'cores'  => self::salvarCores($dados),
        };
        if ($erros !== []) {
            return self::render($response->withStatus(422), $passo, $dados, $erros, []);
        }
        $proximo = Onboarding::proximo($passo);
        if ($proximo === null) {
            return self::concluir($request, $response);
        }
        FlashService::set(sprintf(gettext('%s: salvo.'), Onboarding::titulos()[$passo]));

        return SlimUtils::renderRedirect($response, self::url($proximo));
    }

    public static function concluir(Request $request, Response $response): Response
    {
        Onboarding::concluir();
        FlashService::set(gettext('Configuração inicial concluída. Você pode mudar tudo depois no Admin.'));

        return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . DashboardLandingService::DEFAULT_PATH);
    }

    /** @param array{passo?: string} $args */
    private static function passo(Request $request, array $args): string
    {
        $passo = (string) ($args['passo'] ?? '');
        if (!Onboarding::existe($passo)) {
            throw new HttpNotFoundException($request);
        }

        return $passo;
    }

    private static function url(string $passo): string
    {
        return SystemURLs::getRootPath() . Onboarding::CAMINHO . '/' . $passo;
    }

    private static function igreja(): Igreja
    {
        return IgrejaContexto::semFiltro(fn () => IgrejaQuery::create()->findPk(IgrejaContexto::id())) ?? new Igreja();
    }

    /**
     * @param array<string, mixed> $dados
     *
     * @return list<string>
     */
    private static function salvarIgreja(array $dados, mixed $logo): array
    {
        $erros = IgrejaService::salvar(self::igreja(), $dados);
        if ($erros === [] && $logo instanceof UploadedFileInterface && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
            $erro = IdentidadeVisual::salvarLogo($logo);
            if ($erro !== null) {
                $erros[] = $erro;
            }
        }

        return array_values($erros);
    }

    /**
     * @param array<string, mixed> $dados
     *
     * @return list<string>
     */
    private static function salvarCores(array $dados): array
    {
        $igreja = self::igreja();
        if ($igreja->isNew()) {
            return [gettext('Preencha os dados da igreja antes das cores.')];
        }

        // O seletor de cor não fica vazio: secundária e destaque que vieram com a cor mostrada no
        // lugar do vazio continuam vazias e seguem a primária.
        $antes = IdentidadeVisual::coresDa($igreja);
        $mostrada = $antes['primaria'] ?? IdentidadeVisual::PRIMARIA_PADRAO;
        $cores = [];
        foreach (IdentidadeVisual::CAMPOS_DE_COR as $campo) {
            $cores[$campo] = (string) ($dados[$campo] ?? '');
            if ($campo !== 'primaria' && $antes[$campo] === null && IdentidadeVisual::cor($cores[$campo]) === $mostrada) {
                $cores[$campo] = '';
            }
        }

        return array_values(IdentidadeVisual::salvar($igreja, ['nomeExibicao' => (string) $igreja->getNomeExibicao()] + $cores));
    }

    /**
     * @param array<string, mixed>  $enviado dados reenviados quando houve erro
     * @param list<string>          $erros
     * @param array<string, string> $flash
     */
    private static function render(Response $response, string $passo, array $enviado, array $erros, array $flash): Response
    {
        $igreja = self::igreja();
        $titulos = Onboarding::titulos();
        $cores = IdentidadeVisual::coresDa($igreja);
        $primaria = $cores['primaria'] ?? IdentidadeVisual::PRIMARIA_PADRAO;

        return (new PhpRenderer(SystemURLs::getDocumentRoot() . '/v2/templates/onboarding/'))->render($response, 'passo.php', [
            'sRootPath'           => SystemURLs::getRootPath(),
            'sPageTitle'          => gettext('Configuração inicial'),
            'sPageSubtitle'       => gettext('Cinco passos para deixar o sistema com a cara da sua igreja'),
            'sGlobalMessage'      => $flash['message'] ?? '',
            'sGlobalMessageClass' => $flash['class'] ?? 'success',
            'passo'               => $passo,
            'passos'              => Onboarding::PASSOS,
            'titulos'             => $titulos,
            'situacao'            => Onboarding::situacao(),
            'anterior'            => Onboarding::anterior($passo),
            'proximo'             => Onboarding::proximo($passo),
            'enviado'             => $enviado,
            'erros'               => $erros,
            'igreja'              => $igreja,
            'logo'                => IdentidadeVisual::logo(),
            'limiteDeEnvio'       => SystemService::getMaxUploadFileSize(true),
            'cultos'              => $enviado !== [] ? array_values((array) ($enviado['cultos'] ?? [])) : CultosSemanais::lista(),
            'dias'                => CultosSemanais::dias(),
            'novasLinhas'         => CultosSemanais::NOVAS_LINHAS,
            'pastores'            => $enviado !== [] ? array_values((array) ($enviado['pastores'] ?? [])) : array_map(static fn ($p): array => [
                'id'        => $p->getId(),
                'funcao'    => $p->getGender() === 2 ? 'pastora' : 'pastor',
                'nome'      => (string) $p->getFirstName(),
                'sobrenome' => (string) $p->getLastName(),
                'email'     => (string) $p->getEmail(),
                'celular'   => (string) $p->getCellPhone(),
            ], PastorTitular::pessoas()),
            'funcoes'             => PastorTitular::funcoes(),
            'novasLinhasPastor'   => PastorTitular::NOVAS_LINHAS,
            'email'               => ServidorDeEmail::valores(),
            'cores'               => [
                'primaria'   => $primaria,
                'secundaria' => $cores['secundaria'] ?? $primaria,
                'destaque'   => $cores['destaque'] ?? $primaria,
            ],
        ]);
    }
}
