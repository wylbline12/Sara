<?php

namespace ChurchCRM\Sara\Recursos;

use ChurchCRM\Authorization\AuthorizationService;
use ChurchCRM\model\ChurchCRM\Emprestimo;
use ChurchCRM\model\ChurchCRM\EmprestimoQuery;
use ChurchCRM\model\ChurchCRM\Event;
use ChurchCRM\model\ChurchCRM\EventQuery;
use ChurchCRM\model\ChurchCRM\Manutencao;
use ChurchCRM\model\ChurchCRM\ManutencaoQuery;
use ChurchCRM\model\ChurchCRM\Recurso;
use ChurchCRM\model\ChurchCRM\RecursoQuery;
use ChurchCRM\model\ChurchCRM\Reserva;
use ChurchCRM\model\ChurchCRM\ReservaQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\Sara\Escala\Conflito;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Utils\DateTimeUtils;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Salas e patrimônio: o inventário, as reservas, os empréstimos e as manutenções. Toda reserva e
 * todo empréstimo passa antes pelo motor de conflitos do item.
 */
class RecursosService
{
    public const SALA = 'sala';
    public const EQUIPAMENTO = 'equipamento';

    public const ESTADOS = ['bom', 'regular', 'ruim'];

    public const CONFIRMADA = 'confirmada';
    public const CANCELADA = 'cancelada';

    /** Reservas mais longas que isso quase sempre são erro de digitação. */
    public const DURACAO_MAXIMA_DIAS = 14;

    public static function podeGerenciar(User $usuario): bool
    {
        return $usuario->isAdmin() || (new AuthorizationService())->can($usuario, 'places.manage');
    }

    public static function podeReservar(User $usuario): bool
    {
        return self::podeGerenciar($usuario) || $usuario->isAddEventEnabled();
    }

    /** Lê "AAAA-MM-DD" e "HH:MM" como digitados num campo de data e num de hora. */
    public static function momento(string $data, string $hora): ?\DateTimeImmutable
    {
        $dia = self::dia($data);
        if ($dia === null || preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', trim($hora), $m) !== 1) {
            return null;
        }

        return $dia->setTime((int) $m[1], (int) $m[2]);
    }

    /** Data ISO de um campo type="date"; null se vazia ou inválida. */
    public static function dia(string $data): ?\DateTimeImmutable
    {
        $iso = DateTimeUtils::parseIsoDate(trim($data), 2000);

        return $iso === '' ? null : new \DateTimeImmutable($iso);
    }

    /** Valor como digitado no Brasil ("1.234,56") ou com ponto decimal; null se vazio ou inválido. */
    public static function valor(string $texto): ?string
    {
        $texto = trim(str_replace(['R$', ' '], '', $texto));
        if ($texto === '') {
            return null;
        }
        if (str_contains($texto, ',')) {
            $texto = str_replace(['.', ','], ['', '.'], $texto);
        }
        if (preg_match('/^\d{1,8}(\.\d{1,2})?$/', $texto) !== 1) {
            return null;
        }

        return number_format((float) $texto, 2, '.', '');
    }

    // ── Inventário ─────────────────────────────────────────────────────────

    /**
     * Itens da igreja com a situação de agora: emprestado, em manutenção ou em uso por uma reserva.
     *
     * @return list<array{recurso: Recurso, situacao: string, detalhe: string}>
     */
    public function recursos(int $igrejaId, string $tipo, string $busca = '', bool $inativos = false, ?\DateTimeImmutable $agora = null): array
    {
        $agora ??= new \DateTimeImmutable();
        $consulta = RecursoQuery::create()->filterByIgrejaId($igrejaId)->filterByTipo($tipo)->filterByAtivo(!$inativos)->orderByNome();
        $busca = trim($busca);
        if ($busca !== '') {
            $termo = '%' . addcslashes($busca, '%_\\') . '%';
            $consulta->condition('nome', 'Recurso.Nome LIKE ?', $termo, \PDO::PARAM_STR)
                ->condition('patrimonio', 'Recurso.Patrimonio LIKE ?', $termo, \PDO::PARAM_STR)
                ->condition('categoria', 'Recurso.Categoria LIKE ?', $termo, \PDO::PARAM_STR)
                ->condition('local', 'Recurso.Local LIKE ?', $termo, \PDO::PARAM_STR)
                ->where(['nome', 'patrimonio', 'categoria', 'local'], Criteria::LOGICAL_OR);
        }
        $recursos = iterator_to_array($consulta->find(), false);
        $ids = array_map(fn (Recurso $r) => (int) $r->getId(), $recursos);
        $ocupados = $ids === [] ? [] : $this->ocupadosAgora($ids, $agora);

        return array_map(fn (Recurso $recurso) => ['recurso' => $recurso] + ($ocupados[(int) $recurso->getId()] ?? ['situacao' => 'livre', 'detalhe' => '']), $recursos);
    }

