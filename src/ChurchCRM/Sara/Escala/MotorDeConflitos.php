<?php

namespace ChurchCRM\Sara\Escala;

use ChurchCRM\model\ChurchCRM\ExclusividadeMinisterioQuery;
use ChurchCRM\model\ChurchCRM\IndisponibilidadeQuery;
use ChurchCRM\model\ChurchCRM\LiberacaoConflito;
use ChurchCRM\model\ChurchCRM\RegraConflitoQuery;
use ChurchCRM\model\ChurchCRM\VolunteerAssignment;
use ChurchCRM\model\ChurchCRM\VolunteerAssignmentQuery;
use ChurchCRM\model\ChurchCRM\VolunteerMinistryQuery;
use ChurchCRM\model\ChurchCRM\VolunteerOccurrence;
use ChurchCRM\model\ChurchCRM\VolunteerScheduleQuery;
use ChurchCRM\Sara\Escala\Regras\Consecutivas;
use ChurchCRM\Sara\Escala\Regras\Exclusividade;
use ChurchCRM\Sara\Escala\Regras\Indisponibilidade;
use ChurchCRM\Sara\Escala\Regras\IntervaloMinimo;
use ChurchCRM\Sara\Escala\Regras\LimiteMensal;
use ChurchCRM\Sara\Escala\Regras\Sobreposicao;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Volunteer\Service\VolunteerScheduleService;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Connection\ConnectionInterface;

/**
 * Antes de escalar alguém, olha a pessoa em todos os ministérios e em todas as igrejas
 * (uma pessoa só tem uma agenda) e devolve o que as regras encontrarem.
 */
class MotorDeConflitos
{
    /** Escalações que ocupam a pessoa. */
    private const VIVAS = [VolunteerAssignment::STATUS_PENDING, VolunteerAssignment::STATUS_ACCEPTED];

    /** @var list<RegraDeConflito> */
    private array $regras;

    private ?VolunteerScheduleService $escalas;

    /** @var array<int, ?Servico> serviço já montado por ocorrência */
    private array $servicos = [];

    /** @param list<RegraDeConflito>|null $regras */
    public function __construct(?array $regras = null, ?VolunteerScheduleService $escalas = null)
    {
        $this->regras = $regras ?? [
            new Sobreposicao(),
            new Indisponibilidade(),
            new Exclusividade(),
            new IntervaloMinimo(),
            new LimiteMensal(),
            new Consecutivas(),
        ];
        $this->escalas = $escalas;
    }

    /**
     * Roda as regras ativas sobre um serviço já montado. Não toca o banco.
     *
     * @param list<Servico> $outros
     * @param list<PeriodoIndisponivel> $indisponibilidades
     *
     * @return list<Conflito>
     */
    public function avaliar(Servico $novo, array $outros, array $indisponibilidades, Configuracao $config): array
    {
        $conflitos = [];
        foreach ($this->regras as $regra) {
            if ($config->ativa($regra->chave())) {
                array_push($conflitos, ...$regra->avaliar($novo, $outros, $indisponibilidades, $config));
            }
        }

        return $conflitos;
    }

    /** @return list<Conflito> */
    public function verificar(int $pessoaId, VolunteerOccurrence $ocorrencia): array
    {
        return IgrejaContexto::semFiltro(function () use ($pessoaId, $ocorrencia): array {
            $novo = $this->servicoDa($ocorrencia);
            if ($novo === null) {
                return [];
            }
            $config = $this->configuracao($this->igrejaDoMinisterio($novo->ministerioId), $novo->ministerioId);

            return $this->avaliar($novo, $this->outrosServicos($pessoaId, $novo, $config), $this->indisponibilidadesDe($pessoaId), $config);
        });
    }

    /** @param list<Conflito> $conflitos @return list<Conflito> */
    public static function bloqueios(array $conflitos): array
    {
        return array_values(array_filter($conflitos, static fn (Conflito $c): bool => $c->bloqueia()));
    }

    /** @param list<Conflito> $bloqueios */
    public function registrarLiberacao(VolunteerAssignment $escalacao, int $ministerioId, array $bloqueios, string $justificativa, ?int $quemLiberou, ?ConnectionInterface $conexao = null): void
    {
        $igrejaId = $this->igrejaDoMinisterio($ministerioId);
        foreach ($bloqueios as $conflito) {
            (new LiberacaoConflito())
                ->setIgrejaId($igrejaId)
                ->setEscalacaoId((int) $escalacao->getId())
                ->setRegra($conflito->regra)
                ->setMensagem(mb_substr($conflito->mensagem, 0, 255))
                ->setJustificativa(mb_substr($justificativa, 0, 500))
                ->setPessoaId($quemLiberou)
                ->setData(DateTimeUtils::getToday())
                ->save($conexao);
        }
    }

    public function igrejaDoMinisterio(int $ministerioId): int
    {
        return (int) (IgrejaContexto::semFiltro(fn () => VolunteerMinistryQuery::create()->findPk($ministerioId))?->getIgrejaId() ?? 1);
    }

