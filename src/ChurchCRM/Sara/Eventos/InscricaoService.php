<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Eventos;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\model\ChurchCRM\Contribuicao;
use ChurchCRM\model\ChurchCRM\ContribuicaoQuery;
use ChurchCRM\model\ChurchCRM\CupomDeInscricao;
use ChurchCRM\model\ChurchCRM\CupomDeInscricaoQuery;
use ChurchCRM\model\ChurchCRM\DonationFundQuery;
use ChurchCRM\model\ChurchCRM\Event;
use ChurchCRM\model\ChurchCRM\EventAttend;
use ChurchCRM\model\ChurchCRM\EventAttendQuery;
use ChurchCRM\model\ChurchCRM\EventQuery;
use ChurchCRM\model\ChurchCRM\Inscricao;
use ChurchCRM\model\ChurchCRM\InscricaoDoEvento;
use ChurchCRM\model\ChurchCRM\InscricaoDoEventoQuery;
use ChurchCRM\model\ChurchCRM\InscricaoQuery;
use ChurchCRM\model\ChurchCRM\LoteDeInscricao;
use ChurchCRM\model\ChurchCRM\LoteDeInscricaoQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Contribuicao\FalhaNoPagamento;
use ChurchCRM\Sara\Contribuicao\Situacao;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Pessoa\DadosPessoaisService;
use ChurchCRM\Sara\Site\SiteRenderer;
use ChurchCRM\Utils\CurrencyFormatter;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\LoggerUtils;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Inscrição em eventos do calendário: lotes com preço, vagas e prazo, cupons de desconto, pagamento
 * pela contribuição online da igreja, ingresso com QR Code e check-in. Uma inscrição pendente segura
 * a vaga até o pagamento ser confirmado ou a cobrança vencer.
 */
final class InscricaoService
{
    public const PENDENTE = 'pendente';
    public const CONFIRMADA = 'confirmada';
    public const CANCELADA = 'cancelada';
    public const CUPOM_PERCENTUAL = 'percentual';
    public const CUPOM_VALOR = 'valor';

    private const MAX_LOTES = 10;
    private const MAX_CUPONS = 30;

    public static function nomeDoStatus(string $status): string
    {
        return match ($status) {
            self::CONFIRMADA => gettext('Confirmada'),
            self::CANCELADA => gettext('Cancelada'),
            default => gettext('Aguardando pagamento'),
        };
    }

    /**
     * Valor a pagar e desconto de um lote com o cupom, em reais.
     *
     * @return array{valor: float, desconto: float}
     */
    public static function calcular(float $preco, ?string $tipoDoCupom = null, float $desconto = 0.0): array
    {
        $abate = match ($tipoDoCupom) {
            self::CUPOM_PERCENTUAL => round($preco * min(100.0, max(0.0, $desconto)) / 100, 2),
            self::CUPOM_VALOR => min($preco, max(0.0, $desconto)),
            default => 0.0,
        };

        return ['valor' => round($preco - $abate, 2), 'desconto' => round($abate, 2)];
    }

    /** Cupom como a pessoa digita: maiúsculas, só letras, números, hífen e sublinhado. */
    public static function normalizarCupom(string $codigo): string
    {
        $semAcento = (string) \Normalizer::normalize($codigo, \Normalizer::FORM_D);

        return strtoupper((string) preg_replace('/[^A-Za-z0-9_-]/', '', $semAcento));
    }

    /** O evento da igreja, ativo ou não. */
    public function evento(int $igrejaId, int $eventoId): ?Event
    {
        return IgrejaContexto::semFiltro(fn () => EventQuery::create()->filterByIgrejaId($igrejaId)->findOneById($eventoId));
    }

    public function doEvento(int $eventoId): ?InscricaoDoEvento
    {
        return InscricaoDoEventoQuery::create()->findOneByEventoId($eventoId);
    }

    /** @return list<LoteDeInscricao> */
    public function lotes(InscricaoDoEvento $inscricao): array
    {
        return iterator_to_array(LoteDeInscricaoQuery::create()->filterByInscricaoId((int) $inscricao->getId())->orderByOrdem()->orderById()->find(), false);
    }

