<?php

namespace ChurchCRM\Sara\Pesquisa;

use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\Questionario;
use ChurchCRM\model\ChurchCRM\RespostaDoQuestionario;
use ChurchCRM\model\ChurchCRM\RespostaDoQuestionarioQuery;
use ChurchCRM\Utils\DateTimeUtils;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Resultados de um questionário: o resumo por pergunta, as respostas uma a uma e a planilha.
 * O resumo conta as respostas como foram dadas; uma opção renomeada ou tirada depois continua
 * aparecendo, marcada como fora do questionário atual.
 */
final class ResultadosDoQuestionario
{
    public const TODAS = 'todas';
    public const IDENTIFICADAS = 'identificadas';
    public const ANONIMAS = 'anonimas';
    public const POR_PAGINA = 25;
    /** Respostas curtas mais repetidas mostradas no resumo. */
    public const MAIS_COMUNS = 10;
    /** Textos livres mostrados no resumo; o resto fica nas respostas e na planilha. */
    public const TEXTOS_NO_RESUMO = 20;
    /** Teto de respostas lidas para o resumo e a planilha, para caber na memória da hospedagem. */
    public const LIMITE = 20000;

    /**
     * @return array{de: string, ate: string, quem: string}
     */
    public static function normalizarFiltro(array $dados): array
    {
        $de = DateTimeUtils::parseIsoDate($dados['de'] ?? '', 2000);
        $ate = DateTimeUtils::parseIsoDate($dados['ate'] ?? '', 2000);
        if ($de !== '' && $ate !== '' && $de > $ate) {
            [$de, $ate] = [$ate, $de];
        }
        $quem = (string) ($dados['quem'] ?? self::TODAS);

        return [
            'de' => $de,
            'ate' => $ate,
            'quem' => in_array($quem, [self::IDENTIFICADAS, self::ANONIMAS], true) ? $quem : self::TODAS,
        ];
    }

    /**
     * Resumo por pergunta.
     *
     * @param list<array<string, mixed>>                                     $perguntas
     * @param iterable<array{respostas: array<string, mixed>, em: string}> $respostas em: data ISO do envio
     *
     * @return list<array<string, mixed>>
     */
    public static function resumir(array $perguntas, iterable $respostas): array
    {
        $contas = [];
        foreach ($perguntas as $pergunta) {
            $contas[$pergunta['id']] = ['respondentes' => 0, 'valores' => [], 'textos' => []];
        }
        foreach ($respostas as $resposta) {
            foreach ($perguntas as $pergunta) {
                $id = $pergunta['id'];
                $valor = $resposta['respostas'][$id] ?? null;
                if ($valor === null || $valor === '' || $valor === []) {
                    continue;
                }
                $contas[$id]['respondentes']++;
                foreach (is_array($valor) ? $valor : [$valor] as $item) {
                    $chave = (string) $item;
                    $contas[$id]['valores'][$chave] = ($contas[$id]['valores'][$chave] ?? 0) + 1;
                }
                if (in_array($pergunta['tipo'], ['paragrafo', 'numero', 'email', 'telefone', 'data'], true)) {
                    $contas[$id]['textos'][] = ['texto' => (string) $valor, 'em' => $resposta['em']];
                }
            }
        }

        $resumo = [];
        foreach ($perguntas as $pergunta) {
            $conta = $contas[$pergunta['id']];
            $item = [
                'id' => $pergunta['id'],
                'tipo' => $pergunta['tipo'],
                'titulo' => $pergunta['titulo'],
                'respondentes' => $conta['respondentes'],
            ];
            $resumo[] = $item + match ($pergunta['tipo']) {
                'unica', 'multipla', 'lista', 'simnao' => ['opcoes' => self::barrasDasOpcoes($pergunta['opcoes'], $conta['valores'], $conta['respondentes'])],
                'escala' => self::notas($conta['valores'], $conta['respondentes'], 1, 5),
                'nps' => self::nps($conta['valores'], $conta['respondentes']),
                'texto' => self::maisComuns($conta['valores'], $conta['respondentes']),
                default => self::textos($pergunta['tipo'], $conta['textos']),
            };
        }

        return $resumo;
    }

