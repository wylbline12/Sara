<?php

namespace ChurchCRM\Sara\Financeiro;

use ChurchCRM\model\ChurchCRM\CentroDeCusto;
use ChurchCRM\model\ChurchCRM\CentroDeCustoQuery;
use ChurchCRM\model\ChurchCRM\Lancamento;
use ChurchCRM\model\ChurchCRM\LancamentoQuery;
use ChurchCRM\model\ChurchCRM\Orcamento;
use ChurchCRM\model\ChurchCRM\OrcamentoQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\model\ChurchCRM\VolunteerMinistryQuery;
use ChurchCRM\Sara\Contribuicao\ContribuicaoService;
use ChurchCRM\Sara\Privacidade\RegistroDeAcesso;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Financeiro ampliado: contas a pagar e a receber, centros de custo com orçamento anual e o
 * relatório do período para o contador, que soma as contribuições dos depósitos às contas.
 */
class FinanceiroService
{
    public const PAGAR = 'pagar';
    public const RECEBER = 'receber';

    public const ABERTO = 'aberto';
    public const PAGO = 'pago';
    public const CANCELADO = 'cancelado';

    public static function podeUsar(User $usuario): bool
    {
        return $usuario->isAdmin() || $usuario->isFinanceEnabled();
    }

    /** @return array<string, string> */
    public static function categorias(string $tipo): array
    {
        return $tipo === self::RECEBER
            ? [
                'aluguel_espaco' => gettext('Aluguel do espaço'),
                'evento' => gettext('Eventos e inscrições'),
                'venda' => gettext('Vendas (cantina, livraria)'),
                'repasse' => gettext('Repasse de outra igreja'),
                'oferta_especial' => gettext('Oferta especial'),
                'outros' => gettext('Outras entradas'),
            ]
            : [
                'aluguel' => gettext('Aluguel'),
                'contas' => gettext('Água, luz e telefone'),
                'internet' => gettext('Internet e sistemas'),
                'pessoal' => gettext('Salários e prebendas'),
                'impostos' => gettext('Impostos e encargos'),
                'manutencao' => gettext('Manutenção e limpeza'),
                'material' => gettext('Material e escritório'),
                'equipamento' => gettext('Equipamentos'),
                'eventos' => gettext('Eventos'),
                'missoes' => gettext('Missões'),
                'acao_social' => gettext('Ação social'),
                'repasse' => gettext('Repasse à sede ou convenção'),
                'outros' => gettext('Outras despesas'),
            ];
    }

    /** @return array<string, string> */
    public static function formas(): array
    {
        return [
            'pix' => gettext('PIX'),
            'transferencia' => gettext('Transferência'),
            'boleto' => gettext('Boleto'),
            'debito' => gettext('Débito automático'),
            'cartao' => gettext('Cartão'),
            'dinheiro' => gettext('Dinheiro'),
            'outro' => gettext('Outra'),
        ];
    }

    // ------------------------------------------------------------- centros

    /** @return list<array{centro: CentroDeCusto, ministerio: string}> */
    public function centros(int $igrejaId, bool $soAtivos = false): array
    {
        $consulta = CentroDeCustoQuery::create()->filterByIgrejaId($igrejaId);
        if ($soAtivos) {
            $consulta->filterByAtivo(true);
        }
        $ministerios = $this->ministerios($igrejaId, false);
        $lista = [];
        foreach ($consulta->orderByAtivo(Criteria::DESC)->orderByNome()->find() as $centro) {
            $lista[] = ['centro' => $centro, 'ministerio' => $ministerios[(int) $centro->getMinisterioId()] ?? ''];
        }

        return $lista;
    }

    /** @return array<int, string> */
    public function ministerios(int $igrejaId, bool $soAtivos = true): array
    {
        $consulta = VolunteerMinistryQuery::create()->filterByIgrejaId($igrejaId);
        if ($soAtivos) {
            $consulta->filterByActive(true);
        }
        $lista = [];
        foreach ($consulta->orderByName()->find() as $ministerio) {
            $lista[(int) $ministerio->getId()] = (string) $ministerio->getName();
        }

        return $lista;
    }

