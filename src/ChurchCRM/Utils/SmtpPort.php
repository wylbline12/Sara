<?php

namespace ChurchCRM\Utils;

/**
 * The port PHPMailer connects to. The admin enters one "host[:port]" field and an
 * encryption choice; without an explicit port PHPMailer falls back to 25, which
 * shared hosts such as Hostinger block, so the encryption picks the standard port.
 */
final class SmtpPort
{
    public static function resolve(string $host, string $encryption): int
    {
        if (preg_match('/:(\d{1,5})$/', trim($host), $match) === 1) {
            $port = (int) $match[1];
            if ($port > 0 && $port < 65536) {
                return $port;
            }
        }

        return match (strtolower(trim($encryption))) {
            'ssl'   => 465,
            'tls'   => 587,
            default => 25,
        };
    }
}