    /**
     * Linhas da planilha: cabeçalho e uma linha por resposta, na ordem das perguntas atuais.
     *
     * @param list<array<string, mixed>>  $perguntas
     * @param iterable<array{respostas: array<string, mixed>, em: string, nome: string, email: string, telefone: string}> $respostas
     *
     * @return list<list<string>>
     */
    public static function linhas(array $perguntas, iterable $respostas): array
    {
        $linhas = [array_merge(
            [gettext('Enviada em'), gettext('Nome'), gettext('E-mail'), gettext('Telefone')],
            array_map(static fn (array $p): string => (string) $p['titulo'], $perguntas)
        )];
        foreach ($respostas as $resposta) {
            $linha = [$resposta['em'], $resposta['nome'], $resposta['email'], $resposta['telefone']];
            foreach ($perguntas as $pergunta) {
                $valor = $resposta['respostas'][$pergunta['id']] ?? '';
                if ($pergunta['tipo'] === 'data' && is_string($valor) && $valor !== '') {
                    $valor = implode('/', array_reverse(explode('-', $valor)));
                }
                $linha[] = is_array($valor) ? implode(' | ', $valor) : (string) $valor;
            }
            $linhas[] = $linha;
        }

        return $linhas;
    }

    /**
     * Planilha em CSV para o Excel em português: separador ponto e vírgula e marca UTF-8. Célula
     * que começa com =, +, - ou @ ganha um apóstrofo, para não virar fórmula ao abrir.
     *
     * @param list<list<string>> $linhas
     */
    public static function csv(array $linhas): string
    {
        $saida = "\u{FEFF}";
        foreach ($linhas as $linha) {
            $celulas = [];
            foreach ($linha as $celula) {
                $celula = str_replace(["\r\n", "\r"], "\n", $celula);
                if ($celula !== '' && in_array($celula[0], ['=', '+', '-', '@', "\t"], true)) {
                    $celula = "'" . $celula;
                }
                $celulas[] = '"' . str_replace('"', '""', $celula) . '"';
            }
            $saida .= implode(';', $celulas) . "\r\n";
        }

        return $saida;
    }

    public function consulta(int $igrejaId, int $questionarioId, array $filtro): RespostaDoQuestionarioQuery
    {
        $consulta = RespostaDoQuestionarioQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByQuestionarioId($questionarioId);
        if ($filtro['de'] !== '') {
            $consulta->filterByCriadoEm($filtro['de'] . ' 00:00:00', Criteria::GREATER_EQUAL);
        }
        if ($filtro['ate'] !== '') {
            $consulta->filterByCriadoEm($filtro['ate'] . ' 23:59:59', Criteria::LESS_EQUAL);
        }
        if ($filtro['quem'] === self::IDENTIFICADAS) {
            $consulta->where('(RespostaDoQuestionario.Nome IS NOT NULL OR RespostaDoQuestionario.Email IS NOT NULL OR RespostaDoQuestionario.Telefone IS NOT NULL)');
        } elseif ($filtro['quem'] === self::ANONIMAS) {
            $consulta->filterByNome(null, Criteria::ISNULL)
                ->filterByEmail(null, Criteria::ISNULL)
                ->filterByTelefone(null, Criteria::ISNULL);
        }

        return $consulta;
    }

    /**
     * Números do topo e resumo por pergunta, com o filtro aplicado.
     *
     * @return array{total: int, identificadas: int, ultima: string, resumo: list<array<string, mixed>>}
     */
    public function painel(Questionario $questionario, array $filtro): array
    {
        $igrejaId = (int) $questionario->getIgrejaId();
        $id = (int) $questionario->getId();
        $total = $this->consulta($igrejaId, $id, $filtro)->count();
        $identificadas = $filtro['quem'] === self::ANONIMAS ? 0 : $this->consulta($igrejaId, $id, ['quem' => self::IDENTIFICADAS] + $filtro)->count();
        $ultima = $this->consulta($igrejaId, $id, $filtro)->orderByCriadoEm(Criteria::DESC)->findOne();

        return [
            'total' => $total,
            'identificadas' => $identificadas,
            'ultima' => $ultima?->getCriadoEm()?->format('d/m/Y H:i') ?? '',
            'resumo' => self::resumir(QuestionarioService::perguntasDo($questionario), $this->lerTodas($igrejaId, $id, $filtro)),
        ];
    }

