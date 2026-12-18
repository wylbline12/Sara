<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Contribuicao;

use ChurchCRM\dto\PledgeGroupInput;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\model\ChurchCRM\Contribuicao;
use ChurchCRM\model\ChurchCRM\ContribuicaoQuery;
use ChurchCRM\model\ChurchCRM\Deposit;
use ChurchCRM\model\ChurchCRM\DepositQuery;
use ChurchCRM\model\ChurchCRM\DonationFundQuery;
use ChurchCRM\model\ChurchCRM\MeioDePagamento;
use ChurchCRM\model\ChurchCRM\MeioDePagamentoQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\Pledge;
use ChurchCRM\Sara\Eventos\InscricaoService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Pessoa\DadosPessoaisService;
use ChurchCRM\Sara\Revisao\PagamentoDaRevisaoService;
use ChurchCRM\Service\PledgeWriter;
use ChurchCRM\Utils\CurrencyFormatter;
use ChurchCRM\Utils\LoggerUtils;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Contribuição online: a pessoa escolhe o fundo e o valor no site ou no portal e paga com PIX (ou
 * cartão, na InfinitePay). Quando o provedor confirma, ou a tesouraria confirma um PIX manual, a
 * contribuição vira um lançamento no financeiro, no depósito aberto do mês, e o recibo vai por e-mail.
 */
final class ContribuicaoService
{
    public const PROVEDORES = ['manual', 'mercadopago', 'infinitepay'];
    public const VALOR_MINIMO = 1.0;
    public const VALOR_MAXIMO = 50000.0;

    /** Sem pagamento depois disso, o pedido é dado como expirado. */
    public const DIAS_PARA_EXPIRAR = 7;

    /** Intervalo mínimo entre duas consultas ao provedor da mesma contribuição. */
    public const SEGUNDOS_ENTRE_CONSULTAS = 10;

    /** @var array<string, ProvedorDePagamento> */
    private array $provedores;

    /** @param array<string, ProvedorDePagamento> $provedores para trocar os provedores nos testes */
    public function __construct(array $provedores = [])
    {
        $this->provedores = $provedores;
    }

    public static function nomeDoProvedor(string $provedor): string
    {
        return match ($provedor) {
            'mercadopago' => 'Mercado Pago',
            'infinitepay' => 'InfinitePay',
            default => gettext('PIX com conferência manual'),
        };
    }

    public static function nomeDoStatus(string $status): string
    {
        return match ($status) {
            'paga' => gettext('Paga'),
            'cancelada' => gettext('Cancelada'),
            'expirada' => gettext('Expirada'),
            default => gettext('Aguardando pagamento'),
        };
    }

    /** Valor digitado em reais ("50", "50,00", "1.234,56" ou "1234.56"); null se não for um valor. */
    public static function lerValor(mixed $valor): ?float
    {
        $texto = preg_replace('/[^\d,.]/', '', trim((string) $valor)) ?? '';
        if ($texto === '') {
            return null;
        }
        if (str_contains($texto, ',')) {
            $texto = str_replace(['.', ','], ['', '.'], $texto);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $texto) === 1) {
            $texto = str_replace('.', '', $texto);
        }
        if (preg_match('/^\d+(\.\d{1,2})?$/', $texto) !== 1) {
            return null;
        }