    /** @param list<int> $ids @return array<int, array{situacao: string, detalhe: string}> */
    private function ocupadosAgora(array $ids, \DateTimeImmutable $agora): array
    {
        $situacao = [];
        foreach (ReservaQuery::create()->filterByRecursoId($ids)->filterByStatus(self::CONFIRMADA)->filterByInicio($agora, Criteria::LESS_EQUAL)->filterByFim($agora, Criteria::GREATER_THAN)->find() as $reserva) {
            $situacao[(int) $reserva->getRecursoId()] = ['situacao' => 'em_uso', 'detalhe' => (string) $reserva->getTitulo()];
        }
        foreach (EmprestimoQuery::create()->filterByRecursoId($ids)->filterByDevolvidoEm(null, Criteria::ISNULL)->filterBySaida($agora, Criteria::LESS_EQUAL)->find() as $emprestimo) {
            $situacao[(int) $emprestimo->getRecursoId()] = [
                'situacao' => $emprestimo->getPrevistoPara() < $agora ? 'atrasado' : 'emprestado',
                'detalhe' => (string) $emprestimo->getNome(),
            ];
        }
        $hoje = $agora->format('Y-m-d');
        foreach (ManutencaoQuery::create()->filterByRecursoId($ids)->filterByInicio($hoje, Criteria::LESS_EQUAL)->find() as $manutencao) {
            if ($manutencao->getFim() === null || $manutencao->getFim()->format('Y-m-d') >= $hoje) {
                $situacao[(int) $manutencao->getRecursoId()] = ['situacao' => 'manutencao', 'detalhe' => (string) $manutencao->getDescricao()];
            }
        }

        return $situacao;
    }

    /** @return array{salas: int, equipamentos: int, emprestados: int, atrasados: int, manutencao: int, reservasHoje: int} */
    public function resumo(int $igrejaId, ?\DateTimeImmutable $agora = null): array
    {
        $agora ??= new \DateTimeImmutable();
        $abertos = EmprestimoQuery::create()->filterByIgrejaId($igrejaId)->filterByDevolvidoEm(null, Criteria::ISNULL);

        return [
            'salas' => RecursoQuery::create()->filterByIgrejaId($igrejaId)->filterByAtivo(true)->filterByTipo(self::SALA)->count(),
            'equipamentos' => RecursoQuery::create()->filterByIgrejaId($igrejaId)->filterByAtivo(true)->filterByTipo(self::EQUIPAMENTO)->count(),
            'emprestados' => (clone $abertos)->count(),
            'atrasados' => (clone $abertos)->filterByPrevistoPara($agora, Criteria::LESS_THAN)->count(),
            'manutencao' => ManutencaoQuery::create()->filterByIgrejaId($igrejaId)->filterByFim(null, Criteria::ISNULL)->count(),
            'reservasHoje' => ReservaQuery::create()->filterByIgrejaId($igrejaId)->filterByStatus(self::CONFIRMADA)
                ->filterByInicio($agora->setTime(23, 59, 59), Criteria::LESS_EQUAL)->filterByFim($agora->setTime(0, 0), Criteria::GREATER_THAN)->count(),
        ];
    }

    public function recurso(int $igrejaId, int $id): ?Recurso
    {
        return RecursoQuery::create()->filterByIgrejaId($igrejaId)->findOneById($id);
    }

    /** Itens ativos que aceitam reserva, salas primeiro. @return list<Recurso> */
    public function reservaveis(int $igrejaId): array
    {
        return iterator_to_array(RecursoQuery::create()->filterByIgrejaId($igrejaId)->filterByAtivo(true)->filterByReservavel(true)
            ->orderByTipo(Criteria::DESC)->orderByNome()->find(), false);
    }

