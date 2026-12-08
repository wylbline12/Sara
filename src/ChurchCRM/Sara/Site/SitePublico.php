<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\LoggerUtils;

/**
 * Atende, na raiz do domínio, as páginas do site publicado da igreja. A raiz mostra a página
 * inicial a quem não entrou como equipe (a equipe continua indo ao painel); um endereço de uma
 * palavra que não é do sistema mostra a página com esse endereço; /blog, /pregacoes, /ao-vivo,
 * /sitemap.xml e /robots.txt têm respostas próprias. Sem site publicado, nada muda.
 */
final class SitePublico
{
    public static function atender(string $caminho, bool $raiz, ?string $arquivoDoSistema): bool
    {
        $slug = rtrim($caminho, '/');
        $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($metodo === 'POST' && $slug === 'formulario' && $arquivoDoSistema === null) {
            return self::receberFormulario();
        }
        if (!in_array($metodo, ['GET', 'HEAD'], true) || $arquivoDoSistema !== null) {
            return false;
        }
        $secao = preg_match('#^(blog|pregacoes)(?:/([a-z0-9]+(?:-[a-z0-9]+)*))?$#', $slug, $partes) === 1 ? $partes[1] : null;
        $arquivo = in_array($slug, ['sitemap.xml', 'robots.txt'], true);
        if (!$raiz && $secao === null && !$arquivo && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            return false;
        }
        $equipe = AuthenticationManager::validateUserSessionIsActive(false);
        if ($raiz && $equipe) {
            return false;
        }
        $visitante = !$equipe && !isset($_COOKIE[session_name()]);

        try {
            $servico = new SiteService();
            $igrejaId = $servico->igrejaDoDominio((string) ($_SERVER['HTTP_HOST'] ?? ''));
            $site = $servico->site($igrejaId);
            $igreja = $servico->igreja($igrejaId);
            if ($site === null || !$site->getPublicado() || $igreja === null) {
                return false;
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
            if ($pagina === null) {
                if ($raiz || $equipe) {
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
            $igrejaId = $servico->igrejaDoDominio((string) ($_SERVER['HTTP_HOST'] ?? ''));
            $site = $servico->site($igrejaId);
            $igreja = $servico->igreja($igrejaId);
            if ($site === null || !$site->getPublicado() || $igreja === null) {
                return false;
            }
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
    private static function semSessao(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        if (!headers_sent()) {
            header_remove('Set-Cookie');
        }
    }

    private static function enviar(string $html, bool $visitante = false): void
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
