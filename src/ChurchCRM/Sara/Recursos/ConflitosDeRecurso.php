<?php

namespace ChurchCRM\Sara\Recursos;

use ChurchCRM\model\ChurchCRM\Recurso;
use ChurchCRM\Sara\Escala\Conflito;

/**
 * O motor de conflitos para salas e equipamentos: antes de reservar ou emprestar, olha tudo o que
 * já ocupa o item no período. Bloqueio impede; alerta só avisa. Só o choque com outra reserva pode
 * ser liberado, por quem gerencia o patrimônio e com justificativa.
 */
final class ConflitosDeRecurso
{
    public const INATIVO = 'inativo';
    public const NAO_RESERVAVEL = 'nao_reservavel';
    public const NAO_EMPRESTAVEL = 'nao_emprestavel';
    public const CHOQUE = 'choque';
    public const EMPRESTADO = 'emprestado';
    public const MANUTENCAO = 'manutencao';
    public const FOLGA = 'folga';
    public const CAPACIDADE = 'capacidade';

    public const LIBERAVEIS = [self::CHOQUE];

    /**
     * @param list<Ocupacao> $ocupacoes tudo o que toca o item perto do período
     *
     * @return list<Conflito>
     */
    public static function avaliar(
        Recurso $recurso,
        \DateTimeImmutable $inicio,
        \DateTimeImmutable $fim,
        array $ocupacoes,
        ?int $pessoas = null,
        bool $emprestimo = false,
    ): array {
        $conflitos = [];
        if (!$recurso->getAtivo()) {
            $conflitos[] = new Conflito(self::INATIVO, Conflito::BLOQUEIO, gettext('Este item foi dado baixa e não está mais em uso.'));
        }
        if ($emprestimo && !$recurso->getEmprestavel()) {
            $conflitos[] = new Conflito(self::NAO_EMPRESTAVEL, Conflito::BLOQUEIO, gettext('Este item não sai emprestado.'));
        }
        if (!$emprestimo && !$recurso->getReservavel()) {
            $conflitos[] = new Conflito(self::NAO_RESERVAVEL, Conflito::BLOQUEIO, gettext('Este item não aceita reservas.'));
        }

        $folga = (int) $recurso->getFolga();
        foreach ($ocupacoes as $ocupacao) {
            if ($ocupacao->sobrepoe($inicio, $fim)) {
                $conflitos[] = match ($ocupacao->tipo) {
                    Ocupacao::RESERVA => new Conflito(self::CHOQUE, Conflito::BLOQUEIO, sprintf(gettext('Já reservado: %1$s (%2$s)'), $ocupacao->descricao, $ocupacao->quando())),
                    Ocupacao::EMPRESTIMO => new Conflito(self::EMPRESTADO, Conflito::BLOQUEIO, sprintf(gettext('Emprestado para %1$s (%2$s)'), $ocupacao->descricao, $ocupacao->quando())),
                    default => new Conflito(self::MANUTENCAO, Conflito::BLOQUEIO, sprintf(gettext('Em manutenção: %1$s (%2$s)'), $ocupacao->descricao, $ocupacao->quando())),
                };
                continue;
            }
            $livre = $ocupacao->folgaAte($inicio, $fim);
            if ($ocupacao->tipo === Ocupacao::RESERVA && $livre !== null && $livre < $folga) {
                $conflitos[] = new Conflito(self::FOLGA, Conflito::ALERTA, sprintf(
                    gettext('Só %1$d min entre esta e outra reserva (%2$s, %3$s); o combinado para este item é %4$d min.'),
                    $livre,
                    $ocupacao->descricao,
                    $ocupacao->quando(),
                    $folga
                ));
            }
        }

        $capacidade = $recurso->getCapacidade();
        if ($pessoas !== null && $capacidade !== null && $capacidade > 0 && $pessoas > $capacidade) {
            $conflitos[] = new Conflito(self::CAPACIDADE, Conflito::ALERTA, sprintf(gettext('Esperadas %1$d pessoas; a sala comporta %2$d.'), $pessoas, $capacidade));
        }

        return $conflitos;
    }

    /** @param list<Conflito> $conflitos */
    public static function temBloqueio(array $conflitos): bool
    {
        foreach ($conflitos as $conflito) {
            if ($conflito->bloqueia()) {
                return true;
            }
        }

        return false;
    }

    /** Há bloqueio, e todos os bloqueios podem ser liberados com justificativa. @param list<Conflito> $conflitos */
    public static function liberavel(array $conflitos): bool
    {
        $bloqueios = array_filter($conflitos, static fn (Conflito $c): bool => $c->bloqueia());
        foreach ($bloqueios as $conflito) {
            if (!in_array($conflito->regra, self::LIBERAVEIS, true)) {
                return false;
            }
        }

        return $bloqueios !== [];
    }
}
