<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Revisao;

use ChurchCRM\model\ChurchCRM\CandidatoDaRevisao;
use ChurchCRM\model\ChurchCRM\CandidatoDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\Contribuicao;
use ChurchCRM\model\ChurchCRM\ContribuicaoQuery;
use ChurchCRM\model\ChurchCRM\PagamentoDaRevisao;
use ChurchCRM\model\ChurchCRM\PagamentoDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\RevisaoDeVidas;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Contribuicao\FalhaNoPagamento;
use ChurchCRM\Sara\Contribuicao\Situacao;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use ChurchCRM\Utils\LoggerUtils;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * O pagamento da inscrição da Revisão de Vidas, inteiro ou em partes (sinal e parcelas). A pessoa
 * paga por PIX no link da ficha, ou o líder registra o que recebeu à mão. Quando o total pago
 * cobre o valor, a pessoa passa sozinha para "inscrito".
 */
final class PagamentoDaRevisaoService
{
    public const FORMAS = ['pix', 'dinheiro', 'transferencia', 'cortesia'];
    public const ORIGEM = 'revisao';

    public function __construct(private readonly RevisaoDeVidasService $revisao = new RevisaoDeVidasService())
    {
    }

    public static function nomeDaForma(string $forma): string
    {
        return match ($forma) {
            'pix' => gettext('PIX'),
            'dinheiro' => gettext('Dinheiro'),
            'transferencia' => gettext('Transferência'),
            'cortesia' => gettext('Cortesia'),
            default => $forma,
        };
    }

    /**
     * Quanto custa, quanto já foi pago e quanto falta. Sem valor (ou zero), a inscrição é grátis.
     *
     * @param list<float> $pagos
     *
     * @return array{valor: float, pago: float, falta: float, quitado: bool}
     */
    public static function situacao(?float $valor, array $pagos): array
    {
        $valor = max(0.0, round((float) $valor, 2));
        $pago = round(array_sum($pagos), 2);
        $falta = max(0.0, round($valor - $pago, 2));

        return ['valor' => $valor, 'pago' => $pago, 'falta' => $falta, 'quitado' => $falta <= 0.0];
    }

    /**
     * O valor que a pessoa escolheu pagar agora: de R$ 1 até o que falta. Vazio paga tudo.
     *
     * @throws \InvalidArgumentException
     */
    public static function valorAPagar(mixed $texto, float $falta): float
    {
        if ($falta <= 0.0) {
            throw new \InvalidArgumentException(gettext('A inscrição já está paga.'));
        }
        if (!is_scalar($texto) || trim((string) $texto) === '') {
            return $falta;
        }
        $valor = ContribuicaoService::lerValor((string) $texto);
        $minimo = min(ContribuicaoService::VALOR_MINIMO, $falta);
        if ($valor === null || $valor < $minimo || $valor > $falta) {
            throw new \InvalidArgumentException(sprintf(gettext('Escolha um valor entre R$ %s e R$ %s.'), self::reais($minimo), self::reais($falta)));
        }

        return $valor;
    }

    public static function reais(float $valor): string
    {
        return number_format($valor, 2, ',', '.');
    }

    /** @return list<PagamentoDaRevisao> os pagamentos confirmados, do mais antigo para o mais novo */
    public function pagos(CandidatoDaRevisao $candidato): array
    {
        return iterator_to_array(PagamentoDaRevisaoQuery::create()->filterByCandidatoId((int) $candidato->getId())
            ->filterByPagoEm(null, Criteria::ISNOTNULL)->orderByPagoEm()->find(), false);
    }

    /** @return array{valor: float, pago: float, falta: float, quitado: bool} */
    public function situacaoDo(CandidatoDaRevisao $candidato, RevisaoDeVidas $evento): array
    {
        return self::situacao(
            $evento->getValor() === null ? null : (float) $evento->getValor(),
            array_map(static fn (PagamentoDaRevisao $p): float => (float) $p->getValor(), $this->pagos($candidato))
        );
    }

    public function podePagarOnline(RevisaoDeVidas $evento): bool
    {
        return (float) $evento->getValor() > 0 && $evento->getFundoId() !== null
            && (new ContribuicaoService())->meioAtivo(IgrejaContexto::id()) !== null;
    }

