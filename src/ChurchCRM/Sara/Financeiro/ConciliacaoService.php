<?php

namespace ChurchCRM\Sara\Financeiro;

use ChurchCRM\model\ChurchCRM\Extrato;
use ChurchCRM\model\ChurchCRM\ExtratoItem;
use ChurchCRM\model\ChurchCRM\ExtratoItemQuery;
use ChurchCRM\model\ChurchCRM\ExtratoQuery;
use ChurchCRM\model\ChurchCRM\Lancamento;
use ChurchCRM\model\ChurchCRM\LancamentoQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Conciliação bancária: o extrato do banco é importado, cada linha recebe uma sugestão do
 * lançamento ou depósito do sistema que ela confirma, e quem cuida das finanças confirma, escolhe
 * outro, lança o que faltava (uma tarifa, por exemplo) ou ignora a linha.
 * Confirmar uma conta paga marca a conta como conferida; confirmar uma conta em aberto dá a baixa
 * com a data e o valor do banco. Desfazer devolve tudo como estava.
 */
class ConciliacaoService
{
    public const PENDENTE = 'pendente';
    public const CONCILIADO = 'conciliado';
    public const IGNORADO = 'ignorado';

    public const TAMANHO_MAXIMO = 5 * 1024 * 1024;

    // ------------------------------------------------------------- importar

    /**
     * Guarda o extrato e as linhas ainda não importadas. Uma transação que já veio em outro
     * arquivo (mesmo identificador do banco ou mesma data, valor e descrição) não entra de novo.
     *
     * @return array{extrato: ?Extrato, novas: int, repetidas: int, erro: ?string}
     */
    public function importar(int $igrejaId, string $nomeArquivo, string $conteudo, ?int $autor): array
    {
        try {
            $lido = LeitorDeExtrato::ler($conteudo);
        } catch (\InvalidArgumentException $erro) {
            return ['extrato' => null, 'novas' => 0, 'repetidas' => 0, 'erro' => $erro->getMessage()];
        }
        $chaves = [];
        $repeticoes = [];
        foreach ($lido['itens'] as $i => $item) {
            $valor = number_format($item['valor'], 2, '.', '');
            if ($item['fitid'] !== '') {
                $base = implode('|', ['ofx', $lido['conta'], $item['fitid'], $item['data'], $valor]);
            } else {
                $base = implode('|', ['linha', $item['data'], $valor, mb_strtolower($item['descricao']), $item['documento']]);
                $repeticoes[$base] = ($repeticoes[$base] ?? 0) + 1;
                $base .= '|' . $repeticoes[$base];
            }
            $chaves[$i] = sha1($base);
        }
        $existentes = array_flip(ExtratoItemQuery::create()->filterByIgrejaId($igrejaId)->filterByChave(array_values($chaves), Criteria::IN)->select(['Chave'])->find()->getData());
        $novos = array_filter($lido['itens'], static fn (int $i): bool => !isset($existentes[$chaves[$i]]), ARRAY_FILTER_USE_KEY);
        if ($novos === []) {
            return ['extrato' => null, 'novas' => 0, 'repetidas' => count($lido['itens']), 'erro' => gettext('Todas as transações deste arquivo já foram importadas.')];
        }
        $conexao = Propel::getWriteConnection('default');
        $conexao->beginTransaction();
        try {
            $extrato = (new Extrato())
                ->setIgrejaId($igrejaId)
                ->setArquivo(mb_substr(basename($nomeArquivo), 0, 150))
                ->setFormato($lido['formato'])
                ->setBanco($lido['banco'])
                ->setConta($lido['conta'])
                ->setInicio(new \DateTimeImmutable((string) $lido['inicio']))
                ->setFim(new \DateTimeImmutable((string) $lido['fim']))
                ->setSaldo($lido['saldo'] === null ? null : number_format($lido['saldo'], 2, '.', ''))
                ->setImportadoPor($autor)
                ->setImportadoEm(new \DateTimeImmutable());
            $extrato->save($conexao);
            foreach ($novos as $i => $item) {
                (new ExtratoItem())
                    ->setIgrejaId($igrejaId)
                    ->setExtratoId((int) $extrato->getId())
                    ->setData(new \DateTimeImmutable($item['data']))
                    ->setValor(number_format($item['valor'], 2, '.', ''))
                    ->setDescricao($item['descricao'])
                    ->setDocumento($item['documento'])
                    ->setChave($chaves[$i])
                    ->setSituacao(self::PENDENTE)
                    ->save($conexao);
            }
            $conexao->commit();
        } catch (\Throwable $erro) {
            $conexao->rollBack();

            throw $erro;
        }

        return ['extrato' => $extrato, 'novas' => count($novos), 'repetidas' => count($lido['itens']) - count($novos), 'erro' => null];
    }