    /**
     * @param array<string, mixed> $dados
     *
     * @return array{recurso: ?Recurso, erros: list<string>}
     */
    public function salvarRecurso(int $igrejaId, ?Recurso $recurso, array $dados): array
    {
        $tipo = $recurso?->getTipo() ?? (($dados['tipo'] ?? '') === self::EQUIPAMENTO ? self::EQUIPAMENTO : self::SALA);
        $nome = mb_substr(trim((string) ($dados['nome'] ?? '')), 0, 100);
        $estado = in_array($dados['estado'] ?? '', self::ESTADOS, true) ? (string) $dados['estado'] : 'bom';
        $capacidade = trim((string) ($dados['capacidade'] ?? ''));
        $folga = trim((string) ($dados['folga'] ?? ''));
        $aquisicaoTexto = trim((string) ($dados['aquisicao'] ?? ''));
        $aquisicao = $aquisicaoTexto === '' ? null : self::dia($aquisicaoTexto);
        $valorTexto = trim((string) ($dados['valor'] ?? ''));
        $valor = self::valor($valorTexto);

        $erros = [];
        if ($nome === '') {
            $erros[] = gettext('Informe o nome.');
        }
        if ($capacidade !== '' && (!ctype_digit($capacidade) || (int) $capacidade < 1 || (int) $capacidade > 30000)) {
            $erros[] = gettext('A capacidade deve ser um número de pessoas.');
        }
        if ($folga !== '' && (!ctype_digit($folga) || (int) $folga > 720)) {
            $erros[] = gettext('A folga entre reservas vai de 0 a 720 minutos.');
        }
        if ($aquisicaoTexto !== '' && $aquisicao === null) {
            $erros[] = gettext('Data de aquisição inválida.');
        }
        if ($valorTexto !== '' && $valor === null) {
            $erros[] = gettext('Valor inválido. Use, por exemplo, 1.250,00.');
        }
        if ($erros !== []) {
            return ['recurso' => null, 'erros' => $erros];
        }

        $agora = new \DateTimeImmutable();
        $recurso ??= (new Recurso())->setIgrejaId($igrejaId)->setTipo($tipo)->setCriadoEm($agora)->setAtivo(true);
        $recurso->setNome($nome)
            ->setDescricao(mb_substr(trim((string) ($dados['descricao'] ?? '')), 0, 255))
            ->setCategoria(mb_substr(trim((string) ($dados['categoria'] ?? '')), 0, 60))
            ->setLocal(mb_substr(trim((string) ($dados['local'] ?? '')), 0, 100))
            ->setCapacidade($tipo === self::SALA && $capacidade !== '' ? (int) $capacidade : null)
            ->setPatrimonio(mb_substr(trim((string) ($dados['patrimonio'] ?? '')), 0, 40))
            ->setEstado($estado)
            ->setDataAquisicao($aquisicao)
            ->setValor($valor)
            ->setReservavel(!empty($dados['reservavel']))
            ->setEmprestavel($tipo === self::EQUIPAMENTO && !empty($dados['emprestavel']))
            ->setFolga($folga === '' ? 0 : (int) $folga)
            ->setAtualizadoEm($agora)
            ->save();

        return ['recurso' => $recurso, 'erros' => []];
    }

    public function darBaixa(Recurso $recurso, bool $baixa): void
    {
        $recurso->setAtivo(!$baixa)->setAtualizadoEm(new \DateTimeImmutable())->save();
    }

    // ── Motor de conflitos ─────────────────────────────────────────────────