    /**
     * Abre a cobrança por PIX de uma parte ou de todo o valor que falta. Uma cobrança ainda aberta
     * do mesmo valor é reaproveitada.
     *
     * @throws \InvalidArgumentException
     * @throws FalhaNoPagamento
     */
    public function abrir(CandidatoDaRevisao $candidato, RevisaoDeVidas $evento, mixed $valor, string $urlBase): Contribuicao
    {
        if (!$this->podePagarOnline($evento)) {
            throw new \InvalidArgumentException(gettext('O pagamento online não está ligado para esta Revisão. Fale com o seu líder.'));
        }
        if ($evento->getEncerrado() || $candidato->getDesistiu()) {
            throw new \InvalidArgumentException(gettext('Esta inscrição não está mais aberta.'));
        }
        $aPagar = self::valorAPagar($valor, $this->situacaoDo($candidato, $evento)['falta']);
        $contribuicoes = new ContribuicaoService();
        foreach (PagamentoDaRevisaoQuery::create()->filterByCandidatoId((int) $candidato->getId())->filterByPagoEm(null, Criteria::ISNULL)
            ->filterByContribuicaoId(null, Criteria::ISNOTNULL)->find() as $aberto) {
            $cobranca = ContribuicaoQuery::create()->findPk((int) $aberto->getContribuicaoId());
            if ($cobranca !== null && $cobranca->getStatus() === Situacao::PENDENTE && abs((float) $cobranca->getValor() - $aPagar) < 0.005) {
                return $cobranca;
            }
        }
        $meio = $contribuicoes->meioAtivo(IgrejaContexto::id()) ?? throw new FalhaNoPagamento('contribuição online desligada');
        $pessoa = PersonQuery::create()->findPk((int) $candidato->getPessoaId());
        $ficha = (new FichaDaRevisaoService($this->revisao))->fichaDo($candidato);
        $cobranca = $contribuicoes->abrirCobranca(
            $meio,
            (int) $evento->getFundoId(),
            $aPagar,
            $pessoa === null ? gettext('Participante') : $pessoa->getFullName(),
            (string) ($ficha?->getEmail() ?: $pessoa?->getEmail()),
            (string) ($ficha?->getTelefone() ?: $pessoa?->getCellPhone()),
            $pessoa === null ? null : (int) $pessoa->getId(),
            self::ORIGEM,
            mb_substr(sprintf(gettext('Inscrição: %s'), (string) $evento->getNome()), 0, 120),
            $urlBase
        );
        (new PagamentoDaRevisao())
            ->setCandidatoId((int) $candidato->getId())
            ->setContribuicaoId((int) $cobranca->getId())
            ->setValor(number_format($aPagar, 2, '.', ''))
            ->setForma('pix')
            ->setCriadoEm(new \DateTimeImmutable())
            ->save();

        return $cobranca;
    }

    /**
     * O líder registra um pagamento recebido fora do sistema. Cortesia quita o que falta.
     *
     * @throws \InvalidArgumentException
     */
    public function registrarAMao(CandidatoDaRevisao $candidato, RevisaoDeVidas $evento, mixed $valor, string $forma, int $autorId): void
    {
        if (!in_array($forma, self::FORMAS, true)) {
            throw new \InvalidArgumentException(gettext('Escolha como a pessoa pagou.'));
        }
        $falta = $this->situacaoDo($candidato, $evento)['falta'];
        $valorPago = $forma === 'cortesia' ? self::valorAPagar('', $falta) : self::valorAPagar($valor, $falta);
        $agora = new \DateTimeImmutable();
        (new PagamentoDaRevisao())
            ->setCandidatoId((int) $candidato->getId())
            ->setValor(number_format($valorPago, 2, '.', ''))
            ->setForma($forma)
            ->setPagoEm($agora)
            ->setAutorId($autorId > 0 ? $autorId : null)
            ->setCriadoEm($agora)
            ->save();
        $this->depoisDoPagamento($candidato, $evento, $valorPago, $forma, $autorId);
    }

    /** A cobrança online da inscrição foi paga. Vem do aviso do provedor, sem usuário logado. */
    public function pagamentoConfirmado(Contribuicao $contribuicao): void
    {
        $pagamento = PagamentoDaRevisaoQuery::create()->findOneByContribuicaoId((int) $contribuicao->getId());
        if ($pagamento === null || $pagamento->getPagoEm() !== null) {
            return;
        }
        $pagamento->setPagoEm($contribuicao->getPagaEm() ?? new \DateTimeImmutable())->save();
        EscopoDeRede::semFiltro(function () use ($pagamento): void {
            $candidato = CandidatoDaRevisaoQuery::create()->findPk((int) $pagamento->getCandidatoId());
            $evento = $candidato === null ? null : $this->revisao->evento((int) $candidato->getRevisaoId());
            if ($candidato !== null && $evento !== null) {
                $this->depoisDoPagamento($candidato, $evento, (float) $pagamento->getValor(), 'pix', 0);
            }
        });
    }

    private function depoisDoPagamento(CandidatoDaRevisao $candidato, RevisaoDeVidas $evento, float $valor, string $forma, int $autorId): void
    {
        $this->revisao->registrar($candidato, 'pagamento', sprintf('R$ %s · %s', self::reais($valor), self::nomeDaForma($forma)), $autorId);
        if (!$this->situacaoDo($candidato, $evento)['quitado'] || $candidato->getDesistiu() || $candidato->getEtapa() === RevisaoDeVidasService::INSCRITO) {
            return;
        }
        try {
            $this->revisao->mover($candidato, RevisaoDeVidasService::INSCRITO, $autorId);
        } catch (\InvalidArgumentException $semVaga) {
            LoggerUtils::getAppLogger()->warning('Inscrição da Revisão paga, mas não deu para inscrever: ' . $semVaga->getMessage(), ['candidato' => (int) $candidato->getId()]);
            $this->revisao->registrar($candidato, 'nota', sprintf(gettext('Pagamento completo, mas não deu para inscrever: %s'), $semVaga->getMessage()), 0);
        }
    }
}