    // -------------------------------------------------------------- consultar

    /** @return list<array{extrato: Extrato, total: int, conciliadas: int, ignoradas: int, entradas: float, saidas: float}> */
    public function extratos(int $igrejaId): array
    {
        $comando = Propel::getConnection()->prepare(
            "SELECT exi_ext_ID id, COUNT(*) total,
                SUM(exi_Situacao = 'conciliado') conciliadas, SUM(exi_Situacao = 'ignorado') ignoradas,
                SUM(CASE WHEN exi_Valor > 0 THEN exi_Valor ELSE 0 END) entradas,
                SUM(CASE WHEN exi_Valor < 0 THEN -exi_Valor ELSE 0 END) saidas
             FROM extrato_item_exi WHERE exi_igr_ID = ? GROUP BY exi_ext_ID"
        );
        $comando->execute([$igrejaId]);
        $contagem = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $contagem[(int) $linha['id']] = $linha;
        }
        $lista = [];
        foreach (ExtratoQuery::create()->filterByIgrejaId($igrejaId)->orderByFim(Criteria::DESC)->orderById(Criteria::DESC)->limit(200)->find() as $extrato) {
            $c = $contagem[(int) $extrato->getId()] ?? [];
            $lista[] = [
                'extrato' => $extrato,
                'total' => (int) ($c['total'] ?? 0),
                'conciliadas' => (int) ($c['conciliadas'] ?? 0),
                'ignoradas' => (int) ($c['ignoradas'] ?? 0),
                'entradas' => round((float) ($c['entradas'] ?? 0), 2),
                'saidas' => round((float) ($c['saidas'] ?? 0), 2),
            ];
        }