    public function centro(int $igrejaId, int $id): ?CentroDeCusto
    {
        return CentroDeCustoQuery::create()->filterByIgrejaId($igrejaId)->findPk($id);
    }

    /** @param array<string, mixed> $dados */
    public function salvarCentro(int $igrejaId, array $dados, ?CentroDeCusto $centro = null): ?string
    {
        $nome = mb_substr(trim((string) ($dados['nome'] ?? '')), 0, 80);
        if ($nome === '') {
            return gettext('Dê um nome ao centro de custo.');
        }
        $repetido = CentroDeCustoQuery::create()->filterByIgrejaId($igrejaId)->filterByNome($nome);
        if ($centro !== null) {
            $repetido->filterById((int) $centro->getId(), Criteria::NOT_EQUAL);
        }
        if ($repetido->exists()) {
            return gettext('Já existe um centro de custo com esse nome.');
        }
        $ministerio = (int) ($dados['ministerio'] ?? 0);
        $centro ??= (new CentroDeCusto())->setIgrejaId($igrejaId)->setCriadoEm(new \DateTimeImmutable());
        $centro->setNome($nome)
            ->setMinisterioId(isset($this->ministerios($igrejaId, false)[$ministerio]) ? $ministerio : null)
            ->setAtivo(!isset($dados['ativo']) || $dados['ativo'] === '1')
            ->save();

        return null;
    }

    // ------------------------------------------------------------- contas

    public function lancamento(int $igrejaId, int $id): ?Lancamento
    {
        return LancamentoQuery::create()->filterByIgrejaId($igrejaId)->findPk($id);
    }

    /**
     * Cria a conta. "mensal" repete o mesmo valor todo mês; "parcelado" divide o total. Uma conta
     * única pode entrar já paga, na data do vencimento.
     *
     * @param array<string, mixed> $dados
     *
     * @return array{lancamentos: list<Lancamento>, erros: array<string, string>}
     */
    public function criar(int $igrejaId, array $dados, int $autor): array
    {
        $tipo = ($dados['tipo'] ?? '') === self::RECEBER ? self::RECEBER : self::PAGAR;
        $campos = $this->validar($igrejaId, $tipo, $dados);
        $erros = $campos['erros'];
        $repeticao = in_array($dados['repeticao'] ?? '', ['mensal', 'parcelado'], true) ? $dados['repeticao'] : 'unica';
        $quantas = $repeticao === 'unica' ? 1 : (int) ($dados['quantas'] ?? 0);
        if ($repeticao !== 'unica' && ($quantas < 2 || $quantas > Vencimentos::MAXIMO_DE_PARCELAS)) {
            $erros['quantas'] = sprintf(gettext('Informe de 2 a %d vezes.'), Vencimentos::MAXIMO_DE_PARCELAS);
        }
        $jaPaga = $repeticao === 'unica' && ($dados['ja_paga'] ?? '') === '1';
        $forma = (string) ($dados['forma'] ?? '');
        if ($jaPaga && !array_key_exists($forma, self::formas())) {
            $erros['forma'] = gettext('Diga como foi paga.');
        }
        if ($erros !== []) {
            return ['lancamentos' => [], 'erros' => $erros];
        }
        $datas = Vencimentos::mensais($campos['vencimento'], $quantas);
        $valores = $repeticao === 'parcelado' ? Vencimentos::parcelas($campos['valor'], $quantas) : array_fill(0, $quantas, $campos['valor']);
        $grupo = $quantas > 1 ? bin2hex(random_bytes(8)) : '';
        $agora = new \DateTimeImmutable();
        $criados = [];
        $conexao = Propel::getWriteConnection('default');
        $conexao->beginTransaction();
        try {
            foreach ($datas as $i => $data) {
                $lancamento = (new Lancamento())
                    ->setIgrejaId($igrejaId)
                    ->setTipo($tipo)
                    ->setStatus(self::ABERTO)
                    ->setVencimento($data)
                    ->setValor(number_format($valores[$i], 2, '.', ''))
                    ->setGrupo($grupo)
                    ->setParcela($i + 1)
                    ->setParcelas($quantas)
                    ->setCriadoPor($autor)
                    ->setCriadoEm($agora);
                $this->preencher($lancamento, $campos);
                if ($jaPaga) {
                    $lancamento->setStatus(self::PAGO)->setPagoEm($data)->setValorPago($lancamento->getValor())->setForma($forma);
                }
                $lancamento->save($conexao);
                $criados[] = $lancamento;
            }
            $conexao->commit();
        } catch (\Throwable $erro) {
            $conexao->rollBack();

            throw $erro;
        }

        return ['lancamentos' => $criados, 'erros' => []];
    }

