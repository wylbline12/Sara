<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\model\ChurchCRM\Midia;
use ChurchCRM\model\ChurchCRM\Pagina;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\RespostaDoSite;
use ChurchCRM\model\ChurchCRM\Sermao;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Site\Aparencia;
use ChurchCRM\Sara\Site\Blocos;
use ChurchCRM\Sara\Site\FormularioService;
use ChurchCRM\Sara\Site\MidiaService;
use ChurchCRM\Sara\Site\SermaoService;
use ChurchCRM\Sara\Site\SiteRenderer;
use ChurchCRM\Sara\Site\SiteService;
use ChurchCRM\Sara\Site\VersoesDaPagina;
use ChurchCRM\Slim\Middleware\Request\Auth\EditarSiteRoleAuthMiddleware;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/**
 * Editor do site público (SARA). Tudo vale para a igreja ativa de quem edita; com "Todas as
 * igrejas" ativa, o editor pede que se escolha uma.
 */
$app->group('/site', function (RouteCollectorProxy $group): void {
    $group->get('', 'siteResumo');
    $group->put('', 'siteSalvar');
    $group->post('/previa', 'sitePrevia');
    $group->put('/menu', 'siteSalvarMenu');
    $group->put('/aparencia', 'siteSalvarAparencia');
    $group->post('/previa-aparencia', 'sitePreviaAparencia');
    $group->get('/posts', 'sitePosts');
    $group->get('/mensagens', 'siteMensagens');
    $group->put('/mensagens/{id:[0-9]+}', 'siteMarcarMensagem');
    $group->post('/mensagens/{id:[0-9]+}/pessoa', 'siteCadastrarDaMensagem');
    $group->delete('/mensagens/{id:[0-9]+}', 'siteExcluirMensagem');
    $group->get('/pregacoes', 'siteSermoes');
    $group->post('/pregacoes', 'siteSalvarSermao');
    $group->get('/pregacoes/{id:[0-9]+}', 'siteSermao');
    $group->put('/pregacoes/{id:[0-9]+}', 'siteSalvarSermao');
    $group->delete('/pregacoes/{id:[0-9]+}', 'siteExcluirSermao');
    $group->post('/previa-pregacao', 'sitePreviaSermao');
    $group->get('/paginas/{id:[0-9]+}', 'sitePagina');
    $group->get('/paginas/{id:[0-9]+}/versoes', 'siteVersoesDaPagina');
    $group->get('/paginas/{id:[0-9]+}/versoes/{versao:[0-9]+}', 'siteVersaoDaPagina');
    $group->post('/paginas', 'siteSalvarPagina');
    $group->put('/paginas/{id:[0-9]+}', 'siteSalvarPagina');
    $group->delete('/paginas/{id:[0-9]+}', 'siteExcluirPagina');
    $group->get('/midia', 'siteMidias');
    $group->post('/midia', 'siteEnviarMidia');
    $group->put('/midia/{id:[0-9]+}', 'siteSalvarMidia');
    $group->delete('/midia/{id:[0-9]+}', 'siteExcluirMidia');
})->add(EditarSiteRoleAuthMiddleware::class);

function siteIgrejaDoEditor(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === null || $ativa === IgrejaContexto::TODAS ? null : $ativa;
}

function siteSemIgreja(Response $response): Response
{
    return SlimUtils::renderErrorJSON($response, gettext('Escolha uma igreja no seletor do topo para editar o site dela.'), [], 409);
}