    /** Ajustes da igreja, sobrepostos pelos do ministério, sobre os valores padrão. */
    public function configuracao(int $igrejaId, ?int $ministerioId = null): Configuracao
    {
        $regras = Configuracao::PADRAO;
        $linhas = RegraConflitoQuery::create()->filterByIgrejaId($igrejaId)->find()->getData();
        usort($linhas, static fn ($a, $b): int => ($a->getMinisterioId() === null ? 0 : 1) <=> ($b->getMinisterioId() === null ? 0 : 1));
        foreach ($linhas as $linha) {
            $doMinisterio = $linha->getMinisterioId() !== null;
            if (!isset($regras[$linha->getRegra()]) || ($doMinisterio && (int) $linha->getMinisterioId() !== $ministerioId)) {
                continue;
            }
            $regras[$linha->getRegra()] = [
                'ativa' => (bool) $linha->getAtiva(),
                'severidade' => $linha->getSeveridade() === Conflito::BLOQUEIO ? Conflito::BLOQUEIO : Conflito::ALERTA,
                'valor' => $linha->getValor() === null ? $regras[$linha->getRegra()]['valor'] : (int) $linha->getValor(),
                'doMinisterio' => $doMinisterio,
            ];
        }
        $pares = [];
        foreach (ExclusividadeMinisterioQuery::create()->filterByIgrejaId($igrejaId)->find() as $par) {
            $pares[] = [(int) $par->getMinisterioA(), (int) $par->getMinisterioB()];
        }

        return new Configuracao($regras, $pares);
    }

    /** A ocorrência como o motor a enxerga: data, janela de horário, ministério e descrição. */
    public function servicoDa(VolunteerOccurrence $ocorrencia): ?Servico
    {
        $id = (int) $ocorrencia->getId();
        if (!array_key_exists($id, $this->servicos)) {
            $this->servicos[$id] = $this->montarServico($ocorrencia);
        }

        return $this->servicos[$id];
    }

    private function montarServico(VolunteerOccurrence $ocorrencia): ?Servico
    {
        $escala = VolunteerScheduleQuery::create()->findPk((int) $ocorrencia->getScheduleId());
        if ($escala === null) {
            return null;
        }
        $janela = ($this->escalas ??= new VolunteerScheduleService())->resolveOccurrenceWindow($ocorrencia);
        $inicio = $janela['start'] === null ? null : \DateTimeImmutable::createFromInterface($janela['start']);
        $fim = $janela['end'] === null ? null : \DateTimeImmutable::createFromInterface($janela['end']);
        $data = \DateTimeImmutable::createFromInterface($ocorrencia->getOccurrenceDate());
        $ministerio = VolunteerMinistryQuery::create()->findPk((int) $escala->getMinistryId());

        $quando = $inicio !== null ? $inicio->format('d/m H:i') : $data->format('d/m');
        $descricao = trim(($ministerio?->getName() ?? '') . ' · ' . $escala->getName() . ', ' . $quando, ' ·');

        return new Servico(
            $data,
            $inicio,
            $fim,
            (int) $escala->getMinistryId(),
            $descricao,
            $ocorrencia->getEventId() === null ? null : (int) $ocorrencia->getEventId(),
            (int) $ocorrencia->getId(),
        );
    }

    /** @return list<Servico> */
    private function outrosServicos(int $pessoaId, Servico $novo, Configuracao $config): array
    {
        $semanas = max(6, ($config->valor('consecutivas') ?? 0) + 1);
        $de = min($novo->data->modify('first day of this month'), $novo->data->modify('-' . $semanas . ' weeks'));
        $ate = max($novo->data->modify('last day of this month'), $novo->data->modify('+' . $semanas . ' weeks'));

        $servicos = [];
        $vistas = [];
        foreach ($this->escalacoesVivas($pessoaId, $de->format('Y-m-d'), $ate->format('Y-m-d')) as $escalacao) {
            $ocorrenciaId = (int) $escalacao->getOccurrenceId();
            if (isset($vistas[$ocorrenciaId])) {
                continue;
            }
            $vistas[$ocorrenciaId] = true;
            $ocorrencia = $escalacao->getOccurrence();
            $servico = $ocorrencia === null ? null : $this->servicoDa($ocorrencia);
            if ($servico !== null) {
                $servicos[] = $servico;
            }
        }

        return $servicos;
    }

    /**
     * As escalações que ocupam a pessoa entre duas datas ISO, em qualquer ministério e igreja.
     *
     * @return list<VolunteerAssignment>
     */
    public function escalacoesVivas(int $pessoaId, string $de, string $ate): array
    {
        return VolunteerAssignmentQuery::create()
            ->filterByPersonId($pessoaId)
            ->filterByStatus(self::VIVAS, Criteria::IN)
            ->useOccurrenceQuery()
                ->filterByStatus(VolunteerOccurrence::STATUS_SCHEDULED)
                ->filterByOccurrenceDate(['min' => $de, 'max' => $ate])
            ->endUse()
            ->find()
            ->getData();
    }

    /** @return list<PeriodoIndisponivel> */
    public function indisponibilidadesDe(int $pessoaId): array
    {
        $periodos = [];
        foreach (IndisponibilidadeQuery::create()->filterByPessoaId($pessoaId)->find() as $linha) {
            $periodos[] = PeriodoIndisponivel::daLinha($linha);
        }

        return $periodos;
    }
}
