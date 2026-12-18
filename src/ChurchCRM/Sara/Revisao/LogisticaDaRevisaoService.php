<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Revisao;

use ChurchCRM\model\ChurchCRM\CandidatoDaRevisao;
use ChurchCRM\model\ChurchCRM\CandidatoDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\QuartoDaRevisao;
use ChurchCRM\model\ChurchCRM\QuartoDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\RevisaoDeVidas;
use ChurchCRM\model\ChurchCRM\ServoDaRevisao;
use ChurchCRM\model\ChurchCRM\ServoDaRevisaoQuery;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * A logística do encontro: quartos do sítio e quem dorme em cada um, a equipe que serve, como cada
 * inscrito chega e o check-in na chegada.
 */
final class LogisticaDaRevisaoService
{
    public const PUBLICOS = ['masculino', 'feminino', 'misto'];
    public const TRANSPORTES = ['onibus', 'carona', 'proprio'];

    public function __construct(private readonly RevisaoDeVidasService $revisao = new RevisaoDeVidasService())
    {
    }

    public static function nomeDoPublico(string $publico): string
    {
        return match ($publico) {
            'masculino' => gettext('Homens'),
            'feminino' => gettext('Mulheres'),
            default => gettext('Misto'),
        };
    }

    public static function nomeDoTransporte(string $transporte): string
    {
        return match ($transporte) {
            'onibus' => gettext('Ônibus da igreja'),
            'carona' => gettext('Carona'),
            'proprio' => gettext('Vai por conta própria'),
            default => gettext('Não definido'),
        };
    }

    /**
     * Distribui quem está sem quarto pelas vagas livres: homens em quartos de homens, mulheres em
     * quartos de mulheres, e o que sobrar nos mistos. Quem não cabe fica de fora.
     *
     * @param array<int, string>                                $pessoas pessoa => masculino, feminino ou '' (não informado)
     * @param array<int, array{publico: string, livres: int}>   $quartos na ordem em que devem encher
     *
     * @return array<int, int> pessoa => quarto
     */
    public static function distribuir(array $pessoas, array $quartos): array
    {
        $alocacao = [];
        foreach ($pessoas as $pessoa => $sexo) {
            foreach ([$sexo, 'misto'] as $publico) {
                if ($publico === '') {
                    continue;
                }
                foreach ($quartos as $quarto => $q) {
                    if ($q['publico'] === $publico && $q['livres'] > 0) {
                        $alocacao[$pessoa] = $quarto;
                        --$quartos[$quarto]['livres'];
                        continue 3;
                    }
                }
            }
        }

        return $alocacao;
    }

    public static function sexoDa(?Person $pessoa): string
    {
        return match ((int) $pessoa?->getGender()) {
            1 => 'masculino',
            2 => 'feminino',
            default => '',
        };
    }

    /** @return list<QuartoDaRevisao> */
    public function quartos(RevisaoDeVidas $evento): array
    {
        return iterator_to_array(QuartoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->orderByNome()->find(), false);
    }

    /**
     * Os inscritos que vão ao encontro, com a pessoa.
     *
     * @return list<array{candidato: CandidatoDaRevisao, pessoa: ?Person}>
     */
    public function inscritos(RevisaoDeVidas $evento): array
    {
        $candidatos = iterator_to_array(CandidatoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())
            ->filterByEtapa(RevisaoDeVidasService::INSCRITO)->filterByDesistiu(false)->find(), false);
        $pessoas = [];
        if ($candidatos !== []) {
            foreach (PersonQuery::create()->filterById(array_map(static fn (CandidatoDaRevisao $c): int => (int) $c->getPessoaId(), $candidatos))->find() as $p) {
                $pessoas[(int) $p->getId()] = $p;
            }
        }
        $lista = array_map(static fn (CandidatoDaRevisao $c): array => ['candidato' => $c, 'pessoa' => $pessoas[(int) $c->getPessoaId()] ?? null], $candidatos);
        usort($lista, static fn (array $a, array $b): int => strcoll((string) $a['pessoa']?->getFullName(), (string) $b['pessoa']?->getFullName()));

