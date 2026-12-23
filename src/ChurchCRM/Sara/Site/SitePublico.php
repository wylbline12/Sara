<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\model\ChurchCRM\Site;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Pesquisa\QuestionarioService;
use ChurchCRM\Sara\Revisao\FichaNoSite;
use ChurchCRM\Sara\Venda\Fornecedor;
use ChurchCRM\Sara\Venda\SiteDoProduto;
use ChurchCRM\Utils\LoggerUtils;

/**
 * Atende, na raiz do domínio, as páginas do site publicado da igreja. A raiz sempre mostra a página
 * inicial, para visitantes e para a equipe, com o link de entrada (/login) ou do painel (/painel);
 * enquanto a igreja não publicou a própria página inicial, mostra a página completa de InicioDaIgreja,
 * cujos formulários também funcionam sem o site publicado. No endereço do site
 * de divulgação do Emauz só o site do produto responde, nunca o da igreja. Um endereço de uma
 * palavra que não é do sistema mostra a página com esse endereço; /blog, /pregacoes, /ao-vivo,
 * /sitemap.xml e /robots.txt têm respostas próprias. Sem site publicado, nada muda, exceto os
 * questionários (/questionario/endereço), a contribuição online (/contribuir), a inscrição em eventos
 * (/inscricao, /ingresso), a ficha e a inscrição da Revisão de Vidas (/revisao/ficha, /revisao/inscricao), os formulários
 * e a política de privacidade, que funcionam sem o site.
 */
final class SitePublico
{
    /** Aviso do Mercado Pago sobre uma mensalidade de cliente (assinatura ou cobrança do mês). */
    private static function avisoDeAssinatura(): bool
    {
        $corpo = json_decode((string) file_get_contents('php://input'), true);
        $corpo = is_array($corpo) ? $corpo : [];
        $dataId = '';
        foreach (explode('&', (string) ($_SERVER['QUERY_STRING'] ?? '')) as $par) {
            [$chave, $valor] = array_pad(explode('=', $par, 2), 2, '');
            if (urldecode($chave) === 'data.id') {
                $dataId = urldecode($valor);
            }
        }
        $dataId = $dataId !== '' ? $dataId : (string) ($corpo['data']['id'] ?? '');
        $tipo = (string) ($corpo['type'] ?? $_GET['type'] ?? '');
        $status = (new \ChurchCRM\Sara\Venda\AssinaturaService())->avisar(
            $tipo,
            $dataId,
            (string) ($_SERVER['HTTP_X_SIGNATURE'] ?? ''),
            (string) ($_SERVER['HTTP_X_REQUEST_ID'] ?? '')
        );
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode(['ok' => $status === 200]);

        return true;
    }

