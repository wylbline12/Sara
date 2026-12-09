<?php

namespace ChurchCRM\Sara\Oracao;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Intercessor;
use ChurchCRM\model\ChurchCRM\IntercessorQuery;
use ChurchCRM\model\ChurchCRM\PedidoDeOracao;
use ChurchCRM\model\ChurchCRM\PedidoDeOracaoQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\Sara\Aplicativo\NotificacoesPush;
use ChurchCRM\Utils\LoggerUtils;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Pedidos de oração: quem pede escolhe se a equipe de intercessão vê o pedido ou só o cuidado
 * pastoral, e se a equipe vê o seu nome. A equipe marca quando orou; quem pediu conta como Deus
 * respondeu.
 */
class OracaoService
{
    public const EQUIPE = 'equipe';
    public const PASTORAL = 'pastoral';

    public const ABERTO = 'aberto';
    public const RESPONDIDO = 'respondido';
    public const ENCERRADO = 'encerrado';

    public const PAINEL = 'painel';
    public const PORTAL = 'portal';

    /** Por quantos dias a equipe ora por um pedido antes de ele precisar ser renovado. */
    public const VALIDADE_DIAS = 30;

    public const TEXTO_MINIMO = 5;
    public const TEXTO_MAXIMO = 2000;

    public static function podeCuidar(User $usuario): bool
    {
        return $usuario->isAdmin() || $usuario->isPastoralEnabled();
    }

    /** @return array<string, string> */
    public static function categorias(): array
    {
        return [
            'saude' => gettext('Saúde'),
            'familia' => gettext('Família'),
            'financas' => gettext('Finanças'),
            'trabalho' => gettext('Trabalho e estudos'),
            'espiritual' => gettext('Vida espiritual'),
            'luto' => gettext('Luto'),
            'gratidao' => gettext('Gratidão'),
            'outro' => gettext('Outro'),
        ];
    }

    public static function eIntercessor(int $igrejaId, int $pessoaId): bool
    {
        return $pessoaId > 0 && IntercessorQuery::create()->filterByIgrejaId($igrejaId)->filterByPessoaId($pessoaId)->exists();
    }

    // ------------------------------------------------------------- registrar

    /**
     * Registra um pedido. No portal a pessoa é sempre quem está entrando; no painel pode ser
     * alguém cadastrado ou só um nome (quem pediu por telefone, na saída do culto).
     *
     * @param array<string, mixed> $dados
     *
     * @return array{pedido: ?PedidoDeOracao, erros: array<string, string>}
     */
    public function registrar(int $igrejaId, array $dados, string $origem, ?int $autor, ?int $pessoaFixa = null): array
    {
        $pessoa = $pessoaFixa ?? max(0, (int) ($dados['pessoa'] ?? 0));
        $nome = mb_substr(trim((string) ($dados['nome'] ?? '')), 0, 100);
        $texto = trim(str_replace("\r\n", "\n", (string) ($dados['texto'] ?? '')));
        $categoria = (string) ($dados['categoria'] ?? '');
        $privacidade = ($dados['privacidade'] ?? '') === self::PASTORAL ? self::PASTORAL : self::EQUIPE;
        $erros = [];
        if ($pessoa > 0) {
            $nomeCadastrado = $this->nomes($igrejaId, [$pessoa])[$pessoa] ?? null;
            if ($nomeCadastrado === null) {
                $erros['pessoa'] = gettext('Pessoa não encontrada nesta igreja.');
            }
            $nome = '';
        } elseif ($nome === '') {
            $erros['pessoa'] = gettext('Diga quem está pedindo: escolha a pessoa ou escreva o nome.');
        }
        if (mb_strlen($texto) < self::TEXTO_MINIMO) {
            $erros['texto'] = gettext('Conte pelo que orar.');
        } elseif (mb_strlen($texto) > self::TEXTO_MAXIMO) {
            $erros['texto'] = sprintf(gettext('O pedido pode ter até %d caracteres.'), self::TEXTO_MAXIMO);
        }
        if (!array_key_exists($categoria, self::categorias())) {
            $categoria = 'outro';
        }
        if ($erros !== []) {
            return ['pedido' => null, 'erros' => $erros];
        }
        $agora = new \DateTimeImmutable();
        $pedido = (new PedidoDeOracao())
            ->setIgrejaId($igrejaId)
            ->setPessoaId($pessoa > 0 ? $pessoa : null)
            ->setNome($nome)
            ->setContato(mb_substr(trim((string) ($dados['contato'] ?? '')), 0, 100))
            ->setCategoria($categoria)
            ->setTexto($texto)
            ->setPrivacidade($privacidade)
            ->setAnonimo(($dados['anonimo'] ?? '') === '1')
            ->setStatus(self::ABERTO)
            ->setOrigem($origem === self::PORTAL ? self::PORTAL : self::PAINEL)
            ->setValidoAte($agora->modify('+' . self::VALIDADE_DIAS . ' days'))
            ->setCriadoPor($autor)
            ->setCriadoEm($agora)
            ->setAtualizadoEm($agora);
        $pedido->save();
        if ($privacidade === self::EQUIPE) {
            $this->avisarEquipe($pedido);
        }

        return ['pedido' => $pedido, 'erros' => []];
    }

