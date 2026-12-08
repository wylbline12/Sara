<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Aplicativo\WhatsApp;

use ChurchCRM\Utils\LoggerUtils;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/** A API oficial do WhatsApp (Meta Cloud API), com o número e o token da conta da igreja. */
final class WhatsAppCloud implements ProvedorWhatsApp
{
    public const API = 'https://graph.facebook.com/v21.0/';

    /** Códigos da Meta para número sem WhatsApp ou que não aceita mensagens da empresa. */
    private const NUMERO_INVALIDO = [131026, 131049, 131050];

    private readonly ClientInterface $http;

    public function __construct(private readonly string $numeroId, private readonly string $token, ?ClientInterface $http = null)
    {
        $this->http = $http ?? new Client(['timeout' => 10, 'connect_timeout' => 5]);
    }

    public function enviarModelo(string $telefone, string $modelo, string $idioma, array $variaveis): void
    {
        $corpo = [
            'messaging_product' => 'whatsapp',
            'to' => $telefone,
            'type' => 'template',
            'template' => [
                'name' => $modelo,
                'language' => ['code' => $idioma],
                'components' => [[
                    'type' => 'body',
                    'parameters' => array_map(static fn (string $v): array => ['type' => 'text', 'text' => self::variavel($v)], $variaveis),
                ]],
            ],
        ];

        try {
            $resposta = $this->http->request('POST', self::API . rawurlencode($this->numeroId) . '/messages', [
                'headers' => ['Authorization' => 'Bearer ' . $this->token],
                'json' => $corpo,
                'http_errors' => false,
            ]);
        } catch (GuzzleException $e) {
            LoggerUtils::getAppLogger()->warning('WhatsApp API unreachable', ['erro' => $e->getMessage()]);

            throw new FalhaNoWhatsApp(gettext('O servidor não conseguiu falar com o WhatsApp. Confira se ele tem acesso à internet.'));
        }

        $status = $resposta->getStatusCode();
        if ($status >= 200 && $status < 300) {
            return;
        }
        $erro = json_decode((string) $resposta->getBody(), true)['error'] ?? [];
        $codigo = (int) ($erro['code'] ?? 0);
        $detalhe = (string) ($erro['error_data']['details'] ?? $erro['message'] ?? ('HTTP ' . $status));

        throw new FalhaNoWhatsApp(sprintf('%d: %s', $codigo, $detalhe), in_array($codigo, self::NUMERO_INVALIDO, true));
    }

    /** O WhatsApp recusa variável com quebra de linha, tabulação ou mais de quatro espaços seguidos. */
    private static function variavel(string $texto): string
    {
        $limpo = trim(preg_replace('/\s+/u', ' ', $texto) ?? '');

        return $limpo === '' ? '-' : mb_substr($limpo, 0, 1000);
    }
}
