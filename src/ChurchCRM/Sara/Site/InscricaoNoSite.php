<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Inscricao;
use ChurchCRM\model\ChurchCRM\InscricaoDoEventoQuery;
use ChurchCRM\model\ChurchCRM\LoteDeInscricaoQuery;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Contribuicao\FalhaNoPagamento;
use ChurchCRM\Sara\Contribuicao\PixCopiaECola;
use ChurchCRM\Sara\Eventos\InscricaoService;
use ChurchCRM\Service\RateLimiter;
use ChurchCRM\Utils\LoggerUtils;

/**
 * Inscrição em evento pelo site, que funciona mesmo sem o site publicado: /inscricao/{evento}
 * (formulário) e /ingresso/{código} (situação, pagamento e QR Code para o check-in), com
 * /ingresso/{código}/situacao em JSON para a página se atualizar quando o pagamento entra.
 */
final class InscricaoNoSite
{
    private const PEDIDOS_POR_ENDERECO = 10;
    private const JANELA_DE_PEDIDOS = 600;

    public static function atender(string $slug, string $metodo): bool
    {
        try {
            if (preg_match('#^inscricao/([0-9]{1,9})$#', $slug, $partes) === 1 && in_array($metodo, ['GET', 'HEAD', 'POST'], true)) {
                return self::formulario((int) $partes[1], $metodo === 'POST');
            }
            if (preg_match('#^ingresso/([A-Za-z0-9]{25})(/situacao)?$#', $slug, $partes) === 1 && in_array($metodo, ['GET', 'HEAD'], true)) {
                $servico = new InscricaoService();
                $inscricao = $servico->porCodigo($partes[1]);
                if ($inscricao !== null && $inscricao->getStatus() === InscricaoService::PENDENTE && ($pagamento = $servico->pagamento($inscricao)) !== null) {
                    (new ContribuicaoService())->conferirSemFalhar($pagamento, false);
                    $inscricao->reload();
                }
                if (($partes[2] ?? '') !== '') {
                    self::json(['status' => (string) $inscricao?->getStatus()]);

                    return true;
                }

                return self::ingresso($inscricao);
            }

            return false;
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->error('Falha na inscrição pelo site: ' . $erro->getMessage(), ['caminho' => $slug]);

            return false;
        }
    }

    private static function formulario(int $eventoId, bool $envio): bool
    {
        $sites = new SiteService();
        $servico = new InscricaoService();
        $config = InscricaoDoEventoQuery::create()->findOneByEventoId($eventoId);
        $evento = $config === null ? null : $servico->evento((int) $config->getIgrejaId(), $eventoId);
        $igreja = $sites->igreja($evento !== null ? (int) $evento->getIgrejaId() : $sites->igrejaDoDominio((string) ($_SERVER['HTTP_HOST'] ?? '')));
        if ($igreja === null) {
            return false;
        }
        $site = $sites->site((int) $igreja->getId()) ?? SitePublico::siteProvisorio($igreja);
        $renderer = new SiteRenderer($sites);
        $visitante = !AuthenticationManager::validateUserSessionIsActive(false) && !isset($_COOKIE[session_name()]);
        if ($evento === null || $config === null) {
            http_response_code(404);
            SitePublico::enviar($renderer->naoEncontrada($site, $igreja), $visitante);

            return true;
        }
        header('Cache-Control: no-store');
        $erro = null;
        $valores = [];
        if ($envio) {
            if ($visitante) {
                SitePublico::semSessao();
            }
            $dados = $_POST;
            http_response_code(400);
            if (FormularioService::pareceRobo($dados)) {
                $erro = gettext('Não deu para conferir o envio. Espere alguns segundos e tente de novo.');
            } elseif (!(new RateLimiter('site-inscricao.ip', self::PEDIDOS_POR_ENDERECO, self::JANELA_DE_PEDIDOS))->attempt(RateLimiter::clientIpKey())) {
                $erro = gettext('Muitos pedidos em pouco tempo. Tente de novo em alguns minutos.');
                http_response_code(429);
            } else {
                try {
                    $inscricao = $servico->inscrever($config, $evento, $dados, null, SiteRenderer::urlBase($site));
                    http_response_code(303);
                    header('Location: ' . SystemURLs::getRootPath() . '/ingresso/' . $inscricao->getCodigo());

                    return true;
                } catch (\InvalidArgumentException $invalido) {
                    $erro = $invalido->getMessage();
                } catch (FalhaNoPagamento $falha) {
                    LoggerUtils::getAppLogger()->warning('Provedor recusou a cobrança da inscrição', ['evento' => $eventoId, 'erro' => $falha->getMessage()]);
                    $erro = gettext('O serviço de pagamento não respondeu agora. Tente de novo em alguns minutos.');
                    http_response_code(502);
                }
            }
            foreach (['nome', 'email', 'telefone', 'lote', 'cupom'] as $campo) {
                $valores[$campo] = is_string($dados[$campo] ?? null) ? mb_substr($dados[$campo], 0, 150) : '';
            }
        }
        $lotes = [];
        foreach ($servico->lotesDisponiveis($config) as $disponivel) {
            $lote = $disponivel['lote'];
            $ate = $lote->getAte();
            $lotes[] = [
                'id' => (int) $lote->getId(),
                'nome' => (string) $lote->getNome(),
                'preco' => InscricaoService::preco((float) $lote->getValor()),
                'ate' => $ate === null ? '' : $ate->format('d/m'),
                'restantes' => $disponivel['restantes'],
            ];
        }
        $temCupom = $servico->cupons($config) !== [];
        $encerra = InscricaoService::encerraEm($config, $evento);
        SitePublico::enviar($renderer->inscricao($site, $igreja, [
            'estado' => 'formulario',
            'evento' => ConteudoDoSite::evento($evento),
            'descricao' => (string) ($config->getDescricao() ?? ''),
            'fechada' => $servico->motivoDeFechada($config, $evento),
            'acao' => SystemURLs::getRootPath() . '/inscricao/' . $eventoId,
            'token' => FormularioService::token(),
            'lotes' => $lotes,
            'temCupom' => $temCupom,
            'vagas' => $servico->vagasRestantes($config),
            'encerra' => $encerra === null ? '' : ConteudoDoSite::dataPorExtenso($encerra),
            'privacidade' => SystemURLs::getRootPath() . '/privacidade',
            'erro' => $erro,
            'valores' => $valores,
        ]), $envio ? false : $visitante);

        return true;
    }

