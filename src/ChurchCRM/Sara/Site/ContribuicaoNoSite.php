<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Contribuicao;
use ChurchCRM\model\ChurchCRM\Igreja;
use ChurchCRM\model\ChurchCRM\InscricaoQuery;
use ChurchCRM\model\ChurchCRM\Site;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Contribuicao\FalhaNoPagamento;
use ChurchCRM\Sara\Contribuicao\PixCopiaECola;
use ChurchCRM\Sara\Contribuicao\Situacao;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Service\RateLimiter;
use ChurchCRM\Utils\CurrencyFormatter;
use ChurchCRM\Utils\LoggerUtils;

/**
 * Contribuição online pelo site, que funciona mesmo sem o site publicado:
 * /contribuir (formulário), /contribuir/{código} (pagamento e situação), /contribuir/{código}/situacao
 * (JSON para acompanhar), /contribuir/{código}/retorno (volta da InfinitePay) e
 * /contribuir/aviso/{provedor} (avisos dos provedores). O código de 25 caracteres é a chave de acesso
 * à contribuição; os avisos só fazem o SARA consultar o provedor.
 */
final class ContribuicaoNoSite
{
    private const PEDIDOS_POR_ENDERECO = 10;
    private const JANELA_DE_PEDIDOS = 600;

    public static function atender(string $slug, string $metodo): bool
    {
        try {
            if (preg_match('#^contribuir/aviso/(mercadopago|infinitepay)$#', $slug, $aviso) === 1) {
                return $metodo === 'POST' && self::aviso($aviso[1]);
            }
            if ($slug === 'contribuir') {
                return in_array($metodo, ['GET', 'HEAD', 'POST'], true) && self::formulario($metodo === 'POST');
            }
            if (preg_match('#^contribuir/([A-Za-z0-9]{25})(?:/(situacao|retorno))?$#', $slug, $partes) !== 1 || !in_array($metodo, ['GET', 'HEAD'], true)) {
                return false;
            }
            $servico = new ContribuicaoService();
            $contribuicao = $servico->porCodigo($partes[1]);
            $acao = $partes[2] ?? '';
            if ($contribuicao !== null && $acao === 'retorno') {
                $servico->avisoDaInfinitePay(['order_nsu' => $partes[1]] + array_filter($_GET, 'is_string'));
                header('Location: ' . SystemURLs::getRootPath() . '/contribuir/' . $partes[1], true, 303);

                return true;
            }
            if ($contribuicao !== null && $acao === 'situacao') {
                $servico->conferirSemFalhar($contribuicao, false);
                self::json(['status' => (string) $contribuicao->getStatus(), 'rotulo' => ContribuicaoService::nomeDoStatus((string) $contribuicao->getStatus())]);

                return true;
            }

            return self::pagamento($contribuicao);
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->error('Falha na contribuição pelo site: ' . $erro->getMessage(), ['caminho' => $slug]);

            return false;
        }
    }