    /**
     * Tudo o que ocupa o item perto do período (com um dia de margem, para a folga entre reservas).
     *
     * @return list<Ocupacao>
     */
    public function ocupacoes(Recurso $recurso, \DateTimeImmutable $inicio, \DateTimeImmutable $fim, ?int $ignorarReserva = null, ?int $ignorarEmprestimo = null): array
    {
        $id = (int) $recurso->getId();
        $antes = $inicio->modify('-1 day');
        $depois = $fim->modify('+1 day');
        $ocupacoes = [];

        $reservas = ReservaQuery::create()->filterByRecursoId($id)->filterByStatus(self::CONFIRMADA)
            ->filterByInicio($depois, Criteria::LESS_THAN)->filterByFim($antes, Criteria::GREATER_THAN);
        if ($ignorarReserva !== null) {
            $reservas->filterById($ignorarReserva, Criteria::NOT_EQUAL);
        }
        foreach ($reservas->find() as $reserva) {
            $ocupacoes[] = new Ocupacao(Ocupacao::RESERVA, (int) $reserva->getId(), \DateTimeImmutable::createFromInterface($reserva->getInicio()), \DateTimeImmutable::createFromInterface($reserva->getFim()), (string) $reserva->getTitulo());
        }

        $agora = new \DateTimeImmutable();
        $emprestimos = EmprestimoQuery::create()->filterByRecursoId($id)->filterBySaida($depois, Criteria::LESS_THAN);
        if ($ignorarEmprestimo !== null) {
            $emprestimos->filterById($ignorarEmprestimo, Criteria::NOT_EQUAL);
        }
        foreach ($emprestimos->find() as $emprestimo) {
            $previsto = \DateTimeImmutable::createFromInterface($emprestimo->getPrevistoPara());
            // Sem devolução, segue com a pessoa: até o previsto ou, se atrasou, até ser devolvido.
            $fimDoEmprestimo = $emprestimo->getDevolvidoEm() !== null
                ? \DateTimeImmutable::createFromInterface($emprestimo->getDevolvidoEm())
                : ($previsto < $agora ? null : $previsto);
            if ($fimDoEmprestimo !== null && $fimDoEmprestimo <= $antes) {
                continue;
            }
            $ocupacoes[] = new Ocupacao(Ocupacao::EMPRESTIMO, (int) $emprestimo->getId(), \DateTimeImmutable::createFromInterface($emprestimo->getSaida()), $fimDoEmprestimo, (string) $emprestimo->getNome());
        }

        foreach (ManutencaoQuery::create()->filterByRecursoId($id)->filterByInicio($depois->format('Y-m-d'), Criteria::LESS_EQUAL)->find() as $manutencao) {
            $fimDaManutencao = $manutencao->getFim() === null ? null : \DateTimeImmutable::createFromInterface($manutencao->getFim())->setTime(0, 0)->modify('+1 day');
            if ($fimDaManutencao !== null && $fimDaManutencao <= $antes) {
                continue;
            }
            $ocupacoes[] = new Ocupacao(Ocupacao::MANUTENCAO, (int) $manutencao->getId(), \DateTimeImmutable::createFromInterface($manutencao->getInicio())->setTime(0, 0), $fimDaManutencao, (string) $manutencao->getDescricao());
        }

        return $ocupacoes;
    }

    /** @return list<Conflito> */
    public function verificar(Recurso $recurso, \DateTimeImmutable $inicio, \DateTimeImmutable $fim, ?int $pessoas = null, bool $emprestimo = false, ?int $ignorarReserva = null): array
    {
        return ConflitosDeRecurso::avaliar($recurso, $inicio, $fim, $this->ocupacoes($recurso, $inicio, $fim, $ignorarReserva), $pessoas, $emprestimo);
    }

    /**
     * Decide se o pedido pode ser gravado: sem bloqueio e com os alertas vistos, ou com os
     * bloqueios liberados por quem pode, com justificativa.
     *
     * @param list<Conflito> $conflitos
     *
     * @return array{pode: bool, liberando: bool, erro: ?string}
     */
    public static function decidir(array $conflitos, bool $confirmado, bool $podeLiberar, string $justificativa): array
    {
        if (!ConflitosDeRecurso::temBloqueio($conflitos)) {
            return ['pode' => $conflitos === [] || $confirmado, 'liberando' => false, 'erro' => null];
        }
        if (!$podeLiberar || !ConflitosDeRecurso::liberavel($conflitos) || !$confirmado) {
            return ['pode' => false, 'liberando' => false, 'erro' => null];
        }
        if (mb_strlen(trim($justificativa)) < 10) {
            return ['pode' => false, 'liberando' => false, 'erro' => gettext('Escreva a justificativa para reservar apesar do choque (pelo menos 10 letras).')];
        }

        return ['pode' => true, 'liberando' => true, 'erro' => null];
    }

