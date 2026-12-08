<?php

namespace ChurchCRM\Sara\Escala;

/**
 * Um serviço numa escala: o que o motor compara. Início e fim ficam nulos quando a ocorrência
 * não está ligada a um evento e só a data é conhecida.
 */
final class Servico
{
    public function __construct(
        public readonly \DateTimeImmutable $data,
        public readonly ?\DateTimeImmutable $inicio,
        public readonly ?\DateTimeImmutable $fim,
        public readonly int $ministerioId,
        public readonly string $descricao,
        public readonly ?int $eventoId = null,
        public readonly int $ocorrenciaId = 0,
    ) {
    }

    public function temHorario(): bool
    {
        return $this->inicio !== null && $this->fim !== null;
    }

    public function mesmoDia(self $outro): bool
    {
        return $this->data->format('Y-m-d') === $outro->data->format('Y-m-d');
    }

    /** Minutos entre o fim de um e o começo do outro; negativo quando se sobrepõem; null sem horário. */
    public function intervaloAte(self $outro): ?int
    {
        if (!$this->temHorario() || !$outro->temHorario()) {
            return null;
        }
        [$primeiro, $segundo] = $this->inicio <= $outro->inicio ? [$this, $outro] : [$outro, $this];

        return intdiv($segundo->inicio->getTimestamp() - $primeiro->fim->getTimestamp(), 60);
    }

    public function mesmoCulto(self $outro): bool
    {
        if ($this->eventoId !== null && $this->eventoId === $outro->eventoId) {
            return true;
        }
        $intervalo = $this->intervaloAte($outro);

        return $intervalo !== null ? $intervalo < 0 : $this->mesmoDia($outro);
    }
}
