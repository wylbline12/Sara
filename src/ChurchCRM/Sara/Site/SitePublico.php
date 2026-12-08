<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\Utils\LoggerUtils;

/**
 * Atende, na raiz do domínio, as páginas do site publicado da igreja. A raiz mostra a página
 * inicial a quem não entrou como equipe (a equipe continua indo ao painel); um endereço de uma
 * palavra que não é do sistema mostra a página com esse endereço. Sem site publicado, nada muda.
 */
final class SitePublico
{
    public static function atender(string $caminho, bool $raiz, ?string $arquivoDoSistema): bool
    {
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true) || $arquivoDoSistema !== null) {
            return false;
        }
        $slug = rtrim($caminho, '/');
        if (!$raiz && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            return false;
        }
        $equipe = AuthenticationManager::validateUserSessionIsActive(false);
        if ($raiz && $equipe) {
            return false;
        }

        try {
            $servico = new SiteService();
            $igrejaId = $servico->igrejaDoDominio((string) ($_SERVER['HTTP_HOST'] ?? ''));
            $site = $servico->site($igrejaId);
            $igreja = $servico->igreja($igrejaId);
            if ($site === null || !$site->getPublicado() || $igreja === null) {
                return false;
            }
            $pagina = $servico->paginaPublicada($igrejaId, $raiz ? '' : $slug);
            if ($pagina === null) {
                if ($raiz || $equipe) {
                    return false;
                }
                http_response_code(404);
                self::enviar((new SiteRenderer($servico))->naoEncontrada($site, $igreja));

                return true;
            }
            if (!$raiz && $pagina->getInicial()) {
                header('Location: ' . $servico->urlDa($pagina), true, 301);

                return true;
            }
            self::enviar((new SiteRenderer($servico))->pagina($site, $igreja, $pagina));

            return true;
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->error('Falha ao montar a página do site: ' . $erro->getMessage(), ['caminho' => $caminho]);

            return false;
        }
    }

    private static function enviar(string $html): void
    {
        header('Content-Type: text/html; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        echo $html;
    }
}