    /** @return list<CupomDeInscricao> */
    public function cupons(InscricaoDoEvento $inscricao): array
    {
        return iterator_to_array(CupomDeInscricaoQuery::create()->filterByInscricaoId((int) $inscricao->getId())->orderByCodigo()->find(), false);
    }

    /** Inscrições que ocupam vaga (confirmadas e aguardando pagamento), no evento ou num lote. */
    public function ocupadas(InscricaoDoEvento $inscricao, ?int $loteId = null): int
    {
        $consulta = InscricaoQuery::create()
            ->filterByInscricaoId((int) $inscricao->getId())
            ->filterByStatus([self::PENDENTE, self::CONFIRMADA], Criteria::IN);
        if ($loteId !== null) {
            $consulta->filterByLoteId($loteId);
        }

        return $consulta->count();
    }

    /** Vagas que ainda restam no evento; null quando não há limite. */
    public function vagasRestantes(InscricaoDoEvento $inscricao): ?int
    {
        $vagas = $inscricao->getVagas();

        return $vagas === null ? null : max(0, (int) $vagas - $this->ocupadas($inscricao));
    }

    /** Prazo final: o informado na configuração ou o fim do evento. */
    public static function encerraEm(InscricaoDoEvento $inscricao, Event $evento): ?\DateTimeInterface
    {
        return $inscricao->getEncerraEm() ?? $evento->getEnd();
    }

    /**
     * Por que a inscrição não está recebendo, ou null quando está aberta.
     */
    public function motivoDeFechada(?InscricaoDoEvento $inscricao, Event $evento, ?\DateTimeImmutable $agora = null): ?string
    {
        $agora ??= new \DateTimeImmutable();
        $prazo = $inscricao === null ? null : self::encerraEm($inscricao, $evento);

        return match (true) {
            $inscricao === null || !$inscricao->getAberta() => gettext('As inscrições para este evento não estão abertas.'),
            (bool) $evento->getInActive() => gettext('Este evento foi desativado.'),
            $prazo !== null && $prazo < $agora => gettext('As inscrições para este evento já encerraram.'),
            $this->vagasRestantes($inscricao) === 0 => gettext('As vagas para este evento acabaram.'),
            $this->lotesDisponiveis($inscricao, $agora) === [] => gettext('Não há lote disponível agora.'),
            default => null,
        };
    }

    /**
     * Lotes que aceitam inscrição agora, com as vagas que restam em cada um (null: sem limite).
     *
     * @return list<array{lote: LoteDeInscricao, restantes: ?int}>
     */
    public function lotesDisponiveis(InscricaoDoEvento $inscricao, ?\DateTimeImmutable $agora = null): array
    {
        $agora ??= new \DateTimeImmutable();
        $disponiveis = [];
        foreach ($this->lotes($inscricao) as $lote) {
            $ate = $lote->getAte();
            if (!$lote->getAtivo() || ($ate !== null && $ate < $agora)) {
                continue;
            }
            $restantes = $lote->getVagas() === null ? null : max(0, (int) $lote->getVagas() - $this->ocupadas($inscricao, (int) $lote->getId()));
            if ($restantes !== 0) {
                $disponiveis[] = ['lote' => $lote, 'restantes' => $restantes];
            }
        }

        return $disponiveis;
    }

    /** O cupom digitado, se existe, está ativo e ainda tem usos. */
    public function cupomValido(InscricaoDoEvento $inscricao, string $codigo): ?CupomDeInscricao
    {
        $codigo = self::normalizarCupom($codigo);
        if ($codigo === '') {
            return null;
        }
        $cupom = CupomDeInscricaoQuery::create()->filterByInscricaoId((int) $inscricao->getId())->filterByCodigo($codigo)->findOne();
        if ($cupom === null || !$cupom->getAtivo()) {
            return null;
        }
        if ($cupom->getLimite() !== null) {
            $usados = InscricaoQuery::create()->filterByCupomId((int) $cupom->getId())->filterByStatus([self::PENDENTE, self::CONFIRMADA], Criteria::IN)->count();
            if ($usados >= (int) $cupom->getLimite()) {
                return null;
            }
        }

        return $cupom;
    }

