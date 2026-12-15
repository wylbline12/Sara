<?php

namespace ChurchCRM\Sara\Pesquisa;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\Questionario;
use ChurchCRM\model\ChurchCRM\QuestionarioQuery;
use ChurchCRM\model\ChurchCRM\RespostaDoQuestionario;
use ChurchCRM\model\ChurchCRM\RespostaDoQuestionarioQuery;
use ChurchCRM\model\ChurchCRM\VolunteerMinistryQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Pessoa\DadosPessoaisService;
use ChurchCRM\Sara\Site\SiteRenderer;
use ChurchCRM\Sara\Site\SiteService;
use ChurchCRM\Service\RateLimiter;
use ChurchCRM\Utils\DateTimeUtils;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use InvalidArgumentException;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Questionários da igreja: o construtor guarda as perguntas, o site mostra o questionário aberto
 * e cada envio é conferido contra as perguntas antes de virar uma resposta.
 */
final class QuestionarioService
{
    public const TIPOS = ['unica', 'multipla', 'lista', 'simnao', 'escala', 'nps', 'texto', 'paragrafo', 'numero', 'email', 'telefone', 'data'];
    /** Tipos em que a pessoa escolhe entre opções (e que podem servir de condição para outra pergunta). */
    public const COM_OPCOES = ['unica', 'multipla', 'lista', 'simnao'];
    public const RASCUNHO = 'rascunho';
    public const ABERTO = 'aberto';
    public const ENCERRADO = 'encerrado';
    public const SITUACOES = [self::RASCUNHO, self::ABERTO, self::ENCERRADO];
    public const ANONIMO = 'anonimo';
    public const OPCIONAL = 'opcional';
    public const OBRIGATORIA = 'obrigatoria';
    /** Só quem entrou no portal do membro; a resposta fica ligada à ficha e a última vale. */
    public const MEMBRO = 'membro';
    public const IDENTIFICACOES = [self::ANONIMO, self::OPCIONAL, self::OBRIGATORIA, self::MEMBRO];
    public const MAX_PERGUNTAS = 50;
    public const MAX_OPCOES = 30;

    /** Muita gente responde da mesma rede na igreja: o limite é por endereço, mas folgado. */
    private const ENVIOS_POR_ENDERECO = 30;
    private const JANELA_DE_ENVIOS = 600;

    /** Nome de cada tipo de pergunta, no construtor. */
    public static function nomeDoTipo(string $tipo): string
    {
        return match ($tipo) {
            'unica' => gettext('Escolha única'),
            'multipla' => gettext('Caixas de seleção'),
            'lista' => gettext('Lista suspensa'),
            'simnao' => gettext('Sim ou não'),
            'numero' => gettext('Número'),
            'email' => gettext('E-mail'),
            'telefone' => gettext('Telefone'),
            'escala' => gettext('Escala de 1 a 5'),
            'nps' => gettext('Nota de 0 a 10'),
            'texto' => gettext('Resposta curta'),
            'paragrafo' => gettext('Parágrafo'),
            'data' => gettext('Data'),
            default => $tipo,
        };
    }