    /**
     * Corrige uma conta já lançada. O valor e o vencimento só mudam enquanto ela está em aberto.
     *
     * @param array<string, mixed> $dados
     *
     * @return array<string, string>
     */
    public function atualizar(Lancamento $lancamento, array $dados): array
    {
        $aberta = $lancamento->getStatus() === self::ABERTO;
        if (!$aberta) {
            $dados['valor'] = (string) $lancamento->getValor();
            $dados['vencimento'] = $lancamento->getVencimento()->format('Y-m-d');
        }
        $campos = $this->validar((int) $lancamento->getIgrejaId(), (string) $lancamento->getTipo(), $dados);
        if ($campos['erros'] !== []) {
            return $campos['erros'];
        }
        $this->preencher($lancamento, $campos);
        $lancamento->setValor(number_format($campos['valor'], 2, '.', ''))->setVencimento($campos['vencimento'])->save();

        return [];
    }

    /** @return array<string, string> */
    public function baixar(Lancamento $lancamento, array $dados): array
    {
        $erros = [];
        $data = self::data((string) ($dados['pago_em'] ?? ''));
        if ($data === null) {
            $erros['pago_em'] = gettext('Informe a data.');
        } elseif ($data > new \DateTimeImmutable('today')) {
            $erros['pago_em'] = gettext('A data não pode estar no futuro.');
        }
        $valor = ContribuicaoService::lerValor($dados['valor_pago'] ?? '');
        if ($valor === null || $valor <= 0) {
            $erros['valor_pago'] = gettext('Informe o valor.');
        }
        $forma = (string) ($dados['forma'] ?? '');
        if (!array_key_exists($forma, self::formas())) {
            $erros['forma'] = gettext('Diga como foi paga.');
        }
        if ($lancamento->getStatus() !== self::ABERTO) {
            $erros['pago_em'] = gettext('Esta conta não está em aberto.');
        }
        if ($erros !== []) {
            return $erros;
        }
        $lancamento->setStatus(self::PAGO)
            ->setPagoEm($data)
            ->setValorPago(number_format($valor, 2, '.', ''))
            ->setForma($forma)
            ->setAtualizadoEm(new \DateTimeImmutable())
            ->save();

        return [];
    }

    /** Desfaz a baixa: a conta volta a ficar em aberto e sai da conferência. */
    public function estornar(Lancamento $lancamento): void
    {
        $lancamento->setStatus(self::ABERTO)->setPagoEm(null)->setValorPago(null)->setForma(null)->setConciliado(false)->setAtualizadoEm(new \DateTimeImmutable())->save();
        ConciliacaoService::soltarLancamento($lancamento);
    }

    /** Cancela a conta e, se pedido, as parcelas seguintes ainda em aberto. Devolve quantas. */
    public function cancelar(Lancamento $lancamento, bool $seguintes): int
    {
        $consulta = LancamentoQuery::create()->filterByIgrejaId((int) $lancamento->getIgrejaId())->filterByStatus(self::ABERTO);
        if ($seguintes && (string) $lancamento->getGrupo() !== '') {
            $consulta->filterByGrupo((string) $lancamento->getGrupo())->filterByParcela((int) $lancamento->getParcela(), Criteria::GREATER_EQUAL);
        } else {
            $consulta->filterById((int) $lancamento->getId());
        }

        $canceladas = $consulta->update(['Status' => self::CANCELADO, 'AtualizadoEm' => (new \DateTimeImmutable())->format('Y-m-d H:i:s')]);
        RegistroDeAcesso::registrar(
            RegistroDeAcesso::TIPO_FINANCEIRO,
            RegistroDeAcesso::EDITAR,
            (int) $lancamento->getIgrejaId(),
            null,
            (int) $lancamento->getId(),
            sprintf(ngettext('Conta #%d: %d parcela cancelada', 'Conta #%d: %d parcelas canceladas', $canceladas), (int) $lancamento->getId(), $canceladas)
        );

        return $canceladas;
    }

