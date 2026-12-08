<?php

namespace ChurchCRM\Sara\Escala;

/** Como cada regra está ajustada para o ministério do serviço avaliado. */
final class Configuracao
{
    public const PADRAO = [
        'sobreposicao' => ['ativa' => true, 'severidade' => Conflito::BLOQUEIO, 'valor' => null],
        'indisponibilidade' => ['ativa' => true, 'severidade' => Conflito::BLOQUEIO, 'valor' => null],
        'intervalo_minimo' => ['ativa' => true, 'severidade' => Conflito::ALERTA, 'valor' => 30],
        'limite_mensal' => ['ativa' => true, 'severidade' => Conflito::ALERTA, 'valor' => 4],
        'consecutivas' => ['ativa' => true, 'severidade' => Conflito::ALERTA, 'valor' => 4],
        'exclusividade' => ['ativa' => true, 'severidade' => Conflito::BLOQUEIO, 'valor' => null],
    ];

    /**
     * @param array<string, array{ativa: bool, severidade: string, valor: ?int, doMinisterio?: bool}> $regras
     * @param list<array{0: int, 1: int}> $exclusivos pares de ministérios
     */
    public function __construct(
        private readonly array $regras = self::PADRAO,
        public readonly array $exclusivos = [],
    ) {
    }

    public function ativa(string $regra): bool
    {
        return (bool) ($this->regras[$regra]['ativa'] ?? false);
    }

    public function severidade(string $regra): string
    {
        return $this->regras[$regra]['severidade'] ?? Conflito::ALERTA;
    }

    public function valor(string $regra): ?int
    {
        $valor = $this->regras[$regra]['valor'] ?? null;

        return $valor === null ? null : (int) $valor;
    }

    /** Se o ajuste veio do próprio ministério (e não da igreja toda). */
    public function doMinisterio(string $regra): bool
    {
        return (bool) ($this->regras[$regra]['doMinisterio'] ?? false);
    }

    public function exclusivos(int $a, int $b): bool
    {
        foreach ($this->exclusivos as [$x, $y]) {
            if (($x === $a && $y === $b) || ($x === $b && $y === $a)) {
                return true;
            }
        }

        return false;
    }

    public function conflito(string $regra, string $mensagem): Conflito
    {
        return new Conflito($regra, $this->severidade($regra), $mensagem);
    }
}
