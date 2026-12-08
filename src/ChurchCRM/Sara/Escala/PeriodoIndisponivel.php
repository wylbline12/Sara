<?php

namespace ChurchCRM\Sara\Escala;

use ChurchCRM\model\ChurchCRM\Indisponibilidade;

/**
 * Uma indisponibilidade declarada, já lida do banco: um período de datas, um dia da semana
 * toda semana, ou um dia da semana numa semana do mês (5 = a última). Horas opcionais
 * limitam o bloqueio a parte do dia.
 */
final class PeriodoIndisponivel
{
    public const PERIODO = 'periodo';
    public const SEMANAL = 'semanal';
    public const MENSAL = 'mensal';

    public function __construct(
        public readonly string $tipo,
        public readonly ?string $dataInicio = null,
        public readonly ?string $dataFim = null,
        public readonly ?int $diaSemana = null,
        public readonly ?int $ordem = null,
        public readonly ?string $horaInicio = null,
        public readonly ?string $horaFim = null,
        public readonly string $motivo = '',
    ) {
    }

    public static function daLinha(Indisponibilidade $linha): self
    {
        return new self(
            (string) $linha->getTipo(),
            $linha->getDataInicio('Y-m-d') ?: null,
            $linha->getDataFim('Y-m-d') ?: null,
            $linha->getDiaSemana() === null ? null : (int) $linha->getDiaSemana(),
            $linha->getOrdem() === null ? null : (int) $linha->getOrdem(),
            $linha->getHoraInicio('H:i:s') ?: null,
            $linha->getHoraFim('H:i:s') ?: null,
            (string) $linha->getMotivo(),
        );
    }

    public function vale(Servico $servico): bool
    {
        if (!$this->valeNoDia($servico->data)) {
            return false;
        }
        if ($this->horaInicio === null || $this->horaFim === null || !$servico->temHorario()) {
            return true;
        }
        $dia = $servico->data->format('Y-m-d');
        $de = new \DateTimeImmutable($dia . ' ' . $this->horaInicio, $servico->inicio->getTimezone());
        $ate = new \DateTimeImmutable($dia . ' ' . $this->horaFim, $servico->inicio->getTimezone());

        return $servico->inicio < $ate && $servico->fim > $de;
    }

    private function valeNoDia(\DateTimeImmutable $data): bool
    {
        $dia = $data->format('Y-m-d');
        $semana = (int) $data->format('w');

        return match ($this->tipo) {
            self::PERIODO => $this->dataInicio !== null
                && $dia >= $this->dataInicio
                && $dia <= ($this->dataFim ?? $this->dataInicio),
            self::SEMANAL => $this->diaSemana === $semana && $this->dentroDoPeriodo($dia),
            self::MENSAL => $this->diaSemana === $semana && $this->naOrdem($data) && $this->dentroDoPeriodo($dia),
            default => false,
        };
    }

    /** Semanal e mensal valem sempre, ou só entre as datas quando elas foram dadas. */
    private function dentroDoPeriodo(string $dia): bool
    {
        return ($this->dataInicio === null || $dia >= $this->dataInicio)
            && ($this->dataFim === null || $dia <= $this->dataFim);
    }

    private function naOrdem(\DateTimeImmutable $data): bool
    {
        $diaDoMes = (int) $data->format('j');
        if ($this->ordem === 5) {
            return $diaDoMes + 7 > (int) $data->format('t');
        }

        return $this->ordem !== null && intdiv($diaDoMes - 1, 7) + 1 === $this->ordem;
    }

    public function descricao(): string
    {
        $dia = $this->diaSemana ?? 0;
        $nome = [gettext('domingo'), gettext('segunda-feira'), gettext('terça-feira'), gettext('quarta-feira'), gettext('quinta-feira'), gettext('sexta-feira'), gettext('sábado')][$dia];
        $masculino = $dia === 0 || $dia === 6;
        $texto = match ($this->tipo) {
            self::SEMANAL => sprintf($masculino ? gettext('todo %s') : gettext('toda %s'), $nome),
            self::MENSAL => $this->ordem === 5
                ? sprintf($masculino ? gettext('no último %s do mês') : gettext('na última %s do mês'), $nome)
                : sprintf($masculino ? gettext('no %dº %s do mês') : gettext('na %dª %s do mês'), $this->ordem ?? 1, $nome),
            default => $this->dataFim !== null && $this->dataFim !== $this->dataInicio
                ? sprintf(gettext('de %s a %s'), self::br($this->dataInicio), self::br($this->dataFim))
                : sprintf(gettext('em %s'), self::br($this->dataInicio)),
        };
        if ($this->horaInicio !== null && $this->horaFim !== null) {
            $texto .= sprintf(gettext(', das %s às %s'), substr($this->horaInicio, 0, 5), substr($this->horaFim, 0, 5));
        }

        return $this->motivo !== '' ? $texto . ' (' . $this->motivo . ')' : $texto;
    }

    private static function br(?string $iso): string
    {
        return $iso === null ? '' : implode('/', array_reverse(explode('-', $iso)));
    }
}
