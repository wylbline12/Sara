<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Assistente;

use Anthropic\Beta\Messages\BetaTextBlock;
use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Anthropic\Core\Exceptions\RateLimitException;
use ChurchCRM\Utils\LoggerUtils;

/** O Claude, pela API da Anthropic, com a chave da instalação. */
final class ClaudeDaAnthropic implements Modelo
{
    public const MODELO = 'claude-opus-5-6';

    /** Abaixo do limite de execução do PHP na hospedagem compartilhada. */
    private const ESPERA_EM_SEGUNDOS = 100.0;

    private const MAX_TOKENS = 8000;

    private readonly Client $cliente;

    public function __construct(#[\SensitiveParameter] string $chave, ?Client $cliente = null)
    {
        $this->cliente = $cliente ?? new Client(
            apiKey: $chave,
            requestOptions: ['timeout' => self::ESPERA_EM_SEGUNDOS, 'maxRetries' => 1],
            openTelemetry: false,
        );
    }

    public function responder(string $instrucoes, string $pedido, array $esquema): array
    {
        try {
            $mensagem = $this->cliente->beta->messages->create(
                maxTokens: self::MAX_TOKENS,
                messages: [['role' => 'user', 'content' => $pedido]],
                model: self::MODELO,
                fallbacks: 'default',
                outputConfig: [
                    'effort' => 'medium',
                    'format' => ['type' => 'json_schema', 'schema' => $esquema],
                ],
                system: $instrucoes,
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AuthenticationException | PermissionDeniedException) {
            throw new FalhaNoAssistente(gettext('A chave da API da Anthropic foi recusada. Confira a chave em Configurações → Assistente com IA.'));
        } catch (RateLimitException) {
            throw new FalhaNoAssistente(gettext('O assistente recebeu pedidos demais agora. Espere um minuto e tente de novo.'));
        } catch (APIConnectionException $erro) {
            LoggerUtils::getAppLogger()->warning('Assistente: sem conexão com a Anthropic', ['erro' => $erro->getMessage()]);

            throw new FalhaNoAssistente(gettext('Não foi possível falar com o assistente. Tente de novo em instantes.'));
        } catch (APIException $erro) {
            LoggerUtils::getAppLogger()->warning('Assistente: erro da API da Anthropic', ['erro' => $erro->getMessage()]);

            throw new FalhaNoAssistente(gettext('O assistente não conseguiu responder agora. Tente de novo em instantes.'));
        }

        if ($mensagem->stopReason === 'refusal') {
            throw new FalhaNoAssistente(gettext('O assistente não quis escrever este texto. Mude o pedido e tente de novo.'));
        }
        if ($mensagem->stopReason !== 'end_turn') {
            throw new FalhaNoAssistente(gettext('O assistente não terminou a resposta. Encurte o texto enviado e tente de novo.'));
        }

        $texto = '';
        foreach ($mensagem->content as $bloco) {
            if ($bloco instanceof BetaTextBlock) {
                $texto .= $bloco->text;
            }
        }
        $resposta = json_decode($texto, true);
        if (!is_array($resposta)) {
            throw new FalhaNoAssistente(gettext('O assistente não conseguiu responder agora. Tente de novo em instantes.'));
        }

        return $resposta;
    }
}