    /**
     * Grava a configuração da inscrição do evento, com os lotes e cupons. Lote ou cupom que saiu da
     * lista é apagado; se já tem inscrições, só é desativado.
     *
     * @param array<string, mixed> $dados
     *
     * @throws \InvalidArgumentException com a mensagem para a equipe
     */
    public function salvar(Event $evento, array $dados): InscricaoDoEvento
    {
        $igrejaId = (int) $evento->getIgrejaId();
        $inscricao = $this->doEvento((int) $evento->getId()) ?? (new InscricaoDoEvento())->setIgrejaId($igrejaId)->setEventoId((int) $evento->getId());
        $vagas = self::inteiroOuNulo($dados['vagas'] ?? '');
        $encerra = DateTimeUtils::parseIsoDate($dados['encerraEm'] ?? '', 2000);
        $fundo = (int) ($dados['fundo'] ?? 0);
        $lotes = self::linhas($dados['lotes'] ?? [], ['id', 'nome', 'valor', 'vagas', 'ate', 'ativo']);
        $lotes = array_values(array_filter($lotes, static fn (array $l): bool => trim((string) $l['nome']) !== ''));
        $cupons = self::linhas($dados['cupons'] ?? [], ['id', 'codigo', 'tipo', 'desconto', 'limite', 'ativo']);
        $cupons = array_values(array_filter($cupons, static fn (array $c): bool => self::normalizarCupom((string) $c['codigo']) !== ''));
        $aberta = !empty($dados['aberta']);

        if (count($lotes) > self::MAX_LOTES) {
            throw new \InvalidArgumentException(sprintf(gettext('Use no máximo %d lotes.'), self::MAX_LOTES));
        }
        if (count($cupons) > self::MAX_CUPONS) {
            throw new \InvalidArgumentException(sprintf(gettext('Use no máximo %d cupons.'), self::MAX_CUPONS));
        }
        if ($vagas !== null && $vagas < 1) {
            throw new \InvalidArgumentException(gettext('O número de vagas precisa ser maior que zero, ou fique em branco para não ter limite.'));
        }
        $pago = false;
        foreach ($lotes as $i => $lote) {
            $valor = ContribuicaoService::lerValor((string) $lote['valor'] === '' ? '0' : $lote['valor']);
            if ($valor === null || $valor < 0 || $valor > ContribuicaoService::VALOR_MAXIMO) {
                throw new \InvalidArgumentException(sprintf(gettext('Confira o valor do lote "%s".'), trim((string) $lote['nome'])));
            }
            $lotes[$i]['valor'] = $valor;
            $pago = $pago || $valor > 0;
        }
        $codigos = [];
        foreach ($cupons as $i => $cupom) {
            $codigo = self::normalizarCupom((string) $cupom['codigo']);
            $desconto = ContribuicaoService::lerValor($cupom['desconto'] ?? '');
            $tipo = $cupom['tipo'] === self::CUPOM_VALOR ? self::CUPOM_VALOR : self::CUPOM_PERCENTUAL;
            if ($desconto === null || $desconto <= 0 || ($tipo === self::CUPOM_PERCENTUAL && $desconto > 100)) {
                throw new \InvalidArgumentException(sprintf(gettext('Confira o desconto do cupom %s.'), $codigo));
            }
            if (isset($codigos[$codigo])) {
                throw new \InvalidArgumentException(sprintf(gettext('O cupom %s aparece duas vezes.'), $codigo));
            }
            $codigos[$codigo] = true;
            $cupons[$i] += ['codigoNormal' => $codigo, 'tipoNormal' => $tipo, 'descontoNormal' => $desconto];
        }
        if ($aberta && $lotes === []) {
            throw new \InvalidArgumentException(gettext('Para abrir as inscrições, cadastre pelo menos um lote (pode ser gratuito).'));
        }
        if ($pago && DonationFundQuery::create()->filterByActive('true')->findPk($fundo) === null) {
            throw new \InvalidArgumentException(gettext('Escolha o fundo em que as inscrições pagas serão lançadas.'));
        }
        if ($aberta && $pago && (new ContribuicaoService())->meioAtivo($igrejaId) === null) {
            throw new \InvalidArgumentException(gettext('Há lotes pagos, mas a contribuição online da igreja está desligada. Ligue-a em Finanças → Contribuições online, ou deixe os lotes gratuitos.'));
        }

        $con = Propel::getWriteConnection('default');
        $con->transaction(function () use ($inscricao, $aberta, $vagas, $encerra, $fundo, $pago, $dados, $lotes, $cupons, $con): void {
            $inscricao->setAberta($aberta)
                ->setVagas($vagas)
                ->setEncerraEm($encerra === '' ? null : new \DateTimeImmutable($encerra . ' 23:59:59'))
                ->setFundoId($pago ? $fundo : null)
                ->setDescricao(self::texto($dados['descricao'] ?? '', 5000) ?: null)
                ->setInstrucoes(self::texto($dados['instrucoes'] ?? '', 2000) ?: null)
                ->setAtualizadoEm(new \DateTimeImmutable())
                ->save($con);
            $id = (int) $inscricao->getId();

            $mantidos = [];
            foreach ($lotes as $ordem => $dadosDoLote) {
                $lote = (int) $dadosDoLote['id'] > 0 ? LoteDeInscricaoQuery::create()->filterByInscricaoId($id)->findPk((int) $dadosDoLote['id'], $con) : null;
                $lote ??= (new LoteDeInscricao())->setInscricaoId($id);
                $ate = DateTimeUtils::parseIsoDate($dadosDoLote['ate'] ?? '', 2000);
                $lote->setNome(self::texto($dadosDoLote['nome'], 80))
                    ->setValor(number_format((float) $dadosDoLote['valor'], 2, '.', ''))
                    ->setVagas(self::inteiroOuNulo($dadosDoLote['vagas'] ?? ''))
                    ->setAte($ate === '' ? null : new \DateTimeImmutable($ate . ' 23:59:59'))
                    ->setOrdem($ordem)
                    ->setAtivo(!empty($dadosDoLote['ativo']))
                    ->save($con);
                $mantidos[] = (int) $lote->getId();
            }
            foreach (LoteDeInscricaoQuery::create()->filterByInscricaoId($id)->filterById($mantidos ?: [0], Criteria::NOT_IN)->find($con) as $sobra) {
                InscricaoQuery::create()->filterByLoteId((int) $sobra->getId())->exists($con) ? $sobra->setAtivo(false)->save($con) : $sobra->delete($con);
            }

            $mantidos = [];
            foreach ($cupons as $dadosDoCupom) {
                $cupom = (int) $dadosDoCupom['id'] > 0 ? CupomDeInscricaoQuery::create()->filterByInscricaoId($id)->findPk((int) $dadosDoCupom['id'], $con) : null;
                $cupom ??= CupomDeInscricaoQuery::create()->filterByInscricaoId($id)->filterByCodigo($dadosDoCupom['codigoNormal'])->findOne($con);
                $cupom ??= (new CupomDeInscricao())->setInscricaoId($id);
                $cupom->setCodigo($dadosDoCupom['codigoNormal'])
                    ->setTipo($dadosDoCupom['tipoNormal'])
                    ->setDesconto(number_format((float) $dadosDoCupom['descontoNormal'], 2, '.', ''))
                    ->setLimite(self::inteiroOuNulo($dadosDoCupom['limite'] ?? ''))
                    ->setAtivo(!empty($dadosDoCupom['ativo']))
                    ->save($con);
                $mantidos[] = (int) $cupom->getId();
            }
            foreach (CupomDeInscricaoQuery::create()->filterByInscricaoId($id)->filterById($mantidos ?: [0], Criteria::NOT_IN)->find($con) as $sobra) {
                InscricaoQuery::create()->filterByCupomId((int) $sobra->getId())->exists($con) ? $sobra->setAtivo(false)->save($con) : $sobra->delete($con);
            }
        });

        return $inscricao;
    }