/** @return array<string, mixed> */
function sitePaginaParaJson(SiteService $servico, Pagina $pagina, bool $comBlocos): array
{
    $dados = [
        'id' => (int) $pagina->getId(),
        'tipo' => (string) $pagina->getTipo(),
        'titulo' => (string) $pagina->getTitulo(),
        'slug' => (string) $pagina->getSlug(),
        'url' => $servico->urlDa($pagina),
        'status' => (string) $pagina->getStatus(),
        'inicial' => (bool) $pagina->getInicial(),
        'noMenu' => (bool) $pagina->getNoMenu(),
        'ordem' => (int) $pagina->getOrdem(),
        'seoTitulo' => (string) ($pagina->getSeoTitulo() ?? ''),
        'seoDescricao' => (string) ($pagina->getSeoDescricao() ?? ''),
        'atualizadoEm' => $pagina->getAtualizadoEm('Y-m-d H:i'),
        'resumo' => (string) ($pagina->getResumo() ?? ''),
        'capa' => (string) ($pagina->getCapa() ?? ''),
        'publicadoEm' => $pagina->getPublicadoEm('Y-m-d'),
    ];
    if ($comBlocos) {
        $dados['blocos'] = $servico->blocosDa($pagina);
    }

    return $dados;
}

function siteResumo(Request $request, Response $response): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $servico = new SiteService();
    $site = $servico->site($igrejaId);
    $igreja = $servico->igreja($igrejaId);

    return SlimUtils::renderJSON($response, [
        'igreja' => ['id' => $igrejaId, 'nome' => (string) $igreja?->getNome()],
        'site' => [
            'titulo' => (string) ($site?->getTitulo() ?? $igreja?->getNome() ?? ''),
            'descricao' => (string) ($site?->getDescricao() ?? ''),
            'dominio' => (string) ($site?->getDominio() ?? ''),
            'publicado' => (bool) $site?->getPublicado(),
            'existe' => $site !== null,
            'redes' => (object) SiteService::redesDo($site),
            'tema' => Aparencia::tema($site?->getTema()),
            'cor' => (string) ($site?->getCor() ?? ''),
            'logo' => (string) ($site?->getLogo() ?? ''),
            'aoVivo' => (string) ($site?->getAoVivo() ?? ''),
        ],
        'menu' => $servico->itensDoMenu($igrejaId),
        'aparencia' => [
            'temas' => Aparencia::temas(),
            'cores' => Aparencia::nomesDasCores(),
            'corDaIgreja' => (string) ($igreja?->getCor() ?? ''),
            'redes' => array_map(fn (string $r): array => ['id' => $r, 'nome' => Aparencia::nomeDaRede($r)], Aparencia::redesConhecidas()),
        ],
        'paginas' => array_map(fn (Pagina $p): array => sitePaginaParaJson($servico, $p, false), $servico->paginas($igrejaId)),
        'blocos' => Blocos::catalogo(),
    ]);
}

function siteSalvar(Request $request, Response $response): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    try {
        (new SiteService())->salvarSite($igrejaId, (array) $request->getParsedBody());
    } catch (\InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    }

    return siteResumo($request, $response);
}

function sitePosts(Request $request, Response $response): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $servico = new SiteService();

    return SlimUtils::renderJSON($response, [
        'posts' => array_map(fn (Pagina $p): array => sitePaginaParaJson($servico, $p, false), $servico->posts($igrejaId)),
        'site' => ['existe' => $servico->site($igrejaId) !== null],
    ]);
}

function sitePagina(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $servico = new SiteService();
    $pagina = $servico->pagina($igrejaId, (int) $args['id']);
    if ($pagina === null) {
        return SlimUtils::renderErrorJSON($response, gettext('Página não encontrada.'), [], 404);
    }

    return SlimUtils::renderJSON($response, ['pagina' => sitePaginaParaJson($servico, $pagina, true)]);
}

function siteSalvarPagina(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $servico = new SiteService();
    try {
        $pagina = $servico->salvarPagina(
            $igrejaId,
            isset($args['id']) ? (int) $args['id'] : null,
            (array) $request->getParsedBody(),
            (int) AuthenticationManager::getCurrentUser()->getId()
        );
    } catch (\InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    }

    return SlimUtils::renderJSON($response, ['pagina' => sitePaginaParaJson($servico, $pagina, true)], isset($args['id']) ? 200 : 201);
}

