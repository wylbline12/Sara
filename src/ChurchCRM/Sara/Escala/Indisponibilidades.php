<?php

namespace ChurchCRM\Sara\Escala;

use ChurchCRM\model\ChurchCRM\Indisponibilidade;
use ChurchCRM\model\ChurchCRM\IndisponibilidadeQuery;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Utils\DateTimeUtils;

/**
 * Os avisos de "não posso servir" de uma pessoa. Valem em todas as igrejas e ministérios,
 * porque a pessoa é uma só; a igreja gravada é só a dela no momento do registro.
 */
class Indisponibilidades
{
    public const MAX_MOTIVO = 255;

    /**
     * Os avisos que ainda podem bloquear uma escala: recorrentes sem fim ou com fim futuro e
     * períodos que não terminaram. Os de data marcada vêm primeiro, pela data.
     *
     * @return list<array<string, mixed>>
     */
    public function daPessoa(int $pessoaId): array
    {
        $hoje = DateTimeUtils::getTodayDate();
        $lista = [];
        foreach (IndisponibilidadeQuery::create()->filterByPessoaId($pessoaId)->orderById()->find() as $linha) {
            $fim = $linha->getDataFim('Y-m-d') ?: ($linha->getTipo() === PeriodoIndisponivel::PERIODO ? $linha->getDataInicio('Y-m-d') : null);
            if ($fim !== null && $fim < $hoje) {
                continue;
            }
            $lista[] = $this->paraArray($linha);
        }
        usort($lista, static fn (array $a, array $b): int => [$a['tipo'] !== PeriodoIndisponivel::PERIODO, $a['dataInicio'] ?? ''] <=> [$b['tipo'] !== PeriodoIndisponivel::PERIODO, $b['dataInicio'] ?? '']);

        return $lista;
    }

    /**
     * @param array<string, mixed> $dados tipo, dataInicio, dataFim, diaSemana, ordem, horaInicio, horaFim, motivo
     *
     * @throws \InvalidArgumentException com a mensagem para a pessoa
     */
    public function criar(int $pessoaId, array $dados, ?int $criadoPor): array
    {
        $pessoa = PersonQuery::create()->findPk($pessoaId);
        if ($pessoa === null) {
            throw new \InvalidArgumentException(gettext('Pessoa não encontrada.'));
        }
        $valores = self::validar($dados);

        $igual = IndisponibilidadeQuery::create()
            ->filterByPessoaId($pessoaId)
            ->filterByTipo($valores['tipo'])
            ->filterByDataInicio($valores['dataInicio'])
            ->filterByDataFim($valores['dataFim'])
            ->filterByDiaSemana($valores['diaSemana'])
            ->filterByOrdem($valores['ordem'])
            ->filterByHoraInicio($valores['horaInicio'])
            ->filterByHoraFim($valores['horaFim'])
            ->findOne();
        if ($igual !== null) {
            return $this->paraArray($igual);
        }

        $linha = new Indisponibilidade();
        $linha->setPessoaId($pessoaId)
            ->setIgrejaId((int) ($pessoa->getIgrejaId() ?: 1))
            ->setTipo($valores['tipo'])
            ->setDataInicio($valores['dataInicio'])
            ->setDataFim($valores['dataFim'])
            ->setDiaSemana($valores['diaSemana'])
            ->setOrdem($valores['ordem'])
            ->setHoraInicio($valores['horaInicio'])
            ->setHoraFim($valores['horaFim'])
            ->setMotivo($valores['motivo'] === '' ? null : $valores['motivo'])
            ->setCriadoEm(DateTimeUtils::getToday())
            ->setCriadoPor($criadoPor);
        $linha->save();

        return $this->paraArray($linha);
    }

    /** Remove o aviso se ele for da pessoa. Devolve falso quando não existe ou é de outra pessoa. */
    public function remover(int $id, int $pessoaId): bool
    {
        $linha = IndisponibilidadeQuery::create()->findPk($id);
        if ($linha === null || (int) $linha->getPessoaId() !== $pessoaId) {
            return false;
        }
        $linha->delete();

        return true;
    }