    /** Segura o item enquanto confere e grava, para duas pessoas não reservarem o mesmo horário juntas. */
    private function travar(Recurso $recurso): void
    {
        Propel::getConnection()->prepare('SELECT rec_ID FROM recurso_rec WHERE rec_ID = ? FOR UPDATE')->execute([(int) $recurso->getId()]);
    }

    // ── Reservas ───────────────────────────────────────────────────────────

    /**
     * @param array<string, mixed> $dados
     *
     * @return array{reserva: ?Reserva, erros: list<string>, conflitos: list<Conflito>, liberavel: bool}
     */
    public function reservar(int $igrejaId, array $dados, int $autor, bool $podeLiberar): array
    {
        $recurso = $this->recurso($igrejaId, (int) ($dados['recurso'] ?? 0));
        $inicio = self::momento((string) ($dados['data'] ?? ''), (string) ($dados['inicio'] ?? ''));
        $dataFim = trim((string) ($dados['dataFim'] ?? '')) ?: (string) ($dados['data'] ?? '');
        $fim = self::momento($dataFim, (string) ($dados['fim'] ?? ''));
        $titulo = mb_substr(trim((string) ($dados['titulo'] ?? '')), 0, 150);
        $pessoasTexto = trim((string) ($dados['pessoas'] ?? ''));
        $responsavel = (int) ($dados['responsavel'] ?? 0);
        $evento = (int) ($dados['evento'] ?? 0) > 0 ? $this->evento($igrejaId, (int) $dados['evento']) : null;

        $erros = [];
        if ($recurso === null) {
            $erros[] = gettext('Escolha a sala ou o equipamento.');
        }
        if ($titulo === '') {
            $erros[] = gettext('Informe para que é a reserva.');
        }
        if ($inicio === null || $fim === null) {
            $erros[] = gettext('Informe a data e os horários de início e fim.');
        } elseif ($fim <= $inicio) {
            $erros[] = gettext('O fim precisa ser depois do início.');
        } elseif ($fim > $inicio->modify('+' . self::DURACAO_MAXIMA_DIAS . ' days')) {
            $erros[] = sprintf(gettext('Uma reserva vai até %d dias.'), self::DURACAO_MAXIMA_DIAS);
        }
        if ($pessoasTexto !== '' && (!ctype_digit($pessoasTexto) || (int) $pessoasTexto < 1)) {
            $erros[] = gettext('O número de pessoas deve ser um número.');
        }
        if ($responsavel > 0 && !$this->pessoaDaIgreja($igrejaId, $responsavel)) {
            $erros[] = gettext('Responsável não encontrado nesta igreja.');
        }
        if ($erros !== []) {
            return ['reserva' => null, 'erros' => $erros, 'conflitos' => [], 'liberavel' => false];
        }

        $conexao = Propel::getConnection();
        $conexao->beginTransaction();
        try {
            $this->travar($recurso);
            $pessoas = $pessoasTexto === '' ? null : (int) $pessoasTexto;
            $conflitos = $this->verificar($recurso, $inicio, $fim, $pessoas);
            $justificativa = trim((string) ($dados['justificativa'] ?? ''));
            $decisao = self::decidir($conflitos, !empty($dados['confirmar']), $podeLiberar, $justificativa);
            if (!$decisao['pode']) {
                $conexao->rollBack();

                return [
                    'reserva' => null,
                    'erros' => $decisao['erro'] === null ? [] : [$decisao['erro']],
                    'conflitos' => $conflitos,
                    'liberavel' => $podeLiberar && ConflitosDeRecurso::liberavel($conflitos),
                ];
            }
            $reserva = (new Reserva())
                ->setIgrejaId($igrejaId)
                ->setRecursoId((int) $recurso->getId())
                ->setTitulo($titulo)
                ->setInicio($inicio)
                ->setFim($fim)
                ->setEventoId($evento === null ? null : (int) $evento->getId())
                ->setResponsavelId($responsavel > 0 ? $responsavel : null)
                ->setPessoas($pessoas)
                ->setObservacao(mb_substr(trim((string) ($dados['observacao'] ?? '')), 0, 255))
                ->setStatus(self::CONFIRMADA)
                ->setJustificativa($decisao['liberando'] ? mb_substr($justificativa, 0, 255) : null)
                ->setLiberadaPor($decisao['liberando'] ? $autor : null)
                ->setCriadaEm(new \DateTimeImmutable())
                ->setCriadaPor($autor);
            $reserva->save($conexao);
            $conexao->commit();
        } catch (\Throwable $falha) {
            if ($conexao->inTransaction()) {
                $conexao->rollBack();
            }

            throw $falha;
        }

        return ['reserva' => $reserva, 'erros' => [], 'conflitos' => $conflitos, 'liberavel' => false];
    }

