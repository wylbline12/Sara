<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Contribuicao;

use ChurchCRM\model\ChurchCRM\Contribuicao;
use ChurchCRM\model\ChurchCRM\MeioDePagamento;
use ChurchCRM\Utils\LoggerUtils;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/** PIX pela API de pagamentos do Mercado Pago, com o Access Token da conta da igreja. */
final class MercadoPago implements ProvedorDePagamento
{
    public const API = 'https://api.mercadopago.com/v1/payments';

    /** O PIX gerado vale por este tempo; depois o Mercado Pago o cancela. */
    public const VALIDADE_MINUTOS = 60;

    private readonly ClientInterface $http;

    public function __construct(?ClientInterface $http = null)
    {
        $this->http = $http ?? new Client(['timeout' => 15, 'connect_timeout' => 5]);
    }

    public function cobrar(Contribuicao $contribuicao, MeioDePagamento $meio, string $descricao, string $urlDeRetorno, string $urlDeAviso): Cobranca
    {
        $expira = (new \DateTimeImmutable())->modify('+' . self::VALIDADE_MINUTOS . ' minutes');
        $nome = trim((string) $contribuicao->getNome());
        $corpo = array_filter([
            'transaction_amount' => round((float) $contribuicao->getValor(), 2),
            'description' => mb_substr($descricao, 0, 200),
            'payment_method_id' => 'pix',
            'external_reference' => (string) $contribuicao->getCodigo(),
            'date_of_expiration' => $expira->format('Y-m-d\TH:i:s.vP'),
            'notification_url' => $urlDeAviso !== '' ? $urlDeAviso : null,
            'payer' => array_filter([
                'email' => (string) $contribuicao->getEmail(),
                'first_name' => mb_substr((string) strtok($nome, ' '), 0, 60),
            ]),
        ], static fn ($valor): bool => $valor !== null);

        $dados = $this->pedir('POST', self::API, $meio, [
            'json' => $corpo,
            'headers' => ['X-Idempotency-Key' => (string) $contribuicao->getCodigo()],
        ]);
        $transacao = $dados['point_of_interaction']['transaction_data'] ?? [];
        $copiaCola = (string) ($transacao['qr_code'] ?? '');
        if (!isset($dados['id']) || $copiaCola === '') {
            throw new FalhaNoPagamento(gettext('O Mercado Pago não devolveu o código PIX. Tente de novo em instantes.'));
        }

        return new Cobranca(
            externoId: (string) $dados['id'],
            pixCopiaCola: $copiaCola,
            link: is_string($transacao['ticket_url'] ?? null) ? $transacao['ticket_url'] : null,
            expiraEm: $expira,
        );
    }

    public function consultar(Contribuicao $contribuicao, MeioDePagamento $meio): Situacao
    {
        $id = (string) $contribuicao->getExternoId();
        if ($id === '') {
            return new Situacao(Situacao::PENDENTE);
        }
        $dados = $this->pedir('GET', self::API . '/' . rawurlencode($id), $meio, []);
        if ((string) ($dados['external_reference'] ?? '') !== (string) $contribuicao->getCodigo()) {
            LoggerUtils::getAppLogger()->warning('Pagamento do Mercado Pago não é desta contribuição', ['contribuicao' => $contribuicao->getId(), 'pagamento' => $id]);

            return new Situacao(Situacao::PENDENTE);
        }
        $forma = ($dados['payment_type_id'] ?? '') === 'bank_transfer' || ($dados['payment_method_id'] ?? '') === 'pix' ? 'pix' : 'cartao';

        return match ((string) ($dados['status'] ?? '')) {
            'approved' => round((float) ($dados['transaction_amount'] ?? 0), 2) >= round((float) $contribuicao->getValor(), 2)
                ? new Situacao(Situacao::PAGA, $forma)
                : new Situacao(Situacao::PENDENTE),
            'cancelled', 'rejected', 'refunded', 'charged_back' => new Situacao(Situacao::CANCELADA),
            default => new Situacao(Situacao::PENDENTE),
        };
    }

    /**
     * Confere a assinatura de um aviso (cabeçalho x-signature "ts=...,v1=...") com a assinatura
     * secreta da conta. A mensagem assinada é "id:{data.id};request-id:{x-request-id};ts:{ts};",
     * sem as partes que não vieram, e o id em minúsculas.
     */
    public static function assinaturaValida(string $assinatura, string $requestId, string $dataId, string $segredo): bool
    {
        $partes = [];
        foreach (explode(',', $assinatura) as $parte) {
            [$chave, $valor] = array_pad(explode('=', trim($parte), 2), 2, '');
            $partes[trim($chave)] = trim($valor);
        }
        $ts = $partes['ts'] ?? '';
        $v1 = $partes['v1'] ?? '';
        if ($ts === '' || $v1 === '' || $segredo === '') {
            return false;
        }
        $mensagem = ($dataId !== '' ? 'id:' . mb_strtolower($dataId) . ';' : '')
            . ($requestId !== '' ? 'request-id:' . $requestId . ';' : '')
            . 'ts:' . $ts . ';';

        return hash_equals(hash_hmac('sha256', $mensagem, $segredo), strtolower($v1));
    }

    /** @return array<string, mixed> */
    private function pedir(string $metodo, string $url, MeioDePagamento $meio, array $opcoes): array
    {
        $opcoes['headers'] = ($opcoes['headers'] ?? []) + ['Authorization' => 'Bearer ' . trim((string) $meio->getMpToken())];
        $opcoes['http_errors'] = false;
        try {
            $resposta = $this->http->request($metodo, $url, $opcoes);
        } catch (GuzzleException $e) {
            LoggerUtils::getAppLogger()->warning('Mercado Pago fora do ar', ['erro' => $e->getMessage()]);

            throw new FalhaNoPagamento(gettext('Não foi possível falar com o Mercado Pago agora. Tente de novo em instantes.'));
        }
        $dados = json_decode((string) $resposta->getBody(), true);
        $status = $resposta->getStatusCode();
        if ($status >= 200 && $status < 300 && is_array($dados)) {
            return $dados;
        }
        LoggerUtils::getAppLogger()->warning('Mercado Pago recusou o pedido', ['status' => $status, 'resposta' => mb_substr((string) $resposta->getBody(), 0, 500)]);

        throw new FalhaNoPagamento(in_array($status, [401, 403], true)
            ? gettext('O Mercado Pago recusou o acesso. Confira o Access Token da igreja.')
            : gettext('O Mercado Pago recusou o pagamento. Tente de novo em instantes.'));
    }
}
