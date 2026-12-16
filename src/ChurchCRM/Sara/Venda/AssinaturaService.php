<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Venda;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\model\ChurchCRM\Assinatura;
use ChurchCRM\model\ChurchCRM\AssinaturaQuery;
use ChurchCRM\Sara\Contribuicao\FalhaNoPagamento;
use ChurchCRM\Sara\Contribuicao\MercadoPago;
use ChurchCRM\Utils\LoggerUtils;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Mensalidade de cada cliente pelo Mercado Pago (assinatura recorrente). O aviso do Mercado Pago
 * só faz o sistema consultar a assinatura e o pagamento: nada é dado como pago pelo corpo do aviso.
 */
final class AssinaturaService
{
    public const API = 'https://api.mercadopago.com';
    /** A licença emitida vale alguns dias além do que está pago, para um atraso do aviso não cortar o cliente. */
    public const MARGEM_EM_DIAS = 5;

    private readonly ClientInterface $http;

    public function __construct(?ClientInterface $http = null)
    {
        $this->http = $http ?? new Client(['timeout' => 15, 'connect_timeout' => 5]);
    }

    public static function situacaoDoMercadoPago(string $status): string
    {
        return match ($status) {
            'authorized' => 'ativa',
            'paused' => 'suspensa',
            'cancelled' => 'cancelada',
            default => 'pendente',
        };
    }

    /** Pagamento feito em $dataDoPagamento cobre um mês; nunca diminui o que já estava pago. */
    public static function novaDataPaga(?string $pagaAte, string $dataDoPagamento): string
    {
        $base = new \DateTimeImmutable($dataDoPagamento);
        $dia = (int) $base->format('j');
        $proximo = $base->modify('first day of next month');
        $novo = $proximo->setDate((int) $proximo->format('Y'), (int) $proximo->format('n'), min($dia, (int) $proximo->format('t')));
        $atual = $pagaAte !== null && $pagaAte !== '' ? new \DateTimeImmutable($pagaAte) : null;

        return ($atual !== null && $atual > $novo ? $atual : $novo)->format('Y-m-d');
    }

    /** Licença do cliente enquanto houver mensalidade paga; o vencimento acompanha o que está pago. */
    public static function licencaDe(Assinatura $assinatura, string $chavePem): ?string
    {
        $pagaAte = $assinatura->getPagaAte('Y-m-d');
        if ($pagaAte === null) {
            return null;
        }
        $expira = (new \DateTimeImmutable($pagaAte))->modify('+' . self::MARGEM_EM_DIAS . ' days')->format('Y-m-d');

        return EmissorDeLicenca::emitir($chavePem, (string) $assinatura->getCliente(), (string) $assinatura->getPlano(), $expira);
    }

    /**
     * Cria a assinatura no Mercado Pago e guarda o endereço onde o cliente autoriza a cobrança.
     *
     * @throws FalhaNoPagamento
     * @throws \InvalidArgumentException dados inválidos
     */
    public function criar(string $cliente, string $email, string $plano, float $valor, string $dominio, string $urlDeRetorno, string $urlDeAviso): Assinatura
    {
        $cliente = trim($cliente);
        $email = trim($email);
        if ($cliente === '' || mb_strlen($cliente) > 150) {
            throw new \InvalidArgumentException(gettext('Informe o nome do cliente.'));
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException(gettext('Informe um e-mail válido de quem paga.'));
        }
        if (!isset(Licenca::MODULOS_DO_PLANO[$plano])) {
            throw new \InvalidArgumentException(gettext('Escolha um plano.'));
        }
        if ($valor <= 0) {
            throw new \InvalidArgumentException(gettext('Informe o valor mensal.'));
        }
        $codigo = bin2hex(random_bytes(16));
        $dados = $this->pedir('POST', '/preapproval', [
            'json' => array_filter([
                'reason' => mb_substr('Emauz ' . ucfirst($plano) . ' — ' . $cliente, 0, 250),
                'external_reference' => $codigo,
                'payer_email' => $email,
                'back_url' => $urlDeRetorno,
                'notification_url' => $urlDeAviso !== '' ? $urlDeAviso : null,
                'status' => 'pending',
                'auto_recurring' => ['frequency' => 1, 'frequency_type' => 'months', 'transaction_amount' => round($valor, 2), 'currency_id' => 'BRL'],
            ], static fn ($v): bool => $v !== null),
            'headers' => ['X-Idempotency-Key' => $codigo],
        ]);
        if (!isset($dados['id'], $dados['init_point'])) {
            throw new FalhaNoPagamento(gettext('O Mercado Pago não devolveu o endereço de autorização.'));
        }
        $assinatura = (new Assinatura())
            ->setCodigo($codigo)
            ->setCliente($cliente)
            ->setEmail($email)
            ->setPlano($plano)
            ->setValor(number_format($valor, 2, '.', ''))
            ->setDominio(trim($dominio) !== '' ? trim($dominio) : null)
            ->setMpId((string) $dados['id'])
            ->setLink(mb_substr((string) $dados['init_point'], 0, 500))
            ->setSituacao(self::situacaoDoMercadoPago((string) ($dados['status'] ?? '')))
            ->setCriadaEm(new \DateTimeImmutable());
        $assinatura->save();

        return $assinatura;
    }