    public function reserva(int $igrejaId, int $id): ?Reserva
    {
        return ReservaQuery::create()->filterByIgrejaId($igrejaId)->findOneById($id);
    }

    public function cancelar(Reserva $reserva, int $autor): void
    {
        $reserva->setStatus(self::CANCELADA)->setCanceladaEm(new \DateTimeImmutable())->setCanceladaPor($autor)->save();
    }

    /**
     * Reservas da igreja que tocam o período, com o item.
     *
     * @return list<array{reserva: Reserva, recurso: Recurso}>
     */
    public function agenda(int $igrejaId, \DateTimeImmutable $de, \DateTimeImmutable $ate, ?int $recursoId = null): array
    {
        $consulta = ReservaQuery::create()->filterByIgrejaId($igrejaId)->filterByStatus(self::CONFIRMADA)
            ->filterByInicio($ate, Criteria::LESS_THAN)->filterByFim($de, Criteria::GREATER_THAN)->orderByInicio();
        if ($recursoId !== null) {
            $consulta->filterByRecursoId($recursoId);
        }

        return $this->comRecurso(iterator_to_array($consulta->find(), false));
    }

    /** @return list<array{reserva: Reserva, recurso: Recurso}> */
    public function proximasReservas(Recurso $recurso, int $limite = 10): array
    {
        return $this->comRecurso(iterator_to_array(ReservaQuery::create()->filterByRecursoId((int) $recurso->getId())->filterByStatus(self::CONFIRMADA)
            ->filterByFim(new \DateTimeImmutable(), Criteria::GREATER_THAN)->orderByInicio()->limit($limite)->find(), false));
    }

    /** @return list<array{reserva: Reserva, recurso: Recurso}> */
    public function reservasDoEvento(Event $evento): array
    {
        return $this->comRecurso(iterator_to_array(ReservaQuery::create()->filterByEventoId((int) $evento->getId())->filterByStatus(self::CONFIRMADA)->orderByInicio()->find(), false));
    }

    /** @param list<Reserva> $reservas @return list<array{reserva: Reserva, recurso: Recurso}> */
    private function comRecurso(array $reservas): array
    {
        $ids = array_values(array_unique(array_map(fn (Reserva $r) => (int) $r->getRecursoId(), $reservas)));
        $recursos = [];
        if ($ids !== []) {
            foreach (RecursoQuery::create()->filterById($ids)->find() as $recurso) {
                $recursos[(int) $recurso->getId()] = $recurso;
            }
        }
        $lista = [];
        foreach ($reservas as $reserva) {
            if (isset($recursos[(int) $reserva->getRecursoId()])) {
                $lista[] = ['reserva' => $reserva, 'recurso' => $recursos[(int) $reserva->getRecursoId()]];
            }
        }

        return $lista;
    }

    // ── Empréstimos ────────────────────────────────────────────────────────

