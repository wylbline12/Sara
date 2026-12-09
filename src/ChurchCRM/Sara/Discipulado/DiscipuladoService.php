<?php

namespace ChurchCRM\Sara\Discipulado;

use ChurchCRM\model\ChurchCRM\Caminhada;
use ChurchCRM\model\ChurchCRM\CaminhadaQuery;
use ChurchCRM\dto\ChurchMetaData;
use ChurchCRM\model\ChurchCRM\Etapa;
use ChurchCRM\model\ChurchCRM\EtapaQuery;
use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\model\ChurchCRM\Passo;
use ChurchCRM\model\ChurchCRM\PassoQuery;
use ChurchCRM\model\ChurchCRM\Trilha;
use ChurchCRM\model\ChurchCRM\TrilhaQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Utils\DateTimeUtils;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Trilhas de discipulado: as trilhas e suas etapas, a caminhada de cada pessoa com o seu mentor,
 * as etapas concluídas e o certificado de quem terminou.
 */
class DiscipuladoService
{
    public const ANDAMENTO = 'andamento';
    public const PAUSADA = 'pausada';
    public const CONCLUIDA = 'concluida';
    public const DESISTIU = 'desistiu';

    public const STATUS = [self::ANDAMENTO, self::PAUSADA, self::CONCLUIDA, self::DESISTIU];

    public const MAX_ETAPAS = 30;

    /** Letras e números que não se confundem ao ler um certificado impresso. */
    private const ALFABETO_CODIGO = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function podeGerenciar(User $usuario): bool
    {
        return $usuario->isAdmin() || $usuario->isEditRecordsEnabled();
    }

    /** Quem acompanha alguém numa trilha desta igreja vê os seus discípulos, mesmo sem outro acesso. */
    public static function eMentor(int $igrejaId, int $pessoaId): bool
    {
        return $pessoaId > 0 && CaminhadaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByMentorId($pessoaId)
            ->filterByStatus([self::ANDAMENTO, self::PAUSADA], Criteria::IN)
            ->exists();
    }

    /** Se a pessoa percorre ou já concluiu alguma trilha (desistências não contam). */
    public static function temCaminhada(int $igrejaId, int $pessoaId): bool
    {
        return CaminhadaQuery::create()->filterByIgrejaId($igrejaId)->filterByPessoaId($pessoaId)->filterByStatus(self::DESISTIU, Criteria::NOT_EQUAL)->exists();
    }

    public static function mentorNaIgrejaAtiva(int $pessoaId): bool
    {
        $ativa = IgrejaContexto::ativaId();

        return $ativa !== IgrejaContexto::TODAS && self::eMentor($ativa ?? IgrejaContexto::SEDE, $pessoaId);
    }

    public static function dia(string $data): ?\DateTimeImmutable
    {
        $iso = DateTimeUtils::parseIsoDate(trim($data), 2000);

        return $iso === '' ? null : new \DateTimeImmutable($iso);
    }

    // ---------------------------------------------------------------- trilhas