function siteExcluirPagina(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    if (!(new SiteService())->excluirPagina($igrejaId, (int) $args['id'])) {
        return SlimUtils::renderErrorJSON($response, gettext('Página não encontrada.'), [], 404);
    }

    return SlimUtils::renderSuccessJSON($response);
}

function siteSalvarMenu(Request $request, Response $response): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    try {
        (new SiteService())->salvarMenu($igrejaId, ((array) $request->getParsedBody())['itens'] ?? []);
    } catch (\InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    }

    return siteResumo($request, $response);
}

function siteSalvarAparencia(Request $request, Response $response): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    try {
        (new SiteService())->salvarAparencia($igrejaId, (array) $request->getParsedBody());
    } catch (\InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    }

    return siteResumo($request, $response);
}

/** A página inicial com estilo, cor e logo do editor de aparência, sem gravar. */
function sitePreviaAparencia(Request $request, Response $response): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $servico = new SiteService();
    $igreja = $servico->igreja($igrejaId);
    $site = $servico->site($igrejaId);
    if ($igreja === null || $site === null) {
        return SlimUtils::renderErrorJSON($response, gettext('Salve a configuração do site antes de mudar a aparência.'), [], 400);
    }
    SiteService::aplicarAparencia($site, (array) $request->getParsedBody());
    $inicial = null;
    foreach ($servico->paginas($igrejaId) as $pagina) {
        if ($pagina->getInicial()) {
            $inicial = $pagina;
            break;
        }
    }
    $inicial ??= (new Pagina())
        ->setIgrejaId($igrejaId)
        ->setTitulo((string) $site->getTitulo())
        ->setInicial(true)
        ->setBlocos((string) json_encode(Blocos::normalizar([
            ['tipo' => 'texto', 'dados' => ['titulo' => (string) $site->getTitulo(), 'texto' => gettext('Crie a página inicial para ver aqui como o site vai ficar.')]],
        ])));
    $html = (new SiteRenderer($servico))->pagina($site, $igreja, $inicial, true);
    $site->reload();

    return SlimUtils::renderJSON($response, ['html' => $html]);
}

/** Monta a página com o que está no editor, sem gravar, para a pré-visualização. */
function sitePrevia(Request $request, Response $response): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $servico = new SiteService();
    $igreja = $servico->igreja($igrejaId);
    if ($igreja === null) {
        return siteSemIgreja($response);
    }
    $dados = (array) $request->getParsedBody();
    $site = $servico->site($igrejaId) ?? (new \ChurchCRM\model\ChurchCRM\Site())->setTitulo((string) $igreja->getNome());
    $post = ($dados['tipo'] ?? '') === SiteService::POST;
    $pagina = (new Pagina())
        ->setIgrejaId($igrejaId)
        ->setTipo($post ? SiteService::POST : SiteService::PAGINA)
        ->setTitulo(mb_substr(trim((string) ($dados['titulo'] ?? '')), 0, 150) ?: gettext('Sem título'))
        ->setSlug(SiteService::slug((string) ($dados['slug'] ?? '')))
        ->setInicial(!$post && filter_var($dados['inicial'] ?? false, FILTER_VALIDATE_BOOLEAN))
        ->setBlocos((string) json_encode(Blocos::normalizar($dados['blocos'] ?? [])));
    $renderer = new SiteRenderer($servico);
    if (!$post) {
        return SlimUtils::renderJSON($response, ['html' => $renderer->pagina($site, $igreja, $pagina, true)]);
    }
    $capa = Blocos::url($dados['capa'] ?? '');
    $pagina->setResumo(mb_substr(trim((string) ($dados['resumo'] ?? '')), 0, 300) ?: null)
        ->setCapa($capa !== '' ? $capa : null)
        ->setPublicadoEm($servico->pagina($igrejaId, (int) ($dados['id'] ?? 0))?->getPublicadoEm());

    return SlimUtils::renderJSON($response, ['html' => $renderer->post($site, $igreja, $pagina, true)]);
}

