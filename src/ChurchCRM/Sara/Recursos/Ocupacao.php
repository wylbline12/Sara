<?php

namespace ChurchCRM\Sara\Recursos;

/** Um período em que a sala ou o equipamento já está tomado. Sem fim, segue tomado. */
final class Ocupacao
{
    public const RESERVA = 'reserva';
    public const EMPRESTIMO = 'emprestimo';
    public const MANUTENCAO = 'manutencao';

    public function __construct(
        public readonly string $tipo,
        public readonly int $id,
        public readonly \DateTimeImmutable $inicio,
        public readonly ?\DateTimeImmutable $fim,
        public readonly string $descricao,
    ) {
    }

    public function sobrepoe(\DateTimeImmutable $inicio, \DateTimeImmutable $fim): bool
    {
        return $this->inicio < $fim && ($this->fim === null || $inicio < $this->fim);
    }

    /** Minutos livres entre esta ocupação e o período (negativo se encostam por dentro). */
    public function folgaAte(\DateTimeImmutable $inicio, \DateTimeImmutable $fim): ?int
    {
        if ($this->fim === null) {
            return null;
        }
        if ($this->fim <= $inicio) {
            return intdiv($inicio->getTimestamp() - $this->fim->getTimestamp(), 60);
        }
        if ($fim <= $this->inicio) {
            return intdiv($this->inicio->getTimestamp() - $fim->getTimestamp(), 60);
        }

        return -1;
    }

    public function quando(): string
    {
        if ($this->fim === null) {
            return sprintf(gettext('desde %s'), $this->inicio->format('d/m H:i'));
        }
        $fim = $this->fim->format('Y-m-d') === $this->inicio->format('Y-m-d') ? $this->fim->format('H:i') : $this->fim->format('d/m H:i');

        return $this->inicio->format('d/m H:i') . '–' . $fim;
    }
}