    /**
     * Confere e limpa as perguntas vindas do construtor.
     *
     * Uma pergunta pode depender de uma escolha única ou caixa de seleção anterior: só aparece
     * quando a resposta dela é uma das opções escolhidas na condição. Numa pergunta de escolha,
     * cada opção pode apontar um ministério para sugerir a quem a marcar.
     *
     * @return list<array{id: string, tipo: string, titulo: string, ajuda: string, obrigatoria: bool, opcoes: list<string>, rotuloMin: string, rotuloMax: string, condicao: array{pergunta: string, valores: list<string>}|null, ministerios: array<string, int>}>
     */
    public static function normalizarPerguntas(mixed $perguntas): array
    {
        if (!is_array($perguntas)) {
            return [];
        }
        $perguntas = array_values($perguntas);
        if (count($perguntas) > self::MAX_PERGUNTAS) {
            throw new InvalidArgumentException(sprintf(gettext('Um questionário pode ter até %d perguntas.'), self::MAX_PERGUNTAS));
        }
        $usados = [];
        $limpas = [];
        $idsOriginais = [];
        $escolhas = [];
        foreach ($perguntas as $posicao => $pergunta) {
            if (!is_array($pergunta)) {
                continue;
            }
            $numero = $posicao + 1;
            $tipo = (string) ($pergunta['tipo'] ?? '');
            if (!in_array($tipo, self::TIPOS, true)) {
                throw new InvalidArgumentException(sprintf(gettext('A pergunta %d tem um tipo desconhecido.'), $numero));
            }
            $titulo = self::texto($pergunta['titulo'] ?? '', 300);
            if ($titulo === '') {
                throw new InvalidArgumentException(sprintf(gettext('Escreva o texto da pergunta %d.'), $numero));
            }
            $id = is_string($pergunta['id'] ?? null) ? $pergunta['id'] : '';
            $original = $id;
            if (preg_match('/^[a-z0-9]{1,12}$/', $id) !== 1 || isset($usados[$id])) {
                do {
                    $id = 'p' . bin2hex(random_bytes(4));
                } while (isset($usados[$id]));
            }
            $usados[$id] = true;
            $idsOriginais[$original] ??= $id;

            $opcoes = [];
            if ($tipo === 'simnao') {
                $opcoes = ['Sim', 'Não'];
            } elseif (in_array($tipo, self::COM_OPCOES, true)) {
                foreach (is_array($pergunta['opcoes'] ?? null) ? $pergunta['opcoes'] : [] as $opcao) {
                    $opcao = self::texto($opcao, 200);
                    if ($opcao !== '' && !in_array($opcao, $opcoes, true)) {
                        $opcoes[] = $opcao;
                    }
                }
                if (count($opcoes) < 2) {
                    throw new InvalidArgumentException(sprintf(gettext('Dê pelo menos duas opções à pergunta %d.'), $numero));
                }
                if (count($opcoes) > self::MAX_OPCOES) {
                    throw new InvalidArgumentException(sprintf(gettext('A pergunta %1$d pode ter até %2$d opções.'), $numero, self::MAX_OPCOES));
                }
            }
            $condicao = self::condicao($pergunta['condicao'] ?? null, $idsOriginais, $escolhas, $id, $numero);
            if (in_array($tipo, self::COM_OPCOES, true)) {
                $escolhas[$id] = $opcoes;
            }
            $comRotulos = in_array($tipo, ['escala', 'nps'], true);
            $limpas[] = [
                'id' => $id,
                'tipo' => $tipo,
                'titulo' => $titulo,
                'ajuda' => self::texto($pergunta['ajuda'] ?? '', 500),
                'obrigatoria' => filter_var($pergunta['obrigatoria'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'opcoes' => $opcoes,
                'rotuloMin' => $comRotulos ? self::texto($pergunta['rotuloMin'] ?? '', 40) : '',
                'rotuloMax' => $comRotulos ? self::texto($pergunta['rotuloMax'] ?? '', 40) : '',
                'condicao' => $condicao,
                'ministerios' => self::ministeriosDasOpcoes($pergunta['ministerios'] ?? null, $opcoes),
            ];
        }

        return $limpas;
    }

    /**
     * Confere o envio de quem respondeu contra as perguntas. Lança InvalidArgumentException com
     * a mensagem para quem está respondendo.
     *
     * @param list<array<string, mixed>> $perguntas
     *
     * @return array<string, string|int|list<string>> respostas dadas, por pergunta
     */
    public static function validarRespostas(array $perguntas, mixed $enviado): array
    {
        $enviado = is_array($enviado) ? $enviado : [];
        $respostas = [];
        foreach ($perguntas as $pergunta) {
            $id = (string) $pergunta['id'];
            if (!self::visivel($pergunta, $respostas)) {
                continue;
            }
            $valor = $enviado[$id] ?? null;
            $resposta = match ((string) $pergunta['tipo']) {
                'unica', 'lista', 'simnao' => is_string($valor) && in_array($valor, $pergunta['opcoes'], true) ? $valor : null,
                'multipla' => self::marcadas($valor, $pergunta['opcoes']),
                'escala' => self::nota($valor, 1, 5),
                'nps' => self::nota($valor, 0, 10),
                'texto' => self::texto($valor, 300),
                'paragrafo' => self::texto($valor, 5000, true),
                'numero' => self::formatado('numero', $valor, $pergunta['titulo']),
                'email' => self::formatado('email', $valor, $pergunta['titulo']),
                'telefone' => self::formatado('telefone', $valor, $pergunta['titulo']),
                'data' => DateTimeUtils::parseIsoDate($valor),
                default => null,
            };
            if ($resposta === null || $resposta === '' || $resposta === []) {
                if ($pergunta['obrigatoria']) {
                    throw new InvalidArgumentException(sprintf(gettext('Responda: %s'), $pergunta['titulo']));
                }
                continue;
            }
            $respostas[$id] = $resposta;
        }
        if ($respostas === []) {
            throw new InvalidArgumentException(gettext('Responda pelo menos uma pergunta.'));
        }

        return $respostas;
    }

    /**
     * Nome e contato de quem respondeu, conforme o questionário pede. Num questionário anônimo
     * nada disso é guardado, mesmo que venha no envio.
     *
     * @return array{nome: string, email: string, telefone: string, consentiu: bool}
     */
    public static function validarIdentificacao(string $identificacao, array $dados): array
    {
        $vazio = ['nome' => '', 'email' => '', 'telefone' => '', 'consentiu' => false];
        if ($identificacao === self::ANONIMO) {
            return $vazio;
        }
        $nome = self::texto($dados['nome'] ?? '', 120);
        $email = self::texto($dados['email'] ?? '', 150);
        $telefone = self::texto($dados['telefone'] ?? '', 30);
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException(gettext('Confira o e-mail: ele parece incompleto.'));
        }
        $digitos = strlen(preg_replace('/\D/', '', $telefone) ?? '');
        if ($telefone !== '' && ($digitos < 8 || $digitos > 15)) {
            throw new InvalidArgumentException(gettext('Confira o telefone, com DDD.'));
        }
        if ($identificacao === self::OBRIGATORIA) {
            if ($nome === '') {
                throw new InvalidArgumentException(gettext('Diga seu nome.'));
            }
            if ($email === '' && $telefone === '') {
                throw new InvalidArgumentException(gettext('Deixe um telefone ou e-mail.'));
            }
        }
        if ($nome === '' && $email === '' && $telefone === '') {
            return $vazio;
        }
        if (!DadosPessoaisService::consentiu($dados['consentimento'] ?? null)) {
            throw new InvalidArgumentException(gettext('Para enviar seu nome e contato, marque que concorda com o uso dos seus dados.'));
        }

        return ['nome' => $nome, 'email' => $email, 'telefone' => $telefone, 'consentiu' => true];
    }

    /**
     * Cabeçalho do questionário vindo do construtor.
     *
     * @return array{titulo: string, slug: string, descricao: string, status: string, identificacao: string, agradecimento: string, encerraEm: string}
     */
    public static function normalizarCabecalho(array $dados): array
    {
        $titulo = self::texto($dados['titulo'] ?? '', 150);
        if ($titulo === '') {
            throw new InvalidArgumentException(gettext('Dê um título ao questionário.'));
        }
        $slug = SiteService::slug(self::texto($dados['slug'] ?? '', 80));
        $slug = substr($slug !== '' ? $slug : SiteService::slug($titulo), 0, 80);
        $slug = trim($slug, '-');
        if ($slug === '') {
            throw new InvalidArgumentException(gettext('Escolha um endereço com letras ou números.'));
        }
        $status = (string) ($dados['status'] ?? self::RASCUNHO);
        $identificacao = (string) ($dados['identificacao'] ?? self::OPCIONAL);
        $encerraEm = DateTimeUtils::parseIsoDate($dados['encerraEm'] ?? '', 2000);

        return [
            'titulo' => $titulo,
            'slug' => $slug,
            'descricao' => self::texto($dados['descricao'] ?? '', 2000, true),
            'status' => in_array($status, self::SITUACOES, true) ? $status : self::RASCUNHO,
            'identificacao' => in_array($identificacao, self::IDENTIFICACOES, true) ? $identificacao : self::OPCIONAL,
            'agradecimento' => self::texto($dados['agradecimento'] ?? '', 500, true),
            'encerraEm' => $encerraEm,
        ];
    }

    /** Aberto para respostas: publicado e dentro do prazo, se houver um. */
    public static function aceitaRespostas(Questionario $questionario, ?\DateTimeInterface $agora = null): bool
    {
        if ($questionario->getStatus() !== self::ABERTO) {
            return false;
        }
        $fim = $questionario->getEncerraEm();

        return $fim === null || $fim > ($agora ?? new \DateTimeImmutable());
    }

    /** @return list<array<string, mixed>> */
    public static function perguntasDo(Questionario $questionario): array
    {
        $perguntas = json_decode((string) $questionario->getPerguntas(), true);

        return is_array($perguntas) ? array_values(array_filter($perguntas, 'is_array')) : [];
    }

    /**
     * Acrescenta a cada pergunta condicional a frase que explica quando respondê-la, para quem
     * navega sem JavaScript; com JavaScript a pergunta só aparece quando vale.
     *
     * @return list<array<string, mixed>>
     */
    public static function perguntasParaResponder(Questionario $questionario): array
    {
        $perguntas = self::perguntasDo($questionario);
        $numeros = [];
        foreach ($perguntas as $posicao => $pergunta) {
            $numeros[$pergunta['id']] = $posicao + 1;
        }
        foreach ($perguntas as &$pergunta) {
            $condicao = $pergunta['condicao'] ?? null;
            $pergunta['quando'] = is_array($condicao) && isset($numeros[$condicao['pergunta']])
                ? sprintf(
                    gettext('Responda se marcou %2$s na pergunta %1$d.'),
                    $numeros[$condicao['pergunta']],
                    implode(' ' . gettext('ou') . ' ', array_map(static fn (string $v): string => '“' . $v . '”', $condicao['valores']))
                )
                : '';
        }

        return $perguntas;
    }

    /** Conta o envio do endereço de rede; false quando ele já mandou demais na janela. */
    public static function dentroDoLimite(): bool
    {
        return (new RateLimiter('questionario.ip', self::ENVIOS_POR_ENDERECO, self::JANELA_DE_ENVIOS))
            ->attempt(RateLimiter::clientIpKey());
    }

    /**
     * Endereço público para divulgar. Sem domínio próprio, uma congregação divide o endereço do
     * sistema com a sede, então o link leva o número da igreja.
     */
    public function link(Questionario $questionario): string
    {
        $igrejaId = (int) $questionario->getIgrejaId();
        $site = (new SiteService())->site($igrejaId);
        $base = $site !== null ? SiteRenderer::urlBase($site) : SystemURLs::getURL();
        $url = rtrim($base, '/') . '/questionario/' . $questionario->getSlug();
        if ((string) ($site?->getDominio() ?? '') === '' && $igrejaId !== IgrejaContexto::SEDE) {
            $url .= '?igreja=' . $igrejaId;
        }

        return $url;
    }

    /**
     * QR code do link, para cartaz ou telão. O PNG sai grande para impressão; o SVG não perde
     * nitidez em nenhum tamanho. A correção de erro média aguenta um cartaz amassado.
     *
     * @return array{conteudo: string, tipo: string}
     */
    public function qrCode(Questionario $questionario, string $formato): array
    {
        $svg = $formato === 'svg';
        $codigo = new QrCode(
            data: $this->link($questionario),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $svg ? 400 : 1200,
            margin: $svg ? 16 : 48,
        );
        $resultado = $svg ? (new SvgWriter())->write($codigo) : (new PngWriter())->write($codigo);

        return ['conteudo' => $resultado->getString(), 'tipo' => $resultado->getMimeType()];
    }

    /** @return list<array{id: int, nome: string}> ministérios ativos da igreja, para ligar às opções */
    public function ministeriosDaIgreja(int $igrejaId): array
    {
        $lista = [];
        foreach (VolunteerMinistryQuery::create()->filterByIgrejaId($igrejaId)->filterByActive(true)->orderByName()->find() as $ministerio) {
            $lista[] = ['id' => (int) $ministerio->getId(), 'nome' => (string) $ministerio->getName()];
        }

        return $lista;
    }

    /**
     * Questionários abertos da igreja da pessoa, para o portal do membro, com a data em que ela
     * respondeu cada um (vazia quando ainda não respondeu ou quando o questionário é anônimo).
     *
     * @return list<array{questionario: Questionario, respondidaEm: \DateTimeInterface|null}>
     */
    public function paraMembro(Person $pessoa): array
    {
        $igrejaId = (int) $pessoa->getIgrejaId();
        $abertos = array_values(array_filter(
            iterator_to_array(QuestionarioQuery::create()
                ->filterByIgrejaId($igrejaId)
                ->filterByStatus(self::ABERTO)
                ->orderByAtualizadoEm(Criteria::DESC)
                ->find()),
            static fn (Questionario $q): bool => self::aceitaRespostas($q)
        ));
        $respondidas = [];
        if ($abertos !== []) {
            $linhas = RespostaDoQuestionarioQuery::create()
                ->filterByIgrejaId($igrejaId)
                ->filterByPessoaId((int) $pessoa->getId())
                ->filterByQuestionarioId(array_map(static fn (Questionario $q): int => (int) $q->getId(), $abertos), Criteria::IN)
                ->groupByQuestionarioId()
                ->withColumn('MAX(qre_CriadoEm)', 'ultima')
                ->select(['QuestionarioId', 'ultima'])
                ->find()
                ->toArray();
            foreach ($linhas as $linha) {
                $respondidas[(int) $linha['QuestionarioId']] = new \DateTimeImmutable((string) $linha['ultima']);
            }
        }

        return array_map(static fn (Questionario $q): array => [
            'questionario' => $q,
            'respondidaEm' => $respondidas[(int) $q->getId()] ?? null,
        ], $abertos);
    }

    /** Questionário aberto da igreja da pessoa, para responder no portal. */
    public function abertoParaMembro(Person $pessoa, int $id): ?Questionario
    {
        $questionario = QuestionarioQuery::create()
            ->filterByIgrejaId((int) $pessoa->getIgrejaId())
            ->filterByStatus([self::ABERTO, self::ENCERRADO], Criteria::IN)
            ->findPk($id);

        return $questionario;
    }

    /** @return list<array{questionario: Questionario, respostas: int}> */
    public function lista(int $igrejaId): array
    {
        $questionarios = QuestionarioQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->orderByAtualizadoEm(Criteria::DESC)
            ->find();
        $contagem = $this->contagem($igrejaId);
        $lista = [];
        foreach ($questionarios as $questionario) {
            $lista[] = ['questionario' => $questionario, 'respostas' => $contagem[(int) $questionario->getId()] ?? 0];
        }

        return $lista;
    }

    /** @return array<int, int> respostas por questionário */
    public function contagem(int $igrejaId): array
    {
        $linhas = RespostaDoQuestionarioQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->groupByQuestionarioId()
            ->withColumn('COUNT(*)', 'total')
            ->select(['QuestionarioId', 'total'])
            ->find()
            ->toArray();
        $contagem = [];
        foreach ($linhas as $linha) {
            $contagem[(int) $linha['QuestionarioId']] = (int) $linha['total'];
        }

        return $contagem;
    }

    public function questionario(int $igrejaId, int $id): ?Questionario
    {
        return QuestionarioQuery::create()->filterByIgrejaId($igrejaId)->findPk($id);
    }

    /** Questionário que o site pode mostrar: aberto ou encerrado, nunca rascunho. */
    public function publico(int $igrejaId, string $slug): ?Questionario
    {
        return QuestionarioQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterBySlug($slug)
            ->filterByStatus([self::ABERTO, self::ENCERRADO], Criteria::IN)
            ->findOne();
    }

    public function salvar(int $igrejaId, ?int $id, array $dados, ?int $usuarioId): Questionario
    {
        $cabecalho = self::normalizarCabecalho($dados);
        $perguntas = self::normalizarPerguntas($dados['perguntas'] ?? []);
        $ministerios = array_column($this->ministeriosDaIgreja($igrejaId), 'nome', 'id');
        foreach ($perguntas as &$pergunta) {
            $pergunta['ministerios'] = array_filter($pergunta['ministerios'], static fn (int $id): bool => isset($ministerios[$id]));
        }
        unset($pergunta);
        if ($cabecalho['status'] === self::ABERTO && $perguntas === []) {
            throw new InvalidArgumentException(gettext('Acrescente pelo menos uma pergunta antes de abrir o questionário.'));
        }
        $agora = new \DateTimeImmutable();
        $questionario = $id === null
            ? (new Questionario())->setIgrejaId($igrejaId)->setCriadoEm($agora)->setCriadoPor($usuarioId)
            : ($this->questionario($igrejaId, $id) ?? throw new InvalidArgumentException(gettext('Questionário não encontrado.')));
        $encerraEm = $cabecalho['encerraEm'] === ''
            ? null
            : new \DateTimeImmutable($cabecalho['encerraEm'] . ' 23:59:59', DateTimeUtils::getConfiguredTimezone());
        $questionario->setTitulo($cabecalho['titulo'])
            ->setSlug($this->slugLivre($igrejaId, $cabecalho['slug'], $id))
            ->setDescricao($cabecalho['descricao'] !== '' ? $cabecalho['descricao'] : null)
            ->setPerguntas((string) json_encode($perguntas, JSON_UNESCAPED_UNICODE))
            ->setStatus($cabecalho['status'])
            ->setIdentificacao($cabecalho['identificacao'])
            ->setAgradecimento($cabecalho['agradecimento'] !== '' ? $cabecalho['agradecimento'] : null)
            ->setEncerraEm($encerraEm)
            ->setAtualizadoEm($agora)
            ->save();

        return $questionario;
    }

    /** Cópia em rascunho, para reaproveitar as perguntas num questionário novo. */
    public function duplicar(int $igrejaId, int $id, ?int $usuarioId): Questionario
    {
        $original = $this->questionario($igrejaId, $id) ?? throw new InvalidArgumentException(gettext('Questionário não encontrado.'));

        return $this->salvar($igrejaId, null, [
            'titulo' => mb_substr(sprintf(gettext('Cópia de %s'), $original->getTitulo()), 0, 150),
            'slug' => $original->getSlug(),
            'descricao' => $original->getDescricao(),
            'status' => self::RASCUNHO,
            'identificacao' => $original->getIdentificacao(),
            'agradecimento' => $original->getAgradecimento(),
            'perguntas' => self::perguntasDo($original),
        ], $usuarioId);
    }

    /** Apaga o questionário e as respostas dele. */
    public function excluir(int $igrejaId, int $id): bool
    {
        $questionario = $this->questionario($igrejaId, $id);
        if ($questionario === null) {
            return false;
        }
        $conexao = Propel::getWriteConnection('default');
        $conexao->beginTransaction();
        try {
            RespostaDoQuestionarioQuery::create()
                ->filterByIgrejaId($igrejaId)
                ->filterByQuestionarioId($id)
                ->delete($conexao);
            $questionario->delete($conexao);
            $conexao->commit();
        } catch (\Throwable $erro) {
            $conexao->rollBack();
            throw $erro;
        }

        return true;
    }

    /**
     * Guarda uma resposta enviada pelo site ou pelo portal. No portal, `$pessoa` é quem entrou:
     * a resposta fica ligada à ficha dela, com o nome e o contato da ficha, salvo num questionário
     * anônimo ou quando, num de identificação opcional, ela escolhe responder sem se identificar.
     */
    public function receber(Questionario $questionario, array $dados, ?Person $pessoa = null): RespostaDoQuestionario
    {
        if (!self::aceitaRespostas($questionario)) {
            throw new InvalidArgumentException(gettext('Este questionário não está recebendo respostas.'));
        }
        $identificacao = (string) $questionario->getIdentificacao();
        if ($identificacao === self::MEMBRO && $pessoa === null) {
            throw new InvalidArgumentException(gettext('Este questionário é para membros: entre no portal do membro para responder.'));
        }
        $respostas = self::validarRespostas(self::perguntasDo($questionario), $dados['r'] ?? []);
        $ligar = $pessoa !== null && $identificacao !== self::ANONIMO
            && !($identificacao === self::OPCIONAL && filter_var($dados['semIdentificar'] ?? false, FILTER_VALIDATE_BOOLEAN));
        $quem = $pessoa !== null
            ? ($ligar ? self::quemDaFicha($pessoa) : ['nome' => '', 'email' => '', 'telefone' => '', 'consentiu' => false])
            : self::validarIdentificacao($identificacao, $dados);
        $agora = new \DateTimeImmutable();
        $resposta = null;
        if ($ligar && $identificacao === self::MEMBRO) {
            $resposta = RespostaDoQuestionarioQuery::create()
                ->filterByQuestionarioId((int) $questionario->getId())
                ->filterByPessoaId((int) $pessoa->getId())
                ->findOne();
        }
        $resposta ??= new RespostaDoQuestionario();
        $resposta
            ->setPessoaId($ligar ? (int) $pessoa->getId() : null)
            ->setQuestionarioId((int) $questionario->getId())
            ->setIgrejaId((int) $questionario->getIgrejaId())
            ->setRespostas((string) json_encode($respostas, JSON_UNESCAPED_UNICODE))
            ->setNome($quem['nome'] !== '' ? $quem['nome'] : null)
            ->setEmail($quem['email'] !== '' ? $quem['email'] : null)
            ->setTelefone($quem['telefone'] !== '' ? $quem['telefone'] : null)
            ->setConsentimentoEm($quem['consentiu'] ? $agora : null)
            ->setCriadoEm($agora);
        $resposta->save();

        return $resposta;
    }

    /** @return array{nome: string, email: string, telefone: string, consentiu: bool} */
    private static function quemDaFicha(Person $pessoa): array
    {
        $telefone = trim((string) ($pessoa->getCellPhone() ?: $pessoa->getHomePhone()));

        return [
            'nome' => mb_substr(trim($pessoa->getFullName()), 0, 120),
            'email' => mb_substr(trim((string) $pessoa->getEmail()), 0, 150),
            'telefone' => mb_substr($telefone, 0, 30),
            'consentiu' => true,
        ];
    }

    /** O endereço pedido, ou o mesmo com -2, -3… quando outro questionário da igreja já o usa. */
    private function slugLivre(int $igrejaId, string $slug, ?int $id): string
    {
        $candidato = $slug;
        for ($n = 2; $n < 1000; $n++) {
            $consulta = QuestionarioQuery::create()->filterByIgrejaId($igrejaId)->filterBySlug($candidato);
            if ($id !== null) {
                $consulta->filterById($id, Criteria::NOT_EQUAL);
            }
            if (!$consulta->exists()) {
                return $candidato;
            }
            $sufixo = '-' . $n;
            $candidato = rtrim(substr($slug, 0, 80 - strlen($sufixo)), '-') . $sufixo;
        }

        throw new InvalidArgumentException(gettext('Escolha outro endereço.'));
    }

    /**
     * A pergunta aparece para quem responde? Sem condição, sempre; com condição, quando a resposta
     * já dada à pergunta de que ela depende inclui uma das opções da condição. Uma pergunta que
     * depende de outra escondida fica escondida também, porque essa outra não tem resposta.
     *
     * @param array<string, mixed> $pergunta
     * @param array<string, mixed> $respostas respostas já aceitas das perguntas anteriores
     */
    public static function visivel(array $pergunta, array $respostas): bool
    {
        $condicao = $pergunta['condicao'] ?? null;
        if (!is_array($condicao)) {
            return true;
        }
        $dada = $respostas[(string) ($condicao['pergunta'] ?? '')] ?? null;
        $dadas = is_array($dada) ? $dada : ($dada === null ? [] : [$dada]);

        return array_intersect($dadas, (array) ($condicao['valores'] ?? [])) !== [];
    }

    /**
     * @param list<string> $opcoes
     *
     * @return array<string, int> opção => ministério
     */
    private static function ministeriosDasOpcoes(mixed $ministerios, array $opcoes): array
    {
        $limpos = [];
        foreach (is_array($ministerios) ? $ministerios : [] as $opcao => $ministerio) {
            $ministerio = filter_var($ministerio, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($ministerio !== false && in_array((string) $opcao, $opcoes, true)) {
                $limpos[(string) $opcao] = $ministerio;
            }
        }

        return $limpos;
    }

    /**
     * @param array<string, string>       $idsOriginais id enviado pelo construtor => id guardado
     * @param array<string, list<string>> $escolhas     perguntas anteriores de escolha, com as opções
     *
     * @return array{pergunta: string, valores: list<string>}|null
     */
    private static function condicao(mixed $condicao, array $idsOriginais, array $escolhas, string $id, int $numero): ?array
    {
        if (!is_array($condicao) || !is_string($condicao['pergunta'] ?? null) || $condicao['pergunta'] === '') {
            return null;
        }
        $alvo = $idsOriginais[$condicao['pergunta']] ?? null;
        if ($alvo === null || $alvo === $id || !isset($escolhas[$alvo])) {
            throw new InvalidArgumentException(sprintf(gettext('A pergunta %d só pode depender de uma escolha única ou de caixas de seleção que venham antes dela.'), $numero));
        }
        $valores = [];
        foreach (is_array($condicao['valores'] ?? null) ? $condicao['valores'] : [] as $valor) {
            if (is_string($valor) && in_array($valor, $escolhas[$alvo], true) && !in_array($valor, $valores, true)) {
                $valores[] = $valor;
            }
        }
        if ($valores === []) {
            throw new InvalidArgumentException(sprintf(gettext('Marque a resposta que faz a pergunta %d aparecer.'), $numero));
        }

        return ['pergunta' => $alvo, 'valores' => $valores];
    }

    /** @param list<string> $opcoes @return list<string> */
    private static function marcadas(mixed $valor, array $opcoes): array
    {
        if (!is_array($valor)) {
            return [];
        }
        $marcadas = [];
        foreach ($opcoes as $opcao) {
            if (in_array($opcao, $valor, true)) {
                $marcadas[] = $opcao;
            }
        }

        return $marcadas;
    }

    private static function nota(mixed $valor, int $minimo, int $maximo): ?int
    {
        if (!is_scalar($valor) || preg_match('/^\d{1,2}$/', (string) $valor) !== 1) {
            return null;
        }
        $nota = (int) $valor;

        return $nota >= $minimo && $nota <= $maximo ? $nota : null;
    }

    /** Número, e-mail ou telefone: vazio passa (a obrigatoriedade é conferida depois); preenchido e inválido avisa. */
    private static function formatado(string $tipo, mixed $valor, string $titulo): string
    {
        $texto = self::texto($valor, 100);
        if ($texto === '') {
            return '';
        }
        $limpo = match ($tipo) {
            'numero' => preg_match('/^-?\d{1,15}([.,]\d{1,6})?$/', $texto) === 1 ? str_replace(',', '.', $texto) : null,
            'email' => filter_var($texto, FILTER_VALIDATE_EMAIL) !== false ? mb_strtolower($texto) : null,
            default => preg_match('/^\+?[\d\s().-]{8,20}$/', $texto) === 1 && strlen((string) preg_replace('/\D/', '', $texto)) >= 8 ? $texto : null,
        };
        if ($limpo === null) {
            throw new InvalidArgumentException(sprintf(gettext('Confira a resposta de: %s'), $titulo));
        }

        return $limpo;
    }

    private static function texto(mixed $valor, int $maximo, bool $varias = false): string
    {
        if (!is_scalar($valor)) {
            return '';
        }
        $valor = str_replace("\r\n", "\n", (string) $valor);
        $valor = $varias ? trim(preg_replace('/\n{3,}/', "\n\n", $valor) ?? '') : trim(preg_replace('/\s+/u', ' ', $valor) ?? '');

        return mb_substr(strip_tags($valor), 0, $maximo);
    }
}
