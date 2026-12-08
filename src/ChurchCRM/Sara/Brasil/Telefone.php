<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Brasil;

final class Telefone
{
    /**
     * O número no formato internacional que o WhatsApp usa: só dígitos, com o código do país.
     * Sem "+" na frente, um número de 10 ou 11 dígitos é brasileiro (DDD + número); um zero
     * de discagem antes do DDD é ignorado. Null quando não dá para saber qual é o número.
     */
    public static function internacional(string $telefone): ?string
    {
        $digitos = preg_replace('/\D/', '', $telefone) ?? '';
        if (str_starts_with(trim($telefone), '+')) {
            return strlen($digitos) >= 8 && strlen($digitos) <= 15 ? $digitos : null;
        }
        $digitos = ltrim($digitos, '0');
        if (strlen($digitos) === 10 || strlen($digitos) === 11) {
            $digitos = '55' . $digitos;
        }

        return preg_match('/^55[1-9][1-9]\d{8,9}$/', $digitos) === 1 ? $digitos : null;
    }

    /** Para mostrar: "(11) 98765-4321" para um número brasileiro, "+44 7700900123" para os outros. */
    public static function formatar(string $internacional): string
    {
        if (preg_match('/^55(\d{2})(\d{4,5})(\d{4})$/', $internacional, $m) === 1) {
            return sprintf('(%s) %s-%s', $m[1], $m[2], $m[3]);
        }

        return '+' . $internacional;
    }
}