    /**
     * Aviso do Mercado Pago: assinatura (subscription_preapproval) ou cobrança do mês
     * (subscription_authorized_payment).
     *
     * @return int status HTTP da resposta
     */
    public function avisar(string $tipo, string $dataId, string $assinatura, string $requestId): int
    {
        if (preg_match('/^[A-Za-z0-9]{1,64}$/', $dataId) !== 1 || !in_array($tipo, ['subscription_preapproval', 'subscription_authorized_payment'], true)) {
            return 200;
        }
        $segredo = trim((string) SystemConfig::getValue('sVendaMpSegredo'));
        if ($segredo !== '' && !MercadoPago::assinaturaValida($assinatura, $requestId, mb_strtolower($dataId), $segredo)) {
            return 401;
        }
        try {
            if ($tipo === 'subscription_preapproval') {
                $this->conferirAssinatura($dataId);
            } else {
                $this->conferirCobranca($dataId);
            }
        } catch (FalhaNoPagamento $erro) {
            LoggerUtils::getAppLogger()->warning('Aviso de assinatura não conferido: ' . $erro->getMessage());

            return 503;
        }

        return 200;
    }

    public function conferirAssinatura(string $mpId): ?Assinatura
    {
        $dados = $this->pedir('GET', '/preapproval/' . rawurlencode($mpId), []);
        $assinatura = $this->porReferencia((string) ($dados['external_reference'] ?? ''), $mpId);
        if ($assinatura === null) {
            return null;
        }
        $assinatura->setSituacao(self::situacaoDoMercadoPago((string) ($dados['status'] ?? '')))->save();

        return $assinatura;
    }

    public function conferirCobranca(string $cobrancaId): ?Assinatura
    {
        $dados = $this->pedir('GET', '/authorized_payments/' . rawurlencode($cobrancaId), []);
        $assinatura = AssinaturaQuery::create()->filterByMpId((string) ($dados['preapproval_id'] ?? ''))->findOne();
        $aprovado = ($dados['status'] ?? '') === 'processed' && ($dados['payment']['status'] ?? '') === 'approved';
        if ($assinatura === null || !$aprovado) {
            return null;
        }
        $quando = substr((string) ($dados['last_modified'] ?? $dados['date_created'] ?? ''), 0, 10);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $quando) !== 1) {
            $quando = date('Y-m-d');
        }
        $assinatura->setPagaAte(self::novaDataPaga($assinatura->getPagaAte('Y-m-d'), $quando))->setSituacao('ativa')->save();

        return $assinatura;
    }

    private function porReferencia(string $codigo, string $mpId): ?Assinatura
    {
        $assinatura = $codigo !== '' ? AssinaturaQuery::create()->filterByCodigo($codigo)->findOne() : null;

        return $assinatura ?? AssinaturaQuery::create()->filterByMpId($mpId)->findOne();
    }

    /** @return array<string, mixed> */
    private function pedir(string $metodo, string $caminho, array $opcoes): array
    {
        $token = trim((string) SystemConfig::getValue('sVendaMpToken'));
        if ($token === '') {
            throw new FalhaNoPagamento(gettext('Configure o Access Token do Mercado Pago da venda.'));
        }
        $opcoes['headers'] = ($opcoes['headers'] ?? []) + ['Authorization' => 'Bearer ' . $token];
        $opcoes['http_errors'] = false;
        try {
            $resposta = $this->http->request($metodo, self::API . $caminho, $opcoes);
        } catch (GuzzleException $e) {
            throw new FalhaNoPagamento(gettext('Não foi possível falar com o Mercado Pago agora. Tente de novo em instantes.'));
        }
        $dados = json_decode((string) $resposta->getBody(), true);
        $status = $resposta->getStatusCode();
        if ($status >= 200 && $status < 300 && is_array($dados)) {
            return $dados;
        }
        LoggerUtils::getAppLogger()->warning('Mercado Pago recusou o pedido da assinatura', ['status' => $status, 'resposta' => mb_substr((string) $resposta->getBody(), 0, 500)]);

        throw new FalhaNoPagamento(in_array($status, [401, 403], true)
            ? gettext('O Mercado Pago recusou o acesso. Confira o Access Token.')
            : gettext('O Mercado Pago recusou o pedido. Tente de novo em instantes.'));
    }
}