        return $lista;
    }

    /** @return list<array{servo: ServoDaRevisao, pessoa: ?Person}> */
    public function servos(RevisaoDeVidas $evento): array
    {
        $lista = [];
        foreach (ServoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->orderByFuncao()->find() as $s) {
            $lista[] = ['servo' => $s, 'pessoa' => PersonQuery::create()->findPk((int) $s->getPessoaId())];
        }

        return $lista;
    }

    /**
     * Quantas pessoas, inscritos e servos, há em cada quarto.
     *
     * @return array<int, int>
     */
    public function ocupacao(RevisaoDeVidas $evento): array
    {
        $ocupados = [];
        foreach ($this->inscritos($evento) as $item) {
            $q = (int) $item['candidato']->getQuartoId();
            if ($q > 0) {
                $ocupados[$q] = ($ocupados[$q] ?? 0) + 1;
            }
        }
        foreach (ServoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->filterByQuartoId(null, Criteria::ISNOTNULL)->find() as $s) {
            $ocupados[(int) $s->getQuartoId()] = ($ocupados[(int) $s->getQuartoId()] ?? 0) + 1;
        }

        return $ocupados;
    }

    /** @throws \InvalidArgumentException */
    public function novoQuarto(RevisaoDeVidas $evento, array $dados): void
    {
        $nome = mb_substr(trim((string) ($dados['nome'] ?? '')), 0, 60);
        $capacidade = trim((string) ($dados['capacidade'] ?? ''));
        $publico = (string) ($dados['publico'] ?? 'misto');
        if ($nome === '') {
            throw new \InvalidArgumentException(gettext('Dê um nome ao quarto, por exemplo "Chalé 1".'));
        }
        if (!ctype_digit($capacidade) || (int) $capacidade < 1 || (int) $capacidade > 500) {
            throw new \InvalidArgumentException(gettext('Informe quantas pessoas cabem no quarto.'));
        }
        (new QuartoDaRevisao())
            ->setRevisaoId((int) $evento->getId())
            ->setNome($nome)
            ->setCapacidade((int) $capacidade)
            ->setPublico(in_array($publico, self::PUBLICOS, true) ? $publico : 'misto')
            ->save();
    }

    public function removerQuarto(RevisaoDeVidas $evento, int $quartoId): void
    {
        QuartoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->filterById($quartoId)->delete();
    }

    /** Põe no quarto quem ainda não tem um. @return int quantos foram alocados */
    public function distribuirSemQuarto(RevisaoDeVidas $evento): int
    {
        $ocupacao = $this->ocupacao($evento);
        $quartos = [];
        foreach ($this->quartos($evento) as $q) {
            $quartos[(int) $q->getId()] = ['publico' => (string) $q->getPublico(), 'livres' => max(0, (int) $q->getCapacidade() - ($ocupacao[(int) $q->getId()] ?? 0))];
        }
        $semQuarto = [];
        $candidatos = [];
        foreach ($this->inscritos($evento) as $item) {
            if ($item['candidato']->getQuartoId() === null) {
                $semQuarto[(int) $item['candidato']->getId()] = self::sexoDa($item['pessoa']);
                $candidatos[(int) $item['candidato']->getId()] = $item['candidato'];
            }
        }
        $alocacao = self::distribuir($semQuarto, $quartos);
        foreach ($alocacao as $candidato => $quarto) {
            $candidatos[$candidato]->setQuartoId($quarto)->save();
        }

        return count($alocacao);
    }

    /** @throws \InvalidArgumentException */
    public function ajustarInscrito(RevisaoDeVidas $evento, CandidatoDaRevisao $candidato, array $dados): void
    {
        if ((int) $candidato->getRevisaoId() !== (int) $evento->getId()) {
            throw new \InvalidArgumentException(gettext('Esta pessoa não é desta Revisão.'));
        }
        $quarto = (int) ($dados['quarto'] ?? 0);
        if ($quarto !== 0 && QuartoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->filterById($quarto)->count() === 0) {
            throw new \InvalidArgumentException(gettext('Quarto não encontrado.'));
        }
        $transporte = (string) ($dados['transporte'] ?? '');
        $candidato->setQuartoId($quarto === 0 ? null : $quarto)
            ->setTransporte(in_array($transporte, self::TRANSPORTES, true) ? $transporte : null)
            ->save();
    }

    /** Marca a chegada ao encontro. Devolve false se a pessoa já tinha chegado. */
    public function checkin(CandidatoDaRevisao $candidato, int $autorId): bool
    {
        if ($candidato->getCheckinEm() !== null) {
            return false;
        }
        $candidato->setCheckinEm(new \DateTimeImmutable())->save();
        $this->revisao->registrar($candidato, 'checkin', gettext('Chegou ao encontro'), $autorId);

        return true;
    }

    /** @throws \InvalidArgumentException */
    public function novoServo(RevisaoDeVidas $evento, int $pessoaId, string $funcao): void
    {
        $funcao = mb_substr(trim($funcao), 0, 60);
        if ($funcao === '') {
            throw new \InvalidArgumentException(gettext('Diga em que a pessoa vai servir, por exemplo "Cozinha".'));
        }
        if (PersonQuery::create()->findPk($pessoaId) === null) {
            throw new \InvalidArgumentException(gettext('Pessoa não encontrada.'));
        }
        if (ServoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->filterByPessoaId($pessoaId)->count() > 0) {
            throw new \InvalidArgumentException(gettext('Esta pessoa já está na equipe desta Revisão.'));
        }
        (new ServoDaRevisao())->setRevisaoId((int) $evento->getId())->setPessoaId($pessoaId)->setFuncao($funcao)->save();
    }

    /** @throws \InvalidArgumentException */
    public function ajustarServo(RevisaoDeVidas $evento, int $servoId, array $dados): void
    {
        $servo = ServoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->findOneById($servoId)
            ?? throw new \InvalidArgumentException(gettext('Servo não encontrado.'));
        if (($dados['remover'] ?? '') === '1') {
            $servo->delete();

            return;
        }
        $quarto = (int) ($dados['quarto'] ?? 0);
        if ($quarto !== 0 && QuartoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->filterById($quarto)->count() === 0) {
            throw new \InvalidArgumentException(gettext('Quarto não encontrado.'));
        }
        $servo->setQuartoId($quarto === 0 ? null : $quarto)->save();
    }

    /**
     * Pessoas que ainda não estão na equipe desta Revisão.
     *
     * @return list<Person>
     */
    public function pessoasParaServir(RevisaoDeVidas $evento, string $busca): array
    {
        $busca = trim($busca);
        if (mb_strlen($busca) < 2) {
            return [];
        }
        $jaServem = array_map('intval', ServoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->select(['PessoaId'])->find()->toArray());
        $consulta = PersonQuery::create()
            ->where("CONCAT(person_per.per_FirstName, ' ', person_per.per_LastName) LIKE ?", '%' . addcslashes($busca, '%_') . '%')
            ->orderByFirstName()
            ->limit(10);
        if ($jaServem !== []) {
            $consulta->filterById($jaServem, Criteria::NOT_IN);
        }

        return iterator_to_array($consulta->find(), false);
    }
}