    public function conciliar(Lancamento $lancamento, bool $conferido): void
    {
        if ($lancamento->getStatus() === self::PAGO) {
            $lancamento->setConciliado($conferido)->setAtualizadoEm(new \DateTimeImmutable())->save();
            if (!$conferido) {
                ConciliacaoService::soltarLancamento($lancamento);
            }
        }
    }

    /** @return list<Lancamento> as outras parcelas da mesma conta */
    public function parcelasDe(Lancamento $lancamento): array
    {
        if ((string) $lancamento->getGrupo() === '') {
            return [];
        }

        return iterator_to_array(LancamentoQuery::create()->filterByIgrejaId((int) $lancamento->getIgrejaId())->filterByGrupo((string) $lancamento->getGrupo())->orderByParcela()->find());
    }

    /**
     * As contas de uma aba: "abertas" (todas as em aberto, mais antigas primeiro), "pagas" no mês,
     * "mes" (vencendo no mês) ou "canceladas".
     *
     * @return list<array{lancamento: Lancamento, centro: string, situacao: string}>
     */
    public function contas(int $igrejaId, string $aba, \DateTimeImmutable $mes, string $tipo = '', int $centro = 0, string $busca = '', bool $naoConferidas = false): array
    {
        $consulta = LancamentoQuery::create()->filterByIgrejaId($igrejaId);
        $fimDoMes = $mes->modify('first day of next month');
        switch ($aba) {
            case 'pagas':
                $consulta->filterByStatus(self::PAGO)->filterByPagoEm($mes, Criteria::GREATER_EQUAL)->filterByPagoEm($fimDoMes, Criteria::LESS_THAN)->orderByPagoEm();
                if ($naoConferidas) {
                    $consulta->filterByConciliado(false);
                }
                break;
            case 'mes':
                $consulta->filterByStatus(self::CANCELADO, Criteria::NOT_EQUAL)->filterByVencimento($mes, Criteria::GREATER_EQUAL)->filterByVencimento($fimDoMes, Criteria::LESS_THAN)->orderByVencimento();
                break;
            case 'canceladas':
                $consulta->filterByStatus(self::CANCELADO)->orderByVencimento(Criteria::DESC)->limit(200);
                break;
            default:
                $consulta->filterByStatus(self::ABERTO)->filterByVencimento($fimDoMes, Criteria::LESS_THAN)->orderByVencimento();
        }
        if (in_array($tipo, [self::PAGAR, self::RECEBER], true)) {
            $consulta->filterByTipo($tipo);
        }
        if ($centro > 0) {
            $consulta->filterByCentroId($centro);
        }
        $termo = self::semAcento($busca);
        $nomes = [];
        foreach ($this->centros($igrejaId) as ['centro' => $c]) {
            $nomes[(int) $c->getId()] = (string) $c->getNome();
        }
        $hoje = new \DateTimeImmutable('today');
        $lista = [];
        foreach ($consulta->limit(500)->find() as $lancamento) {
            if ($termo !== '' && !str_contains(self::semAcento($lancamento->getDescricao() . ' ' . $lancamento->getParte() . ' ' . $lancamento->getDocumento()), $termo)) {
                continue;
            }
            $lista[] = [
                'lancamento' => $lancamento,
                'centro' => $nomes[(int) $lancamento->getCentroId()] ?? '',
                'situacao' => Vencimentos::situacao((string) $lancamento->getStatus(), $lancamento->getVencimento(), $hoje),
            ];
        }

        return $lista;
    }