    private static function ingresso(?Inscricao $inscricao): bool
    {
        $sites = new SiteService();
        $servico = new InscricaoService();
        $config = $inscricao === null ? null : InscricaoDoEventoQuery::create()->findPk((int) $inscricao->getInscricaoId());
        $evento = $config === null ? null : $servico->evento((int) $config->getIgrejaId(), (int) $config->getEventoId());
        $igreja = $sites->igreja($evento !== null ? (int) $evento->getIgrejaId() : $sites->igrejaDoDominio((string) ($_SERVER['HTTP_HOST'] ?? '')));
        if ($igreja === null) {
            return false;
        }
        $site = $sites->site((int) $igreja->getId()) ?? SitePublico::siteProvisorio($igreja);
        $renderer = new SiteRenderer($sites);
        $visitante = !AuthenticationManager::validateUserSessionIsActive(false) && !isset($_COOKIE[session_name()]);
        if ($inscricao === null || $evento === null || $config === null) {
            http_response_code(404);
            SitePublico::enviar($renderer->naoEncontrada($site, $igreja), $visitante);

            return true;
        }
        $codigo = (string) $inscricao->getCodigo();
        $pagamento = $servico->pagamento($inscricao);
        $lote = LoteDeInscricaoQuery::create()->findPk((int) $inscricao->getLoteId());
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        SitePublico::enviar($renderer->inscricao($site, $igreja, [
            'estado' => 'ingresso',
            'evento' => ConteudoDoSite::evento($evento),
            'i' => [
                'codigo' => $codigo,
                'nome' => (string) $inscricao->getNome(),
                'lote' => (string) $lote?->getNome(),
                'valor' => InscricaoService::preco((float) $inscricao->getValor()),
                'status' => (string) $inscricao->getStatus(),
                'rotulo' => InscricaoService::nomeDoStatus((string) $inscricao->getStatus()),
                'qr' => $inscricao->getStatus() === InscricaoService::CONFIRMADA ? PixCopiaECola::qrCode(SystemURLs::getURL() . '/v2/eventos/checkin/' . $codigo) : '',
                'checkin' => $inscricao->getCheckinEm()?->format('d/m/Y H:i') ?? '',
                'pagar' => $pagamento !== null && $inscricao->getStatus() === InscricaoService::PENDENTE ? SystemURLs::getRootPath() . '/contribuir/' . $pagamento->getCodigo() : '',
                'situacao' => SystemURLs::getRootPath() . '/ingresso/' . $codigo . '/situacao',
            ],
            'instrucoes' => (string) ($config->getInstrucoes() ?? ''),
        ]), $visitante);

        return true;
    }

    /** @param array<string, mixed> $dados */
    private static function json(array $dados): void
    {
        if (!isset($_COOKIE[session_name()])) {
            SitePublico::semSessao();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    }
}
