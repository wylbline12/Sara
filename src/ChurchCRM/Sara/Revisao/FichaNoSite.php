<?php

namespace ChurchCRM\Sara\Revisao;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Sara\Contribuicao\FalhaNoPagamento;
use ChurchCRM\Sara\Contribuicao\PixCopiaECola;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use ChurchCRM\Sara\Site\FormularioService;
use ChurchCRM\Sara\Site\SitePublico;
use ChurchCRM\Sara\Site\SiteRenderer;
use ChurchCRM\Sara\Site\SiteService;
use ChurchCRM\Service\RateLimiter;
use ChurchCRM\Utils\LoggerUtils;

/**
 * A ficha de inscrição da Revisão de Vidas: no link que o líder envia (/revisao/ficha/{código}) e no
 * link aberto da Revisão (/revisao/inscricao/{id}), em que a própria pessoa se inscreve.
 * Funciona mesmo sem o site publicado, e o código é a única chave: quem tem o link preenche.
 */
final class FichaNoSite
{
    private const ENVIOS_POR_ENDERECO = 10;
    private const JANELA_DE_ENVIOS = 600;
    private const CAMPOS = ['nascimento', 'telefone', 'email', 'emergenciaNome', 'emergenciaTelefone', 'emergenciaParentesco', 'saude', 'alergias', 'medicamentos', 'alimentacao', 'camiseta', 'observacoes'];

    public static function atender(string $slug, string $metodo): bool
    {
        if (preg_match('#^revisao/inscricao/([0-9]{1,9})$#', $slug, $partes) === 1 && in_array($metodo, ['GET', 'HEAD', 'POST'], true)) {
            try {
                return self::inscricao((int) $partes[1], $metodo === 'POST');
            } catch (\Throwable $erro) {
                LoggerUtils::getAppLogger()->error('Falha na inscrição da Revisão de Vidas: ' . $erro->getMessage());

                return false;
            }
        }
        if (preg_match('#^revisao/inscricao/([0-9]{1,9})$#', $slug, $partes) === 1 && in_array($metodo, ['GET', 'HEAD', 'POST'], true)) {
            try {
                return self::inscricao((int) $partes[1], $metodo === 'POST');
            } catch (\Throwable $erro) {
                LoggerUtils::getAppLogger()->error('Falha na inscrição da Revisão de Vidas: ' . $erro->getMessage());

                return false;
            }
        }
        if (preg_match('#^revisao/ficha/([A-Za-z0-9]{25})(/pagar)?$#', $slug, $partes) !== 1 || !in_array($metodo, ['GET', 'HEAD', 'POST'], true)) {
            return false;
        }
        $pagar = ($partes[2] ?? '') !== '';
        if ($pagar && $metodo !== 'POST') {
            return false;
        }
        try {
            return self::ficha($partes[1], $metodo === 'POST', $pagar);
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->error('Falha na ficha da Revisão de Vidas: ' . $erro->getMessage());

            return false;
        }
    }