    /**
     * O mês num relance: o que vence, o que está atrasado, o que saiu e entrou, contando as
     * contribuições dos depósitos.
     *
     * @return array{aPagar: float, aReceber: float, vencidas: int, valorVencido: float, pagas: float, recebidas: float, contribuicoes: float, saldo: float}
     */
    public function resumo(int $igrejaId, \DateTimeImmutable $mes): array
    {
        $de = $mes->format('Y-m-d');
        $ate = $mes->modify('first day of next month')->format('Y-m-d');
        $hoje = (new \DateTimeImmutable('today'))->format('Y-m-d');
        $comando = Propel::getConnection()->prepare(
            "SELECT
                SUM(CASE WHEN lan_Status = 'aberto' AND lan_Tipo = 'pagar' AND lan_Vencimento >= :de AND lan_Vencimento < :ate THEN lan_Valor ELSE 0 END) apagar,
                SUM(CASE WHEN lan_Status = 'aberto' AND lan_Tipo = 'receber' AND lan_Vencimento >= :de AND lan_Vencimento < :ate THEN lan_Valor ELSE 0 END) areceber,
                SUM(lan_Status = 'aberto' AND lan_Tipo = 'pagar' AND lan_Vencimento < :hoje) vencidas,
                SUM(CASE WHEN lan_Status = 'aberto' AND lan_Tipo = 'pagar' AND lan_Vencimento < :hoje THEN lan_Valor ELSE 0 END) valorvencido,
                SUM(CASE WHEN lan_Status = 'pago' AND lan_Tipo = 'pagar' AND lan_PagoEm >= :de AND lan_PagoEm < :ate THEN lan_ValorPago ELSE 0 END) pagas,
                SUM(CASE WHEN lan_Status = 'pago' AND lan_Tipo = 'receber' AND lan_PagoEm >= :de AND lan_PagoEm < :ate THEN lan_ValorPago ELSE 0 END) recebidas
             FROM lancamento_lan WHERE lan_igr_ID = :igreja"
        );
        $comando->execute(['de' => $de, 'ate' => $ate, 'hoje' => $hoje, 'igreja' => $igrejaId]);
        $linha = $comando->fetch(\PDO::FETCH_ASSOC) ?: [];
        $contribuicoes = array_sum(array_column($this->contribuicoes($igrejaId, $mes, $mes->modify('last day of this month')), 'valor'));
        $pagas = (float) ($linha['pagas'] ?? 0);
        $recebidas = (float) ($linha['recebidas'] ?? 0);

        return [
            'aPagar' => (float) ($linha['apagar'] ?? 0),
            'aReceber' => (float) ($linha['areceber'] ?? 0),
            'vencidas' => (int) ($linha['vencidas'] ?? 0),
            'valorVencido' => (float) ($linha['valorvencido'] ?? 0),
            'pagas' => $pagas,
            'recebidas' => $recebidas,
            'contribuicoes' => $contribuicoes,
            'saldo' => round($contribuicoes + $recebidas - $pagas, 2),
        ];
    }

    // ------------------------------------------------------------ orçamento