    /**
     * Avisa a equipe de intercessão pelo celular de que chegou um pedido. O aviso não leva o texto
     * nem o nome: só a categoria; o pedido se lê no portal.
     */
    private function avisarEquipe(PedidoDeOracao $pedido): void
    {
        try {
            $push = new NotificacoesPush();
            $categoria = self::categorias()[(string) $pedido->getCategoria()] ?? '';
            foreach (IntercessorQuery::create()->filterByIgrejaId((int) $pedido->getIgrejaId())->find() as $intercessor) {
                if ((int) $intercessor->getPessoaId() === (int) $pedido->getPessoaId()) {
                    continue;
                }
                $push->enviar((int) $intercessor->getPessoaId(), gettext('Novo pedido de oração'), $categoria, SystemURLs::getURL() . '/portal/oracao', 'oracao-' . (int) $pedido->getId());
            }
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->warning('Aviso de pedido de oração não enviado: ' . $erro->getMessage());
        }
    }

    // ------------------------------------------------------------- consultar

    public function pedido(int $igrejaId, int $id): ?PedidoDeOracao
    {
        return PedidoDeOracaoQuery::create()->filterByIgrejaId($igrejaId)->findPk($id);
    }

    /**
     * Pedidos para o cuidado pastoral, com o nome de quem pediu e quantas vezes a equipe orou.
     *
     * @return list<array{pedido: PedidoDeOracao, nome: string, oracoes: int}>
     */
    public function pedidos(int $igrejaId, string $situacao = self::ABERTO, string $categoria = '', string $privacidade = '', string $busca = ''): array
    {
        $consulta = PedidoDeOracaoQuery::create()->filterByIgrejaId($igrejaId);
        if (in_array($situacao, [self::ABERTO, self::RESPONDIDO, self::ENCERRADO], true)) {
            $consulta->filterByStatus($situacao);
        }
        if (array_key_exists($categoria, self::categorias())) {
            $consulta->filterByCategoria($categoria);
        }
        if (in_array($privacidade, [self::EQUIPE, self::PASTORAL], true)) {
            $consulta->filterByPrivacidade($privacidade);
        }
        $pedidos = iterator_to_array($consulta->orderByCriadoEm(Criteria::DESC)->limit(300)->find());

        return $this->comNomes($igrejaId, $pedidos, true, $busca);
    }

    /**
     * Os pedidos pelos quais a equipe está orando: abertos, visíveis para a equipe e no prazo.
     * Quem pediu anonimamente aparece sem nome.
     *
     * @return list<array{pedido: PedidoDeOracao, nome: string, oracoes: int, oreiHoje: bool}>
     */
    public function paraAEquipe(int $igrejaId, int $intercessorId): array
    {
        $pedidos = iterator_to_array(PedidoDeOracaoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByStatus(self::ABERTO)
            ->filterByPrivacidade(self::EQUIPE)
            ->filterByValidoAte(new \DateTimeImmutable('today'), Criteria::GREATER_EQUAL)
            ->orderByCriadoEm(Criteria::DESC)
            ->limit(200)
            ->find());
        $lista = $this->comNomes($igrejaId, $pedidos, false);
        $oreiHoje = $this->oreiHoje(array_map(fn (array $l): int => (int) $l['pedido']->getId(), $lista), $intercessorId);
        foreach ($lista as &$linha) {
            $linha['oreiHoje'] = isset($oreiHoje[(int) $linha['pedido']->getId()]);
        }

        return $lista;
    }

    /** @return list<array{pedido: PedidoDeOracao, nome: string, oracoes: int}> */
    public function daPessoa(int $igrejaId, int $pessoaId): array
    {
        $pedidos = iterator_to_array(PedidoDeOracaoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByPessoaId($pessoaId)
            ->orderByCriadoEm(Criteria::DESC)
            ->limit(50)
            ->find());

        return $this->comNomes($igrejaId, $pedidos, true);
    }

    /** Quantos pedidos da equipe a pessoa ainda não marcou hoje; vira o selo no portal. */
    public function pendentesHoje(int $igrejaId, int $intercessorId): int
    {
        return count(array_filter($this->paraAEquipe($igrejaId, $intercessorId), fn (array $l): bool => !$l['oreiHoje']));
    }

