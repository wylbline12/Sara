<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Contribuicao;

use ChurchCRM\model\ChurchCRM\Contribuicao;
use ChurchCRM\model\ChurchCRM\MeioDePagamento;
use ChurchCRM\Utils\LoggerUtils;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Link de pagamento do Checkout da InfinitePay, com a InfiniteTag da igreja: a pessoa paga com
 * PIX ou cartão na página da InfinitePay e volta para o site. A InfinitePay não assina os avisos,
 * então o pagamento só conta depois de confirmado na consulta (payment_check).
 */
final class InfinitePay implements ProvedorDePagamento
{
    public const API = 'https://api.checkout.infinitepay.io';

    private readonly ClientInterface $http;

    public function __construct(?ClientInterface $http = null)
    {
        $this->http = $http ?? new Client(['timeout' => 15, 'connect_timeout' => 5]);
    }

    public static function tag(string $tag): string
    {
        return ltrim(trim($tag), '$');
    }

    public function cobrar(Contribuicao $contribuicao, MeioDePagamento $meio, string $descricao, string $urlDeRetorno, string $urlDeAviso): Cobranca
    {
        $cliente = array_filter([
            'name' => mb_substr((string) $contribuicao->getNome(), 0, 100),
            'email' => (string) $contribuicao->getEmail(),
            'phone_number' => self::telefone((string) $contribuicao->getTelefone()),
        ]);
        $dados = $this->pedir('/links', array_filter([
            'handle' => self::tag((string) $meio->getInfiniteTag()),
            'order_nsu' => (string) $contribuicao->getCodigo(),
            'items' => [[
                'quantity' => 1,
                'price' => (int) round((float) $contribuicao->getValor() * 100),
                'description' => mb_substr($descricao, 0, 100),
            ]],
            'redirect_url' => $urlDeRetorno,
            'webhook_url' => $urlDeAviso !== '' ? $urlDeAviso : null,
            'customer' => $cliente === [] ? null : $cliente,
        ], static fn ($valor): bool => $valor !== null));
        $link = $dados['url'] ?? $dados['link'] ?? $dados['checkout_url'] ?? null;
        if (!is_string($link) || preg_match('#^https://#', $link) !== 1) {
            throw new FalhaNoPagamento(gettext('A InfinitePay não devolveu o link de pagamento. Confira a InfiniteTag da igreja.'));
        }

        return new Cobranca(link: $link);
    }

    public function consultar(Contribuicao $contribuicao, MeioDePagamento $meio): Situacao
    {
        $slug = (string) $contribuicao->getExternoId();
        $transacao = (string) $contribuicao->getTransacao();
        if ($slug === '' || $transacao === '') {
            return new Situacao(Situacao::PENDENTE);
        }
        $dados = $this->pedir('/payment_check', [
            'handle' => self::tag((string) $meio->getInfiniteTag()),
            'order_nsu' => (string) $contribuicao->getCodigo(),
            'transaction_nsu' => $transacao,
            'slug' => $slug,
        ]);
        $pago = ($dados['paid'] ?? false) === true;
        $centavos = (int) ($dados['paid_amount'] ?? $dados['amount'] ?? 0);
        if (!$pago || $centavos < (int) round((float) $contribuicao->getValor() * 100)) {
            return new Situacao(Situacao::PENDENTE);
        }

        return new Situacao(Situacao::PAGA, ($dados['capture_method'] ?? '') === 'pix' ? 'pix' : 'cartao');
    }

    /** Telefone no formato que a InfinitePay pede: +55 e só números. */
    private static function telefone(string $telefone): ?string
    {
        $digitos = preg_replace('/\D/', '', $telefone) ?? '';
        if (strlen($digitos) === 10 || strlen($digitos) === 11) {
            return '+55' . $digitos;
        }

        return strlen($digitos) >= 12 ? '+' . $digitos : null;
    }

    /** @return array<string, mixed> */
    private function pedir(string $caminho, array $corpo): array
    {
        try {
            $resposta = $this->http->request('POST', self::API . $caminho, ['json' => $corpo, 'http_errors' => false]);
        } catch (GuzzleException $e) {
            LoggerUtils::getAppLogger()->warning('InfinitePay fora do ar', ['erro' => $e->getMessage()]);

            throw new FalhaNoPagamento(gettext('Não foi possível falar com a InfinitePay agora. Tente de novo em instantes.'));
        }
        $dados = json_decode((string) $resposta->getBody(), true);
        $status = $resposta->getStatusCode();
        if ($status >= 200 && $status < 300 && is_array($dados)) {
            return $dados;
        }
        LoggerUtils::getAppLogger()->warning('InfinitePay recusou o pedido', ['caminho' => $caminho, 'status' => $status, 'resposta' => mb_substr((string) $resposta->getBody(), 0, 500)]);

        throw new FalhaNoPagamento(gettext('A InfinitePay recusou o pedido. Confira a InfiniteTag da igreja e tente de novo.'));
    }
}