    /**
     * Trilhas da igreja com quantas pessoas estão em cada situação.
     *
     * @return list<array{trilha: Trilha, etapas: int, andamento: int, pausada: int, concluida: int}>
     */
    public function trilhas(int $igrejaId, bool $arquivadas = false): array
    {
        $trilhas = TrilhaQuery::create()->filterByIgrejaId($igrejaId)->filterByAtiva(!$arquivadas)->orderByNome()->find();
        $ids = array_map(fn (Trilha $t): int => (int) $t->getId(), iterator_to_array($trilhas));
        $contagem = [];
        $etapas = [];
        if ($ids !== []) {
            $marcas = implode(',', array_fill(0, count($ids), '?'));
            $comando = Propel::getConnection()->prepare("SELECT cam_tri_ID, cam_Status, COUNT(*) n FROM caminhada_cam WHERE cam_tri_ID IN ($marcas) GROUP BY cam_tri_ID, cam_Status");
            $comando->execute($ids);
            foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
                $contagem[(int) $linha['cam_tri_ID']][$linha['cam_Status']] = (int) $linha['n'];
            }
            $comando = Propel::getConnection()->prepare("SELECT eta_tri_ID, COUNT(*) n FROM etapa_eta WHERE eta_Ativa = 1 AND eta_tri_ID IN ($marcas) GROUP BY eta_tri_ID");
            $comando->execute($ids);
            foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
                $etapas[(int) $linha['eta_tri_ID']] = (int) $linha['n'];
            }
        }
        $lista = [];
        foreach ($trilhas as $trilha) {
            $id = (int) $trilha->getId();
            $lista[] = [
                'trilha' => $trilha,
                'etapas' => $etapas[$id] ?? 0,
                'andamento' => $contagem[$id][self::ANDAMENTO] ?? 0,
                'pausada' => $contagem[$id][self::PAUSADA] ?? 0,
                'concluida' => $contagem[$id][self::CONCLUIDA] ?? 0,
            ];
        }

        return $lista;
    }

    public function trilha(int $igrejaId, int $id): ?Trilha
    {
        return TrilhaQuery::create()->filterByIgrejaId($igrejaId)->findPk($id);
    }

    /** @return list<Etapa> */
    public function etapas(Trilha $trilha, bool $tambemRetiradas = false): array
    {
        $consulta = EtapaQuery::create()->filterByTrilhaId((int) $trilha->getId());
        if (!$tambemRetiradas) {
            $consulta->filterByAtiva(true);
        }

        return iterator_to_array($consulta->orderByAtiva(Criteria::DESC)->orderByOrdem()->orderById()->find());
    }

    /**
     * Cria ou altera uma trilha com as suas etapas, na ordem em que vieram. Uma etapa que saiu da
     * lista é apagada; se alguém já a concluiu, ela só deixa de valer, para não sumir do histórico.
     *
     * @param array<string, mixed> $dados
     *
     * @return array{trilha: ?Trilha, erros: array<string, string>}
     */
    public function salvarTrilha(int $igrejaId, ?Trilha $trilha, array $dados): array
    {
        $nome = mb_substr(trim((string) ($dados['nome'] ?? '')), 0, 100);
        $descricao = mb_substr(trim((string) ($dados['descricao'] ?? '')), 0, 500);
        $texto = mb_substr(trim((string) ($dados['texto_certificado'] ?? '')), 0, 300);
        $etapas = self::etapasDoFormulario($dados);
        $erros = [];
        if ($nome === '') {
            $erros['nome'] = gettext('Dê um nome à trilha.');
        } elseif (TrilhaQuery::create()->filterByIgrejaId($igrejaId)->filterByNome($nome)->_if($trilha !== null)->filterById((int) $trilha?->getId(), Criteria::NOT_EQUAL)->_endif()->exists()) {
            $erros['nome'] = gettext('Já existe uma trilha com esse nome.');
        }
        if ($etapas === []) {
            $erros['etapas'] = gettext('A trilha precisa de pelo menos uma etapa.');
        } elseif (count($etapas) > self::MAX_ETAPAS) {
            $erros['etapas'] = sprintf(gettext('Uma trilha tem no máximo %d etapas.'), self::MAX_ETAPAS);
        }
        if ($erros !== []) {
            return ['trilha' => null, 'erros' => $erros];
        }

        $conexao = Propel::getConnection();
        $conexao->beginTransaction();
        try {
            $agora = new \DateTimeImmutable();
            $trilha ??= (new Trilha())->setIgrejaId($igrejaId)->setAtiva(true)->setCriadaEm($agora);
            $trilha->setNome($nome)
                ->setDescricao($descricao)
                ->setCertificado(($dados['certificado'] ?? '') === '1')
                ->setTextoCertificado($texto)
                ->setAtualizadaEm($agora)
                ->save();
            $existentes = [];
            foreach ($this->etapas($trilha, true) as $etapa) {
                $existentes[(int) $etapa->getId()] = $etapa;
            }
            $mantidas = [];
            foreach ($etapas as $ordem => ['id' => $id, 'nome' => $nomeEtapa, 'descricao' => $descricaoEtapa]) {
                $etapa = $existentes[$id] ?? (new Etapa())->setTrilhaId((int) $trilha->getId());
                $etapa->setOrdem($ordem + 1)->setNome($nomeEtapa)->setDescricao($descricaoEtapa)->setAtiva(true)->save();
                $mantidas[(int) $etapa->getId()] = true;
            }
            foreach ($existentes as $id => $etapa) {
                if (isset($mantidas[$id])) {
                    continue;
                }
                if (PassoQuery::create()->filterByEtapaId($id)->exists()) {
                    $etapa->setAtiva(false)->save();
                } else {
                    $etapa->delete();
                }
            }
            $conexao->commit();
        } catch (\Throwable $erro) {
            $conexao->rollBack();

            throw $erro;
        }

        return ['trilha' => $trilha, 'erros' => []];
    }

    /**
     * As etapas como vieram do formulário (listas paralelas etapa_id, etapa_nome, etapa_descricao),
     * sem as linhas deixadas em branco.
     *
     * @param array<string, mixed> $dados
     *
     * @return list<array{id: int, nome: string, descricao: string}>
     */
    public static function etapasDoFormulario(array $dados): array
    {
        $ids = (array) ($dados['etapa_id'] ?? []);
        $descricoes = (array) ($dados['etapa_descricao'] ?? []);
        $etapas = [];
        $vistos = [];
        foreach ((array) ($dados['etapa_nome'] ?? []) as $i => $nome) {
            $nome = mb_substr(trim((string) $nome), 0, 100);
            if ($nome === '') {
                continue;
            }
            $id = max(0, (int) ($ids[$i] ?? 0));
            if ($id > 0 && isset($vistos[$id])) {
                $id = 0;
            }
            $vistos[$id] = true;
            $etapas[] = ['id' => $id, 'nome' => $nome, 'descricao' => mb_substr(trim((string) ($descricoes[$i] ?? '')), 0, 500)];
        }

        return $etapas;
    }

    public function arquivar(Trilha $trilha, bool $arquivar): void
    {
        $trilha->setAtiva(!$arquivar)->setAtualizadaEm(new \DateTimeImmutable())->save();
    }

    // ------------------------------------------------------------- caminhadas

    /**
     * Quem percorre a trilha, com o progresso de cada um. Sem filtro, mostra quem está andando ou
     * pausado.
     *
     * @return list<array{caminhada: Caminhada, pessoa: string, mentor: ?string, progresso: Progresso, proxima: ?string}>
     */
    public function caminhadas(Trilha $trilha, string $situacao = '', string $busca = ''): array
    {
        $consulta = CaminhadaQuery::create()->filterByTrilhaId((int) $trilha->getId());
        if (in_array($situacao, self::STATUS, true)) {
            $consulta->filterByStatus($situacao);
        } else {
            $consulta->filterByStatus([self::ANDAMENTO, self::PAUSADA], Criteria::IN);
        }
        $caminhadas = iterator_to_array($consulta->orderByInicio()->find());
        $igrejaId = (int) $trilha->getIgrejaId();
        $nomes = $this->nomes($igrejaId, array_merge(
            array_map(fn (Caminhada $c): int => (int) $c->getPessoaId(), $caminhadas),
            array_map(fn (Caminhada $c): int => (int) $c->getMentorId(), $caminhadas),
        ));
        $etapas = $this->etapas($trilha);
        $nomesDasEtapas = [];
        foreach ($etapas as $etapa) {
            $nomesDasEtapas[(int) $etapa->getId()] = (string) $etapa->getNome();
        }
        $passos = $this->passosDe(array_map(fn (Caminhada $c): int => (int) $c->getId(), $caminhadas));
        $termo = self::semAcento($busca);
        $lista = [];
        foreach ($caminhadas as $caminhada) {
            $pessoa = $nomes[(int) $caminhada->getPessoaId()] ?? gettext('Pessoa removida');
            if ($termo !== '' && !str_contains(self::semAcento($pessoa), $termo)) {
                continue;
            }
            $progresso = new Progresso(array_keys($nomesDasEtapas), $passos[(int) $caminhada->getId()] ?? []);
            $proxima = $progresso->proxima();
            $lista[] = [
                'caminhada' => $caminhada,
                'pessoa' => $pessoa,
                'mentor' => $caminhada->getMentorId() !== null ? ($nomes[(int) $caminhada->getMentorId()] ?? null) : null,
                'progresso' => $progresso,
                'proxima' => $proxima !== null ? $nomesDasEtapas[$proxima] : null,
            ];
        }
        usort($lista, fn (array $a, array $b): int => strcoll(self::semAcento($a['pessoa']), self::semAcento($b['pessoa'])));

        return $lista;
    }

    /**
     * Quantas pessoas em andamento já passaram por cada etapa: mostra onde a trilha emperra.
     *
     * @return array<int, int> por id de etapa
     */
    public function funil(Trilha $trilha): array
    {
        $comando = Propel::getConnection()->prepare(
            'SELECT pas_eta_ID, COUNT(*) n FROM passo_pas JOIN caminhada_cam ON cam_ID = pas_cam_ID
             WHERE cam_tri_ID = ? AND cam_Status IN (?, ?) GROUP BY pas_eta_ID'
        );
        $comando->execute([(int) $trilha->getId(), self::ANDAMENTO, self::PAUSADA]);
        $funil = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $funil[(int) $linha['pas_eta_ID']] = (int) $linha['n'];
        }

        return $funil;
    }

    /** Quantas pessoas estão andando ou pausadas na trilha. */
    public function caminhando(Trilha $trilha): int
    {
        return CaminhadaQuery::create()->filterByTrilhaId((int) $trilha->getId())->filterByStatus([self::ANDAMENTO, self::PAUSADA], Criteria::IN)->count();
    }

    public function caminhada(int $igrejaId, int $id): ?Caminhada
    {
        return CaminhadaQuery::create()->filterByIgrejaId($igrejaId)->findPk($id);
    }

    /** @return list<Passo> */
    public function passos(Caminhada $caminhada): array
    {
        return iterator_to_array(PassoQuery::create()->filterByCaminhadaId((int) $caminhada->getId())->find());
    }

    public function progresso(Caminhada $caminhada, ?Trilha $trilha = null): Progresso
    {
        $trilha ??= TrilhaQuery::create()->findPk((int) $caminhada->getTrilhaId());
        $etapas = array_map(fn (Etapa $e): int => (int) $e->getId(), $this->etapas($trilha));

        return new Progresso($etapas, $this->passosDe([(int) $caminhada->getId()])[(int) $caminhada->getId()] ?? []);
    }

    /**
     * Coloca uma pessoa na trilha. Quem já passou pela trilha não entra de novo: a caminhada
     * antiga é retomada.
     *
     * @param array<string, mixed> $dados
     *
     * @return array{caminhada: ?Caminhada, erros: array<string, string>}
     */
    public function inscrever(Trilha $trilha, array $dados, int $autor): array
    {
        $igrejaId = (int) $trilha->getIgrejaId();
        $pessoa = (int) ($dados['pessoa'] ?? 0);
        $mentor = (int) ($dados['mentor'] ?? 0);
        $inicio = self::dia((string) ($dados['inicio'] ?? '')) ?? new \DateTimeImmutable('today');
        $erros = [];
        if ($pessoa <= 0 || $this->nomeDaPessoa($igrejaId, $pessoa) === null) {
            $erros['pessoa'] = gettext('Escolha quem vai começar a trilha.');
        } elseif (CaminhadaQuery::create()->filterByTrilhaId((int) $trilha->getId())->filterByPessoaId($pessoa)->exists()) {
            $erros['pessoa'] = gettext('Essa pessoa já está nesta trilha. Abra a caminhada dela para retomar.');
        }
        if ($mentor > 0 && ($mentor === $pessoa || $this->nomeDaPessoa($igrejaId, $mentor) === null)) {
            $erros['mentor'] = gettext('Escolha outra pessoa para acompanhar.');
        }
        if (!$trilha->getAtiva()) {
            $erros['pessoa'] = gettext('Esta trilha está arquivada.');
        }
        if ($erros !== []) {
            return ['caminhada' => null, 'erros' => $erros];
        }
        $caminhada = (new Caminhada())
            ->setIgrejaId($igrejaId)
            ->setTrilhaId((int) $trilha->getId())
            ->setPessoaId($pessoa)
            ->setMentorId($mentor > 0 ? $mentor : null)
            ->setInicio($inicio)
            ->setStatus(self::ANDAMENTO)
            ->setObservacao(mb_substr(trim((string) ($dados['observacao'] ?? '')), 0, 500))
            ->setCriadaPor($autor)
            ->setCriadaEm(new \DateTimeImmutable());
        $caminhada->save();

        return ['caminhada' => $caminhada, 'erros' => []];
    }

    /**
     * Marca uma etapa como concluída. Concluir a última etapa conclui a caminhada e gera o código
     * do certificado.
     */
    public function concluirEtapa(Caminhada $caminhada, int $etapaId, ?\DateTimeImmutable $data, string $observacao, int $autor): ?string
    {
        if ($caminhada->getStatus() !== self::ANDAMENTO) {
            return gettext('Só se registra etapa de quem está em andamento na trilha.');
        }
        $etapa = EtapaQuery::create()->filterByTrilhaId((int) $caminhada->getTrilhaId())->filterByAtiva(true)->findPk($etapaId);
        if ($etapa === null) {
            return gettext('Etapa não encontrada nesta trilha.');
        }
        $data ??= new \DateTimeImmutable('today');
        if ($data > new \DateTimeImmutable('today')) {
            return gettext('A data de conclusão não pode ser no futuro.');
        }
        if ($data < \DateTimeImmutable::createFromInterface($caminhada->getInicio())) {
            return gettext('A data de conclusão é anterior ao início da caminhada.');
        }
        $passo = PassoQuery::create()->filterByCaminhadaId((int) $caminhada->getId())->filterByEtapaId($etapaId)->findOne()
            ?? (new Passo())->setCaminhadaId((int) $caminhada->getId())->setEtapaId($etapaId);
        $passo->setConcluidoEm($data)
            ->setObservacao(mb_substr(trim($observacao), 0, 255))
            ->setRegistradoPor($autor)
            ->save();
        $this->recalcular($caminhada);

        return null;
    }

    public function desfazerEtapa(Caminhada $caminhada, int $etapaId): void
    {
        if (!in_array($caminhada->getStatus(), [self::ANDAMENTO, self::CONCLUIDA], true)) {
            return;
        }
        PassoQuery::create()->filterByCaminhadaId((int) $caminhada->getId())->filterByEtapaId($etapaId)->delete();
        $this->recalcular($caminhada);
    }

    /** Pausar, retomar, registrar desistência ou reabrir. Concluir só acontece pelas etapas. */
    public function mudarStatus(Caminhada $caminhada, string $acao): ?string
    {
        $atual = (string) $caminhada->getStatus();
        $novo = match ($acao) {
            'pausar' => $atual === self::ANDAMENTO ? self::PAUSADA : null,
            'retomar' => in_array($atual, [self::PAUSADA, self::DESISTIU], true) ? self::ANDAMENTO : null,
            'desistir' => in_array($atual, [self::ANDAMENTO, self::PAUSADA], true) ? self::DESISTIU : null,
            default => null,
        };
        if ($novo === null) {
            return gettext('Essa mudança não vale para a situação atual da caminhada.');
        }
        $caminhada->setStatus($novo)->save();
        if ($novo === self::ANDAMENTO) {
            $this->recalcular($caminhada);
        }

        return null;
    }

    /** @param array<string, mixed> $dados */
    public function ajustar(Caminhada $caminhada, array $dados): ?string
    {
        $igrejaId = (int) $caminhada->getIgrejaId();
        $mentor = (int) ($dados['mentor'] ?? 0);
        if ($mentor > 0 && ($mentor === (int) $caminhada->getPessoaId() || $this->nomeDaPessoa($igrejaId, $mentor) === null)) {
            return gettext('Escolha outra pessoa para acompanhar.');
        }
        $inicio = self::dia((string) ($dados['inicio'] ?? ''));
        if ($inicio !== null) {
            $primeiro = PassoQuery::create()->filterByCaminhadaId((int) $caminhada->getId())->orderByConcluidoEm()->findOne();
            if ($primeiro !== null && $inicio > \DateTimeImmutable::createFromInterface($primeiro->getConcluidoEm())) {
                return gettext('O início não pode ser depois de uma etapa já concluída.');
            }
            $caminhada->setInicio($inicio);
        }
        $caminhada->setMentorId($mentor > 0 ? $mentor : null)
            ->setObservacao(mb_substr(trim((string) ($dados['observacao'] ?? '')), 0, 500))
            ->save();

        return null;
    }

    /**
     * Todas as caminhadas de uma pessoa, para o perfil e para o portal.
     *
     * @return list<array{caminhada: Caminhada, trilha: Trilha, progresso: Progresso}>
     */
    public function daPessoa(int $igrejaId, int $pessoaId): array
    {
        $lista = [];
        foreach (CaminhadaQuery::create()->filterByIgrejaId($igrejaId)->filterByPessoaId($pessoaId)->orderByInicio(Criteria::DESC)->find() as $caminhada) {
            $trilha = TrilhaQuery::create()->findPk((int) $caminhada->getTrilhaId());
            if ($trilha === null) {
                continue;
            }
            $lista[] = ['caminhada' => $caminhada, 'trilha' => $trilha, 'progresso' => $this->progresso($caminhada, $trilha)];
        }

        return $lista;
    }

    /**
     * Quem o mentor acompanha agora, em qualquer trilha da igreja.
     *
     * @return list<array{caminhada: Caminhada, trilha: Trilha, pessoa: string, progresso: Progresso}>
     */
    public function discipulos(int $igrejaId, int $mentorId): array
    {
        $caminhadas = iterator_to_array(CaminhadaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByMentorId($mentorId)
            ->filterByStatus([self::ANDAMENTO, self::PAUSADA], Criteria::IN)
            ->orderByInicio()
            ->find());
        $nomes = $this->nomes($igrejaId, array_map(fn (Caminhada $c): int => (int) $c->getPessoaId(), $caminhadas));
        $lista = [];
        foreach ($caminhadas as $caminhada) {
            $trilha = TrilhaQuery::create()->findPk((int) $caminhada->getTrilhaId());
            if ($trilha === null) {
                continue;
            }
            $lista[] = [
                'caminhada' => $caminhada,
                'trilha' => $trilha,
                'pessoa' => $nomes[(int) $caminhada->getPessoaId()] ?? gettext('Pessoa removida'),
                'progresso' => $this->progresso($caminhada, $trilha),
            ];
        }

        return $lista;
    }

    /** A caminhada concluída que traz este código de certificado. */
    public function conferir(int $igrejaId, string $codigo): ?Caminhada
    {
        $codigo = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $codigo) ?? '');
        if (strlen($codigo) !== 10) {
            return null;
        }

        return CaminhadaQuery::create()->filterByIgrejaId($igrejaId)->filterByCodigo($codigo)->filterByStatus(self::CONCLUIDA)->findOne();
    }

    /**
     * Quem assina o certificado: a sede usa o nome da igreja; uma congregação, o próprio nome.
     *
     * @return array{nome: string, cidade: string}
     */
    public function igrejaDoCertificado(int $igrejaId): array
    {
        $igreja = IgrejaContexto::semFiltro(fn () => IgrejaQuery::create()->findPk($igrejaId));
        $nome = $igreja === null || $igreja->getTipo() === 'sede' ? ChurchMetaData::getChurchName() : (string) $igreja->getNome();

        return ['nome' => $nome, 'cidade' => (string) ($igreja?->getCidade() ?: ChurchMetaData::getChurchCity())];
    }

    // ---------------------------------------------------------------- apoio

    private function recalcular(Caminhada $caminhada): void
    {
        $progresso = $this->progresso($caminhada);
        $status = $progresso->statusDepois((string) $caminhada->getStatus());
        $caminhada->setStatus($status);
        if ($status === self::CONCLUIDA) {
            $caminhada->setConcluidaEm($progresso->concluidaEm());
            if ($caminhada->getCodigo() === null) {
                $caminhada->setCodigo($this->novoCodigo());
            }
        } else {
            $caminhada->setConcluidaEm(null);
        }
        $caminhada->save();
    }

    private function novoCodigo(): string
    {
        do {
            $codigo = '';
            for ($i = 0; $i < 10; $i++) {
                $codigo .= self::ALFABETO_CODIGO[random_int(0, strlen(self::ALFABETO_CODIGO) - 1)];
            }
        } while (CaminhadaQuery::create()->filterByCodigo($codigo)->exists());

        return $codigo;
    }

    /**
     * @param list<int> $caminhadas
     *
     * @return array<int, array<int, \DateTimeImmutable>> por caminhada, por etapa
     */
    private function passosDe(array $caminhadas): array
    {
        if ($caminhadas === []) {
            return [];
        }
        $comando = Propel::getConnection()->prepare('SELECT pas_cam_ID, pas_eta_ID, pas_ConcluidoEm FROM passo_pas WHERE pas_cam_ID IN (' . implode(',', array_fill(0, count($caminhadas), '?')) . ')');
        $comando->execute($caminhadas);
        $passos = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $passos[(int) $linha['pas_cam_ID']][(int) $linha['pas_eta_ID']] = new \DateTimeImmutable($linha['pas_ConcluidoEm']);
        }

        return $passos;
    }

    public function nomeDaPessoa(int $igrejaId, int $pessoaId): ?string
    {
        return $this->nomes($igrejaId, [$pessoaId])[$pessoaId] ?? null;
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

    private static function semAcento(string $texto): string
    {
        $texto = mb_strtolower(trim($texto));
        $sem = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);

        return $sem === false ? $texto : $sem;
    }
}