    /**
     * Inscreve a pessoa. Inscrição gratuita (ou zerada pelo cupom) já sai confirmada; a paga abre a
     * cobrança na contribuição online e fica aguardando o pagamento, segurando a vaga.
     *
     * @param array<string, mixed> $dados
     *
     * @throws \InvalidArgumentException com a mensagem para quem se inscreve
     * @throws FalhaNoPagamento
     */
    public function inscrever(InscricaoDoEvento $inscricao, Event $evento, array $dados, ?Person $pessoa, string $urlBase): Inscricao
    {
        $motivo = $this->motivoDeFechada($inscricao, $evento);
        if ($motivo !== null) {
            throw new \InvalidArgumentException($motivo);
        }
        $nome = $pessoa?->getFullName() ?? self::texto($dados['nome'] ?? '', 120);
        $email = mb_strtolower(trim((string) ($pessoa?->getEmail() ?: ($dados['email'] ?? ''))));
        $telefone = $pessoa !== null ? (string) ($pessoa->getCellPhone() ?: $pessoa->getHomePhone()) : self::texto($dados['telefone'] ?? '', 30);
        if ($nome === '') {
            throw new \InvalidArgumentException(gettext('Diga o nome de quem vai participar.'));
        }
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException(gettext('Informe um e-mail válido: é para onde vai o ingresso.'));
        }
        if ($pessoa === null && !DadosPessoaisService::consentiu($dados['consentimento'] ?? null)) {
            throw new \InvalidArgumentException(gettext('Para continuar, marque que concorda com o uso dos seus dados.'));
        }
        $codigoDoCupom = trim((string) ($dados['cupom'] ?? ''));
        $cupom = $codigoDoCupom === '' ? null : $this->cupomValido($inscricao, $codigoDoCupom);
        if ($codigoDoCupom !== '' && $cupom === null) {
            throw new \InvalidArgumentException(gettext('Este cupom não vale ou já se esgotou.'));
        }