    /**
     * Orçado e realizado de cada centro no ano. O realizado é o que foi pago no ano; o que foi
     * pago sem centro aparece numa linha à parte.
     *
     * @return array{linhas: list<array{centro: ?CentroDeCusto, nome: string, ministerio: string, orcado: float, realizado: float, aPagar: float}>, orcado: float, realizado: float}
     */
    public function orcamento(int $igrejaId, int $ano): array
    {
        $orcado = [];
        foreach (OrcamentoQuery::create()->filterByIgrejaId($igrejaId)->filterByAno($ano)->find() as $orcamento) {
            $orcado[(int) $orcamento->getCentroId()] = (float) $orcamento->getValor();
        }
        $comando = Propel::getConnection()->prepare(
            "SELECT COALESCE(lan_ccu_ID, 0) centro,
                SUM(CASE WHEN lan_Status = 'pago' AND YEAR(lan_PagoEm) = :ano THEN lan_ValorPago ELSE 0 END) realizado,
                SUM(CASE WHEN lan_Status = 'aberto' AND YEAR(lan_Vencimento) = :ano THEN lan_Valor ELSE 0 END) apagar
             FROM lancamento_lan WHERE lan_igr_ID = :igreja AND lan_Tipo = 'pagar' GROUP BY COALESCE(lan_ccu_ID, 0)"
        );
        $comando->execute(['ano' => $ano, 'igreja' => $igrejaId]);
        $gastos = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $gastos[(int) $linha['centro']] = ['realizado' => (float) $linha['realizado'], 'aPagar' => (float) $linha['apagar']];
        }
        $linhas = [];
        foreach ($this->centros($igrejaId) as ['centro' => $centro, 'ministerio' => $ministerio]) {
            $id = (int) $centro->getId();
            if (!$centro->getAtivo() && !isset($orcado[$id]) && !isset($gastos[$id])) {
                continue;
            }
            $linhas[] = [
                'centro' => $centro,
                'nome' => (string) $centro->getNome(),
                'ministerio' => $ministerio,
                'orcado' => $orcado[$id] ?? 0.0,
                'realizado' => $gastos[$id]['realizado'] ?? 0.0,
                'aPagar' => $gastos[$id]['aPagar'] ?? 0.0,
            ];
        }
        if (isset($gastos[0])) {
            $linhas[] = ['centro' => null, 'nome' => gettext('Sem centro de custo'), 'ministerio' => '', 'orcado' => 0.0, 'realizado' => $gastos[0]['realizado'], 'aPagar' => $gastos[0]['aPagar']];
        }