    /**
     * @return array{abertos: int, sigilosos: int, respondidos: int, intercessores: int, oracoes: int}
     */
    public function resumo(int $igrejaId): array
    {
        $conexao = Propel::getConnection();
        $comando = $conexao->prepare(
            "SELECT
                SUM(ora_Status = 'aberto') abertos,
                SUM(ora_Status = 'aberto' AND ora_Privacidade = 'pastoral') sigilosos,
                SUM(ora_Status = 'respondido' AND ora_EncerradoEm >= DATE_SUB(NOW(), INTERVAL 90 DAY)) respondidos
             FROM pedido_ora WHERE ora_igr_ID = ?"
        );
        $comando->execute([$igrejaId]);
        $linha = $comando->fetch(\PDO::FETCH_ASSOC) ?: [];
        $oracoes = $conexao->prepare('SELECT COUNT(*) FROM oracao_orr JOIN pedido_ora ON ora_ID = orr_ora_ID WHERE ora_igr_ID = ? AND orr_Dia >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)');
        $oracoes->execute([$igrejaId]);

        return [
            'abertos' => (int) ($linha['abertos'] ?? 0),
            'sigilosos' => (int) ($linha['sigilosos'] ?? 0),
            'respondidos' => (int) ($linha['respondidos'] ?? 0),
            'intercessores' => IntercessorQuery::create()->filterByIgrejaId($igrejaId)->count(),
            'oracoes' => (int) $oracoes->fetchColumn(),
        ];
    }

    /**
     * Quem da equipe orou pelo pedido e quantas vezes.
     *
     * @return list<array{nome: string, vezes: int, ultima: string}>
     */
    public function quemOrou(PedidoDeOracao $pedido): array
    {
        $comando = Propel::getConnection()->prepare('SELECT orr_per_ID, COUNT(*) vezes, MAX(orr_Dia) ultima FROM oracao_orr WHERE orr_ora_ID = ? GROUP BY orr_per_ID ORDER BY ultima DESC');
        $comando->execute([(int) $pedido->getId()]);
        $linhas = $comando->fetchAll(\PDO::FETCH_ASSOC);
        $nomes = $this->nomes((int) $pedido->getIgrejaId(), array_map(fn (array $l): int => (int) $l['orr_per_ID'], $linhas));
        $lista = [];
        foreach ($linhas as $linha) {
            $lista[] = [
                'nome' => $nomes[(int) $linha['orr_per_ID']] ?? gettext('Pessoa removida'),
                'vezes' => (int) $linha['vezes'],
                'ultima' => (new \DateTimeImmutable($linha['ultima']))->format('d/m/Y'),
            ];
        }

        return $lista;
    }

    // --------------------------------------------------------------- mudar

    public function orar(PedidoDeOracao $pedido, int $pessoaId): void
    {
        Propel::getConnection()
            ->prepare('INSERT IGNORE INTO oracao_orr (orr_ora_ID, orr_per_ID, orr_Dia) VALUES (?, ?, ?)')
            ->execute([(int) $pedido->getId(), $pessoaId, self::hoje()]);
    }

    /** Pedido respondido: o testemunho fica guardado e a equipe para de orar por ele. */
    public function responder(PedidoDeOracao $pedido, string $testemunho): void
    {
        $pedido->setStatus(self::RESPONDIDO)
            ->setTestemunho(mb_substr(trim($testemunho), 0, 1000))
            ->setEncerradoEm(new \DateTimeImmutable())
            ->setAtualizadoEm(new \DateTimeImmutable())
            ->save();
    }

    public function encerrar(PedidoDeOracao $pedido): void
    {
        $pedido->setStatus(self::ENCERRADO)->setEncerradoEm(new \DateTimeImmutable())->setAtualizadoEm(new \DateTimeImmutable())->save();
    }

    /** Reabre ou renova: a equipe volta a orar por mais um prazo inteiro. */
    public function renovar(PedidoDeOracao $pedido): void
    {
        $pedido->setStatus(self::ABERTO)
            ->setEncerradoEm(null)
            ->setValidoAte(new \DateTimeImmutable('+' . self::VALIDADE_DIAS . ' days'))
            ->setAtualizadoEm(new \DateTimeImmutable())
            ->save();
    }

    public function mudarPrivacidade(PedidoDeOracao $pedido, string $privacidade, bool $anonimo): void
    {
        $pedido->setPrivacidade($privacidade === self::PASTORAL ? self::PASTORAL : self::EQUIPE)
            ->setAnonimo($anonimo)
            ->setAtualizadoEm(new \DateTimeImmutable())
            ->save();
    }

    // ----------------------------------------------------- equipe de intercessão

