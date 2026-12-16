<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Venda;

/**
 * Assina licenças no servidor do vendedor (mesmo formato de scripts/venda/licenca.js).
 * A chave é o texto do arquivo .pem (PKCS#8, Ed25519) gerado por "licenca.js nova-chave".
 */
final class EmissorDeLicenca
{
    private const PREFIXO_PKCS8 = '302e020100300506032b657004220420';

    /** Semente de 32 bytes da chave privada, ou null se o texto não for uma chave Ed25519 válida. */
    public static function semente(string $pem): ?string
    {
        if (preg_match('/-----BEGIN PRIVATE KEY-----(.+?)-----END PRIVATE KEY-----/s', $pem, $m) !== 1) {
            return null;
        }
        $der = base64_decode((string) preg_replace('/\s+/', '', $m[1]), true);
        if ($der === false || strlen($der) !== 48 || !str_starts_with(bin2hex($der), self::PREFIXO_PKCS8)) {
            return null;
        }

        return substr($der, 16);
    }

    /** @throws \InvalidArgumentException com a mensagem para mostrar */
    public static function emitir(string $pem, string $cliente, string $plano, string $expira): string
    {
        $semente = self::semente($pem);
        if ($semente === null) {
            throw new \InvalidArgumentException(gettext('A chave privada de licenças não está configurada ou não é válida.'));
        }
        if (!isset(Licenca::MODULOS_DO_PLANO[$plano])) {
            throw new \InvalidArgumentException(gettext('Plano inválido.'));
        }
        if (\DateTimeImmutable::createFromFormat('!Y-m-d', $expira) === false) {
            throw new \InvalidArgumentException(gettext('Data inválida.'));
        }
        $json = json_encode(['v' => 1, 'cliente' => $cliente, 'plano' => $plano, 'expira' => $expira], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $segredo = sodium_crypto_sign_secretkey(sodium_crypto_sign_seed_keypair($semente));
        $assinatura = sodium_crypto_sign_detached($json, $segredo);

        return self::base64Url($json) . '.' . self::base64Url($assinatura);
    }

    private static function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