    /**
     * Uma página de respostas, das mais novas para as mais antigas.
     *
     * @return array{total: int, pagina: int, paginas: int, respostas: list<array<string, mixed>>}
     */
    public function pagina(Questionario $questionario, array $filtro, int $pagina): array
    {
        $consulta = $this->consulta((int) $questionario->getIgrejaId(), (int) $questionario->getId(), $filtro);
        $total = (clone $consulta)->count();
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = min(max(1, $pagina), $paginas);
        $perguntas = QuestionarioService::perguntasDo($questionario);
        $lista = [];
        $respostas = $consulta->orderByCriadoEm(Criteria::DESC)->orderById(Criteria::DESC)->offset(($pagina - 1) * self::POR_PAGINA)->limit(self::POR_PAGINA)->find();
        $pessoaIds = array_values(array_filter(array_map(static fn (RespostaDoQuestionario $r): int => (int) $r->getPessoaId(), iterator_to_array($respostas))));
        $pessoas = [];
        if ($pessoaIds !== []) {
            foreach (PersonQuery::create()->filterByIgrejaId((int) $questionario->getIgrejaId())->filterById($pessoaIds, Criteria::IN)->find() as $pessoa) {
                $pessoas[(int) $pessoa->getId()] = ['id' => (int) $pessoa->getId(), 'nome' => $pessoa->getFullName(), 'url' => $pessoa->getViewURI()];
            }
        }
        foreach ($respostas as $resposta) {
            $dadas = self::decodificar($resposta);
            $itens = [];
            foreach ($perguntas as $pergunta) {
                $valor = $dadas[$pergunta['id']] ?? null;
                if ($valor === null || $valor === '' || $valor === []) {
                    continue;
                }
                if ($pergunta['tipo'] === 'data' && is_string($valor)) {
                    $valor = implode('/', array_reverse(explode('-', $valor)));
                }
                $itens[] = ['pergunta' => $pergunta['titulo'], 'resposta' => is_array($valor) ? implode(', ', $valor) : (string) $valor];
            }
            $lista[] = [
                'id' => (int) $resposta->getId(),
                'em' => $resposta->getCriadoEm()?->format('d/m/Y H:i') ?? '',
                'nome' => (string) ($resposta->getNome() ?? ''),
                'email' => (string) ($resposta->getEmail() ?? ''),
                'telefone' => (string) ($resposta->getTelefone() ?? ''),
                'pessoa' => $pessoas[(int) $resposta->getPessoaId()] ?? null,
                'itens' => $itens,
            ];
        }

        return ['total' => $total, 'pagina' => $pagina, 'paginas' => $paginas, 'respostas' => $lista];
    }

    /** @return list<list<string>> */
    public function planilha(Questionario $questionario, array $filtro): array
    {
        return self::linhas(
            QuestionarioService::perguntasDo($questionario),
            $this->lerTodas((int) $questionario->getIgrejaId(), (int) $questionario->getId(), $filtro, true)
        );
    }

    public function excluir(int $igrejaId, int $questionarioId, int $respostaId): bool
    {
        $resposta = RespostaDoQuestionarioQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByQuestionarioId($questionarioId)
            ->findPk($respostaId);
        if ($resposta === null) {
            return false;
        }
        $resposta->delete();

        return true;
    }

    /** @return \Generator<array{respostas: array<string, mixed>, em: string, nome: string, email: string, telefone: string}> */
    private function lerTodas(int $igrejaId, int $questionarioId, array $filtro, bool $comContato = false): \Generator
    {
        $colunas = $comContato ? ['Respostas', 'CriadoEm', 'Nome', 'Email', 'Telefone'] : ['Respostas', 'CriadoEm'];
        $linhas = $this->consulta($igrejaId, $questionarioId, $filtro)
            ->orderByCriadoEm(Criteria::ASC)
            ->orderById(Criteria::ASC)
            ->limit(self::LIMITE)
            ->select($colunas)
            ->find();
        foreach ($linhas as $linha) {
            $respostas = json_decode((string) $linha['Respostas'], true);
            $em = $linha['CriadoEm'];
            $em = $em instanceof \DateTimeInterface ? $em->format('Y-m-d H:i') : substr((string) $em, 0, 16);
            yield [
                'respostas' => is_array($respostas) ? $respostas : [],
                'em' => $comContato ? self::dataBr($em) : $em,
                'nome' => (string) ($linha['Nome'] ?? ''),
                'email' => (string) ($linha['Email'] ?? ''),
                'telefone' => (string) ($linha['Telefone'] ?? ''),
            ];
        }
    }

    /** @return array<string, mixed> */
    private static function decodificar(RespostaDoQuestionario $resposta): array
    {
        $dadas = json_decode((string) $resposta->getRespostas(), true);

        return is_array($dadas) ? $dadas : [];
    }

    /**
     * @param list<string>       $opcoes
     * @param array<string, int> $valores
     *
     * @return list<array{texto: string, total: int, pct: int, removida: bool}>
     */
    private static function barrasDasOpcoes(array $opcoes, array $valores, int $respondentes): array
    {
        $barras = [];
        foreach ($opcoes as $opcao) {
            $total = $valores[$opcao] ?? 0;
            unset($valores[$opcao]);
            $barras[] = ['texto' => $opcao, 'total' => $total, 'pct' => self::pct($total, $respondentes), 'removida' => false];
        }
        arsort($valores);
        foreach ($valores as $texto => $total) {
            $barras[] = ['texto' => (string) $texto, 'total' => $total, 'pct' => self::pct($total, $respondentes), 'removida' => true];
        }

        return $barras;
    }