    /** O link aberto da Revisão: quem quer ir se inscreve e preenche a ficha de uma vez. */
    private static function inscricao(int $revisaoId, bool $envio): bool
    {
        $sites = new SiteService();
        $igreja = $sites->igreja(IgrejaContexto::id());
        if ($igreja === null) {
            return false;
        }
        $site = $sites->site((int) $igreja->getId()) ?? SitePublico::siteProvisorio($igreja);
        $renderer = new SiteRenderer($sites);
        $visitante = !AuthenticationManager::validateUserSessionIsActive(false) && !isset($_COOKIE[session_name()]);
        $revisao = new RevisaoDeVidasService();
        $evento = EscopoDeRede::semFiltro(fn () => $revisao->evento($revisaoId));
        if ($evento === null) {
            http_response_code(404);
            SitePublico::enviar($renderer->naoEncontrada($site, $igreja), $visitante);

            return true;
        }
        header('Cache-Control: no-store');
        $hoje = (new \DateTimeImmutable())->format('Y-m-d');
        $inscricoes = new InscricaoPeloLinkService($revisao);
        $erro = null;
        $valores = array_fill_keys([...self::CAMPOS, 'nome', 'celular', 'convidou'], '');
        if ($envio) {
            if ($visitante) {
                SitePublico::semSessao();
            }
            $dados = $_POST;
            http_response_code(400);
            if (FormularioService::pareceRobo($dados)) {
                $erro = gettext('Não deu para conferir o envio. Espere alguns segundos e tente de novo.');
            } elseif (!(new RateLimiter('revisao-ficha.ip', self::ENVIOS_POR_ENDERECO, self::JANELA_DE_ENVIOS))->attempt(RateLimiter::clientIpKey())) {
                $erro = gettext('Muitos envios em pouco tempo. Tente de novo em alguns minutos.');
                http_response_code(429);
            } else {
                try {
                    $ficha = $inscricoes->inscrever($evento, $dados, $hoje);
                    http_response_code(303);
                    header('Location: ' . SystemURLs::getRootPath() . '/revisao/ficha/' . $ficha->getCodigo() . '?recebida=1');

                    return true;
                } catch (\InvalidArgumentException $invalido) {
                    $erro = $invalido->getMessage();
                }
            }
            foreach ($valores as $campo => $_) {
                $valores[$campo] = is_string($dados[$campo] ?? null) ? mb_substr($dados[$campo], 0, 2000) : '';
            }
        }
        SitePublico::enviar($renderer->fichaDaRevisao($site, $igreja, [
            'aberta' => true,
            'revisao' => (string) $evento->getNome(),
            'quando' => sprintf(gettext('De %s a %s'), $evento->getInicio('d/m/Y'), $evento->getFim('d/m/Y')),
            'local' => (string) ($evento->getLocal() ?? ''),
            'valor' => $evento->getValor() !== null && (float) $evento->getValor() > 0 ? PagamentoDaRevisaoService::reais((float) $evento->getValor()) : '',
            'ate' => $evento->getInscricoesAte() !== null ? $evento->getInscricoesAte('d/m/Y') : '',
            'nome' => '',
            'acao' => SystemURLs::getRootPath() . '/revisao/inscricao/' . $revisaoId,
            'token' => FormularioService::token(),
            'privacidade' => SystemURLs::getRootPath() . '/privacidade',
            'camisetas' => FichaDaRevisaoService::CAMISETAS,
            'fechada' => $inscricoes->motivoDeFechadaDa($evento, $hoje),
            'enviada' => false,
            'jaPreenchida' => false,
            'pagamento' => null,
            'qr' => '',
            'pagar' => null,
            'erro' => $erro,
            'valores' => $valores,
        ]), $envio ? false : $visitante);

        return true;
    }