    /**
     * @param array<string, mixed> $dados
     *
     * @return array{emprestimo: ?Emprestimo, erros: list<string>, conflitos: list<Conflito>, liberavel: bool}
     */
    public function emprestar(Recurso $recurso, array $dados, int $autor, bool $podeLiberar): array
    {
        $igrejaId = (int) $recurso->getIgrejaId();
        $pessoa = (int) ($dados['pessoa'] ?? 0);
        $nome = mb_substr(trim((string) ($dados['nome'] ?? '')), 0, 100);
        if ($pessoa > 0) {
            $nome = $this->nomeDaPessoa($igrejaId, $pessoa) ?? '';
        }
        $saida = self::momento((string) ($dados['saida'] ?? ''), (string) ($dados['saidaHora'] ?? ''));
        $previsto = self::momento((string) ($dados['previsto'] ?? ''), (string) ($dados['previstoHora'] ?? ''));

        $erros = [];
        if ($nome === '') {
            $erros[] = gettext('Informe quem está levando.');
        }
        if ($saida === null || $previsto === null) {
            $erros[] = gettext('Informe a saída e a devolução prevista.');
        } elseif ($previsto <= $saida) {
            $erros[] = gettext('A devolução precisa ser depois da saída.');
        }
        if ($erros !== []) {
            return ['emprestimo' => null, 'erros' => $erros, 'conflitos' => [], 'liberavel' => false];
        }

        $conexao = Propel::getConnection();
        $conexao->beginTransaction();
        try {
            $this->travar($recurso);
            $conflitos = $this->verificar($recurso, $saida, $previsto, null, true);
            $decisao = self::decidir($conflitos, !empty($dados['confirmar']), $podeLiberar, (string) ($dados['justificativa'] ?? ''));
            if (!$decisao['pode']) {
                $conexao->rollBack();

                return [
                    'emprestimo' => null,
                    'erros' => $decisao['erro'] === null ? [] : [$decisao['erro']],
                    'conflitos' => $conflitos,
                    'liberavel' => $podeLiberar && ConflitosDeRecurso::liberavel($conflitos),
                ];
            }
            $observacao = trim((string) ($dados['observacao'] ?? ''));
            if ($decisao['liberando']) {
                $observacao = trim(sprintf(gettext('Liberado apesar do choque: %s'), trim((string) $dados['justificativa'])) . ' ' . $observacao);
            }
            $emprestimo = (new Emprestimo())
                ->setIgrejaId($igrejaId)
                ->setRecursoId((int) $recurso->getId())
                ->setPessoaId($pessoa > 0 ? $pessoa : null)
                ->setNome($nome)
                ->setTelefone(mb_substr(trim((string) ($dados['telefone'] ?? '')), 0, 30))
                ->setSaida($saida)
                ->setPrevistoPara($previsto)
                ->setObservacao(mb_substr($observacao, 0, 255))
                ->setRegistradoPor($autor);
            $emprestimo->save($conexao);
            $conexao->commit();
        } catch (\Throwable $falha) {
            if ($conexao->inTransaction()) {
                $conexao->rollBack();
            }

            throw $falha;
        }

        return ['emprestimo' => $emprestimo, 'erros' => [], 'conflitos' => $conflitos, 'liberavel' => false];
    }

    public function emprestimo(int $igrejaId, int $id): ?Emprestimo
    {
        return EmprestimoQuery::create()->filterByIgrejaId($igrejaId)->findOneById($id);
    }

    /** Registra a volta; se o item voltou em outro estado, atualiza o inventário. */
    public function devolver(Emprestimo $emprestimo, Recurso $recurso, string $estado, int $autor): void
    {
        $emprestimo->setDevolvidoEm(new \DateTimeImmutable())->setRecebidoPor($autor)->save();
        if (in_array($estado, self::ESTADOS, true) && $estado !== $recurso->getEstado()) {
            $recurso->setEstado($estado)->setAtualizadoEm(new \DateTimeImmutable())->save();
        }
    }

    /** @return list<array{emprestimo: Emprestimo, recurso: Recurso}> */
    public function emprestimosAbertos(int $igrejaId): array
    {
        $lista = [];
        foreach (EmprestimoQuery::create()->filterByIgrejaId($igrejaId)->filterByDevolvidoEm(null, Criteria::ISNULL)->orderByPrevistoPara()->find() as $emprestimo) {
            $recurso = RecursoQuery::create()->findPk((int) $emprestimo->getRecursoId());
            if ($recurso !== null) {
                $lista[] = ['emprestimo' => $emprestimo, 'recurso' => $recurso];
            }
        }

        return $lista;
    }

    /** @return list<Emprestimo> */
    public function emprestimosDoRecurso(Recurso $recurso, int $limite = 20): array
    {
        return iterator_to_array(EmprestimoQuery::create()->filterByRecursoId((int) $recurso->getId())->orderBySaida(Criteria::DESC)->limit($limite)->find(), false);
    }

    // ── Manutenção ─────────────────────────────────────────────────────────

