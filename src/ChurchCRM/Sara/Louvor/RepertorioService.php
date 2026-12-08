<?php

namespace ChurchCRM\Sara\Louvor;

use ChurchCRM\model\ChurchCRM\Event;
use ChurchCRM\model\ChurchCRM\EventQuery;
use ChurchCRM\model\ChurchCRM\ListaDoCulto;
use ChurchCRM\model\ChurchCRM\ListaDoCultoQuery;
use ChurchCRM\model\ChurchCRM\Musica;
use ChurchCRM\model\ChurchCRM\MusicaDoCulto;
use ChurchCRM\model\ChurchCRM\MusicaDoCultoQuery;
use ChurchCRM\model\ChurchCRM\MusicaQuery;
use ChurchCRM\model\ChurchCRM\TomDoMinistro;
use ChurchCRM\model\ChurchCRM\TomDoMinistroQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Volunteer\Service\VolunteerAuthorizationService;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Repertório do louvor: as músicas com a cifra, o tom em que cada ministro canta
 * e a lista de cada culto, montada com quem está escalado para ele.
 */
class RepertorioService
{
    public const DIAS_RECENTES = 90;

    public const MAXIMO_NA_LISTA = 30;

    /** Escalações que ainda valem para o culto. */
    private const STATUS_VALIDOS = ['pending', 'accepted'];

    public static function podeEditar(User $usuario): bool
    {
        if ($usuario->isAdmin()) {
            return true;
        }
        $autorizacao = new VolunteerAuthorizationService();

        return $autorizacao->isGlobalManager($usuario) || $autorizacao->getManagedMinistryIds($usuario) !== [];
    }

    /** Separa as etiquetas digitadas com vírgula, sem repetir. */
    public static function etiquetas(string $texto): string
    {
        $vistas = [];
        foreach (explode(',', $texto) as $etiqueta) {
            $etiqueta = trim((string) preg_replace('/\s+/', ' ', $etiqueta));
            if ($etiqueta !== '') {
                $vistas[mb_strtolower($etiqueta)] = mb_substr($etiqueta, 0, 40);
            }
        }

        return mb_substr(implode(', ', $vistas), 0, 255);
    }

    /** Vazio (o tom original) ou um tom do mesmo modo do original, para a transposição fazer sentido. */
    public static function tomServe(Musica $musica, string $tom): bool
    {
        $original = (string) $musica->getTom();
        if ($tom === '') {
            return true;
        }

        return $original === '' || Cifra::ehMenor($original) === Cifra::ehMenor($tom);
    }

    // ── Músicas ────────────────────────────────────────────────────────────

    /**
     * Músicas da igreja com quando foram tocadas por último e quantas vezes nos últimos 90 dias.
     *
     * @return list<array{musica: Musica, ultimaVez: ?string, vezesRecentes: int}>
     */
    public function musicas(int $igrejaId, string $busca = '', bool $arquivadas = false): array
    {
        $consulta = MusicaQuery::create()->filterByIgrejaId($igrejaId)->filterByAtiva(!$arquivadas)->orderByTitulo();
        $busca = trim($busca);
        if ($busca !== '') {
            $termo = '%' . addcslashes($busca, '%_\\') . '%';
            $consulta->condition('titulo', 'Musica.Titulo LIKE ?', $termo, \PDO::PARAM_STR)
                ->condition('artista', 'Musica.Artista LIKE ?', $termo, \PDO::PARAM_STR)
                ->condition('tags', 'Musica.Tags LIKE ?', $termo, \PDO::PARAM_STR)
                ->where(['titulo', 'artista', 'tags'], Criteria::LOGICAL_OR);
        }
        $musicas = iterator_to_array($consulta->find(), false);
        $uso = $this->uso($igrejaId);

        return array_map(fn (Musica $musica) => [
            'musica' => $musica,
            'ultimaVez' => $uso[(int) $musica->getId()]['ultima'] ?? null,
            'vezesRecentes' => $uso[(int) $musica->getId()]['recentes'] ?? 0,
        ], $musicas);
    }

