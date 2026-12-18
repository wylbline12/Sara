<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Revisao;

use ChurchCRM\model\ChurchCRM\CaminhadaQuery;
use ChurchCRM\model\ChurchCRM\CandidatoDaRevisao;
use ChurchCRM\model\ChurchCRM\Celula;
use ChurchCRM\model\ChurchCRM\CelulaQuery;
use ChurchCRM\model\ChurchCRM\MembroDaCelulaQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\TarefaDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\Trilha;
use ChurchCRM\model\ChurchCRM\TrilhaQuery;
use ChurchCRM\Sara\Celulas\CelulaService;
use ChurchCRM\Sara\Discipulado\DiscipuladoService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Depois do encontro: quem foi à Revisão entra numa célula e começa uma trilha de discipulado, com
 * o líder que acompanhou como mentor. Quando as duas coisas estão feitas, a conversa pós-encontro
 * sai da lista de tarefas.
 */
final class PosEncontroDaRevisaoService
{
    public function __construct(private readonly RevisaoDeVidasService $revisao = new RevisaoDeVidasService())
    {
    }

    /** Já pode encaminhar: inscrito que chegou ao encontro, ou o encontro já começou. */
    public static function podeEncaminhar(string $etapa, bool $desistiu, bool $chegou, string $inicio, string $hoje): bool
    {
        return !$desistiu && $etapa === RevisaoDeVidasService::INSCRITO && ($chegou || $hoje >= $inicio);
    }

    /** @return list<Celula> as células ativas de que a pessoa participa ou que lidera */
    public function celulasDa(int $pessoaId): array
    {
        $participa = array_map('intval', MembroDaCelulaQuery::create()->filterByPessoaId($pessoaId)->select(['CelulaId'])->find()->toArray());

        return iterator_to_array(CelulaQuery::create()
            ->filterByAtiva(true)
            ->condition('participa', 'Celula.Id IN ?', $participa === [] ? [0] : $participa)
            ->condition('lidera', 'Celula.LiderId = ?', $pessoaId)
            ->where(['participa', 'lidera'], Criteria::LOGICAL_OR)
            ->orderByNome()
            ->find(), false);
    }

    /** @return list<Trilha> as trilhas em que a pessoa está caminhando agora */
    public function trilhasDa(int $pessoaId): array
    {
        $ids = array_map('intval', CaminhadaQuery::create()->filterByPessoaId($pessoaId)
            ->filterByStatus([DiscipuladoService::ANDAMENTO, DiscipuladoService::PAUSADA, DiscipuladoService::CONCLUIDA], Criteria::IN)
            ->select(['TrilhaId'])->find()->toArray());

        return $ids === [] ? [] : iterator_to_array(TrilhaQuery::create()->filterById($ids, Criteria::IN)->orderByNome()->find(), false);
    }

    /** @return array<int, string> células ativas da igreja que o usuário pode ver */
    public function opcoesDeCelula(): array
    {
        $opcoes = [];
        foreach (CelulaQuery::create()->filterByIgrejaId(IgrejaContexto::id())->filterByAtiva(true)->orderByNome()->find() as $c) {
            $opcoes[(int) $c->getId()] = (string) $c->getNome();
        }

        return $opcoes;
    }

    /** @return array<int, string> trilhas ativas da igreja */
    public function opcoesDeTrilha(): array
    {
        $opcoes = [];
        foreach (TrilhaQuery::create()->filterByIgrejaId(IgrejaContexto::id())->filterByAtiva(true)->orderByNome()->find() as $t) {
            $opcoes[(int) $t->getId()] = (string) $t->getNome();
        }

        return $opcoes;
    }

    /** @throws \InvalidArgumentException */
    public function colocarNaCelula(CandidatoDaRevisao $candidato, int $celulaId, int $autorId): void
    {
        $celulas = new CelulaService();
        $celula = $celulas->celula(IgrejaContexto::id(), $celulaId) ?? throw new \InvalidArgumentException(gettext('Escolha uma célula.'));
        $celulas->adicionarParticipante($celula, (int) $candidato->getPessoaId());
        $this->revisao->registrar($candidato, 'celula', sprintf(gettext('Entrou na célula %s'), (string) $celula->getNome()), $autorId);
        $this->concluirSeEncaminhado($candidato);
    }

    /** @throws \InvalidArgumentException */
    public function comecarTrilha(CandidatoDaRevisao $candidato, int $trilhaId, int $autorId): void
    {
        $discipulado = new DiscipuladoService();
        $trilha = $discipulado->trilha(IgrejaContexto::id(), $trilhaId) ?? throw new \InvalidArgumentException(gettext('Escolha uma trilha.'));
        $resultado = $discipulado->inscrever($trilha, ['pessoa' => (int) $candidato->getPessoaId(), 'mentor' => (int) $candidato->getLiderId()], $autorId);
        if ($resultado['caminhada'] === null) {
            throw new \InvalidArgumentException((string) (array_values($resultado['erros'])[0] ?? gettext('Não deu para começar a trilha.')));
        }
        $this->revisao->registrar($candidato, 'trilha', sprintf(gettext('Começou a trilha %s'), (string) $trilha->getNome()), $autorId);
        $this->concluirSeEncaminhado($candidato);
    }

    /**
     * Quem foi ao encontro e ainda falta encaminhar, para a lista do pós-encontro.
     *
     * @param list<array{candidato: CandidatoDaRevisao, pessoa: ?Person}> $participantes
     *
     * @return list<array{candidato: CandidatoDaRevisao, pessoa: ?Person, celula: bool, trilha: bool}>
     */
    public function encaminhamentos(array $participantes): array
    {
        $ids = array_map(static fn (array $p): int => (int) $p['candidato']->getPessoaId(), $participantes);
        if ($ids === []) {
            return [];
        }
        $ativas = array_map('intval', CelulaQuery::create()->filterByAtiva(true)->select(['Id'])->find()->toArray());
        $comCelula = array_flip(array_merge(
            $ativas === [] ? [] : array_map('intval', MembroDaCelulaQuery::create()->filterByPessoaId($ids, Criteria::IN)
                ->filterByCelulaId($ativas, Criteria::IN)->select(['PessoaId'])->find()->toArray()),
            array_map('intval', CelulaQuery::create()->filterByAtiva(true)->filterByLiderId($ids, Criteria::IN)->select(['LiderId'])->find()->toArray())
        ));
        $comTrilha = array_flip(array_map('intval', CaminhadaQuery::create()->filterByPessoaId($ids, Criteria::IN)
            ->filterByStatus([DiscipuladoService::ANDAMENTO, DiscipuladoService::PAUSADA, DiscipuladoService::CONCLUIDA], Criteria::IN)
            ->select(['PessoaId'])->find()->toArray()));

        return array_map(static fn (array $p): array => $p + [
            'celula' => isset($comCelula[(int) $p['candidato']->getPessoaId()]),
            'trilha' => isset($comTrilha[(int) $p['candidato']->getPessoaId()]),
        ], $participantes);
    }

    private function concluirSeEncaminhado(CandidatoDaRevisao $candidato): void
    {
        $pessoa = (int) $candidato->getPessoaId();
        if ($this->celulasDa($pessoa) === [] || $this->trilhasDa($pessoa) === []) {
            return;
        }
        $agora = new \DateTimeImmutable();
        foreach (TarefaDaRevisaoQuery::create()->filterByCandidatoId((int) $candidato->getId())->filterByChave('pos-encontro')->filterByConcluidaEm(null, Criteria::ISNULL)->find() as $t) {
            $t->setConcluidaEm($agora)->save();
        }
    }
}
