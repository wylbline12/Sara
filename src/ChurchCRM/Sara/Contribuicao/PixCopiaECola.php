<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Contribuicao;

use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

/**
 * O código PIX "copia e cola" (BR Code estático do Banco Central): a chave da igreja, o valor e um
 * identificador da contribuição, que aparece no extrato do banco e ajuda a conferir o pagamento.
 */
final class PixCopiaECola
{
    public static function gerar(string $chave, string $nome, string $cidade, ?float $valor, string $txid): string
    {
        $conta = self::campo('00', 'br.gov.bcb.pix') . self::campo('01', trim($chave));
        $txid = preg_replace('/[^A-Za-z0-9]/', '', $txid) ?? '';
        $codigo = self::campo('00', '01')
            . self::campo('26', $conta)
            . self::campo('52', '0000')
            . self::campo('53', '986')
            . ($valor !== null && $valor > 0 ? self::campo('54', number_format($valor, 2, '.', '')) : '')
            . self::campo('58', 'BR')
            . self::campo('59', self::texto($nome, 25))
            . self::campo('60', self::texto($cidade, 15))
            . self::campo('62', self::campo('05', $txid === '' ? '***' : substr($txid, 0, 25)))
            . '6304';

        return $codigo . self::crc16($codigo);
    }

    /** A chave como o banco espera: telefone com +55, e-mail em minúsculas, CPF e CNPJ só com números. */
    public static function normalizarChave(string $chave): string
    {
        $chave = trim($chave);
        if (str_contains($chave, '@')) {
            return mb_strtolower($chave);
        }
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $chave) === 1) {
            return mb_strtolower($chave);
        }
        $digitos = preg_replace('/\D/', '', $chave) ?? '';
        if (str_starts_with($chave, '+')) {
            return '+' . $digitos;
        }
        if (strlen($digitos) === 11 && preg_match('/^\d{3}\.?\d{3}\.?\d{3}-?\d{2}$/', $chave) === 1) {
            return $digitos;
        }
        if (strlen($digitos) === 14) {
            return $digitos;
        }
        if (strlen($digitos) === 10 || strlen($digitos) === 11) {
            return '+55' . $digitos;
        }

        return $digitos !== '' && $digitos === preg_replace('/\s/', '', $chave) ? $digitos : $chave;
    }

    public static function chaveValida(string $chave): bool
    {
        $chave = self::normalizarChave($chave);

        return match (true) {
            str_contains($chave, '@') => filter_var($chave, FILTER_VALIDATE_EMAIL) !== false && strlen($chave) <= 77,
            str_starts_with($chave, '+') => preg_match('/^\+55\d{10,11}$/', $chave) === 1,
            preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $chave) === 1 => true,
            default => preg_match('/^(\d{11}|\d{14})$/', $chave) === 1,
        };
    }

    private static function campo(string $id, string $valor): string
    {
        return $id . str_pad((string) strlen($valor), 2, '0', STR_PAD_LEFT) . $valor;
    }

    /** Nome e cidade sem acento, que nem todo aplicativo de banco lê. */
    private static function texto(string $texto, int $limite): string
    {
        $semAcento = \Normalizer::normalize(trim($texto), \Normalizer::FORM_D);
        $semAcento = preg_replace('/[\x{0300}-\x{036f}]/u', '', (string) $semAcento) ?? '';
        $semAcento = preg_replace('/[^A-Za-z0-9 .\-]/', '', $semAcento) ?? '';

        return trim(substr(trim($semAcento), 0, $limite));
    }

    /** CRC16-CCITT (polinômio 0x1021, início 0xFFFF), como pede o manual do BR Code. */
    private static function crc16(string $dados): string
    {
        $crc = 0xFFFF;
        $tamanho = strlen($dados);
        for ($i = 0; $i < $tamanho; $i++) {
            $crc ^= ord($dados[$i]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) !== 0 ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /** O QR Code do texto, como imagem SVG em data URI, para pôr direto num <img>. */
    public static function qrCode(string $texto): string
    {
        return (new SvgWriter())->write(new QrCode(
            data: $texto,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 280,
            margin: 12,
        ))->getDataUri();
    }
}