    /**
     * @param array<string, int> $valores
     *
     * @return array{opcoes: list<array{texto: string, total: int, pct: int, removida: bool}>, media: float|null}
     */
    private static function notas(array $valores, int $respondentes, int $minimo, int $maximo): array
    {
        $barras = [];
        $soma = 0;
        for ($nota = $minimo; $nota <= $maximo; $nota++) {
            $total = $valores[(string) $nota] ?? 0;
            $soma += $nota * $total;
            $barras[] = ['texto' => (string) $nota, 'total' => $total, 'pct' => self::pct($total, $respondentes), 'removida' => false];
        }

        return ['opcoes' => $barras, 'media' => $respondentes > 0 ? round($soma / $respondentes, 1) : null];
    }

    /**
     * Nota 0 a 10 no modelo NPS: 9 e 10 promovem, 7 e 8 são neutros, 0 a 6 detratam. O índice é
     * a porcentagem de promotores menos a de detratores, de -100 a 100.
     *
     * @param array<string, int> $valores
     *
     * @return array<string, mixed>
     */
    private static function nps(array $valores, int $respondentes): array
    {
        $grupos = ['detratores' => 0, 'neutros' => 0, 'promotores' => 0];
        foreach ($valores as $nota => $total) {
            $grupo = (int) $nota >= 9 ? 'promotores' : ((int) $nota >= 7 ? 'neutros' : 'detratores');
            $grupos[$grupo] += $total;
        }
        $notas = self::notas($valores, $respondentes, 0, 10);

        return $notas + [
            'grupos' => [
                'detratores' => ['total' => $grupos['detratores'], 'pct' => self::pct($grupos['detratores'], $respondentes)],
                'neutros' => ['total' => $grupos['neutros'], 'pct' => self::pct($grupos['neutros'], $respondentes)],
                'promotores' => ['total' => $grupos['promotores'], 'pct' => self::pct($grupos['promotores'], $respondentes)],
            ],
            'indice' => $respondentes > 0 ? (int) round(($grupos['promotores'] - $grupos['detratores']) * 100 / $respondentes) : null,
        ];
    }

    /**
     * @param list<array{texto: string, em: string}> $textos
     *
     * @return array{textos: list<array{texto: string, em: string}>}
     */
    private static function textos(string $tipo, array $textos): array
    {
        $ultimos = array_slice(array_reverse($textos), 0, self::TEXTOS_NO_RESUMO);

        return ['textos' => array_map(static fn (array $t): array => [
            'texto' => $tipo === 'data' ? implode('/', array_reverse(explode('-', $t['texto']))) : $t['texto'],
            'em' => self::dataBr($t['em']),
        ], $ultimos)];
    }

    /**
     * Respostas curtas agrupadas sem diferença de maiúsculas e espaços, das mais repetidas para
     * as menos; o texto mostrado é o da primeira forma que apareceu.
     *
     * @param array<string, int> $valores
     *
     * @return array{opcoes: list<array{texto: string, total: int, pct: int, removida: bool}>, outras: int}
     */
    private static function maisComuns(array $valores, int $respondentes): array
    {
        $grupos = [];
        foreach ($valores as $texto => $total) {
            $chave = mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $texto) ?? ''));
            $grupos[$chave] ??= ['texto' => (string) $texto, 'total' => 0];
            $grupos[$chave]['total'] += $total;
        }
        usort($grupos, static fn (array $a, array $b): int => [$b['total'], $a['texto']] <=> [$a['total'], $b['texto']]);
        $barras = [];
        foreach (array_slice($grupos, 0, self::MAIS_COMUNS) as $grupo) {
            $barras[] = ['texto' => $grupo['texto'], 'total' => $grupo['total'], 'pct' => self::pct($grupo['total'], $respondentes), 'removida' => false];
        }

        return ['opcoes' => $barras, 'outras' => max(0, count($grupos) - self::MAIS_COMUNS)];
    }

    private static function pct(int $parte, int $todo): int
    {
        return $todo > 0 ? (int) round($parte * 100 / $todo) : 0;
    }

    /** "2027-03-10 14:05" → "10/03/2027 14:05" */
    private static function dataBr(string $iso): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(.*)$/', $iso, $m) !== 1) {
            return $iso;
        }

        return $m[3] . '/' . $m[2] . '/' . $m[1] . $m[4];
    }
}
