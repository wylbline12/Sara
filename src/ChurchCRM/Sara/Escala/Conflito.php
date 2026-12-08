<?php

namespace ChurchCRM\Sara\Escala;

/** Um problema encontrado ao escalar uma pessoa. */
final class Conflito
{
    public const BLOQUEIO = 'bloqueio';
    public const ALERTA = 'alerta';

    public function __construct(
        public readonly string $regra,
        public readonly string $severidade,
        public readonly string $mensagem,
    ) {
    }

    public function bloqueia(): bool
    {
        return $this->severidade === self::BLOQUEIO;
    }

    /** @return array{regra: string, severidade: string, mensagem: string} */
    public function paraArray(): array
    {
        return ['regra' => $this->regra, 'severidade' => $this->severidade, 'mensagem' => $this->mensagem];
    }
}