        return round((float) $texto, 2);
    }

    /** Identificador público da contribuição: 25 letras e números, também o txid do PIX. */
    public static function novoCodigo(): string
    {
        $letras = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $codigo = '';
        for ($i = 0; $i < 25; $i++) {
            $codigo .= $letras[random_int(0, strlen($letras) - 1)];
        }

        return $codigo;
    }

    /** O meio de pagamento tem o que o provedor precisa para cobrar. */
    public static function configurado(?MeioDePagamento $meio): bool
    {
        if ($meio === null) {
            return false;
        }

        return match ((string) $meio->getProvedor()) {
            'mercadopago' => trim((string) $meio->getMpToken()) !== '',
            'infinitepay' => InfinitePay::tag((string) $meio->getInfiniteTag()) !== '',
            default => PixCopiaECola::chaveValida((string) $meio->getPixChave())
                && trim((string) $meio->getPixNome()) !== ''
                && trim((string) $meio->getPixCidade()) !== '',
        };
    }

    public function meio(int $igrejaId): ?MeioDePagamento
    {
        return MeioDePagamentoQuery::create()->findOneByIgrejaId($igrejaId);
    }

    /** O meio de pagamento, quando a igreja ligou a contribuição online e ele está completo. */
    public function meioAtivo(int $igrejaId): ?MeioDePagamento
    {
        $meio = $this->meio($igrejaId);

        return $meio !== null && $meio->getAtivo() && self::configurado($meio) ? $meio : null;
    }

    /**
     * Grava o meio de pagamento da igreja. Token e assinatura em branco mantêm os já gravados,
     * que nunca voltam para a tela.
     *
     * @param array<string, mixed> $dados
     */
    public function salvarMeio(int $igrejaId, array $dados): MeioDePagamento
    {
        $provedor = (string) ($dados['provedor'] ?? 'manual');
        if (!in_array($provedor, self::PROVEDORES, true)) {
            throw new \InvalidArgumentException(gettext('Escolha como a igreja vai receber.'));
        }
        $meio = $this->meio($igrejaId) ?? (new MeioDePagamento())->setIgrejaId($igrejaId);
        $chave = trim((string) ($dados['pixChave'] ?? ''));
        $meio->setProvedor($provedor)
            ->setAtivo(!empty($dados['ativo']))
            ->setPixChave($chave === '' ? null : PixCopiaECola::normalizarChave($chave))
            ->setPixNome(self::texto($dados['pixNome'] ?? '', 25) ?: null)
            ->setPixCidade(self::texto($dados['pixCidade'] ?? '', 15) ?: null)
            ->setInfiniteTag(InfinitePay::tag((string) ($dados['infiniteTag'] ?? '')) ?: null)
            ->setAgradecimento(self::texto($dados['agradecimento'] ?? '', 1000) ?: null)
            ->setFundos(implode(',', array_values(array_unique(array_filter(array_map('intval', (array) ($dados['fundos'] ?? [])))))) ?: null)
            ->setAtualizadoEm(new \DateTimeImmutable());
        foreach (['mpToken' => 'setMpToken', 'mpSegredo' => 'setMpSegredo'] as $campo => $metodo) {
            $valor = trim((string) ($dados[$campo] ?? ''));
            if ($valor !== '') {
                $meio->{$metodo}($valor);
            }
        }
        if (!empty($dados['apagarMercadoPago'])) {
            $meio->setMpToken(null)->setMpSegredo(null);
        }

        if ($chave !== '' && !PixCopiaECola::chaveValida($chave)) {
            throw new \InvalidArgumentException(gettext('Confira a chave PIX: use CPF, CNPJ, e-mail, telefone com DDD ou a chave aleatória.'));
        }
        if ($meio->getAtivo() && !self::configurado($meio)) {
            throw new \InvalidArgumentException(match ($provedor) {
                'mercadopago' => gettext('Para ligar, informe o Access Token da conta Mercado Pago da igreja.'),
                'infinitepay' => gettext('Para ligar, informe a InfiniteTag da igreja.'),
                default => gettext('Para ligar, informe a chave PIX, o nome e a cidade de quem recebe.'),
            });
        }
        $meio->save();

        return $meio;
    }

    /**
     * Fundos que a pessoa pode escolher: os marcados no meio de pagamento, ou todos os ativos.
     *
     * @return array<int, string>
     */
    public function fundos(?MeioDePagamento $meio): array
    {
        $escolhidos = array_filter(array_map('intval', explode(',', (string) $meio?->getFundos())));
        $consulta = DonationFundQuery::create()->filterByActive('true')->orderByOrder()->orderByName();
        if ($escolhidos !== []) {
            $consulta->filterById($escolhidos, Criteria::IN);
        }
        $fundos = [];
        foreach ($consulta->find() as $fundo) {
            $fundos[(int) $fundo->getId()] = (string) $fundo->getName();
        }

        return $fundos;
    }

    /** @return array<int, string> todos os fundos ativos, para a tela de configuração */
    public function todosOsFundos(): array
    {
        return $this->fundos(null);
    }

    /**
     * Valida o pedido e abre o pagamento no provedor. Quem está no portal contribui como ele mesmo;
     * no site, a pessoa informa nome e e-mail e concorda com o uso dos dados.
     *
     * @param array<string, mixed> $dados
     *
     * @throws \InvalidArgumentException com a mensagem para quem contribui
     * @throws FalhaNoPagamento
     */
    public function iniciar(int $igrejaId, array $dados, ?Person $pessoa, string $origem, string $urlBase): Contribuicao
    {
        $meio = $this->meioAtivo($igrejaId) ?? throw new \InvalidArgumentException(gettext('A contribuição online não está disponível agora.'));
        $fundos = $this->fundos($meio);
        $fundo = (int) ($dados['fundo'] ?? 0);
        if (count($fundos) === 1) {
            $fundo = (int) array_key_first($fundos);
        }
        if (!isset($fundos[$fundo])) {
            throw new \InvalidArgumentException(gettext('Escolha para onde vai a sua contribuição.'));
        }
        $valor = self::lerValor($dados['valor'] ?? '');
        if ($valor === null || $valor < self::VALOR_MINIMO || $valor > self::VALOR_MAXIMO) {
            throw new \InvalidArgumentException(sprintf(
                gettext('Informe um valor entre %1$s e %2$s.'),
                CurrencyFormatter::format(self::VALOR_MINIMO),
                CurrencyFormatter::format(self::VALOR_MAXIMO)
            ));
        }
        $nome = $pessoa?->getFullName() ?? self::texto($dados['nome'] ?? '', 120);
        $email = trim((string) ($pessoa?->getEmail() ?: ($dados['email'] ?? '')));
        $telefone = $pessoa !== null ? (string) ($pessoa->getCellPhone() ?: $pessoa->getHomePhone()) : self::texto($dados['telefone'] ?? '', 30);
        if ($pessoa === null && $nome === '') {
            throw new \InvalidArgumentException(gettext('Diga seu nome.'));
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException(gettext('Confira o e-mail: ele parece incompleto.'));
        }
        if ($email === '' && ($pessoa === null || $meio->getProvedor() === 'mercadopago')) {
            throw new \InvalidArgumentException(gettext('Informe seu e-mail: é para onde vai o recibo.'));
        }
        if ($pessoa === null && !DadosPessoaisService::consentiu($dados['consentimento'] ?? null)) {
            throw new \InvalidArgumentException(gettext('Para continuar, marque que concorda com o uso dos seus dados.'));
        }

        return $this->abrirCobranca($meio, $fundo, $valor, $nome, $email, $telefone, $pessoa !== null ? (int) $pessoa->getId() : null, $origem === 'portal' ? 'portal' : 'site', sprintf(gettext('Contribuição: %s'), $fundos[$fundo]), $urlBase);
    }

    /**
     * Cria a contribuição e abre a cobrança no provedor da igreja, sem as regras do formulário de
     * contribuição (fundos permitidos, faixa de valor); quem chama já validou o pedido.
     *
     * @throws FalhaNoPagamento
     */
    public function abrirCobranca(MeioDePagamento $meio, int $fundo, float $valor, string $nome, string $email, string $telefone, ?int $pessoaId, string $origem, string $descricao, string $urlBase): Contribuicao
    {
        $contribuicao = (new Contribuicao())
            ->setIgrejaId((int) $meio->getIgrejaId())
            ->setCodigo(self::novoCodigo())
            ->setPessoaId($pessoaId)
            ->setNome($nome)
            ->setEmail($email !== '' ? mb_strtolower($email) : null)
            ->setTelefone($telefone !== '' ? $telefone : null)
            ->setFundoId($fundo)
            ->setValor(number_format($valor, 2, '.', ''))
            ->setProvedor((string) $meio->getProvedor())
            ->setOrigem($origem)
            ->setStatus(Situacao::PENDENTE)
            ->setCriadaEm(new \DateTimeImmutable());

        $base = rtrim($urlBase, '/');
        $pagina = $base . '/contribuir/' . $contribuicao->getCodigo();
        $aviso = str_starts_with($base, 'https://') ? $base . '/contribuir/aviso/' . $meio->getProvedor() : '';
        $cobranca = $this->provedor((string) $meio->getProvedor())->cobrar($contribuicao, $meio, $descricao, $pagina . '/retorno', $aviso);
        $contribuicao
            ->setExternoId($cobranca->externoId)
            ->setPixCopiaCola($cobranca->pixCopiaCola)
            ->setLink($cobranca->link)
            ->setExpiraEm($cobranca->expiraEm)
            ->save();

        return $contribuicao;
    }

    public function porCodigo(string $codigo): ?Contribuicao
    {
        if (preg_match('/^[A-Za-z0-9]{25}$/', $codigo) !== 1) {
            return null;
        }

        return IgrejaContexto::semFiltro(fn () => ContribuicaoQuery::create()->findOneByCodigo($codigo));
    }

    public function daIgreja(int $igrejaId, int $id): ?Contribuicao
    {
        return ContribuicaoQuery::create()->filterByIgrejaId($igrejaId)->findOneById($id);
    }

    /**
     * Pergunta ao provedor e, se ele confirmar, dá a contribuição como paga. Sem efeito numa
     * contribuição que não está pendente ou que foi consultada há poucos segundos.
     *
     * @throws FalhaNoPagamento
     */
    public function conferir(Contribuicao $contribuicao, bool $agora = false): string
    {
        if ($contribuicao->getStatus() !== Situacao::PENDENTE || $contribuicao->getProvedor() === 'manual') {
            return (string) $contribuicao->getStatus();
        }
        $ultima = $contribuicao->getConferidaEm();
        if (!$agora && $ultima !== null && $ultima->getTimestamp() > time() - self::SEGUNDOS_ENTRE_CONSULTAS) {
            return (string) $contribuicao->getStatus();
        }
        $meio = $this->meio((int) $contribuicao->getIgrejaId());
        if ($meio === null) {
            return (string) $contribuicao->getStatus();
        }
        $contribuicao->setConferidaEm(new \DateTimeImmutable())->save();
        $situacao = $this->provedor((string) $contribuicao->getProvedor())->consultar($contribuicao, $meio);
        if ($situacao->status === Situacao::PAGA) {
            $this->confirmar($contribuicao, null, $situacao->forma, $situacao->comprovante);
        } elseif ($situacao->status === Situacao::CANCELADA) {
            $contribuicao->setStatus(Situacao::CANCELADA)->save();
        }

        return (string) $contribuicao->getStatus();
    }

    /**
     * Dá a contribuição como paga (uma vez só), lança no financeiro e manda o recibo.
     *
     * @param ?int $confirmadaPor quem confirmou à mão um PIX manual
     */
    public function confirmar(Contribuicao $contribuicao, ?int $confirmadaPor, ?string $forma = null, ?string $comprovante = null): void
    {
        $con = Propel::getWriteConnection('default');
        $confirmou = $con->transaction(function () use ($contribuicao, $confirmadaPor, $forma, $comprovante, $con): bool {
            $atual = IgrejaContexto::semFiltro(fn () => ContribuicaoQuery::create()->filterById((int) $contribuicao->getId())->lockForUpdate()->findOne($con));
            if ($atual === null || $atual->getStatus() === Situacao::PAGA) {
                return false;
            }
            $atual->setStatus(Situacao::PAGA)
                ->setPagaEm(new \DateTimeImmutable())
                ->setForma($forma ?? 'pix')
                ->setConfirmadaPor($confirmadaPor)
                ->setComprovante($comprovante ?? $atual->getComprovante())
                ->save($con);
            $contribuicao->reload(false, $con);

            return true;
        });
        if (!$confirmou) {
            return;
        }
        $this->lancar($contribuicao, $confirmadaPor ?? 0);
        $this->enviarRecibo($contribuicao);
        if ($contribuicao->getOrigem() === 'evento') {
            (new InscricaoService())->pagamentoConfirmado($contribuicao);
        } elseif ($contribuicao->getOrigem() === PagamentoDaRevisaoService::ORIGEM) {
            (new PagamentoDaRevisaoService())->pagamentoConfirmado($contribuicao);
        }
    }

    public function cancelar(Contribuicao $contribuicao): void
    {
        if ($contribuicao->getStatus() !== Situacao::PENDENTE) {
            throw new \InvalidArgumentException(gettext('Só uma contribuição aguardando pagamento pode ser cancelada.'));
        }
        $contribuicao->setStatus(Situacao::CANCELADA)->save();
    }

    /**
     * Lança a contribuição paga no financeiro: um pagamento no fundo escolhido, no depósito aberto
     * de contribuições online do mês. Fica no nome da pessoa do portal, ou de quem tem o mesmo
     * e-mail na igreja; sem ninguém, entra sem doador e a tesouraria pode atribuir depois.
     */
    public function lancar(Contribuicao $contribuicao, int $autor): ?string
    {
        if ($contribuicao->getStatus() !== Situacao::PAGA || $contribuicao->getGrupoLancamento() !== null) {
            return $contribuicao->getGrupoLancamento();
        }
        try {
            $pessoaId = $contribuicao->getPessoaId() ?? $this->pessoaPeloEmail((int) $contribuicao->getIgrejaId(), (string) $contribuicao->getEmail());
            $data = ($contribuicao->getPagaEm() ?? new \DateTimeImmutable())->format('Y-m-d');
            $deposito = $this->depositoDoMes((int) $contribuicao->getIgrejaId(), $data);
            $grupo = (new PledgeWriter($autor))->create(new PledgeGroupInput(
                type: Pledge::TYPE_PAYMENT,
                familyId: null,
                date: $data,
                funds: [[
                    'fundId' => (int) $contribuicao->getFundoId(),
                    'amount' => (float) $contribuicao->getValor(),
                    'nonDeductible' => 0.0,
                    'comment' => mb_substr(sprintf(
                        gettext('Contribuição online de %1$s (%2$s, %3$s)'),
                        (string) $contribuicao->getNome(),
                        self::nomeDoProvedor((string) $contribuicao->getProvedor()),
                        (string) $contribuicao->getCodigo()
                    ), 0, 250),
                    'installmentAmount' => null,
                    'rowId' => null,
                ]],
                method: $contribuicao->getForma() === 'cartao' ? 'CREDITCARD' : 'BANKDRAFT',
                depositId: (int) $deposito->getId(),
                personId: $pessoaId,
                personGiven: $pessoaId !== null,
                familyGiven: false,
            ));
            $contribuicao->setPessoaId($pessoaId)->setGrupoLancamento($grupo)->save();

            return $grupo;
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->error('Contribuição paga sem lançamento no financeiro', ['contribuicao' => $contribuicao->getId(), 'erro' => $erro->getMessage()]);

            return null;
        }
    }

    /** Manda o recibo de uma contribuição paga, uma vez; a tesouraria pode pedir de novo. */
    public function enviarRecibo(Contribuicao $contribuicao, bool $deNovo = false): bool
    {
        $email = (string) $contribuicao->getEmail();
        if ($email === '' || $contribuicao->getStatus() !== Situacao::PAGA || (!$deNovo && $contribuicao->getReciboEm() !== null) || !SystemConfig::hasValidMailServerSettings()) {
            return false;
        }
        try {
            $meio = $this->meio((int) $contribuicao->getIgrejaId());
            $fundo = DonationFundQuery::create()->findPk((int) $contribuicao->getFundoId());
            $enviado = (new ReciboDeContribuicaoEmail($email, $contribuicao, (string) $fundo?->getName(), (string) ($meio?->getAgradecimento() ?? '')))
                ->setLogContext($contribuicao->getPessoaId())
                ->send();
            if ($enviado) {
                $contribuicao->setReciboEm(new \DateTimeImmutable())->save();
            }

            return $enviado;
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->warning('Recibo de contribuição não enviado', ['contribuicao' => $contribuicao->getId(), 'erro' => $erro->getMessage()]);

            return false;
        }
    }

    /**
     * Aviso do Mercado Pago. Só serve para consultar o pagamento: o corpo do aviso nunca dá uma
     * contribuição como paga. Com a assinatura secreta configurada, aviso sem assinatura válida é recusado.
     *
     * @return int status HTTP da resposta
     */
    public function avisoDoMercadoPago(string $dataId, string $assinatura, string $requestId): int
    {
        if ($dataId === '' || preg_match('/^[A-Za-z0-9]{1,64}$/', $dataId) !== 1) {
            return 200;
        }
        $contribuicao = IgrejaContexto::semFiltro(fn () => ContribuicaoQuery::create()
            ->filterByProvedor('mercadopago')
            ->filterByExternoId($dataId)
            ->findOne());
        if ($contribuicao === null) {
            return 200;
        }
        $segredo = trim((string) $this->meio((int) $contribuicao->getIgrejaId())?->getMpSegredo());
        if ($segredo !== '' && !MercadoPago::assinaturaValida($assinatura, $requestId, $dataId, $segredo)) {
            return 401;
        }
        $this->conferirSemFalhar($contribuicao, true);

        return 200;
    }

    /**
     * Aviso da InfinitePay, ou a volta da pessoa da página de pagamento: os dois trazem o pedido
     * (order_nsu), a fatura (slug ou invoice_slug) e a transação. O pagamento só conta depois que
     * a consulta à InfinitePay confirmar.
     *
     * @param array<string, mixed> $dados
     */
    public function avisoDaInfinitePay(array $dados): ?Contribuicao
    {
        $contribuicao = $this->porCodigo((string) ($dados['order_nsu'] ?? ''));
        if ($contribuicao === null || $contribuicao->getProvedor() !== 'infinitepay') {
            return null;
        }
        $slug = (string) ($dados['invoice_slug'] ?? $dados['slug'] ?? '');
        $transacao = (string) ($dados['transaction_nsu'] ?? '');
        $comprovante = (string) ($dados['receipt_url'] ?? '');
        if ($contribuicao->getStatus() === Situacao::PENDENTE && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $slug) === 1 && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $transacao) === 1) {
            $contribuicao->setExternoId($slug)->setTransacao($transacao);
            if (preg_match('#^https://[^\s"<>]+$#', $comprovante) === 1) {
                $contribuicao->setComprovante(mb_substr($comprovante, 0, 500));
            }
            $contribuicao->save();
            $this->conferirSemFalhar($contribuicao, true);
        }

        return $contribuicao;
    }

    /**
     * Para o cron: consulta os pagamentos ainda pendentes, dá como expirados os antigos e lança
     * as pagas que ficaram sem lançamento.
     */
    public function rotina(): void
    {
        $limite = (new \DateTimeImmutable())->modify('-' . self::DIAS_PARA_EXPIRAR . ' days');
        IgrejaContexto::semFiltro(function () use ($limite): void {
            ContribuicaoQuery::create()
                ->filterByStatus(Situacao::PENDENTE)
                ->filterByCriadaEm($limite, Criteria::LESS_THAN)
                ->update(['Status' => 'expirada']);
            $pendentes = ContribuicaoQuery::create()
                ->filterByStatus(Situacao::PENDENTE)
                ->filterByProvedor('manual', Criteria::NOT_EQUAL)
                ->orderByCriadaEm(Criteria::DESC)
                ->limit(100)
                ->find();
            foreach ($pendentes as $contribuicao) {
                $this->conferirSemFalhar($contribuicao, false);
            }
            $semLancamento = ContribuicaoQuery::create()
                ->filterByStatus(Situacao::PAGA)
                ->filterByGrupoLancamento(null, Criteria::ISNULL)
                ->limit(100)
                ->find();
            foreach ($semLancamento as $contribuicao) {
                $this->lancar($contribuicao, 0);
            }
        });
    }

    /**
     * @return array{contribuicoes: list<Contribuicao>, fundos: array<int, string>, pessoas: array<int, string>}
     */
    public function lista(int $igrejaId, string $status, int $limite = 200): array
    {
        $consulta = ContribuicaoQuery::create()->filterByIgrejaId($igrejaId)->orderByCriadaEm(Criteria::DESC)->limit($limite);
        if (in_array($status, ['pendente', 'paga', 'cancelada', 'expirada'], true)) {
            $consulta->filterByStatus($status);
        }
        $contribuicoes = iterator_to_array($consulta->find(), false);
        $fundos = [];
        foreach (DonationFundQuery::create()->find() as $fundo) {
            $fundos[(int) $fundo->getId()] = (string) $fundo->getName();
        }
        $ids = array_values(array_unique(array_filter(array_map(static fn (Contribuicao $c): int => (int) $c->getPessoaId(), $contribuicoes))));
        $pessoas = [];
        if ($ids !== []) {
            foreach (PersonQuery::create()->filterById($ids, Criteria::IN)->find() as $pessoa) {
                $pessoas[(int) $pessoa->getId()] = $pessoa->getFullName();
            }
        }

        return ['contribuicoes' => $contribuicoes, 'fundos' => $fundos, 'pessoas' => $pessoas];
    }

    /** @return array{mes: float, quantidade: int, pendentes: int, semDoador: int} */
    public function resumo(int $igrejaId, ?\DateTimeImmutable $hoje = null): array
    {
        $inicio = ($hoje ?? new \DateTimeImmutable())->modify('first day of this month')->setTime(0, 0);
        $pagas = ContribuicaoQuery::create()->filterByIgrejaId($igrejaId)->filterByStatus(Situacao::PAGA)->filterByPagaEm($inicio, Criteria::GREATER_EQUAL);

        return [
            'mes' => (float) (clone $pagas)->withColumn('SUM(ctb_Valor)', 'total')->select(['total'])->findOne(),
            'quantidade' => (clone $pagas)->count(),
            'pendentes' => ContribuicaoQuery::create()->filterByIgrejaId($igrejaId)->filterByStatus(Situacao::PENDENTE)->count(),
            'semDoador' => ContribuicaoQuery::create()->filterByIgrejaId($igrejaId)->filterByStatus(Situacao::PAGA)->filterByPessoaId(null, Criteria::ISNULL)->count(),
        ];
    }

    public function conferirSemFalhar(Contribuicao $contribuicao, bool $agora): void
    {
        try {
            $this->conferir($contribuicao, $agora);
        } catch (FalhaNoPagamento $falha) {
            LoggerUtils::getAppLogger()->info('Consulta de pagamento adiada', ['contribuicao' => $contribuicao->getId(), 'erro' => $falha->getMessage()]);
        }
    }

    private function provedor(string $provedor): ProvedorDePagamento
    {
        return $this->provedores[$provedor] ??= match ($provedor) {
            'mercadopago' => new MercadoPago(),
            'infinitepay' => new InfinitePay(),
            default => new PixManual(),
        };
    }

    /** O depósito aberto de contribuições online do mês, criado na primeira contribuição. */
    private function depositoDoMes(int $igrejaId, string $data): Deposit
    {
        $mes = substr($data, 5, 2) . '/' . substr($data, 0, 4);
        $comentario = sprintf(gettext('Contribuições online — %s'), $mes);
        $deposito = IgrejaContexto::semFiltro(fn () => DepositQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByClosed(false)
            ->filterByComment($comentario)
            ->findOne());
        if ($deposito !== null) {
            return $deposito;
        }
        $deposito = (new Deposit())
            ->setIgrejaId($igrejaId)
            ->setType('Bank')
            ->setComment($comentario)
            ->setDate(substr($data, 0, 8) . '01');
        $deposito->save();

        return $deposito;
    }

    /** A pessoa da igreja com este e-mail, quando há exatamente uma. */
    public function pessoaPeloEmail(int $igrejaId, string $email): ?int
    {
        if ($email === '') {
            return null;
        }
        $achadas = IgrejaContexto::semFiltro(fn () => PersonQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByEmail($email)
            ->select(['Id'])
            ->limit(2)
            ->find()
            ->toArray());

        return count($achadas) === 1 ? (int) $achadas[0] : null;
    }

    private static function texto(mixed $valor, int $limite): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $valor) ?? ''), 0, $limite);
    }
}