    /**
     * @param array<string, mixed> $dados
     * @param string|null $hoje data ISO de referência; sem ela, hoje na igreja
     *
     * @return array{tipo: string, dataInicio: ?string, dataFim: ?string, diaSemana: ?int, ordem: ?int, horaInicio: ?string, horaFim: ?string, motivo: string}
     */
    public static function validar(array $dados, ?string $hoje = null): array
    {
        $tipo = (string) ($dados['tipo'] ?? '');
        if (!in_array($tipo, [PeriodoIndisponivel::PERIODO, PeriodoIndisponivel::SEMANAL, PeriodoIndisponivel::MENSAL], true)) {
            throw new \InvalidArgumentException(gettext('Escolha se é um período, toda semana ou uma semana do mês.'));
        }

        $dataInicio = self::data($dados['dataInicio'] ?? null);
        $dataFim = self::data($dados['dataFim'] ?? null);
        $diaSemana = null;
        $ordem = null;

        if ($tipo === PeriodoIndisponivel::PERIODO) {
            if ($dataInicio === null) {
                throw new \InvalidArgumentException(gettext('Informe a data de início.'));
            }
            $dataFim ??= $dataInicio;
            if ($dataFim < ($hoje ?? DateTimeUtils::getTodayDate())) {
                throw new \InvalidArgumentException(gettext('Esse período já passou.'));
            }
        } else {
            $diaSemana = self::inteiro($dados['diaSemana'] ?? null, 0, 6);
            if ($diaSemana === null) {
                throw new \InvalidArgumentException(gettext('Escolha o dia da semana.'));
            }
            if ($tipo === PeriodoIndisponivel::MENSAL) {
                $ordem = self::inteiro($dados['ordem'] ?? null, 1, 5);
                if ($ordem === null) {
                    throw new \InvalidArgumentException(gettext('Escolha a semana do mês.'));
                }
            }
        }
        if ($dataInicio !== null && $dataFim !== null && $dataFim < $dataInicio) {
            throw new \InvalidArgumentException(gettext('A data final vem antes da inicial.'));
        }

        $horaInicio = self::hora($dados['horaInicio'] ?? null);
        $horaFim = self::hora($dados['horaFim'] ?? null);
        if (($horaInicio === null) !== ($horaFim === null)) {
            throw new \InvalidArgumentException(gettext('Informe as duas horas, ou nenhuma para o dia todo.'));
        }
        if ($horaInicio !== null && $horaFim <= $horaInicio) {
            throw new \InvalidArgumentException(gettext('A hora final precisa ser depois da inicial.'));
        }

        $motivo = trim((string) ($dados['motivo'] ?? ''));
        if (mb_strlen($motivo) > self::MAX_MOTIVO) {
            $motivo = mb_substr($motivo, 0, self::MAX_MOTIVO);
        }

        return [
            'tipo' => $tipo,
            'dataInicio' => $dataInicio,
            'dataFim' => $dataFim,
            'diaSemana' => $diaSemana,
            'ordem' => $ordem,
            'horaInicio' => $horaInicio,
            'horaFim' => $horaFim,
            'motivo' => $motivo,
        ];
    }

    /** @return array<string, mixed> */
    private function paraArray(Indisponibilidade $linha): array
    {
        $periodo = PeriodoIndisponivel::daLinha($linha);

        return [
            'id' => (int) $linha->getId(),
            'tipo' => $periodo->tipo,
            'dataInicio' => $periodo->dataInicio,
            'dataFim' => $periodo->dataFim,
            'diaSemana' => $periodo->diaSemana,
            'ordem' => $periodo->ordem,
            'horaInicio' => $periodo->horaInicio === null ? null : substr($periodo->horaInicio, 0, 5),
            'horaFim' => $periodo->horaFim === null ? null : substr($periodo->horaFim, 0, 5),
            'motivo' => $periodo->motivo,
            'descricao' => $periodo->descricao(),
        ];
    }

    private static function data(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        $iso = DateTimeUtils::parseIsoDate($valor, 2000);
        if ($iso === '') {
            throw new \InvalidArgumentException(gettext('Data inválida.'));
        }

        return $iso;
    }

    private static function hora(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (!is_scalar($valor) || !preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:00)?$/', (string) $valor, $m)) {
            throw new \InvalidArgumentException(gettext('Hora inválida.'));
        }

        return $m[1] . ':' . $m[2] . ':00';
    }

    private static function inteiro(mixed $valor, int $min, int $max): ?int
    {
        if ($valor === null || $valor === '' || !is_numeric($valor)) {
            return null;
        }
        $n = (int) $valor;

        return $n >= $min && $n <= $max ? $n : null;
    }
}