        $igrejaId = (int) $inscricao->getIgrejaId();
        $con = Propel::getWriteConnection('default');
        $nova = $con->transaction(function () use ($inscricao, $evento, $dados, $pessoa, $nome, $email, $telefone, $cupom, $igrejaId, $con): Inscricao {
            InscricaoDoEventoQuery::create()->filterById((int) $inscricao->getId())->lockForUpdate()->findOne($con);
            $lote = null;
            $disponiveis = $this->lotesDisponiveis($inscricao);
            foreach ($disponiveis as $disponivel) {
                if (count($disponiveis) === 1 || (int) $disponivel['lote']->getId() === (int) ($dados['lote'] ?? 0)) {
                    $lote = $disponivel['lote'];
                    break;
                }
            }
            if ($lote === null) {
                throw new \InvalidArgumentException(gettext('Escolha um dos lotes disponíveis.'));
            }
            if ($this->vagasRestantes($inscricao) === 0) {
                throw new \InvalidArgumentException(gettext('As vagas para este evento acabaram.'));
            }
            $conta = self::calcular((float) $lote->getValor(), $cupom?->getTipo(), (float) ($cupom?->getDesconto() ?? 0));
            $gratis = $conta['valor'] <= 0;
            $pessoaId = $pessoa !== null ? (int) $pessoa->getId() : (new ContribuicaoService())->pessoaPeloEmail($igrejaId, $email);
            $nova = (new Inscricao())
                ->setIgrejaId($igrejaId)
                ->setInscricaoId((int) $inscricao->getId())
                ->setLoteId((int) $lote->getId())
                ->setCupomId($cupom !== null ? (int) $cupom->getId() : null)
                ->setCodigo(ContribuicaoService::novoCodigo())
                ->setPessoaId($pessoaId)
                ->setNome($nome)
                ->setEmail($email)
                ->setTelefone($telefone !== '' ? $telefone : null)
                ->setValor(number_format($conta['valor'], 2, '.', ''))
                ->setDesconto(number_format($conta['desconto'], 2, '.', ''))
                ->setStatus($gratis ? self::CONFIRMADA : self::PENDENTE)
                ->setCriadaEm(new \DateTimeImmutable())
                ->setConfirmadaEm($gratis ? new \DateTimeImmutable() : null);
            $nova->save($con);

            return $nova;
        });