        return [
            'linhas' => $linhas,
            'orcado' => array_sum(array_column($linhas, 'orcado')),
            'realizado' => array_sum(array_column($linhas, 'realizado')),
        ];
    }

    /**
     * @param array<int|string, mixed> $valores id do centro => valor digitado
     *
     * @return list<string> os centros com valor que não se entendeu
     */
    public function salvarOrcamento(int $igrejaId, int $ano, array $valores): array
    {
        $invalidos = [];
        foreach ($this->centros($igrejaId) as ['centro' => $centro]) {
            $id = (int) $centro->getId();
            if (!array_key_exists($id, $valores) && !array_key_exists((string) $id, $valores)) {
                continue;
            }
            $texto = trim((string) ($valores[$id] ?? $valores[(string) $id]));
            $valor = $texto === '' ? 0.0 : ContribuicaoService::lerValor($texto);
            if ($valor === null) {
                $invalidos[] = (string) $centro->getNome();
                continue;
            }
            $orcamento = OrcamentoQuery::create()->filterByCentroId($id)->filterByAno($ano)->findOne()
                ?? (new Orcamento())->setIgrejaId($igrejaId)->setCentroId($id)->setAno($ano);
            $orcamento->setValor(number_format($valor, 2, '.', ''))->save();
        }

        return $invalidos;
    }

    // ------------------------------------------------------------ contador

    /**
     * Contribuições registradas nos depósitos da igreja no período, por depósito e fundo.
     *
     * @return list<array{data: string, deposito: int, fundo: string, valor: float}>
     */
    public function contribuicoes(int $igrejaId, \DateTimeImmutable $de, \DateTimeImmutable $ate): array
    {
        $comando = Propel::getConnection()->prepare(
            "SELECT dep_ID, dep_Date, COALESCE(fun_Name, '') fundo, SUM(plg_amount) valor
             FROM pledge_plg
             JOIN deposit_dep ON dep_ID = plg_depID
             LEFT JOIN donationfund_fun ON fun_ID = plg_fundID
             WHERE plg_PledgeOrPayment = 'Payment' AND dep_igr_ID = ? AND dep_Date >= ? AND dep_Date <= ?
             GROUP BY dep_ID, dep_Date, fundo
             ORDER BY dep_Date, dep_ID, fundo"
        );
        $comando->execute([$igrejaId, $de->format('Y-m-d'), $ate->format('Y-m-d')]);
        $lista = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $lista[] = [
                'data' => (string) $linha['dep_Date'],
                'deposito' => (int) $linha['dep_ID'],
                'fundo' => (string) $linha['fundo'],
                'valor' => round((float) $linha['valor'], 2),
            ];
        }

        return $lista;
    }

    /**
     * O período para o contador: entradas (contribuições por fundo e contas recebidas por
     * categoria), saídas (por categoria e por centro) e cada movimento, na ordem das datas.
     *
     * @return array{
     *     entradasPorFundo: array<string, float>,
     *     entradasPorCategoria: array<string, float>,
     *     saidasPorCategoria: array<string, float>,
     *     saidasPorCentro: array<string, float>,
     *     totalEntradas: float,
     *     totalSaidas: float,
     *     saldo: float,
     *     movimentos: list<array{data: string, tipo: string, categoria: string, centro: string, descricao: string, parte: string, documento: string, forma: string, valor: float, conferido: string}>,
     *     abertas: int
     * }
     */
    public function relatorio(int $igrejaId, \DateTimeImmutable $de, \DateTimeImmutable $ate): array
    {
        $centros = [];
        foreach ($this->centros($igrejaId) as ['centro' => $c]) {
            $centros[(int) $c->getId()] = (string) $c->getNome();
        }
        $formas = self::formas();
        $movimentos = [];
        $entradasPorFundo = [];
        foreach ($this->contribuicoes($igrejaId, $de, $ate) as $c) {
            $fundo = $c['fundo'] !== '' ? $c['fundo'] : gettext('Sem fundo');
            $entradasPorFundo[$fundo] = ($entradasPorFundo[$fundo] ?? 0) + $c['valor'];
            $movimentos[] = [
                'data' => $c['data'],
                'tipo' => gettext('Entrada'),
                'categoria' => gettext('Contribuições') . ' — ' . $fundo,
                'centro' => '',
                'descricao' => sprintf(gettext('Depósito nº %d'), $c['deposito']),
                'parte' => '',
                'documento' => (string) $c['deposito'],
                'forma' => '',
                'valor' => $c['valor'],
                'conferido' => '',
            ];
        }
        $entradasPorCategoria = [];
        $saidasPorCategoria = [];
        $saidasPorCentro = [];
        $pagos = LancamentoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByStatus(self::PAGO)
            ->filterByPagoEm($de, Criteria::GREATER_EQUAL)
            ->filterByPagoEm($ate, Criteria::LESS_EQUAL)
            ->orderByPagoEm()
            ->find();
        foreach ($pagos as $l) {
            $receber = $l->getTipo() === self::RECEBER;
            $categoria = self::categorias((string) $l->getTipo())[(string) $l->getCategoria()] ?? (string) $l->getCategoria();
            $centro = $centros[(int) $l->getCentroId()] ?? '';
            $valor = round((float) $l->getValorPago(), 2);
            if ($receber) {
                $entradasPorCategoria[$categoria] = ($entradasPorCategoria[$categoria] ?? 0) + $valor;
            } else {
                $saidasPorCategoria[$categoria] = ($saidasPorCategoria[$categoria] ?? 0) + $valor;
                $chave = $centro !== '' ? $centro : gettext('Sem centro de custo');
                $saidasPorCentro[$chave] = ($saidasPorCentro[$chave] ?? 0) + $valor;
            }
            $movimentos[] = [
                'data' => $l->getPagoEm()->format('Y-m-d'),
                'tipo' => $receber ? gettext('Entrada') : gettext('Saída'),
                'categoria' => $categoria,
                'centro' => $centro,
                'descricao' => (string) $l->getDescricao() . ((int) $l->getParcelas() > 1 ? sprintf(' (%d/%d)', (int) $l->getParcela(), (int) $l->getParcelas()) : ''),
                'parte' => (string) $l->getParte(),
                'documento' => (string) $l->getDocumento(),
                'forma' => $formas[(string) $l->getForma()] ?? '',
                'valor' => $receber ? $valor : -$valor,
                'conferido' => $l->getConciliado() ? gettext('Sim') : gettext('Não'),
            ];
        }
        usort($movimentos, static fn (array $a, array $b): int => strcmp($a['data'], $b['data']));
        arsort($saidasPorCategoria);
        arsort($saidasPorCentro);
        $totalEntradas = round(array_sum($entradasPorFundo) + array_sum($entradasPorCategoria), 2);
        $totalSaidas = round(array_sum($saidasPorCategoria), 2);
        $abertas = LancamentoQuery::create()->filterByIgrejaId($igrejaId)->filterByStatus(self::ABERTO)->filterByVencimento($ate, Criteria::LESS_EQUAL)->count();

        return [
            'entradasPorFundo' => $entradasPorFundo,
            'entradasPorCategoria' => $entradasPorCategoria,
            'saidasPorCategoria' => $saidasPorCategoria,
            'saidasPorCentro' => $saidasPorCentro,
            'totalEntradas' => $totalEntradas,
            'totalSaidas' => $totalSaidas,
            'saldo' => round($totalEntradas - $totalSaidas, 2),
            'movimentos' => $movimentos,
            'abertas' => $abertas,
        ];
    }

    // --------------------------------------------------------------- apoio

    /**
     * @param array<string, mixed> $dados
     *
     * @return array{erros: array<string, string>, descricao: string, categoria: string, centro: ?int, parte: string, documento: string, observacao: string, valor: float, vencimento: \DateTimeImmutable}
     */
    private function validar(int $igrejaId, string $tipo, array $dados): array
    {
        $erros = [];
        $descricao = mb_substr(trim((string) ($dados['descricao'] ?? '')), 0, 150);
        if ($descricao === '') {
            $erros['descricao'] = gettext('Descreva a conta.');
        }
        $valor = ContribuicaoService::lerValor($dados['valor'] ?? '');
        if ($valor === null || $valor <= 0) {
            $erros['valor'] = gettext('Informe um valor maior que zero.');
        } elseif ($valor > 9999999999) {
            $erros['valor'] = gettext('Valor alto demais.');
        }
        $vencimento = self::data((string) ($dados['vencimento'] ?? ''));
        if ($vencimento === null) {
            $erros['vencimento'] = gettext('Informe o vencimento.');
        }
        $categoria = (string) ($dados['categoria'] ?? '');
        if (!array_key_exists($categoria, self::categorias($tipo))) {
            $categoria = 'outros';
        }
        $centro = (int) ($dados['centro'] ?? 0);
        if ($centro > 0 && $this->centro($igrejaId, $centro) === null) {
            $erros['centro'] = gettext('Centro de custo não encontrado.');
        }

        return [
            'erros' => $erros,
            'descricao' => $descricao,
            'categoria' => $categoria,
            'centro' => $centro > 0 ? $centro : null,
            'parte' => mb_substr(trim((string) ($dados['parte'] ?? '')), 0, 100),
            'documento' => mb_substr(trim((string) ($dados['documento'] ?? '')), 0, 50),
            'observacao' => mb_substr(trim((string) ($dados['observacao'] ?? '')), 0, 500),
            'valor' => (float) $valor,
            'vencimento' => $vencimento ?? new \DateTimeImmutable('today'),
        ];
    }

    /** @param array<string, mixed> $campos */
    private function preencher(Lancamento $lancamento, array $campos): void
    {
        $lancamento->setDescricao($campos['descricao'])
            ->setCategoria($campos['categoria'])
            ->setCentroId($campos['centro'])
            ->setParte($campos['parte'])
            ->setDocumento($campos['documento'])
            ->setObservacao($campos['observacao'])
            ->setAtualizadoEm(new \DateTimeImmutable());
    }

    public static function data(string $iso): ?\DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $iso)) {
            return null;
        }
        $data = \DateTimeImmutable::createFromFormat('!Y-m-d', $iso);

        return $data !== false && $data->format('Y-m-d') === $iso ? $data : null;
    }

    private static function semAcento(string $texto): string
    {
        $texto = mb_strtolower(trim($texto));
        $sem = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);

        return $sem === false ? $texto : $sem;
    }
}