    private static function formulario(bool $envio): bool
    {
        $servico = new SiteService();
        $igrejaId = $servico->igrejaDoDominio((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $pedida = (int) ($_GET['igreja'] ?? 0);
        if ($igrejaId === IgrejaContexto::SEDE && $pedida > 0) {
            $igrejaId = $pedida;
        }
        $igreja = $servico->igreja($igrejaId);
        if ($igreja === null) {
            return false;
        }
        $site = $servico->site($igrejaId) ?? SitePublico::siteProvisorio($igreja);
        $renderer = new SiteRenderer($servico);
        $contribuicoes = new ContribuicaoService();
        $meio = $contribuicoes->meioAtivo($igrejaId);
        $visitante = !AuthenticationManager::validateUserSessionIsActive(false) && !isset($_COOKIE[session_name()]);
        header('Cache-Control: no-store');
        $acao = SystemURLs::getRootPath() . '/contribuir' . ($igrejaId === $pedida ? '?igreja=' . $igrejaId : '');
        $fundos = $contribuicoes->fundos($meio);
        $tela = [
            'estado' => $meio === null || $fundos === [] ? 'fechada' : 'formulario',
            'acao' => $acao,
            'token' => FormularioService::token(),
            'fundos' => $fundos,
            'sugestoes' => [20, 50, 100, 200],
            'provedor' => $meio === null ? '' : (string) $meio->getProvedor(),
            'privacidade' => SystemURLs::getRootPath() . '/privacidade',
            'portal' => SystemURLs::getRootPath() . '/portal/contribuir',
            'minimo' => ContribuicaoService::VALOR_MINIMO,
            'maximo' => ContribuicaoService::VALOR_MAXIMO,
        ];
        if (!$envio || $meio === null) {
            SitePublico::enviar($renderer->contribuir($site, $igreja, $tela), $visitante);

            return true;
        }
        if ($visitante) {
            SitePublico::semSessao();
        }
        $dados = $_POST;
        $erro = null;
        $status = 400;
        if (FormularioService::pareceRobo($dados)) {
            $erro = gettext('Não deu para conferir o envio. Espere alguns segundos e tente de novo.');
        } elseif (!(new RateLimiter('site-contribuir.ip', self::PEDIDOS_POR_ENDERECO, self::JANELA_DE_PEDIDOS))->attempt(RateLimiter::clientIpKey())) {
            $erro = gettext('Muitos pedidos em pouco tempo. Tente de novo em alguns minutos.');
            $status = 429;
        } else {
            try {
                $contribuicao = $contribuicoes->iniciar($igrejaId, $dados, null, 'site', SiteRenderer::urlBase($site));
                header('Location: ' . SystemURLs::getRootPath() . '/contribuir/' . $contribuicao->getCodigo(), true, 303);

                return true;
            } catch (\InvalidArgumentException $invalido) {
                $erro = $invalido->getMessage();
            } catch (FalhaNoPagamento $falha) {
                LoggerUtils::getAppLogger()->warning('Provedor recusou a cobrança', ['igreja' => $igrejaId, 'erro' => $falha->getMessage()]);
                $erro = gettext('O serviço de pagamento não respondeu agora. Tente de novo em alguns minutos.');
                $status = 502;
            }
        }
        http_response_code($status);
        $valores = [];
        foreach (['nome', 'email', 'telefone', 'valor', 'fundo'] as $campo) {
            $valores[$campo] = is_string($dados[$campo] ?? null) ? mb_substr($dados[$campo], 0, 150) : '';
        }
        SitePublico::enviar($renderer->contribuir($site, $igreja, $tela + ['erro' => $erro, 'valores' => $valores]));

        return true;
    }

    private static function pagamento(?Contribuicao $contribuicao): bool
    {
        $servico = new SiteService();
        $igreja = $contribuicao === null ? null : $servico->igreja((int) $contribuicao->getIgrejaId());
        if ($contribuicao === null || $igreja === null) {
            $igreja = $servico->igreja($servico->igrejaDoDominio((string) ($_SERVER['HTTP_HOST'] ?? '')));
            if ($igreja === null) {
                return false;
            }
            http_response_code(404);
            SitePublico::enviar((new SiteRenderer($servico))->naoEncontrada($servico->site((int) $igreja->getId()) ?? SitePublico::siteProvisorio($igreja), $igreja));

            return true;
        }
        $contribuicoes = new ContribuicaoService();
        $contribuicoes->conferirSemFalhar($contribuicao, false);
        $site = $servico->site((int) $igreja->getId()) ?? SitePublico::siteProvisorio($igreja);
        $fundos = $contribuicoes->fundos(null);
        $meio = $contribuicoes->meio((int) $igreja->getId());
        $pix = (string) ($contribuicao->getPixCopiaCola() ?? '');
        $expira = $contribuicao->getExpiraEm();
        $codigo = (string) $contribuicao->getCodigo();
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        SitePublico::enviar((new SiteRenderer($servico))->contribuir($site, $igreja, [
            'estado' => 'pagamento',
            'c' => [
                'codigo' => $codigo,
                'nome' => (string) $contribuicao->getNome(),
                'valor' => CurrencyFormatter::format((string) $contribuicao->getValor()),
                'fundo' => $fundos[(int) $contribuicao->getFundoId()] ?? '',
                'status' => (string) $contribuicao->getStatus(),
                'rotulo' => ContribuicaoService::nomeDoStatus((string) $contribuicao->getStatus()),
                'provedor' => (string) $contribuicao->getProvedor(),
                'nomeDoProvedor' => ContribuicaoService::nomeDoProvedor((string) $contribuicao->getProvedor()),
                'pix' => $pix,
                'qr' => $pix !== '' ? PixCopiaECola::qrCode($pix) : '',
                'link' => (string) ($contribuicao->getLink() ?? ''),
                'comprovante' => (string) ($contribuicao->getComprovante() ?? ''),
                'expiraEm' => $expira === null ? '' : $expira->format('d/m/Y H:i'),
                'email' => (string) ($contribuicao->getEmail() ?? ''),
                'situacao' => SystemURLs::getRootPath() . '/contribuir/' . $codigo . '/situacao',
                'pendente' => $contribuicao->getStatus() === Situacao::PENDENTE,
                'paga' => $contribuicao->getStatus() === Situacao::PAGA,
                'ingresso' => ($inscricao = $contribuicao->getOrigem() === 'evento' ? InscricaoQuery::create()->findOneByContribuicaoId((int) $contribuicao->getId()) : null) !== null
                    ? SystemURLs::getRootPath() . '/ingresso/' . $inscricao->getCodigo()
                    : '',
            ],
            'agradecimento' => (string) ($meio?->getAgradecimento() ?? ''),
        ]), !AuthenticationManager::validateUserSessionIsActive(false) && !isset($_COOKIE[session_name()]));

        return true;
    }

    /** Avisos dos provedores: sempre respondem rápido; a confirmação vem da consulta ao provedor. */
    private static function aviso(string $provedor): bool
    {
        $servico = new ContribuicaoService();
        $corpo = json_decode((string) file_get_contents('php://input'), true);
        $corpo = is_array($corpo) ? $corpo : [];
        if ($provedor === 'mercadopago') {
            $dataId = self::parametroComPonto('data.id') ?? (string) ($corpo['data']['id'] ?? '');
            $status = $servico->avisoDoMercadoPago(
                mb_strtolower($dataId),
                (string) ($_SERVER['HTTP_X_SIGNATURE'] ?? ''),
                (string) ($_SERVER['HTTP_X_REQUEST_ID'] ?? '')
            );
        } else {
            $servico->avisoDaInfinitePay(array_filter($corpo, 'is_string'));
            $status = 200;
        }
        http_response_code($status);
        self::json(['ok' => $status === 200]);

        return true;
    }

    /** O PHP troca o ponto por sublinhado nos nomes de $_GET; o Mercado Pago manda "data.id". */
    private static function parametroComPonto(string $nome): ?string
    {
        foreach (explode('&', (string) ($_SERVER['QUERY_STRING'] ?? '')) as $par) {
            [$chave, $valor] = array_pad(explode('=', $par, 2), 2, '');
            if (urldecode($chave) === $nome) {
                return urldecode($valor);
            }
        }

        return null;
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