/** @return array<string, mixed> */
function siteMidiaParaJson(MidiaService $servico, Midia $midia): array
{
    return [
        'id' => (int) $midia->getId(),
        'nome' => (string) $midia->getNome(),
        'alt' => (string) $midia->getAlt(),
        'url' => $servico->url($midia),
        'miniatura' => $servico->url($midia, MidiaService::LARGURAS[0] <= (int) $midia->getLargura() ? MidiaService::LARGURAS[0] : null),
        'largura' => (int) $midia->getLargura(),
        'altura' => (int) $midia->getAltura(),
        'bytes' => (int) $midia->getBytes(),
        'criadoEm' => $midia->getCriadoEm('Y-m-d H:i'),
    ];
}

function siteMidias(Request $request, Response $response): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $servico = new MidiaService();

    return SlimUtils::renderJSON($response, [
        'midias' => array_map(fn (Midia $m): array => siteMidiaParaJson($servico, $m), $servico->lista($igrejaId)),
        'limite' => MidiaService::limiteDeEnvio(),
    ]);
}

function siteEnviarMidia(Request $request, Response $response): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $arquivo = $request->getUploadedFiles()['arquivo'] ?? null;
    if (!$arquivo instanceof \Psr\Http\Message\UploadedFileInterface) {
        return SlimUtils::renderErrorJSON($response, gettext('Nenhum arquivo chegou. Se a imagem for grande, reduza o tamanho e envie de novo.'), [], 400);
    }
    if ($arquivo->getError() === UPLOAD_ERR_INI_SIZE || $arquivo->getError() === UPLOAD_ERR_FORM_SIZE) {
        return SlimUtils::renderErrorJSON($response, sprintf(gettext('A imagem passa do limite de %d MB do servidor.'), intdiv(MidiaService::limiteDeEnvio(), 1024 * 1024)), [], 400);
    }
    if ($arquivo->getError() !== UPLOAD_ERR_OK) {
        return SlimUtils::renderErrorJSON($response, gettext('O envio falhou. Tente de novo.'), [], 400);
    }
    $temporario = tempnam(sys_get_temp_dir(), 'sara-midia-');
    $servico = new MidiaService();
    try {
        $arquivo->moveTo($temporario);
        $midia = $servico->enviar($igrejaId, $temporario, (string) $arquivo->getClientFilename(), (int) AuthenticationManager::getCurrentUser()->getId());
    } catch (\InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    } finally {
        @unlink($temporario);
    }

    return SlimUtils::renderJSON($response, ['midia' => siteMidiaParaJson($servico, $midia)], 201);
}

function siteSalvarMidia(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $servico = new MidiaService();
    $midia = $servico->midia($igrejaId, (int) $args['id']);
    if ($midia === null) {
        return SlimUtils::renderErrorJSON($response, gettext('Imagem não encontrada.'), [], 404);
    }
    $servico->salvarDescricao($midia, (string) (((array) $request->getParsedBody())['alt'] ?? ''));

    return SlimUtils::renderJSON($response, ['midia' => siteMidiaParaJson($servico, $midia)]);
}

function siteExcluirMidia(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $servico = new MidiaService();
    $midia = $servico->midia($igrejaId, (int) $args['id']);
    if ($midia === null) {
        return SlimUtils::renderErrorJSON($response, gettext('Imagem não encontrada.'), [], 404);
    }
    try {
        $servico->excluir($midia);
    } catch (\InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 409);
    }

    return SlimUtils::renderSuccessJSON($response);
}

/** @return array<string, mixed> */
function siteSermaoParaJson(Sermao $sermao): array
{
    return [
        'id' => (int) $sermao->getId(),
        'titulo' => (string) $sermao->getTitulo(),
        'slug' => (string) $sermao->getSlug(),
        'url' => SermaoService::url($sermao),
        'data' => $sermao->getData('Y-m-d'),
        'pregador' => (string) ($sermao->getPregador() ?? ''),
        'serie' => (string) ($sermao->getSerie() ?? ''),
        'passagem' => (string) ($sermao->getPassagem() ?? ''),
        'video' => (string) ($sermao->getVideo() ?? ''),
        'audio' => (string) ($sermao->getAudio() ?? ''),
        'resumo' => (string) ($sermao->getResumo() ?? ''),
        'capa' => (string) ($sermao->getCapa() ?? ''),
        'status' => (string) $sermao->getStatus(),
    ];
}