    private static function ficha(string $codigo, bool $envio, bool $pagar): bool
    {
        $sites = new SiteService();
        $igreja = $sites->igreja(IgrejaContexto::id());
        if ($igreja === null) {
            return false;
        }
        $site = $sites->site((int) $igreja->getId()) ?? SitePublico::siteProvisorio($igreja);
        $renderer = new SiteRenderer($sites);
        $visitante = !AuthenticationManager::validateUserSessionIsActive(false) && !isset($_COOKIE[session_name()]);
        $fichas = new FichaDaRevisaoService();
        $revisao = new RevisaoDeVidasService();
        $ficha = $fichas->porCodigo($codigo);
        $candidato = $ficha === null ? null : $revisao->candidato((int) $ficha->getCandidatoId());
        $evento = $candidato === null ? null : $revisao->evento((int) $candidato->getRevisaoId());
        if ($ficha === null || $candidato === null || $evento === null) {
            http_response_code(404);
            SitePublico::enviar($renderer->naoEncontrada($site, $igreja), $visitante);

            return true;
        }
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        $fechada = $evento->getEncerrado() || $candidato->getDesistiu();
        $erro = null;
        $erroNoPagamento = null;
        $enviada = false;
        $pagamentos = new PagamentoDaRevisaoService($revisao);
        // Uma ficha já enviada não volta preenchida: quem abre o link de novo não vê os dados de saúde.
        $valores = array_fill_keys(self::CAMPOS, '');
        if ($pagar && !$fechada) {
            if ($visitante) {
                SitePublico::semSessao();
            }
            http_response_code(400);
            if (FormularioService::pareceRobo($_POST)) {
                $erroNoPagamento = gettext('Não deu para conferir o envio. Espere alguns segundos e tente de novo.');
            } elseif (!(new RateLimiter('revisao-ficha.ip', self::ENVIOS_POR_ENDERECO, self::JANELA_DE_ENVIOS))->attempt(RateLimiter::clientIpKey())) {
                $erroNoPagamento = gettext('Muitos envios em pouco tempo. Tente de novo em alguns minutos.');
                http_response_code(429);
            } else {
                try {
                    $cobranca = $pagamentos->abrir($candidato, $evento, $_POST['valor'] ?? '', SiteRenderer::urlBase($site));
                    http_response_code(303);
                    header('Location: ' . SystemURLs::getRootPath() . '/contribuir/' . $cobranca->getCodigo());

                    return true;
                } catch (\InvalidArgumentException $invalido) {
                    $erroNoPagamento = $invalido->getMessage();
                } catch (FalhaNoPagamento $falha) {
                    LoggerUtils::getAppLogger()->warning('Provedor recusou a cobrança da Revisão', ['erro' => $falha->getMessage()]);
                    $erroNoPagamento = gettext('O serviço de pagamento não respondeu agora. Tente de novo em alguns minutos.');
                    http_response_code(502);
                }
            }
        } elseif ($envio && !$fechada) {
            if ($visitante) {
                SitePublico::semSessao();
            }
            $dados = $_POST;
            http_response_code(400);
            if (FormularioService::pareceRobo($dados)) {
                $erro = gettext('Não deu para conferir o envio. Espere alguns segundos e tente de novo.');
            } elseif (!(new RateLimiter('revisao-ficha.ip', self::ENVIOS_POR_ENDERECO, self::JANELA_DE_ENVIOS))->attempt(RateLimiter::clientIpKey())) {
                $erro = gettext('Muitos envios em pouco tempo. Tente de novo em alguns minutos.');
                http_response_code(429);
            } else {
                try {
                    $autor = AuthenticationManager::validateUserSessionIsActive(false) ? (int) AuthenticationManager::getCurrentUser()->getPersonId() : 0;
                    $fichas->preencher($ficha, $candidato, $dados, $autor);
                    http_response_code(200);
                    $enviada = true;
                } catch (\InvalidArgumentException $invalido) {
                    $erro = $invalido->getMessage();
                }
            }
            if (!$enviada) {
                foreach ($valores as $campo => $_) {
                    $valores[$campo] = is_string($dados[$campo] ?? null) ? mb_substr($dados[$campo], 0, 2000) : '';
                }
            }
        }
        $pessoa = PersonQuery::create()->findPk((int) $candidato->getPessoaId());
        $situacao = $pagamentos->situacaoDo($candidato, $evento);
        SitePublico::enviar($renderer->fichaDaRevisao($site, $igreja, [
            'revisao' => (string) $evento->getNome(),
            'quando' => sprintf(gettext('De %s a %s'), $evento->getInicio('d/m/Y'), $evento->getFim('d/m/Y')),
            'local' => (string) ($evento->getLocal() ?? ''),
            'nome' => $pessoa === null ? '' : $pessoa->getFullName(),
            'acao' => SystemURLs::getRootPath() . '/revisao/ficha/' . $codigo,
            'token' => FormularioService::token(),
            'privacidade' => SystemURLs::getRootPath() . '/privacidade',
            'camisetas' => FichaDaRevisaoService::CAMISETAS,
            'fechada' => $fechada,
            'enviada' => $enviada,
            'recebida' => !$envio && !$enviada && ($_GET['recebida'] ?? '') === '1' && $ficha->getPreenchidaEm() !== null,
            'jaPreenchida' => $ficha->getPreenchidaEm() !== null,
            'pagamento' => $situacao,
            'qr' => $candidato->getEtapa() === RevisaoDeVidasService::INSCRITO && !$candidato->getDesistiu() ? PixCopiaECola::qrCode(rtrim(SystemURLs::getURL(), '/') . '/v2/revisao/checkin/' . $codigo) : '',
            'pagar' => !$fechada && !$situacao['quitado'] && $ficha->getPreenchidaEm() !== null && $pagamentos->podePagarOnline($evento) ? [
                'acao' => SystemURLs::getRootPath() . '/revisao/ficha/' . $codigo . '/pagar',
                'valor' => PagamentoDaRevisaoService::reais($situacao['valor']),
                'pago' => PagamentoDaRevisaoService::reais($situacao['pago']),
                'falta' => PagamentoDaRevisaoService::reais($situacao['falta']),
                'erro' => $erroNoPagamento,
            ] : null,
            'erro' => $erro,
            'valores' => $valores,
        ]), $envio ? false : $visitante);

        return true;
    }
}