        return $lista;
    }

    public function extrato(int $igrejaId, int $id): ?Extrato
    {
        return ExtratoQuery::create()->filterByIgrejaId($igrejaId)->findPk($id);
    }

    public function item(Extrato $extrato, int $id): ?ExtratoItem
    {
        $item = ExtratoItemQuery::create()->findPk($id);

        return $item !== null && (int) $item->getExtratoId() === (int) $extrato->getId() ? $item : null;
    }

    /**
     * As linhas do extrato, com o que corresponde a cada uma: a sugestão e os outros candidatos
     * das pendentes, o lançamento ou depósito das conciliadas.
     *
     * @return array{
     *     linhas: list<array{item: ExtratoItem, sugestao: ?string, candidatos: array<string, int>, vinculo: ?array{chave: string, tipo: string, id: int, data: string, valor: float, titulo: string, detalhe: string}}>,
     *     candidatos: array<string, array{tipo: string, id: int, data: string, valor: float, texto: string, documento: string, titulo: string, detalhe: string}>
     * }
     */
    public function linhas(Extrato $extrato): array
    {
        $igrejaId = (int) $extrato->getIgrejaId();
        $itens = ExtratoItemQuery::create()->filterByExtratoId((int) $extrato->getId())->orderByData()->orderById()->find();
        $pendentes = [];
        foreach ($itens as $item) {
            if ($item->getSituacao() === self::PENDENTE) {
                $pendentes[(int) $item->getId()] = self::paraParear($item);
            }
        }
        $candidatos = $pendentes === [] ? [] : $this->candidatos($igrejaId, $extrato->getInicio(), $extrato->getFim());
        $sugestoes = Pareamento::sugerir($pendentes, $candidatos);
        $vinculados = $this->vinculados($igrejaId, iterator_to_array($itens));
        $lista = [];
        foreach ($itens as $item) {
            $id = (int) $item->getId();
            $lista[] = [
                'item' => $item,
                'sugestao' => $sugestoes[$id] ?? null,
                'candidatos' => isset($pendentes[$id]) ? array_slice(Pareamento::candidatosDe($pendentes[$id], $candidatos), 0, 8, true) : [],
                'vinculo' => $vinculados[$id] ?? null,
            ];
        }

        return ['linhas' => $lista, 'candidatos' => $candidatos];
    }

    /**
     * O que o sistema tem para ligar a uma linha: contas pagas ainda não conferidas, contas em
     * aberto e depósitos que nenhuma linha usou, numa janela em volta do período do extrato.
     *
     * @return array<string, array{tipo: string, id: int, data: string, valor: float, texto: string, documento: string, titulo: string, detalhe: string}>
     */
    public function candidatos(int $igrejaId, \DateTimeInterface $inicio, \DateTimeInterface $fim): array
    {
        $de = \DateTimeImmutable::createFromInterface($inicio)->modify('-' . Pareamento::JANELA . ' days');
        $ate = \DateTimeImmutable::createFromInterface($fim)->modify('+' . Pareamento::JANELA . ' days');
        $usados = ExtratoItemQuery::create()->filterByIgrejaId($igrejaId)->filterBySituacao(self::CONCILIADO);
        $lancamentosUsados = array_flip(array_map('intval', (clone $usados)->filterByLancamentoId(null, Criteria::ISNOTNULL)->select(['LancamentoId'])->find()->getData()));
        $depositosUsados = array_flip(array_map('intval', (clone $usados)->filterByDepositoId(null, Criteria::ISNOTNULL)->select(['DepositoId'])->find()->getData()));
        $lista = [];
        $pagos = LancamentoQuery::create()->filterByIgrejaId($igrejaId)->filterByStatus(FinanceiroService::PAGO)->filterByConciliado(false)
            ->filterByPagoEm($de, Criteria::GREATER_EQUAL)->filterByPagoEm($ate, Criteria::LESS_EQUAL)->find();
        foreach ($pagos as $l) {
            if (!isset($lancamentosUsados[(int) $l->getId()]) && $l->getForma() !== 'dinheiro') {
                $lista['lan:' . $l->getId()] = self::candidatoDe($l, Pareamento::LANCAMENTO_PAGO);
            }
        }
        $abertos = LancamentoQuery::create()->filterByIgrejaId($igrejaId)->filterByStatus(FinanceiroService::ABERTO)
            ->filterByVencimento($de, Criteria::GREATER_EQUAL)->filterByVencimento($ate, Criteria::LESS_EQUAL)->find();
        foreach ($abertos as $l) {
            $lista['lan:' . $l->getId()] = self::candidatoDe($l, Pareamento::LANCAMENTO_ABERTO);
        }
        foreach ($this->depositos($igrejaId, $de, $ate) as $d) {
            if (!isset($depositosUsados[$d['id']])) {
                $lista['dep:' . $d['id']] = $d;
            }
        }

        return $lista;
    }

    // -------------------------------------------------------------- conciliar

    /**
     * Liga a linha ao lançamento ou depósito escolhido. Só aceita um candidato de mesmo valor,
     * ainda livre e dentro da janela de datas.
     */
    public function vincular(ExtratoItem $item, string $chave, ?int $usuario): ?string
    {
        if ($item->getSituacao() !== self::PENDENTE) {
            return gettext('Esta linha do extrato já foi resolvida.');
        }
        $extrato = ExtratoQuery::create()->findPk((int) $item->getExtratoId());
        $candidatos = $this->candidatos((int) $item->getIgrejaId(), $extrato->getInicio(), $extrato->getFim());
        if (!isset($candidatos[$chave]) || Pareamento::pontos(self::paraParear($item), $candidatos[$chave]) === null) {
            return gettext('Esse lançamento não corresponde a esta linha do extrato (o valor precisa ser o mesmo).');
        }
        $candidato = $candidatos[$chave];
        $conexao = Propel::getWriteConnection('default');
        $conexao->beginTransaction();
        try {
            if ($candidato['tipo'] === Pareamento::DEPOSITO) {
                $item->setDepositoId($candidato['id']);
            } else {
                $lancamento = LancamentoQuery::create()->findPk($candidato['id']);
                if ($candidato['tipo'] === Pareamento::LANCAMENTO_ABERTO) {
                    $lancamento->setStatus(FinanceiroService::PAGO)
                        ->setPagoEm($item->getData())
                        ->setValorPago(number_format(abs((float) $item->getValor()), 2, '.', ''))
                        ->setForma(Pareamento::forma((string) $item->getDescricao()));
                    $item->setBaixou(true);
                }
                $lancamento->setConciliado(true)->setAtualizadoEm(new \DateTimeImmutable())->save($conexao);
                $item->setLancamentoId($candidato['id']);
            }
            $item->setSituacao(self::CONCILIADO)->setConciliadoPor($usuario)->setConciliadoEm(new \DateTimeImmutable())->save($conexao);
            $conexao->commit();
        } catch (\Throwable $erro) {
            $conexao->rollBack();

            throw $erro;
        }

        return null;
    }

    /** Confirma de uma vez todas as sugestões do extrato. Devolve quantas. */
    public function confirmarSugestoes(Extrato $extrato, ?int $usuario): int
    {
        $feitas = 0;
        foreach ($this->linhas($extrato)['linhas'] as $linha) {
            if ($linha['sugestao'] !== null && $this->vincular($linha['item'], $linha['sugestao'], $usuario) === null) {
                $feitas++;
            }
        }

        return $feitas;
    }

    /**
     * Lança no financeiro o que só está no extrato (tarifa, rendimento, um PIX recebido) já pago,
     * conferido e ligado à linha.
     *
     * @param array<string, mixed> $dados descricao, categoria, centro
     *
     * @return array<string, string> erros por campo
     */
    public function lancar(ExtratoItem $item, array $dados, int $autor): array
    {
        if ($item->getSituacao() !== self::PENDENTE) {
            return ['descricao' => gettext('Esta linha do extrato já foi resolvida.')];
        }
        $valor = (float) $item->getValor();
        $resultado = (new FinanceiroService())->criar((int) $item->getIgrejaId(), [
            'tipo' => $valor > 0 ? FinanceiroService::RECEBER : FinanceiroService::PAGAR,
            'descricao' => trim((string) ($dados['descricao'] ?? '')) !== '' ? $dados['descricao'] : $item->getDescricao(),
            'categoria' => (string) ($dados['categoria'] ?? ''),
            'centro' => (string) ($dados['centro'] ?? ''),
            'valor' => number_format(abs($valor), 2, ',', ''),
            'vencimento' => $item->getData()->format('Y-m-d'),
            'documento' => (string) $item->getDocumento(),
            'observacao' => sprintf(gettext('Lançada pela conciliação bancária: %s'), (string) $item->getDescricao()),
            'repeticao' => 'unica',
            'ja_paga' => '1',
            'forma' => Pareamento::forma((string) $item->getDescricao()),
        ], $autor);
        if ($resultado['erros'] !== []) {
            return $resultado['erros'];
        }
        // Recarregado pela consulta: o objeto recém-criado não registra o mapa da tabela, e o
        // update dele falharia nesta mesma requisição.
        $lancamento = LancamentoQuery::create()->findPk((int) $resultado['lancamentos'][0]->getId());
        $lancamento->setConciliado(true)->save();
        $item->setLancamentoId((int) $lancamento->getId())
            ->setSituacao(self::CONCILIADO)
            ->setConciliadoPor($autor)
            ->setConciliadoEm(new \DateTimeImmutable())
            ->save();

        return [];
    }

    public function ignorar(ExtratoItem $item, ?int $usuario): void
    {
        if ($item->getSituacao() === self::PENDENTE) {
            $item->setSituacao(self::IGNORADO)->setConciliadoPor($usuario)->setConciliadoEm(new \DateTimeImmutable())->save();
        }
    }

    /**
     * A linha volta a ficar pendente. A conta sai da conferência e, se foi a conciliação que deu
     * a baixa, volta a ficar em aberto.
     */
    public function desfazer(ExtratoItem $item): void
    {
        $lancamento = $item->getLancamentoId() !== null ? LancamentoQuery::create()->findPk((int) $item->getLancamentoId()) : null;
        if ($lancamento !== null) {
            if ($item->getBaixou() && $lancamento->getStatus() === FinanceiroService::PAGO) {
                $lancamento->setStatus(FinanceiroService::ABERTO)->setPagoEm(null)->setValorPago(null)->setForma(null);
            }
            $lancamento->setConciliado(false)->setAtualizadoEm(new \DateTimeImmutable())->save();
        }
        self::soltar($item);
    }

    /** Apaga o extrato importado, desfazendo antes cada conciliação feita com ele. */
    public function excluir(Extrato $extrato): void
    {
        $conexao = Propel::getWriteConnection('default');
        $conexao->beginTransaction();
        try {
            foreach (ExtratoItemQuery::create()->filterByExtratoId((int) $extrato->getId())->find() as $item) {
                if ($item->getSituacao() === self::CONCILIADO) {
                    $this->desfazer($item);
                }
                $item->delete($conexao);
            }
            $extrato->delete($conexao);
            $conexao->commit();
        } catch (\Throwable $erro) {
            $conexao->rollBack();

            throw $erro;
        }
    }

    /**
     * A conta deixou de estar conferida (baixa desfeita ou conferência desmarcada): a linha do
     * extrato ligada a ela volta a ficar pendente.
     */
    public static function soltarLancamento(Lancamento $lancamento): void
    {
        foreach (ExtratoItemQuery::create()->filterByIgrejaId((int) $lancamento->getIgrejaId())->filterByLancamentoId((int) $lancamento->getId())->find() as $item) {
            self::soltar($item);
        }
    }

    // -------------------------------------------------------------- relatório

    /**
     * O resultado da conciliação de um extrato: totais por situação, o que está no banco e não
     * no sistema, e o que o sistema registra no período e o banco não mostra.
     *
     * @return array{
     *     entradas: float, saidas: float, movimento: float,
     *     conciliadas: array{quantas: int, valor: float},
     *     pendentes: array{quantas: int, valor: float},
     *     ignoradas: array{quantas: int, valor: float},
     *     linhas: list<array{item: ExtratoItem, sugestao: ?string, candidatos: array<string, int>, vinculo: ?array<string, mixed>}>,
     *     candidatos: array<string, array<string, mixed>>,
     *     soNoSistema: list<array{tipo: string, id: int, data: string, valor: float, titulo: string, detalhe: string}>,
     *     valorSoNoSistema: float
     * }
     */
    public function relatorio(Extrato $extrato): array
    {
        ['linhas' => $linhas, 'candidatos' => $candidatos] = $this->linhas($extrato);
        $resumo = [self::CONCILIADO => ['quantas' => 0, 'valor' => 0.0], self::PENDENTE => ['quantas' => 0, 'valor' => 0.0], self::IGNORADO => ['quantas' => 0, 'valor' => 0.0]];
        $entradas = 0.0;
        $saidas = 0.0;
        foreach ($linhas as ['item' => $item]) {
            $valor = (float) $item->getValor();
            $valor > 0 ? $entradas += $valor : $saidas -= $valor;
            $resumo[(string) $item->getSituacao()]['quantas']++;
            $resumo[(string) $item->getSituacao()]['valor'] += $valor;
        }
        $inicio = $extrato->getInicio()->format('Y-m-d');
        $fim = $extrato->getFim()->format('Y-m-d');
        $soNoSistema = array_values(array_filter(
            $this->candidatos((int) $extrato->getIgrejaId(), $extrato->getInicio(), $extrato->getFim()),
            static fn (array $c): bool => $c['tipo'] !== Pareamento::LANCAMENTO_ABERTO && $c['data'] >= $inicio && $c['data'] <= $fim
        ));
        usort($soNoSistema, static fn (array $a, array $b): int => [$a['data'], $a['id']] <=> [$b['data'], $b['id']]);

        return [
            'entradas' => round($entradas, 2),
            'saidas' => round($saidas, 2),
            'movimento' => round($entradas - $saidas, 2),
            'conciliadas' => ['quantas' => $resumo[self::CONCILIADO]['quantas'], 'valor' => round($resumo[self::CONCILIADO]['valor'], 2)],
            'pendentes' => ['quantas' => $resumo[self::PENDENTE]['quantas'], 'valor' => round($resumo[self::PENDENTE]['valor'], 2)],
            'ignoradas' => ['quantas' => $resumo[self::IGNORADO]['quantas'], 'valor' => round($resumo[self::IGNORADO]['valor'], 2)],
            'linhas' => $linhas,
            'candidatos' => $candidatos,
            'soNoSistema' => $soNoSistema,
            'valorSoNoSistema' => round(array_sum(array_column($soNoSistema, 'valor')), 2),
        ];
    }

    // ----------------------------------------------------------------- apoio

    /** @return array{data: string, valor: float, descricao: string, documento: string} */
    private static function paraParear(ExtratoItem $item): array
    {
        return [
            'data' => $item->getData()->format('Y-m-d'),
            'valor' => (float) $item->getValor(),
            'descricao' => (string) $item->getDescricao(),
            'documento' => (string) $item->getDocumento(),
        ];
    }

    /** @return array{tipo: string, id: int, data: string, valor: float, texto: string, documento: string, titulo: string, detalhe: string} */
    private static function candidatoDe(Lancamento $l, string $tipo): array
    {
        $valor = (float) ($tipo === Pareamento::LANCAMENTO_PAGO ? $l->getValorPago() : $l->getValor());
        $data = $tipo === Pareamento::LANCAMENTO_PAGO ? $l->getPagoEm() : $l->getVencimento();
        $titulo = (string) $l->getDescricao() . ((int) $l->getParcelas() > 1 ? sprintf(' (%d/%d)', (int) $l->getParcela(), (int) $l->getParcelas()) : '');

        return [
            'tipo' => $tipo,
            'id' => (int) $l->getId(),
            'data' => $data->format('Y-m-d'),
            'valor' => $l->getTipo() === FinanceiroService::RECEBER ? $valor : -$valor,
            'texto' => trim($l->getDescricao() . ' ' . $l->getParte()),
            'documento' => (string) $l->getDocumento(),
            'titulo' => $titulo,
            'detalhe' => trim(($tipo === Pareamento::LANCAMENTO_PAGO ? sprintf(gettext('paga em %s'), $data->format('d/m/Y')) : sprintf(gettext('em aberto, vence em %s'), $data->format('d/m/Y'))) . ((string) $l->getParte() !== '' ? ' · ' . $l->getParte() : '')),
        ];
    }

    /**
     * Depósitos com contribuições, num período ou pelos números.
     *
     * @param list<int> $ids
     *
     * @return list<array{tipo: string, id: int, data: string, valor: float, texto: string, documento: string, titulo: string, detalhe: string}>
     */
    private function depositos(int $igrejaId, ?\DateTimeImmutable $de, ?\DateTimeImmutable $ate, array $ids = []): array
    {
        $filtro = $ids === [] ? 'dep_Date >= ? AND dep_Date <= ?' : 'dep_ID IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        $comando = Propel::getConnection()->prepare(
            "SELECT dep_ID, dep_Date, COALESCE(dep_Comment, '') comentario, SUM(plg_amount) valor
             FROM deposit_dep JOIN pledge_plg ON plg_depID = dep_ID AND plg_PledgeOrPayment = 'Payment'
             WHERE dep_igr_ID = ? AND $filtro
             GROUP BY dep_ID, dep_Date, comentario HAVING SUM(plg_amount) > 0"
        );
        $comando->execute(array_merge([$igrejaId], $ids === [] ? [$de?->format('Y-m-d'), $ate?->format('Y-m-d')] : $ids));
        $lista = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $data = (string) $linha['dep_Date'];
            $lista[] = [
                'tipo' => Pareamento::DEPOSITO,
                'id' => (int) $linha['dep_ID'],
                'data' => $data,
                'valor' => round((float) $linha['valor'], 2),
                'texto' => 'deposito ' . $linha['comentario'],
                'documento' => '',
                'titulo' => sprintf(gettext('Depósito nº %d (contribuições)'), (int) $linha['dep_ID']),
                'detalhe' => trim(sprintf(gettext('de %s'), (new \DateTimeImmutable($data))->format('d/m/Y')) . ($linha['comentario'] !== '' ? ' · ' . mb_substr((string) $linha['comentario'], 0, 60) : '')),
            ];
        }

        return $lista;
    }

    /**
     * @param list<ExtratoItem> $itens
     *
     * @return array<int, array{chave: string, tipo: string, id: int, data: string, valor: float, titulo: string, detalhe: string}>
     */
    private function vinculados(int $igrejaId, array $itens): array
    {
        $lancamentos = [];
        $depositos = [];
        foreach ($itens as $item) {
            if ($item->getLancamentoId() !== null) {
                $lancamentos[] = (int) $item->getLancamentoId();
            }
            if ($item->getDepositoId() !== null) {
                $depositos[] = (int) $item->getDepositoId();
            }
        }
        $porLancamento = [];
        if ($lancamentos !== []) {
            foreach (LancamentoQuery::create()->filterByIgrejaId($igrejaId)->filterById($lancamentos, Criteria::IN)->find() as $l) {
                $porLancamento[(int) $l->getId()] = self::candidatoDe($l, $l->getStatus() === FinanceiroService::PAGO ? Pareamento::LANCAMENTO_PAGO : Pareamento::LANCAMENTO_ABERTO);
            }
        }
        $porDeposito = [];
        if ($depositos !== []) {
            foreach ($this->depositos($igrejaId, null, null, $depositos) as $d) {
                $porDeposito[$d['id']] = $d;
            }
        }
        $lista = [];
        foreach ($itens as $item) {
            $vinculo = null;
            if ($item->getLancamentoId() !== null) {
                $vinculo = $porLancamento[(int) $item->getLancamentoId()] ?? null;
                $chave = 'lan:' . $item->getLancamentoId();
            } elseif ($item->getDepositoId() !== null) {
                $vinculo = $porDeposito[(int) $item->getDepositoId()] ?? null;
                $chave = 'dep:' . $item->getDepositoId();
            }
            if ($vinculo !== null) {
                $lista[(int) $item->getId()] = ['chave' => $chave] + $vinculo;
            }
        }

        return $lista;
    }

    private static function soltar(ExtratoItem $item): void
    {
        $item->setSituacao(self::PENDENTE)
            ->setLancamentoId(null)
            ->setDepositoId(null)
            ->setBaixou(false)
            ->setConciliadoPor(null)
            ->setConciliadoEm(null)
            ->save();
    }
}