function siteSermoes(Request $request, Response $response): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $servico = new SermaoService();
    $series = [];
    $sermoes = $servico->todas($igrejaId);
    foreach ($sermoes as $sermao) {
        $series[(string) $sermao->getSerie()] = true;
    }
    unset($series['']);

    return SlimUtils::renderJSON($response, [
        'pregacoes' => array_map(siteSermaoParaJson(...), $sermoes),
        'series' => array_keys($series),
        'site' => ['existe' => (new SiteService())->site($igrejaId) !== null],
    ]);
}

function siteSermao(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $sermao = (new SermaoService())->sermao($igrejaId, (int) $args['id']);
    if ($sermao === null) {
        return SlimUtils::renderErrorJSON($response, gettext('Pregação não encontrada.'), [], 404);
    }

    return SlimUtils::renderJSON($response, ['pregacao' => siteSermaoParaJson($sermao)]);
}

function siteSalvarSermao(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    try {
        $sermao = (new SermaoService())->salvar(
            $igrejaId,
            isset($args['id']) ? (int) $args['id'] : null,
            (array) $request->getParsedBody(),
            (int) AuthenticationManager::getCurrentUser()->getId()
        );
    } catch (\InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    }

    return SlimUtils::renderJSON($response, ['pregacao' => siteSermaoParaJson($sermao)], isset($args['id']) ? 200 : 201);
}

function siteExcluirSermao(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    if (!(new SermaoService())->excluir($igrejaId, (int) $args['id'])) {
        return SlimUtils::renderErrorJSON($response, gettext('Pregação não encontrada.'), [], 404);
    }

    return SlimUtils::renderSuccessJSON($response);
}

/** Monta a pregação com o que está no formulário, sem gravar. */
function sitePreviaSermao(Request $request, Response $response): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $servico = new SiteService();
    $igreja = $servico->igreja($igrejaId);
    if ($igreja === null) {
        return siteSemIgreja($response);
    }
    $dados = (array) $request->getParsedBody();
    $site = $servico->site($igrejaId) ?? (new \ChurchCRM\model\ChurchCRM\Site())->setTitulo((string) $igreja->getNome());
    $texto = static fn (string $campo, int $max): ?string => mb_substr(trim((string) ($dados[$campo] ?? '')), 0, $max) ?: null;
    $capa = Blocos::url($dados['capa'] ?? '');
    $data = \ChurchCRM\Utils\DateTimeUtils::parseIsoDate($dados['data'] ?? '', 2000);
    $sermao = (new Sermao())
        ->setIgrejaId($igrejaId)
        ->setTitulo($texto('titulo', 150) ?? gettext('Sem título'))
        ->setSlug(SiteService::slug((string) ($dados['slug'] ?? '')))
        ->setData($data !== '' ? $data : new \DateTimeImmutable())
        ->setPregador($texto('pregador', 120))
        ->setSerie($texto('serie', 120))
        ->setPassagem($texto('passagem', 120))
        ->setVideo($texto('video', 500))
        ->setAudio($texto('audio', 500))
        ->setResumo($texto('resumo', 5000))
        ->setCapa($capa !== '' ? $capa : null);

    return SlimUtils::renderJSON($response, ['html' => (new SiteRenderer($servico))->pregacao($site, $igreja, $sermao, true)]);
}