    public static function atender(string $caminho, bool $raiz, ?string $arquivoDoSistema): bool
    {
        $slug = rtrim($caminho, '/');
        $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $doProduto = $arquivoDoSistema === null && SiteDoProduto::atende((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($doProduto && SiteDoProduto::atender($slug, $raiz, $metodo)) {
            return true;
        }
        if ($arquivoDoSistema === null && ($slug === 'contribuir' || str_starts_with($slug, 'contribuir/'))) {
            return ContribuicaoNoSite::atender($slug, $metodo);
        }
        if ($arquivoDoSistema === null && $slug === 'assinaturas/aviso' && Fornecedor::ativo()) {
            return $metodo === 'POST' && self::avisoDeAssinatura();
        }
        if ($arquivoDoSistema === null && (str_starts_with($slug, 'inscricao/') || str_starts_with($slug, 'ingresso/'))) {
            return InscricaoNoSite::atender($slug, $metodo);
        }
        if ($arquivoDoSistema === null && (str_starts_with($slug, 'revisao/ficha/') || str_starts_with($slug, 'revisao/inscricao/'))) {
            return FichaNoSite::atender($slug, $metodo);
        }
        if ($metodo === 'POST' && $slug === 'formulario' && $arquivoDoSistema === null) {
            return self::receberFormulario();
        }
        if ($arquivoDoSistema === null && in_array($metodo, ['GET', 'HEAD', 'POST'], true)
            && preg_match('#^questionario/([a-z0-9]+(?:-[a-z0-9]+)*)$#', $slug, $questionario) === 1) {
            return self::atenderQuestionario($questionario[1], $metodo === 'POST');
        }
        // No endereço do produto o site da igreja não responde: os dois nunca se misturam.
        if ($doProduto || !in_array($metodo, ['GET', 'HEAD'], true) || $arquivoDoSistema !== null) {
            return false;
        }
        $secao = preg_match('#^(blog|pregacoes)(?:/([a-z0-9]+(?:-[a-z0-9]+)*))?$#', $slug, $partes) === 1 ? $partes[1] : null;
        $arquivo = in_array($slug, ['sitemap.xml', 'robots.txt'], true);
        if (!$raiz && $secao === null && !$arquivo && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            return false;
        }
        $equipe = AuthenticationManager::validateUserSessionIsActive(false);
        $visitante = !$equipe && !isset($_COOKIE[session_name()]);

        try {
            $servico = new SiteService();
            $igrejaId = IgrejaContexto::id();
            $site = $servico->site($igrejaId);
            $igreja = $servico->igreja($igrejaId);
            if ($igreja !== null && $slug === 'privacidade' && ($site === null || !$site->getPublicado())) {
                self::enviar((new SiteRenderer($servico))->privacidade($site ?? self::siteProvisorio($igreja), $igreja), $visitante);

                return true;
            }
            if ($igreja === null) {
                return false;
            }
            if ($site === null || !$site->getPublicado()) {
                if (!$raiz) {
                    return false;
                }
                self::enviar((new SiteRenderer($servico))->inicio($site ?? self::siteProvisorio($igreja), $igreja), $visitante);

                return true;
            }
            $chave = $visitante && !$arquivo && $slug !== 'busca' ? CacheDoSite::chave('/' . $slug, $_GET) : null;
            if ($chave !== null && ($guardada = CacheDoSite::ler($igrejaId, $chave)) !== null) {
                header('X-Cache: HIT');
                self::enviar($guardada, $visitante);

                return true;
            }
            $enviar = static function (string $html) use ($igrejaId, $chave, $visitante): void {
                if ($chave !== null && http_response_code() === 200) {
                    CacheDoSite::guardar($igrejaId, $chave, $html);
                }
                self::enviar($html, $visitante);
            };
            if ($arquivo) {
                if ($visitante) {
                    self::semSessao();
                }
                header('X-Content-Type-Options: nosniff');
                if ($slug === 'robots.txt') {
                    header('Content-Type: text/plain; charset=utf-8');
                    echo MapaDoSite::robots($site);
                } else {
                    header('Content-Type: application/xml; charset=utf-8');
                    echo (new MapaDoSite($servico))->xml($site, $igrejaId);
                }

                return true;
            }
            $renderer = new SiteRenderer($servico);
            if ($slug === 'busca') {
                self::enviar($renderer->busca($site, $igreja, is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), $visitante);

                return true;
            }
            if ($secao !== null || $slug === 'ao-vivo') {
                $item = $partes[2] ?? '';
                $numero = max(1, (int) ($_GET['p'] ?? 1));
                $html = match (true) {
                    $slug === 'ao-vivo' => $renderer->aoVivo($site, $igreja),
                    $secao === 'blog' && $item === '' => $renderer->blog($site, $igreja, $numero),
                    $secao === 'blog' => ($post = $servico->postPublicado($igrejaId, $item)) === null ? null : $renderer->post($site, $igreja, $post),
                    $item === '' => $renderer->pregacoes($site, $igreja, $numero, trim((string) ($_GET['serie'] ?? ''))),
                    default => ($sermao = (new SermaoService())->publicada($igrejaId, $item)) === null ? null : $renderer->pregacao($site, $igreja, $sermao),
                };
                if ($html === null) {
                    http_response_code(404);
                    $html = $renderer->naoEncontrada($site, $igreja);
                }
                $enviar($html);

                return true;
            }
            $pagina = $servico->paginaPublicada($igrejaId, $raiz ? '' : $slug);
            if ($pagina === null && $slug === 'privacidade') {
                $enviar($renderer->privacidade($site, $igreja));

                return true;
            }
            if ($pagina === null && $raiz) {
                self::enviar($renderer->inicio($site, $igreja), $visitante);

                return true;
            }
            if ($pagina === null) {
                if ($equipe) {
                    return false;
                }
                http_response_code(404);
                self::enviar($renderer->naoEncontrada($site, $igreja), $visitante);

                return true;
            }
            if (!$raiz && $pagina->getInicial()) {
                header('Location: ' . $servico->urlDa($pagina), true, 301);

                return true;
            }
            $enviar($renderer->pagina($site, $igreja, $pagina));

            return true;
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->error('Falha ao montar a página do site: ' . $erro->getMessage(), ['caminho' => $caminho]);

            return false;
        }
    }

    /**
     * Envio de um formulário do site. Com JavaScript a resposta é JSON; sem ele, uma página curta
     * com o resultado. Envio que parece de robô recebe a mesma resposta de sucesso e não é gravado.
     */
    private static function receberFormulario(): bool
    {
        try {
            $servico = new SiteService();
            $igrejaId = IgrejaContexto::id();
            $site = $servico->site($igrejaId);
            $igreja = $servico->igreja($igrejaId);
            if ($igreja === null) {
                return false;
            }
            $site ??= self::siteProvisorio($igreja);
            if (!isset($_COOKIE[session_name()])) {
                self::semSessao();
            }
            $dados = $_POST;
            $voltar = self::paginaDeOrigem();
            $erro = null;
            $status = 200;
            if (!FormularioService::pareceRobo($dados)) {
                if (!FormularioService::dentroDoLimite()) {
                    $erro = gettext('Muitos envios em pouco tempo. Tente de novo em alguns minutos.');
                    $status = 429;
                } else {
                    try {
                        (new FormularioService())->receber($igrejaId, (string) ($dados['formulario'] ?? ''), $dados, $voltar);
                    } catch (\InvalidArgumentException $invalido) {
                        $erro = $invalido->getMessage();
                        $status = 400;
                    }
                }
            }
            http_response_code($status);
            if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => $erro === null, 'mensagem' => $erro ?? gettext('Obrigado! A equipe da igreja recebeu a sua mensagem.')], JSON_UNESCAPED_UNICODE);

                return true;
            }
            self::enviar((new SiteRenderer($servico))->formularioEnviado($site, $igreja, $erro, $voltar));

            return true;
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->error('Falha ao receber formulário do site: ' . $erro->getMessage());
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo gettext('Não foi possível enviar agora. Tente de novo mais tarde.');

            return true;
        }
    }

    /**
     * Questionário da igreja: mostra (GET) ou recebe as respostas (POST). Funciona mesmo sem o
     * site publicado. Uma congregação sem domínio próprio é indicada por ?igreja= no endereço.
     * Envio que parece de robô recebe a mesma resposta de sucesso e não é gravado.
     */
    private static function atenderQuestionario(string $slug, bool $envio): bool
    {
        try {
            $servico = new SiteService();
            $igrejaId = IgrejaContexto::id();
            $pedida = (int) ($_GET['igreja'] ?? 0);
            if ($igrejaId === IgrejaContexto::SEDE && $pedida > 0) {
                $igrejaId = $pedida;
            }
            $igreja = $servico->igreja($igrejaId);
            if ($igreja === null) {
                return false;
            }
            $site = $servico->site($igrejaId) ?? self::siteProvisorio($igreja);
            $equipe = AuthenticationManager::validateUserSessionIsActive(false);
            $visitante = !$equipe && !isset($_COOKIE[session_name()]);
            $renderer = new SiteRenderer($servico);
            $questionarios = new QuestionarioService();
            $questionario = $questionarios->publico($igrejaId, $slug);
            if ($questionario === null) {
                http_response_code(404);
                self::enviar($renderer->naoEncontrada($site, $igreja), $visitante);

                return true;
            }
            $acao = SystemURLs::getRootPath() . '/questionario/' . $slug . ($igrejaId === $pedida ? '?igreja=' . $igrejaId : '');
            header('Cache-Control: no-store');
            if (!$envio) {
                self::enviar($renderer->questionario($site, $igreja, $questionario, $acao), $visitante);

                return true;
            }
            if ($visitante) {
                self::semSessao();
            }
            $dados = $_POST;
            $erro = null;
            $status = 200;
            if (!FormularioService::pareceRobo($dados)) {
                if (!QuestionarioService::dentroDoLimite()) {
                    $erro = gettext('Muitos envios em pouco tempo. Tente de novo em alguns minutos.');
                    $status = 429;
                } else {
                    try {
                        $questionarios->receber($questionario, $dados);
                    } catch (\InvalidArgumentException $invalido) {
                        $erro = $invalido->getMessage();
                        $status = 400;
                    }
                }
            }
            http_response_code($status);
            if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
                header('Content-Type: application/json; charset=utf-8');
                $agradecimento = (string) ($questionario->getAgradecimento() ?? '');
                echo json_encode(['ok' => $erro === null, 'mensagem' => $erro ?? ($agradecimento !== '' ? $agradecimento : gettext('Obrigado! Suas respostas foram enviadas.'))], JSON_UNESCAPED_UNICODE);

                return true;
            }
            $quem = [];
            foreach (['nome', 'email', 'telefone'] as $campo) {
                $quem[$campo] = is_string($dados[$campo] ?? null) ? mb_substr($dados[$campo], 0, 150) : '';
            }
            self::enviar($renderer->questionario(
                $site,
                $igreja,
                $questionario,
                $acao,
                $erro,
                $erro === null,
                is_array($dados['r'] ?? null) ? $dados['r'] : [],
                $quem
            ));

            return true;
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->error('Falha ao atender questionário: ' . $erro->getMessage(), ['endereco' => $slug]);

            return false;
        }
    }

    /** Aparência padrão para quando a igreja ainda não montou o site. */
    public static function siteProvisorio(Igreja $igreja): Site
    {
        return (new Site())
            ->setIgrejaId((int) $igreja->getId())
            ->setTitulo((string) $igreja->getNome())
            ->setPublicado(false);
    }

    /** O caminho da página que enviou o formulário, se veio deste mesmo site; senão, a raiz. */
    private static function paginaDeOrigem(): string
    {
        $origem = parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''));
        $raiz = SystemURLs::getRootPath() . '/';
        if (!is_array($origem) || strtolower((string) ($origem['host'] ?? '')) !== strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0])) {
            return $raiz;
        }
        $caminho = (string) ($origem['path'] ?? '/');

        return preg_match('#^/(?!/)[A-Za-z0-9/_.-]*$#', $caminho) === 1 ? $caminho : $raiz;
    }

    /**
     * Quem chega sem cookie de sessão é visitante: o site não precisa de sessão, então ela não é
     * criada no navegador (nada de cookie para aviso de LGPD) e a página pode vir do cache.
     */
    public static function semSessao(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        if (!headers_sent()) {
            header_remove('Set-Cookie');
        }
    }

    public static function enviar(string $html, bool $visitante = false): void
    {
        if ($visitante) {
            self::semSessao();
        }
        header('Content-Type: text/html; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        echo $html;
    }
}