    /** @return list<array{intercessor: Intercessor, nome: string, oracoes: int}> */
    public function intercessores(int $igrejaId): array
    {
        $intercessores = iterator_to_array(IntercessorQuery::create()->filterByIgrejaId($igrejaId)->find());
        $nomes = $this->nomes($igrejaId, array_map(fn (Intercessor $i): int => (int) $i->getPessoaId(), $intercessores));
        $comando = Propel::getConnection()->prepare('SELECT orr_per_ID, COUNT(*) n FROM oracao_orr JOIN pedido_ora ON ora_ID = orr_ora_ID WHERE ora_igr_ID = ? AND orr_Dia >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY orr_per_ID');
        $comando->execute([$igrejaId]);
        $oracoes = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $oracoes[(int) $linha['orr_per_ID']] = (int) $linha['n'];
        }
        $lista = [];
        foreach ($intercessores as $intercessor) {
            $id = (int) $intercessor->getPessoaId();
            $lista[] = ['intercessor' => $intercessor, 'nome' => $nomes[$id] ?? gettext('Pessoa removida'), 'oracoes' => $oracoes[$id] ?? 0];
        }
        usort($lista, fn (array $a, array $b): int => strcoll($a['nome'], $b['nome']));

        return $lista;
    }

    public function adicionarIntercessor(int $igrejaId, int $pessoaId): ?string
    {
        if ($pessoaId <= 0 || !isset($this->nomes($igrejaId, [$pessoaId])[$pessoaId])) {
            return gettext('Escolha uma pessoa desta igreja.');
        }
        if (self::eIntercessor($igrejaId, $pessoaId)) {
            return gettext('Essa pessoa já está na equipe.');
        }
        (new Intercessor())->setIgrejaId($igrejaId)->setPessoaId($pessoaId)->setDesde(new \DateTimeImmutable('today'))->save();

        return null;
    }

    public function removerIntercessor(int $igrejaId, int $id): void
    {
        IntercessorQuery::create()->filterByIgrejaId($igrejaId)->filterById($id)->delete();
    }

    // ---------------------------------------------------------------- apoio

    /**
     * @param list<PedidoDeOracao> $pedidos
     *
     * @return list<array{pedido: PedidoDeOracao, nome: string, oracoes: int}>
     */
    private function comNomes(int $igrejaId, array $pedidos, bool $revelar, string $busca = ''): array
    {
        $nomes = $this->nomes($igrejaId, array_map(fn (PedidoDeOracao $p): int => (int) $p->getPessoaId(), $pedidos));
        $oracoes = $this->contarOracoes(array_map(fn (PedidoDeOracao $p): int => (int) $p->getId(), $pedidos));
        $termo = self::semAcento($busca);
        $lista = [];
        foreach ($pedidos as $pedido) {
            $nome = $pedido->getPessoaId() !== null ? ($nomes[(int) $pedido->getPessoaId()] ?? gettext('Pessoa removida')) : (string) $pedido->getNome();
            if ($termo !== '' && !str_contains(self::semAcento($nome . ' ' . $pedido->getTexto()), $termo)) {
                continue;
            }
            $lista[] = [
                'pedido' => $pedido,
                'nome' => !$revelar && $pedido->getAnonimo() ? gettext('Anônimo') : $nome,
                'oracoes' => $oracoes[(int) $pedido->getId()] ?? 0,
            ];
        }

        return $lista;
    }

    /** @param list<int> $pedidos @return array<int, int> */
    private function contarOracoes(array $pedidos): array
    {
        if ($pedidos === []) {
            return [];
        }
        $comando = Propel::getConnection()->prepare('SELECT orr_ora_ID, COUNT(*) n FROM oracao_orr WHERE orr_ora_ID IN (' . implode(',', array_fill(0, count($pedidos), '?')) . ') GROUP BY orr_ora_ID');
        $comando->execute($pedidos);
        $contagem = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $contagem[(int) $linha['orr_ora_ID']] = (int) $linha['n'];
        }

        return $contagem;
    }

    /** @param list<int> $pedidos @return array<int, true> */
    private function oreiHoje(array $pedidos, int $pessoaId): array
    {
        if ($pedidos === []) {
            return [];
        }
        $comando = Propel::getConnection()->prepare('SELECT orr_ora_ID FROM oracao_orr WHERE orr_per_ID = ? AND orr_Dia = ? AND orr_ora_ID IN (' . implode(',', array_fill(0, count($pedidos), '?')) . ')');
        $comando->execute([$pessoaId, self::hoje(), ...$pedidos]);

        return array_fill_keys(array_map('intval', $comando->fetchAll(\PDO::FETCH_COLUMN)), true);
    }

    /** @param list<int> $ids @return array<int, string> */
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

    /** O dia de hoje no fuso da igreja, não no do banco. */
    private static function hoje(): string
    {
        return (new \DateTimeImmutable('today'))->format('Y-m-d');
    }

    private static function semAcento(string $texto): string
    {
        $texto = mb_strtolower(trim($texto));
        $sem = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);

        return $sem === false ? $texto : $sem;
    }
}