function siteMensagemParaJson(RespostaDoSite $resposta): array
{
    $dados = json_decode((string) ($resposta->getDados() ?? ''), true);
    $telefone = (string) ($resposta->getTelefone() ?? '');
    $digitos = preg_replace('/\D/', '', $telefone) ?? '';
    $pessoa = $resposta->getPessoaId();

    return [
        'id' => (int) $resposta->getId(),
        'tipo' => (string) $resposta->getTipo(),
        'tipoNome' => FormularioService::nome((string) $resposta->getTipo()),
        'nome' => (string) ($resposta->getNome() ?? ''),
        'email' => (string) ($resposta->getEmail() ?? ''),
        'telefone' => $telefone,
        'whatsapp' => $digitos === '' ? '' : 'https://wa.me/' . (strlen($digitos) <= 11 ? '55' . ltrim($digitos, '0') : $digitos),
        'mensagem' => (string) ($resposta->getMensagem() ?? ''),
        'comoConheceu' => (string) ($dados['comoConheceu'] ?? ''),
        'ministerio' => (string) ($dados['ministerioNome'] ?? ''),
        'celula' => (string) ($resposta->getTipo() === 'celula' ? ($dados['celulaNome'] ?? gettext('Quer ajuda para escolher')) : ''),
        'bairro' => (string) ($dados['bairro'] ?? ''),
        'privado' => (bool) ($dados['privado'] ?? false),
        'pagina' => (string) ($resposta->getPagina() ?? ''),
        'status' => (string) $resposta->getStatus(),
        'pessoaUrl' => $pessoa === null ? '' : Person::getViewURIForId((int) $pessoa),
        'criadoEm' => $resposta->getCriadoEm('c'),
    ];
}

function siteMensagens(Request $request, Response $response): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $filtro = $request->getQueryParams();
    $servico = new FormularioService();

    return SlimUtils::renderJSON($response, [
        'mensagens' => array_map(siteMensagemParaJson(...), $servico->lista($igrejaId, (string) ($filtro['tipo'] ?? ''), (string) ($filtro['status'] ?? ''))),
        'novas' => $servico->novas($igrejaId),
        'tipos' => array_map(static fn (string $t): array => ['id' => $t, 'nome' => FormularioService::nome($t)], FormularioService::TIPOS),
    ]);
}

function siteMarcarMensagem(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    try {
        $resposta = (new FormularioService())->marcar($igrejaId, (int) $args['id'], (string) (((array) $request->getParsedBody())['status'] ?? ''), (int) AuthenticationManager::getCurrentUser()->getId());
    } catch (\InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    }

    return SlimUtils::renderJSON($response, ['mensagem' => siteMensagemParaJson($resposta)]);
}

function siteCadastrarDaMensagem(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $servico = new FormularioService();
    try {
        $servico->cadastrarPessoa($igrejaId, (int) $args['id'], (int) AuthenticationManager::getCurrentUser()->getId());
    } catch (\InvalidArgumentException $erro) {
        return SlimUtils::renderErrorJSON($response, $erro->getMessage(), [], 400);
    }

    return SlimUtils::renderJSON($response, ['mensagem' => siteMensagemParaJson($servico->resposta($igrejaId, (int) $args['id']))]);
}

function siteExcluirMensagem(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    if (!(new FormularioService())->excluir($igrejaId, (int) $args['id'])) {
        return SlimUtils::renderErrorJSON($response, gettext('Mensagem não encontrada.'), [], 404);
    }

    return SlimUtils::renderSuccessJSON($response);
}

function siteVersoesDaPagina(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }

    return SlimUtils::renderJSON($response, ['versoes' => (new VersoesDaPagina())->lista($igrejaId, (int) $args['id'])]);
}

function siteVersaoDaPagina(Request $request, Response $response, array $args): Response
{
    $igrejaId = siteIgrejaDoEditor();
    if ($igrejaId === null) {
        return siteSemIgreja($response);
    }
    $versao = (new VersoesDaPagina())->versao($igrejaId, (int) $args['id'], (int) $args['versao']);
    if ($versao === null) {
        return SlimUtils::renderErrorJSON($response, gettext('Versão não encontrada.'), [], 404);
    }

    return SlimUtils::renderJSON($response, ['versao' => $versao]);
}