        if ($nova->getStatus() === self::CONFIRMADA) {
            $this->enviarIngresso($nova, $urlBase);

            return $nova;
        }
        $contribuicoes = new ContribuicaoService();
        $meio = $contribuicoes->meioAtivo($igrejaId);
        try {
            if ($meio === null || $inscricao->getFundoId() === null) {
                throw new FalhaNoPagamento('contribuição online desligada');
            }
            $cobranca = $contribuicoes->abrirCobranca(
                $meio,
                (int) $inscricao->getFundoId(),
                (float) $nova->getValor(),
                $nome,
                $email,
                $telefone,
                $nova->getPessoaId(),
                'evento',
                mb_substr(sprintf(gettext('Inscrição: %s'), (string) $evento->getTitle()), 0, 120),
                $urlBase
            );
        } catch (FalhaNoPagamento $falha) {
            $nova->setStatus(self::CANCELADA)->save();
            throw $falha;
        }
        $nova->setContribuicaoId((int) $cobranca->getId())->save();

        return $nova;
    }

    public function porCodigo(string $codigo): ?Inscricao
    {
        if (preg_match('/^[A-Za-z0-9]{25}$/', $codigo) !== 1) {
            return null;
        }

        return InscricaoQuery::create()->findOneByCodigo($codigo);
    }

    public function daIgreja(int $igrejaId, int $id): ?Inscricao
    {
        return InscricaoQuery::create()->filterByIgrejaId($igrejaId)->findOneById($id);
    }

    public function pagamento(Inscricao $inscricao): ?Contribuicao
    {
        return $inscricao->getContribuicaoId() === null ? null : ContribuicaoQuery::create()->findPk((int) $inscricao->getContribuicaoId());
    }

    /** O pagamento online da inscrição foi confirmado: a inscrição é confirmada e o ingresso enviado. */
    public function pagamentoConfirmado(Contribuicao $contribuicao): void
    {
        $inscricao = InscricaoQuery::create()->findOneByContribuicaoId((int) $contribuicao->getId());
        if ($inscricao === null || $inscricao->getStatus() === self::CONFIRMADA) {
            return;
        }
        $inscricao->setStatus(self::CONFIRMADA)->setConfirmadaEm(new \DateTimeImmutable())->save();
        $this->enviarIngresso($inscricao, null);
    }

    /**
     * A equipe confirma à mão: o pagamento foi feito de outro jeito (dinheiro, transferência) ou a
     * vaga é cortesia. O PIX aberto, se houver, é cancelado.
     */
    public function confirmar(Inscricao $inscricao): void
    {
        if ($inscricao->getStatus() !== self::PENDENTE) {
            throw new \InvalidArgumentException(gettext('Só uma inscrição aguardando pagamento pode ser confirmada.'));
        }
        $pagamento = $this->pagamento($inscricao);
        if ($pagamento !== null && $pagamento->getStatus() === Situacao::PENDENTE) {
            $pagamento->setStatus(Situacao::CANCELADA)->save();
        }
        $inscricao->setStatus(self::CONFIRMADA)->setConfirmadaEm(new \DateTimeImmutable())->save();
        $this->enviarIngresso($inscricao, null);
    }

    public function cancelar(Inscricao $inscricao): void
    {
        if ($inscricao->getStatus() === self::CANCELADA) {
            return;
        }
        $pagamento = $this->pagamento($inscricao);
        if ($pagamento !== null && $pagamento->getStatus() === Situacao::PENDENTE) {
            $pagamento->setStatus(Situacao::CANCELADA)->save();
        }
        $inscricao->setStatus(self::CANCELADA)->save();
    }

    /**
     * Marca a chegada. Quem tem ficha na igreja também entra na presença do evento.
     *
     * @return string ok, repetido ou nao-confirmada
     */
    public function checkin(Inscricao $inscricao, int $autor, ?\DateTimeImmutable $agora = null): string
    {
        if ($inscricao->getStatus() !== self::CONFIRMADA) {
            return 'nao-confirmada';
        }
        if ($inscricao->getCheckinEm() !== null) {
            return 'repetido';
        }
        $agora ??= new \DateTimeImmutable();
        $inscricao->setCheckinEm($agora)->setCheckinPor($autor)->save();
        $evento = InscricaoDoEventoQuery::create()->findPk((int) $inscricao->getInscricaoId())?->getEventoId();
        $pessoa = (int) $inscricao->getPessoaId();
        if ($evento !== null && $pessoa > 0 && !EventAttendQuery::create()->filterByEventId((int) $evento)->filterByPersonId($pessoa)->exists()) {
            try {
                (new EventAttend())->setEventId((int) $evento)->setPersonId($pessoa)->setCheckinDate($agora)->setCheckinId($autor)->save();
            } catch (\Throwable $erro) {
                LoggerUtils::getAppLogger()->warning('Check-in sem registro de presença', ['inscricao' => $inscricao->getId(), 'erro' => $erro->getMessage()]);
            }
        }

        return 'ok';
    }

    public function desfazerCheckin(Inscricao $inscricao): void
    {
        $inscricao->setCheckinEm(null)->setCheckinPor(null)->save();
    }

    /** Manda por e-mail o link do ingresso de uma inscrição confirmada. */
    public function enviarIngresso(Inscricao $inscricao, ?string $urlBase, bool $deNovo = false): bool
    {
        $email = (string) $inscricao->getEmail();
        if ($email === '' || $inscricao->getStatus() !== self::CONFIRMADA || (!$deNovo && $inscricao->getIngressoEm() !== null) || !SystemConfig::hasValidMailServerSettings()) {
            return false;
        }
        try {
            $config = InscricaoDoEventoQuery::create()->findPk((int) $inscricao->getInscricaoId());
            $evento = $config === null ? null : $this->evento((int) $inscricao->getIgrejaId(), (int) $config->getEventoId());
            if ($evento === null) {
                return false;
            }
            $urlBase ??= SiteRenderer::urlDaIgreja((int) $inscricao->getIgrejaId());
            $enviado = (new IngressoEmail($email, $inscricao, $evento, rtrim($urlBase, '/') . '/ingresso/' . $inscricao->getCodigo(), (string) ($config?->getInstrucoes() ?? '')))
                ->setLogContext($inscricao->getPessoaId())
                ->send();
            if ($enviado) {
                $inscricao->setIngressoEm(new \DateTimeImmutable())->save();
            }

            return $enviado;
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->warning('Ingresso não enviado', ['inscricao' => $inscricao->getId(), 'erro' => $erro->getMessage()]);

            return false;
        }
    }

    /** Para o cron: libera a vaga das inscrições cujo pagamento foi cancelado ou venceu. */
    public function rotina(): void
    {
        $vencidas = IgrejaContexto::semFiltro(fn () => InscricaoQuery::create()
            ->filterByStatus(self::PENDENTE)
            ->filterByContribuicaoId(null, Criteria::ISNOTNULL)
            ->find());
        foreach ($vencidas as $inscricao) {
            $situacao = (string) $this->pagamento($inscricao)?->getStatus();
            if (in_array($situacao, [Situacao::CANCELADA, 'expirada'], true)) {
                $inscricao->setStatus(self::CANCELADA)->save();
            }
        }
    }

    /**
     * @return list<array{inscricao: Inscricao, lote: string, cupom: string}>
     */
    public function lista(InscricaoDoEvento $inscricao, string $status = '', string $busca = ''): array
    {
        $consulta = InscricaoQuery::create()->filterByInscricaoId((int) $inscricao->getId())->orderByNome();
        if (in_array($status, [self::PENDENTE, self::CONFIRMADA, self::CANCELADA], true)) {
            $consulta->filterByStatus($status);
        } elseif ($status === 'presentes') {
            $consulta->filterByCheckinEm(null, Criteria::ISNOTNULL);
        } else {
            $consulta->filterByStatus(self::CANCELADA, Criteria::NOT_EQUAL);
        }
        $busca = trim($busca);
        if ($busca !== '') {
            $termo = '%' . addcslashes($busca, '%_\\') . '%';
            $consulta->condition('n', 'Inscricao.Nome LIKE ?', $termo)
                ->condition('e', 'Inscricao.Email LIKE ?', $termo)
                ->condition('c', 'Inscricao.Codigo = ?', $busca)
                ->where(['n', 'e', 'c'], Criteria::LOGICAL_OR);
        }
        $lotes = [];
        foreach ($this->lotes($inscricao) as $lote) {
            $lotes[(int) $lote->getId()] = (string) $lote->getNome();
        }
        $cupons = [];
        foreach ($this->cupons($inscricao) as $cupom) {
            $cupons[(int) $cupom->getId()] = (string) $cupom->getCodigo();
        }
        $lista = [];
        foreach ($consulta->find() as $item) {
            $lista[] = ['inscricao' => $item, 'lote' => $lotes[(int) $item->getLoteId()] ?? '', 'cupom' => $cupons[(int) $item->getCupomId()] ?? ''];
        }

        return $lista;
    }

    /** @return array{confirmadas: int, pendentes: int, presentes: int, arrecadado: float, vagas: ?int} */
    public function resumo(InscricaoDoEvento $inscricao): array
    {
        $base = fn () => InscricaoQuery::create()->filterByInscricaoId((int) $inscricao->getId());
        $confirmadas = $base()->filterByStatus(self::CONFIRMADA);

        return [
            'confirmadas' => (clone $confirmadas)->count(),
            'pendentes' => $base()->filterByStatus(self::PENDENTE)->count(),
            'presentes' => $base()->filterByCheckinEm(null, Criteria::ISNOTNULL)->count(),
            'arrecadado' => (float) (clone $confirmadas)->withColumn('SUM(ins_Valor)', 'total')->select(['total'])->findOne(),
            'vagas' => $this->vagasRestantes($inscricao),
        ];
    }

    /** Preço do lote para mostrar: "Gratuito" ou o valor em reais. */
    public static function preco(float $valor): string
    {
        return $valor <= 0 ? gettext('Gratuito') : CurrencyFormatter::format($valor);
    }

    /**
     * Linhas de um formulário com campos em lista (lotes[nome][], lotes[valor][]...).
     *
     * @param list<string> $campos
     *
     * @return list<array<string, mixed>>
     */
    private static function linhas(mixed $grupo, array $campos): array
    {
        if (!is_array($grupo)) {
            return [];
        }
        $total = 0;
        foreach ($campos as $campo) {
            $total = max($total, is_array($grupo[$campo] ?? null) ? count($grupo[$campo]) : 0);
        }
        $linhas = [];
        for ($i = 0; $i < $total; $i++) {
            $linha = [];
            foreach ($campos as $campo) {
                $valor = is_array($grupo[$campo] ?? null) ? ($grupo[$campo][$i] ?? '') : '';
                $linha[$campo] = is_scalar($valor) ? (string) $valor : '';
            }
            $linhas[] = $linha;
        }

        return $linhas;
    }

    private static function inteiroOuNulo(mixed $valor): ?int
    {
        $texto = trim(is_scalar($valor) ? (string) $valor : '');

        return $texto === '' || !ctype_digit($texto) ? null : (int) $texto;
    }

    private static function texto(mixed $valor, int $limite): string
    {
        return mb_substr(trim(is_scalar($valor) ? (string) $valor : ''), 0, $limite);
    }
}