    /**
     * @param array<string, mixed> $dados
     *
     * @return list<string> erros
     */
    public function registrarManutencao(Recurso $recurso, array $dados, int $autor): array
    {
        $inicio = self::dia((string) ($dados['inicio'] ?? ''));
        $fimTexto = trim((string) ($dados['fim'] ?? ''));
        $fim = $fimTexto === '' ? null : self::dia($fimTexto);
        $descricao = mb_substr(trim((string) ($dados['descricao'] ?? '')), 0, 255);
        $custoTexto = trim((string) ($dados['custo'] ?? ''));
        $custo = self::valor($custoTexto);
        $erros = [];
        if ($descricao === '') {
            $erros[] = gettext('Descreva a manutenção.');
        }
        if ($inicio === null) {
            $erros[] = gettext('Informe a data de início.');
        }
        if ($fimTexto !== '' && ($fim === null || ($inicio !== null && $fim < $inicio))) {
            $erros[] = gettext('A data de conclusão precisa ser igual ou depois do início.');
        }
        if ($custoTexto !== '' && $custo === null) {
            $erros[] = gettext('Valor inválido. Use, por exemplo, 1.250,00.');
        }
        if ($erros !== []) {
            return $erros;
        }
        (new Manutencao())
            ->setIgrejaId((int) $recurso->getIgrejaId())
            ->setRecursoId((int) $recurso->getId())
            ->setInicio($inicio)
            ->setFim($fim)
            ->setDescricao($descricao)
            ->setFornecedor(mb_substr(trim((string) ($dados['fornecedor'] ?? '')), 0, 100))
            ->setCusto($custo)
            ->setRegistradoPor($autor)
            ->save();

        return [];
    }

    public function manutencao(int $igrejaId, int $id): ?Manutencao
    {
        return ManutencaoQuery::create()->filterByIgrejaId($igrejaId)->findOneById($id);
    }

    /** @return list<string> erros */
    public function concluirManutencao(Manutencao $manutencao, string $fimTexto, string $custoTexto): array
    {
        $fim = self::dia($fimTexto);
        $custo = self::valor($custoTexto);
        if ($fim === null || $fim < $manutencao->getInicio()) {
            return [gettext('A data de conclusão precisa ser igual ou depois do início.')];
        }
        if (trim($custoTexto) !== '' && $custo === null) {
            return [gettext('Valor inválido. Use, por exemplo, 1.250,00.')];
        }
        $manutencao->setFim($fim);
        if ($custo !== null) {
            $manutencao->setCusto($custo);
        }
        $manutencao->save();

        return [];
    }

    /** @return list<Manutencao> */
    public function manutencoesDoRecurso(Recurso $recurso): array
    {
        return iterator_to_array(ManutencaoQuery::create()->filterByRecursoId((int) $recurso->getId())->orderByInicio(Criteria::DESC)->find(), false);
    }

    // ── Pessoas e eventos ──────────────────────────────────────────────────

    public function evento(int $igrejaId, int $eventoId): ?Event
    {
        return IgrejaContexto::semFiltro(fn () => EventQuery::create()->filterByIgrejaId($igrejaId)->filterByInActive(0)->findOneById($eventoId));
    }

    private function pessoaDaIgreja(int $igrejaId, int $pessoaId): bool
    {
        return $this->nomeDaPessoa($igrejaId, $pessoaId) !== null;
    }

    public function nomeDaPessoa(int $igrejaId, int $pessoaId): ?string
    {
        $comando = Propel::getConnection()->prepare('SELECT per_FirstName, per_LastName FROM person_per WHERE per_ID = ? AND per_igr_ID = ?');
        $comando->execute([$pessoaId, $igrejaId]);
        $linha = $comando->fetch(\PDO::FETCH_ASSOC);

        return $linha === false ? null : trim($linha['per_FirstName'] . ' ' . $linha['per_LastName']);
    }

    /** Pessoa de cada id, para mostrar o responsável. @param list<int> $ids @return array<int, string> */
    public function nomes(int $igrejaId, array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            return [];
        }
        $comando = Propel::getConnection()->prepare('SELECT per_ID, per_FirstName, per_LastName FROM person_per WHERE per_igr_ID = ? AND per_ID IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
        $comando->execute([$igrejaId, ...$ids]);
        $nomes = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $nomes[(int) $linha['per_ID']] = trim($linha['per_FirstName'] . ' ' . $linha['per_LastName']);
        }

        return $nomes;
    }
}
