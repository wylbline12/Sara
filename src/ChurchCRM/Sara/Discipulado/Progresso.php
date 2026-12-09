<?php

namespace ChurchCRM\Sara\Discipulado;

/**
 * A regra de progresso de uma caminhada, sem banco: quais etapas da trilha já foram concluídas,
 * qual é a próxima, e se a caminhada terminou. Só contam as etapas ativas da trilha; uma etapa
 * retirada da trilha continua no histórico de quem já a concluiu, mas não prende ninguém.
 */
final class Progresso
{
    /**
     * @param list<int>                $etapasAtivas ids das etapas ativas, em ordem
     * @param array<int, \DateTimeInterface> $concluidas  data em que cada etapa foi concluída, por id
     */
    public function __construct(
        private readonly array $etapasAtivas,
        private readonly array $concluidas,
    ) {
    }

    public function total(): int
    {
        return count($this->etapasAtivas);
    }

    public function feitas(): int
    {
        return count(array_filter($this->etapasAtivas, fn (int $id): bool => isset($this->concluidas[$id])));
    }

    public function percentual(): int
    {
        return $this->total() === 0 ? 0 : (int) floor($this->feitas() * 100 / $this->total());
    }

    /** A primeira etapa ativa ainda não concluída, na ordem da trilha. */
    public function proxima(): ?int
    {
        foreach ($this->etapasAtivas as $id) {
            if (!isset($this->concluidas[$id])) {
                return $id;
            }
        }

        return null;
    }

    /** Terminou quando a trilha tem etapas e todas as ativas foram concluídas. */
    public function completa(): bool
    {
        return $this->total() > 0 && $this->proxima() === null;
    }

    /** O dia em que a última etapa ativa foi concluída; é a data de conclusão da caminhada. */
    public function concluidaEm(): ?\DateTimeImmutable
    {
        if (!$this->completa()) {
            return null;
        }
        $ultima = null;
        foreach ($this->etapasAtivas as $id) {
            $data = \DateTimeImmutable::createFromInterface($this->concluidas[$id]);
            if ($ultima === null || $data > $ultima) {
                $ultima = $data;
            }
        }

        return $ultima;
    }

    /**
     * O status que a caminhada deve ter depois de uma mudança nas etapas: completa vira concluída;
     * uma concluída que deixou de estar completa (etapa desfeita ou etapa nova na trilha) volta a
     * andar. Pausada e desistência só mudam por decisão de alguém.
     */
    public function statusDepois(string $atual): string
    {
        if ($this->completa()) {
            return $atual === DiscipuladoService::DESISTIU ? $atual : DiscipuladoService::CONCLUIDA;
        }

        return $atual === DiscipuladoService::CONCLUIDA ? DiscipuladoService::ANDAMENTO : $atual;
    }
}