    /** @return array<int, array{ultima: string, recentes: int}> */
    private function uso(int $igrejaId): array
    {
        $sql = 'SELECT lli.lli_lmu_ID AS musica, MAX(e.event_start) AS ultima,
                       SUM(e.event_start >= ?) AS recentes
                  FROM louvor_lista_item_lli lli
                  JOIN louvor_lista_lls lls ON lls.lls_ID = lli.lli_lls_ID
                  JOIN events_event e ON e.event_id = lls.lls_event_ID
                 WHERE lls.lls_igr_ID = ? AND e.event_start <= ?
                 GROUP BY lli.lli_lmu_ID';
        $agora = new \DateTimeImmutable();
        $comando = Propel::getConnection()->prepare($sql);
        $comando->execute([$agora->modify('-' . self::DIAS_RECENTES . ' days')->format('Y-m-d H:i:s'), $igrejaId, $agora->format('Y-m-d H:i:s')]);
        $uso = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $uso[(int) $linha['musica']] = ['ultima' => (string) $linha['ultima'], 'recentes' => (int) $linha['recentes']];
        }

        return $uso;
    }

    public function musica(int $igrejaId, int $id): ?Musica
    {
        return MusicaQuery::create()->filterByIgrejaId($igrejaId)->findOneById($id);
    }

    /**
     * @param array<string, mixed> $dados
     *
     * @return array{musica: ?Musica, erros: list<string>}
     */
    public function salvarMusica(int $igrejaId, ?Musica $musica, array $dados): array
    {
        $titulo = mb_substr(trim((string) ($dados['titulo'] ?? '')), 0, 150);
        $tomDigitado = trim((string) ($dados['tom'] ?? ''));
        $tom = Cifra::normalizarTom($tomDigitado);
        $bpm = trim((string) ($dados['bpm'] ?? ''));
        $link = trim((string) ($dados['link'] ?? ''));
        $erros = [];
        if ($titulo === '') {
            $erros[] = gettext('Informe o título da música.');
        }
        if ($tomDigitado !== '' && $tom === '') {
            $erros[] = gettext('Tom inválido. Use, por exemplo, G, Bb ou F#m.');
        }
        if ($bpm !== '' && (!ctype_digit($bpm) || (int) $bpm < 30 || (int) $bpm > 300)) {
            $erros[] = gettext('O andamento (BPM) deve ficar entre 30 e 300.');
        }
        if ($link !== '' && (filter_var($link, FILTER_VALIDATE_URL) === false || !preg_match('#^https?://#i', $link))) {
            $erros[] = gettext('O link deve começar com http:// ou https://.');
        }
        if ($erros !== []) {
            return ['musica' => null, 'erros' => $erros];
        }

        $agora = new \DateTimeImmutable();
        if ($musica === null) {
            $musica = (new Musica())->setIgrejaId($igrejaId)->setCriadaEm($agora)->setAtiva(true);
        }
        $cifra = str_replace(["\r\n", "\r"], "\n", (string) ($dados['cifra'] ?? ''));
        $musica->setTitulo($titulo)
            ->setArtista(mb_substr(trim((string) ($dados['artista'] ?? '')), 0, 100))
            ->setTom($tom)
            ->setBpm($bpm === '' ? null : (int) $bpm)
            ->setCifra(rtrim($cifra) === '' ? null : rtrim($cifra))
            ->setLink(mb_substr($link, 0, 255))
            ->setTags(self::etiquetas((string) ($dados['tags'] ?? '')))
            ->setAtualizadaEm($agora)
            ->save();

        return ['musica' => $musica, 'erros' => []];
    }

    public function arquivar(Musica $musica, bool $arquivar): void
    {
        $musica->setAtiva(!$arquivar)->setAtualizadaEm(new \DateTimeImmutable())->save();
    }

    // ── Tom de cada ministro ───────────────────────────────────────────────

    /** @return list<array{pessoaId: int, nome: string, tom: string}> */
    public function tonsDosMinistros(Musica $musica): array
    {
        $sql = 'SELECT ltm.ltm_per_ID AS pessoa, ltm.ltm_Tom AS tom, p.per_FirstName AS nome, p.per_LastName AS sobrenome
                  FROM louvor_tom_ltm ltm JOIN person_per p ON p.per_ID = ltm.ltm_per_ID
                 WHERE ltm.ltm_lmu_ID = ? ORDER BY p.per_FirstName, p.per_LastName';
        $comando = Propel::getConnection()->prepare($sql);
        $comando->execute([(int) $musica->getId()]);

        return array_map(fn (array $linha) => [
            'pessoaId' => (int) $linha['pessoa'],
            'nome' => trim($linha['nome'] . ' ' . $linha['sobrenome']),
            'tom' => (string) $linha['tom'],
        ], $comando->fetchAll(\PDO::FETCH_ASSOC));
    }

    public function definirTom(Musica $musica, int $pessoaId, string $tom): bool
    {
        $tom = Cifra::normalizarTom($tom);
        $existente = TomDoMinistroQuery::create()->filterByMusicaId((int) $musica->getId())->findOneByPessoaId($pessoaId);
        if ($tom === '') {
            $existente?->delete();

            return $existente !== null;
        }
        if (!self::tomServe($musica, $tom) || $this->pessoa((int) $musica->getIgrejaId(), $pessoaId) === null) {
            return false;
        }
        ($existente ?? (new TomDoMinistro())->setMusicaId((int) $musica->getId())->setPessoaId($pessoaId))
            ->setTom($tom)
            ->save();

        return true;
    }

    public function tomDoMinistro(int $musicaId, ?int $pessoaId): ?string
    {
        if ($pessoaId === null) {
            return null;
        }
        $tom = TomDoMinistroQuery::create()->filterByMusicaId($musicaId)->findOneByPessoaId($pessoaId);

        return $tom?->getTom();
    }

    /** Pessoa da igreja, com o nome; null se não existe ou é de outra igreja. */
    public function pessoa(int $igrejaId, int $pessoaId): ?string
    {
        $comando = Propel::getConnection()->prepare('SELECT per_FirstName, per_LastName FROM person_per WHERE per_ID = ? AND per_igr_ID = ?');
        $comando->execute([$pessoaId, $igrejaId]);
        $linha = $comando->fetch(\PDO::FETCH_ASSOC);

        return $linha === false ? null : trim($linha['per_FirstName'] . ' ' . $linha['per_LastName']);
    }

    // ── Cultos ─────────────────────────────────────────────────────────────

    /**
     * Cultos (eventos) da igreja de 14 dias atrás a 60 dias à frente, com o tamanho da lista.
     *
     * @return array{proximos: list<array{evento: Event, musicas: int}>, recentes: list<array{evento: Event, musicas: int}>}
     */
    public function cultos(int $igrejaId, ?\DateTimeImmutable $agora = null): array
    {
        $agora ??= new \DateTimeImmutable();
        $eventos = IgrejaContexto::semFiltro(fn () => EventQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByInActive(0)
            ->filterByStart($agora->modify('-14 days')->setTime(0, 0), Criteria::GREATER_EQUAL)
            ->filterByStart($agora->modify('+60 days')->setTime(23, 59, 59), Criteria::LESS_EQUAL)
            ->orderByStart()
            ->find());
        $contagem = $this->contagemPorEvento($igrejaId);
        $hoje = $agora->setTime(0, 0);
        $proximos = [];
        $recentes = [];
        foreach ($eventos as $evento) {
            $item = ['evento' => $evento, 'musicas' => $contagem[(int) $evento->getId()] ?? 0];
            if ($evento->getStart() >= $hoje) {
                $proximos[] = $item;
            } else {
                $recentes[] = $item;
            }
        }

        return ['proximos' => $proximos, 'recentes' => array_reverse($recentes)];
    }

    /** @return array<int, int> */
    private function contagemPorEvento(int $igrejaId): array
    {
        $comando = Propel::getConnection()->prepare('SELECT lls.lls_event_ID AS evento, COUNT(lli.lli_ID) AS total
              FROM louvor_lista_lls lls LEFT JOIN louvor_lista_item_lli lli ON lli.lli_lls_ID = lls.lls_ID
             WHERE lls.lls_igr_ID = ? GROUP BY lls.lls_event_ID');
        $comando->execute([$igrejaId]);
        $contagem = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $contagem[(int) $linha['evento']] = (int) $linha['total'];
        }

        return $contagem;
    }

    public function evento(int $igrejaId, int $eventoId): ?Event
    {
        return IgrejaContexto::semFiltro(fn () => EventQuery::create()->filterByIgrejaId($igrejaId)->filterByInActive(0)->findOneById($eventoId));
    }

    public function lista(Event $evento): ?ListaDoCulto
    {
        return ListaDoCultoQuery::create()->findOneByEventoId((int) $evento->getId());
    }

    private function listaOuNova(Event $evento, int $autor): ListaDoCulto
    {
        $lista = $this->lista($evento);
        if ($lista === null) {
            $lista = (new ListaDoCulto())
                ->setIgrejaId((int) $evento->getIgrejaId())
                ->setEventoId((int) $evento->getId())
                ->setAtualizadaEm(new \DateTimeImmutable())
                ->setAtualizadaPor($autor);
            $lista->save();
        }

        return $lista;
    }

    private function tocar(ListaDoCulto $lista, int $autor): void
    {
        $lista->setAtualizadaEm(new \DateTimeImmutable())->setAtualizadaPor($autor)->save();
    }

    /**
     * Músicas do culto na ordem, com a música, o tom de execução e quem conduz.
     *
     * @return list<array{item: MusicaDoCulto, musica: Musica, tom: string, ministro: ?string}>
     */
    public function itens(?ListaDoCulto $lista): array
    {
        if ($lista === null) {
            return [];
        }
        $itens = MusicaDoCultoQuery::create()->filterByListaId((int) $lista->getId())->orderByOrdem()->orderById()->find();
        $musicas = [];
        foreach (MusicaQuery::create()->filterById(array_map(fn ($item) => (int) $item->getMusicaId(), iterator_to_array($itens, false)))->find() as $musica) {
            $musicas[(int) $musica->getId()] = $musica;
        }
        $nomes = [];
        $resultado = [];
        foreach ($itens as $item) {
            $musica = $musicas[(int) $item->getMusicaId()] ?? null;
            if ($musica === null) {
                continue;
            }
            $ministroId = $item->getMinistroId() === null ? null : (int) $item->getMinistroId();
            if ($ministroId !== null && !array_key_exists($ministroId, $nomes)) {
                $nomes[$ministroId] = $this->pessoa((int) $lista->getIgrejaId(), $ministroId);
            }
            $resultado[] = [
                'item' => $item,
                'musica' => $musica,
                'tom' => (string) ($item->getTom() !== '' ? $item->getTom() : $musica->getTom()),
                'ministro' => $ministroId === null ? null : $nomes[$ministroId],
            ];
        }

        return $resultado;
    }

    /**
     * Acrescenta a música ao fim da lista. Sem tom informado, usa o tom do ministro e,
     * se ele não tiver um, o tom original da música.
     */
    public function adicionar(Event $evento, Musica $musica, ?int $ministroId, string $tom, int $autor): ?string
    {
        if ((int) $musica->getIgrejaId() !== (int) $evento->getIgrejaId() || !$musica->getAtiva()) {
            return gettext('Música não encontrada no repertório desta igreja.');
        }
        if ($ministroId !== null && $this->pessoa((int) $evento->getIgrejaId(), $ministroId) === null) {
            return gettext('Ministro não encontrado nesta igreja.');
        }
        $tom = Cifra::normalizarTom($tom);
        if (!self::tomServe($musica, $tom)) {
            return gettext('Escolha um tom da lista: maior para música em tom maior, menor para música em tom menor.');
        }
        $lista = $this->listaOuNova($evento, $autor);
        $itens = MusicaDoCultoQuery::create()->filterByListaId((int) $lista->getId());
        if ($itens->count() >= self::MAXIMO_NA_LISTA) {
            return gettext('A lista já tem o máximo de músicas.');
        }
        if ($tom === '') {
            $tom = $this->tomDoMinistro((int) $musica->getId(), $ministroId) ?? (string) $musica->getTom();
        }
        $ultima = MusicaDoCultoQuery::create()->filterByListaId((int) $lista->getId())->orderByOrdem(Criteria::DESC)->findOne();
        (new MusicaDoCulto())
            ->setListaId((int) $lista->getId())
            ->setMusicaId((int) $musica->getId())
            ->setOrdem($ultima === null ? 1 : (int) $ultima->getOrdem() + 1)
            ->setTom($tom)
            ->setMinistroId($ministroId)
            ->save();
        $this->tocar($lista, $autor);

        return null;
    }

    public function item(Event $evento, int $itemId): ?MusicaDoCulto
    {
        $lista = $this->lista($evento);

        return $lista === null ? null : MusicaDoCultoQuery::create()->filterByListaId((int) $lista->getId())->findOneById($itemId);
    }

    public function alterarItem(Event $evento, MusicaDoCulto $item, ?int $ministroId, string $tom, string $observacao, int $autor): ?string
    {
        if ($ministroId !== null && $this->pessoa((int) $evento->getIgrejaId(), $ministroId) === null) {
            return gettext('Ministro não encontrado nesta igreja.');
        }
        $tom = Cifra::normalizarTom($tom);
        $musica = MusicaQuery::create()->findOneById((int) $item->getMusicaId());
        if ($musica === null || !self::tomServe($musica, $tom)) {
            return gettext('Escolha um tom da lista: maior para música em tom maior, menor para música em tom menor.');
        }
        $item->setMinistroId($ministroId)->setTom($tom)->setObservacao(mb_substr(trim($observacao), 0, 255))->save();
        $this->tocar($this->listaOuNova($evento, $autor), $autor);

        return null;
    }

    /** Troca a música de lugar com a vizinha de cima (-1) ou de baixo (+1). */
    public function mover(Event $evento, MusicaDoCulto $item, int $direcao, int $autor): void
    {
        $lista = $this->listaOuNova($evento, $autor);
        $itens = iterator_to_array(MusicaDoCultoQuery::create()->filterByListaId((int) $lista->getId())->orderByOrdem()->orderById()->find(), false);
        $posicao = null;
        foreach ($itens as $indice => $outro) {
            if ((int) $outro->getId() === (int) $item->getId()) {
                $posicao = $indice;
            }
        }
        $alvo = $posicao === null ? null : $posicao + ($direcao < 0 ? -1 : 1);
        if ($alvo === null || !isset($itens[$alvo])) {
            return;
        }
        [$itens[$posicao], $itens[$alvo]] = [$itens[$alvo], $itens[$posicao]];
        foreach ($itens as $indice => $outro) {
            $outro->setOrdem($indice + 1)->save();
        }
        $this->tocar($lista, $autor);
    }

    public function remover(Event $evento, MusicaDoCulto $item, int $autor): void
    {
        $item->delete();
        $this->tocar($this->listaOuNova($evento, $autor), $autor);
    }

    public function salvarObservacoes(Event $evento, string $observacoes, int $autor): void
    {
        $observacoes = trim(str_replace(["\r\n", "\r"], "\n", $observacoes));
        $this->listaOuNova($evento, $autor)->setObservacoes($observacoes === '' ? null : mb_substr($observacoes, 0, 5000))->save();
    }

    // ── Escala ─────────────────────────────────────────────────────────────

    /**
     * Quem está escalado para o culto (convite pendente ou aceito), com a posição e o ministério.
     *
     * @return list<array{pessoaId: int, nome: string, posicao: string, ministerio: string, status: string}>
     */
    public function escalados(Event $evento): array
    {
        $sql = 'SELECT a.vasg_per_ID AS pessoa, a.vasg_Status AS status, p.per_FirstName AS nome, p.per_LastName AS sobrenome,
                       pos.vpos_Name AS posicao, m.vmin_Name AS ministerio
                  FROM volunteer_occurrence_vocc o
                  JOIN volunteer_assignment_vasg a ON a.vasg_vocc_ID = o.vocc_ID
                  JOIN volunteer_position_vpos pos ON pos.vpos_ID = a.vasg_vpos_ID
                  JOIN volunteer_ministry_vmin m ON m.vmin_ID = pos.vpos_vmin_ID
                  JOIN person_per p ON p.per_ID = a.vasg_per_ID
                 WHERE o.vocc_event_id = ? AND o.vocc_Status = ? AND a.vasg_Status IN (?, ?) AND m.vmin_igr_ID = ?
                 ORDER BY m.vmin_Name, pos.vpos_Order, pos.vpos_Name, p.per_FirstName';
        $comando = Propel::getConnection()->prepare($sql);
        $comando->execute([(int) $evento->getId(), 'scheduled', ...self::STATUS_VALIDOS, (int) $evento->getIgrejaId()]);

        return array_map(fn (array $linha) => [
            'pessoaId' => (int) $linha['pessoa'],
            'nome' => trim($linha['nome'] . ' ' . $linha['sobrenome']),
            'posicao' => (string) $linha['posicao'],
            'ministerio' => (string) $linha['ministerio'],
            'status' => (string) $linha['status'],
        ], $comando->fetchAll(\PDO::FETCH_ASSOC));
    }

    /** O escalado vê a lista do culto em que está escalado. */
    public function estaEscalado(Event $evento, int $pessoaId): bool
    {
        foreach ($this->escalados($evento) as $escalado) {
            if ($escalado['pessoaId'] === $pessoaId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Pessoas que podem conduzir: os escalados do culto primeiro, depois os voluntários da igreja.
     *
     * @return array<int, string>
     */
    public function ministrosSugeridos(Event $evento): array
    {
        $ministros = [];
        foreach ($this->escalados($evento) as $escalado) {
            $ministros[$escalado['pessoaId']] = $escalado['nome'];
        }

        return $ministros + $this->ministrosDaIgreja((int) $evento->getIgrejaId());
    }

    /**
     * Quem já tem tom salvo em alguma música ou já foi escalado em algum ministério da igreja.
     *
     * @return array<int, string>
     */
    public function ministrosDaIgreja(int $igrejaId): array
    {
        $comando = Propel::getConnection()->prepare('SELECT p.per_ID, p.per_FirstName, p.per_LastName FROM person_per p
             WHERE p.per_igr_ID = ? AND (
                   p.per_ID IN (SELECT ltm.ltm_per_ID FROM louvor_tom_ltm ltm JOIN louvor_musica_lmu lmu ON lmu.lmu_ID = ltm.ltm_lmu_ID WHERE lmu.lmu_igr_ID = ?)
                OR p.per_ID IN (SELECT a.vasg_per_ID FROM volunteer_assignment_vasg a
                                  JOIN volunteer_position_vpos pos ON pos.vpos_ID = a.vasg_vpos_ID
                                  JOIN volunteer_ministry_vmin m ON m.vmin_ID = pos.vpos_vmin_ID WHERE m.vmin_igr_ID = ?))
             ORDER BY p.per_FirstName, p.per_LastName');
        $comando->execute([$igrejaId, $igrejaId, $igrejaId]);
        $ministros = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $ministros[(int) $linha['per_ID']] = trim($linha['per_FirstName'] . ' ' . $linha['per_LastName']);
        }

        return $ministros;
    }
}
