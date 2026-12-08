<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Celulas;

use ChurchCRM\model\ChurchCRM\Celula;
use ChurchCRM\model\ChurchCRM\CelulaQuery;
use ChurchCRM\model\ChurchCRM\MembroDaCelula;
use ChurchCRM\model\ChurchCRM\MembroDaCelulaQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\PresencaNaCelula;
use ChurchCRM\model\ChurchCRM\PresencaNaCelulaQuery;
use ChurchCRM\model\ChurchCRM\RelatorioDaCelula;
use ChurchCRM\model\ChurchCRM\RelatorioDaCelulaQuery;
use ChurchCRM\Sara\Consolidacao\ConsolidacaoService;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Pessoa\DadosPessoaisService;
use ChurchCRM\Sara\Site\FormularioService;
use ChurchCRM\Utils\GeoUtils;
use ChurchCRM\Utils\LoggerUtils;
use InvalidArgumentException;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Células: pequenos grupos que se reúnem toda semana numa casa. Cada uma tem líder,
 * participantes e o relatório que o líder envia depois do encontro. Quem visita uma célula
 * entra na consolidação.
 */
class CelulaService
{
    /** Quantos encontros entram na média de presença. */
    public const ENCONTROS_NA_MEDIA = 4;

    public static function nomeDoDia(int $dia): string
    {
        return match ($dia) {
            1 => gettext('Segunda-feira'),
            2 => gettext('Terça-feira'),
            3 => gettext('Quarta-feira'),
            4 => gettext('Quinta-feira'),
            5 => gettext('Sexta-feira'),
            6 => gettext('Sábado'),
            7 => gettext('Domingo'),
            default => '',
        };
    }

    /** A data do encontro mais recente (hoje, se for o dia) para quem se reúne nesse dia da semana. */
    public static function ultimoEncontro(int $dia, \DateTimeInterface $hoje): \DateTimeImmutable
    {
        $hoje = \DateTimeImmutable::createFromInterface($hoje)->setTime(0, 0);
        $recuo = ((int) $hoje->format('N') - $dia + 7) % 7;

        return $hoje->modify('-' . $recuo . ' days');
    }

    /** O encontro cujo relatório já deveria ter chegado: o de hoje ainda pode não ter acontecido. */
    public static function encontroDevido(int $dia, \DateTimeInterface $hoje): \DateTimeImmutable
    {
        return self::ultimoEncontro($dia, \DateTimeImmutable::createFromInterface($hoje)->modify('-1 day'));
    }

    /**
     * O relatório da semana: "em-dia" quando o encontro devido já tem relatório (ou a célula
     * nem existia ainda), "pendente" quando falta.
     */
    public static function situacaoDaSemana(int $dia, ?\DateTimeInterface $ultimoRelatorio, \DateTimeInterface $criadaEm, \DateTimeInterface $hoje): string
    {
        $encontro = self::encontroDevido($dia, $hoje);
        if (\DateTimeImmutable::createFromInterface($criadaEm)->setTime(0, 0) > $encontro) {
            return 'em-dia';
        }
        if ($ultimoRelatorio === null) {
            return 'pendente';
        }
        $janela = $encontro->modify('-6 days');

        return \DateTimeImmutable::createFromInterface($ultimoRelatorio)->setTime(0, 0) >= $janela ? 'em-dia' : 'pendente';
    }

    /** Presença média, em porcentagem dos participantes, dos encontros realizados; null sem encontros. */
    public static function presencaMedia(array $encontros): ?int
    {
        $soma = 0.0;
        $contados = 0;
        foreach ($encontros as [$presentes, $participantes]) {
            if ($participantes <= 0) {
                continue;
            }
            $soma += min(1.0, $presentes / $participantes);
            $contados++;
        }

        return $contados === 0 ? null : (int) round(100 * $soma / $contados);
    }

    public static function horarioValido(string $horario): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $horario);
    }

    public function celula(int $igrejaId, int $id): ?Celula
    {
        return CelulaQuery::create()->filterByIgrejaId($igrejaId)->findOneById($id);
    }

    /** Quem pode ver a célula e mandar o relatório: a equipe de cadastros ou o próprio líder. */
    public static function podeCuidar(Celula $celula, int $pessoaId, bool $equipe): bool
    {
        return $equipe || (int) $celula->getLiderId() === $pessoaId;
    }

    /** Para o menu: quem lidera uma célula ativa da igreja escolhida no topo. */
    public static function lideraNaIgrejaAtiva(int $pessoaId): bool
    {
        $ativa = IgrejaContexto::ativaId();

        return $ativa !== IgrejaContexto::TODAS && self::lideraAlguma($ativa ?? IgrejaContexto::SEDE, $pessoaId);
    }

    public static function lideraAlguma(int $igrejaId, int $pessoaId): bool
    {
        return CelulaQuery::create()->filterByIgrejaId($igrejaId)->filterByAtiva(true)->filterByLiderId($pessoaId)->exists();
    }

    /**
     * As células da igreja com os números de cada uma. Com líder, só as dele.
     *
     * @return list<array{celula: Celula, lider: ?Person, participantes: int, ultimo: ?RelatorioDaCelula, situacao: string, presenca: ?int}>
     */
    public function lista(int $igrejaId, ?int $liderId = null, bool $inativas = false, ?\DateTimeInterface $hoje = null): array
    {
        $hoje ??= new \DateTimeImmutable();
        $consulta = CelulaQuery::create()->filterByIgrejaId($igrejaId);
        if (!$inativas) {
            $consulta->filterByAtiva(true);
        }
        if ($liderId !== null) {
            $consulta->filterByLiderId($liderId);
        }
        $celulas = iterator_to_array($consulta->orderByAtiva(Criteria::DESC)->orderByNome()->find(), false);
        if ($celulas === []) {
            return [];
        }
        $ids = array_map(static fn (Celula $c): int => (int) $c->getId(), $celulas);
        $participantes = $this->participantesPorCelula($ids);
        $pessoas = $this->pessoas(array_filter(array_map(static fn (Celula $c): int => (int) $c->getLiderId(), $celulas)));

        $relatorios = [];
        foreach (RelatorioDaCelulaQuery::create()->filterByCelulaId($ids, Criteria::IN)->orderByData(Criteria::DESC)->find() as $relatorio) {
            $relatorios[(int) $relatorio->getCelulaId()][] = $relatorio;
        }

        $lista = [];
        foreach ($celulas as $celula) {
            $id = (int) $celula->getId();
            $daCelula = $relatorios[$id] ?? [];
            $total = $participantes[$id] ?? 0;
            $realizados = array_slice(array_values(array_filter($daCelula, static fn (RelatorioDaCelula $r): bool => (bool) $r->getRealizada())), 0, self::ENCONTROS_NA_MEDIA);
            $lista[] = [
                'celula' => $celula,
                'lider' => $pessoas[(int) $celula->getLiderId()] ?? null,
                'participantes' => $total,
                'ultimo' => $daCelula[0] ?? null,
                'situacao' => $celula->getAtiva()
                    ? self::situacaoDaSemana((int) $celula->getDiaDaSemana(), ($daCelula[0] ?? null)?->getData(), $celula->getCriadaEm(), $hoje)
                    : 'inativa',
                'presenca' => self::presencaMedia(array_map(static fn (RelatorioDaCelula $r): array => [(int) $r->getPresentes(), $total], $realizados)),
            ];
        }

        return $lista;
    }

    /**
     * Os números da igreja para o topo da página.
     *
     * @param list<array{celula: Celula, participantes: int, situacao: string, presenca: ?int}> $lista
     *
     * @return array{celulas: int, participantes: int, presenca: ?int, visitantes: int, pendentes: int}
     */
    public function resumo(array $lista, ?\DateTimeInterface $hoje = null): array
    {
        $hoje = \DateTimeImmutable::createFromInterface($hoje ?? new \DateTimeImmutable());
        $ativas = array_values(array_filter($lista, static fn (array $item): bool => (bool) $item['celula']->getAtiva()));
        $presencas = array_values(array_filter(array_column($ativas, 'presenca'), static fn ($p): bool => $p !== null));
        $ids = array_map(static fn (array $item): int => (int) $item['celula']->getId(), $ativas);
        $visitantes = $ids === [] ? 0 : (int) RelatorioDaCelulaQuery::create()
            ->filterByCelulaId($ids, Criteria::IN)
            ->filterByData($hoje->modify('-30 days')->format('Y-m-d'), Criteria::GREATER_EQUAL)
            ->withColumn('SUM(crl_Visitantes)', 'total')
            ->select(['total'])
            ->findOne();

        return [
            'celulas' => count($ativas),
            'participantes' => array_sum(array_column($ativas, 'participantes')),
            'presenca' => $presencas === [] ? null : (int) round(array_sum($presencas) / count($presencas)),
            'visitantes' => $visitantes,
            'pendentes' => count(array_filter($ativas, static fn (array $item): bool => $item['situacao'] === 'pendente')),
        ];
    }

    /**
     * Cria ou altera a célula. O líder e o anfitrião passam a participar dela.
     *
     * @param array<string, mixed> $dados
     */
    public function salvar(int $igrejaId, ?Celula $celula, array $dados): Celula
    {
        $nome = trim((string) ($dados['nome'] ?? ''));
        if ($nome === '') {
            throw new InvalidArgumentException(gettext('Dê um nome à célula.'));
        }
        $dia = (int) ($dados['dia'] ?? 0);
        if ($dia < 1 || $dia > 7) {
            throw new InvalidArgumentException(gettext('Escolha o dia do encontro.'));
        }
        $horario = trim((string) ($dados['horario'] ?? ''));
        if (!self::horarioValido($horario)) {
            throw new InvalidArgumentException(gettext('Informe o horário do encontro, por exemplo 20:00.'));
        }
        $liderId = $this->pessoaDaIgreja($igrejaId, (int) ($dados['lider'] ?? 0), gettext('Escolha um líder cadastrado nesta igreja.'));
        $anfitriaoId = (int) ($dados['anfitriao'] ?? 0) > 0
            ? $this->pessoaDaIgreja($igrejaId, (int) $dados['anfitriao'], gettext('Escolha um anfitrião cadastrado nesta igreja.'))
            : null;
        $maeId = (int) ($dados['mae'] ?? 0);
        if ($maeId > 0 && ($this->celula($igrejaId, $maeId) === null || ($celula !== null && $maeId === (int) $celula->getId()))) {
            throw new InvalidArgumentException(gettext('Escolha outra célula desta igreja como origem.'));
        }
        [$latitude, $longitude] = $this->coordenadas($dados);

        $endereco = self::opcional($dados['endereco'] ?? '', 200);
        $bairro = self::opcional($dados['bairro'] ?? '', 80);
        $cidade = self::opcional($dados['cidade'] ?? '', 80);
        $mudouEndereco = $celula === null
            || $endereco !== $celula->getEndereco() || $bairro !== $celula->getBairro() || $cidade !== $celula->getCidade();

        $celula ??= (new Celula())->setIgrejaId($igrejaId)->setCriadaEm(new \DateTimeImmutable());
        $celula->setNome(mb_substr($nome, 0, 80))
            ->setDiaDaSemana($dia)
            ->setHorario($horario)
            ->setLiderId($liderId)
            ->setAnfitriaoId($anfitriaoId)
            ->setMaeId($maeId > 0 ? $maeId : null)
            ->setEndereco($endereco)
            ->setBairro($bairro)
            ->setCidade($cidade)
            ->setAtiva(!array_key_exists('ativa', $dados) || (bool) $dados['ativa'])
            ->setNoSite((bool) ($dados['noSite'] ?? false));

        if ($latitude !== null) {
            $celula->setLatitude($latitude)->setLongitude($longitude);
        } elseif ($mudouEndereco) {
            $celula->setLatitude(null)->setLongitude(null);
            if ($endereco !== null) {
                $this->localizar($celula);
            }
        }
        $celula->save();

        foreach (array_filter([$liderId, $anfitriaoId]) as $pessoaId) {
            $this->incluir($celula, $pessoaId);
        }

        return $celula;
    }

    /** @return list<Person> em ordem de nome */
    public function participantes(Celula $celula): array
    {
        $ids = array_map('intval', MembroDaCelulaQuery::create()->filterByCelulaId((int) $celula->getId())->select(['PessoaId'])->find()->toArray());
        $pessoas = array_values($this->pessoas($ids));
        usort($pessoas, static fn (Person $a, Person $b): int => strcasecmp($a->getFullName(), $b->getFullName()));

        return $pessoas;
    }

    public function adicionarParticipante(Celula $celula, int $pessoaId): Person
    {
        $id = $this->pessoaDaIgreja((int) $celula->getIgrejaId(), $pessoaId, gettext('Pessoa não encontrada nesta igreja.'));
        $this->incluir($celula, $id);

        return $this->pessoas([$id])[$id];
    }

    public function removerParticipante(Celula $celula, int $pessoaId): void
    {
        if ($pessoaId === (int) $celula->getLiderId()) {
            throw new InvalidArgumentException(gettext('O líder não sai da célula. Troque o líder antes.'));
        }
        MembroDaCelulaQuery::create()->filterByCelulaId((int) $celula->getId())->filterByPessoaId($pessoaId)->delete();
    }

    /**
     * Pessoas da igreja que batem com a busca e ainda não participam da célula.
     *
     * @return list<Person>
     */
    public function candidatos(Celula $celula, string $busca): array
    {
        $busca = trim($busca);
        if (mb_strlen($busca) < 2) {
            return [];
        }
        $jaParticipam = array_map('intval', MembroDaCelulaQuery::create()->filterByCelulaId((int) $celula->getId())->select(['PessoaId'])->find()->toArray());
        $consulta = PersonQuery::create()
            ->filterByIgrejaId((int) $celula->getIgrejaId())
            ->where("CONCAT(person_per.per_FirstName, ' ', person_per.per_LastName) LIKE ?", '%' . addcslashes($busca, '%_') . '%')
            ->orderByFirstName()
            ->limit(10);
        if ($jaParticipam !== []) {
            $consulta->filterById($jaParticipam, Criteria::NOT_IN);
        }

        return iterator_to_array(IgrejaContexto::semFiltro(fn () => $consulta->find()), false);
    }

    /** @return list<RelatorioDaCelula> do mais recente ao mais antigo */
    public function relatorios(Celula $celula, int $limite = 12): array
    {
        return iterator_to_array(RelatorioDaCelulaQuery::create()
            ->filterByCelulaId((int) $celula->getId())
            ->orderByData(Criteria::DESC)
            ->limit($limite)
            ->find(), false);
    }

    public function relatorioDoDia(Celula $celula, \DateTimeInterface $data): ?RelatorioDaCelula
    {
        return RelatorioDaCelulaQuery::create()
            ->filterByCelulaId((int) $celula->getId())
            ->filterByData($data->format('Y-m-d'))
            ->findOne();
    }

    /** @return list<int> quem esteve no encontro */
    public function presentes(RelatorioDaCelula $relatorio): array
    {
        return array_map('intval', PresencaNaCelulaQuery::create()->filterByRelatorioId((int) $relatorio->getId())->select(['PessoaId'])->find()->toArray());
    }

    /**
     * Grava o relatório do encontro (substitui o do mesmo dia). Cada visitante com nome é
     * cadastrado e entra na consolidação.
     *
     * @param list<int>                                    $presentes ids de participantes
     * @param list<array{nome: string, telefone: string}> $visitantes
     *
     * @return list<Person> os visitantes cadastrados
     */
    public function enviarRelatorio(
        Celula $celula,
        \DateTimeInterface $data,
        bool $realizada,
        array $presentes,
        array $visitantes,
        int $outrosVisitantes,
        string $observacao,
        bool $consentiram,
        ?int $autorId,
        ?\DateTimeInterface $hoje = null,
    ): array {
        $hoje = \DateTimeImmutable::createFromInterface($hoje ?? new \DateTimeImmutable())->setTime(0, 0);
        $data = \DateTimeImmutable::createFromInterface($data)->setTime(0, 0);
        if ($data > $hoje) {
            throw new InvalidArgumentException(gettext('O relatório é de um encontro que já aconteceu. Confira a data.'));
        }
        $visitantes = array_values(array_filter(
            array_map(static fn (array $v): array => ['nome' => trim($v['nome']), 'telefone' => trim($v['telefone'])], $visitantes),
            static fn (array $v): bool => $v['nome'] !== ''
        ));
        if (!$realizada) {
            $presentes = [];
            $visitantes = [];
            $outrosVisitantes = 0;
            if (trim($observacao) === '') {
                throw new InvalidArgumentException(gettext('Conte por que o encontro não aconteceu.'));
            }
        }
        if ($visitantes !== [] && !$consentiram) {
            throw new InvalidArgumentException(gettext('Confirme que os visitantes concordaram em deixar nome e telefone com a igreja.'));
        }
        $participantes = array_map(static fn (Person $p): int => (int) $p->getId(), $this->participantes($celula));
        $presentes = array_values(array_intersect($participantes, array_map('intval', $presentes)));

        $conexao = Propel::getWriteConnection('default');
        $conexao->beginTransaction();
        try {
            $relatorio = $this->relatorioDoDia($celula, $data) ?? (new RelatorioDaCelula())
                ->setCelulaId((int) $celula->getId())
                ->setData($data);
            $relatorio->setRealizada($realizada)
                ->setPresentes(count($presentes))
                ->setVisitantes(count($visitantes) + max(0, $outrosVisitantes))
                ->setObservacao(self::opcional($observacao, 2000))
                ->setAutorId($autorId)
                ->setCriadoEm(new \DateTimeImmutable())
                ->save($conexao);
            PresencaNaCelulaQuery::create()->filterByRelatorioId((int) $relatorio->getId())->delete($conexao);
            foreach ($presentes as $pessoaId) {
                (new PresencaNaCelula())->setRelatorioId((int) $relatorio->getId())->setPessoaId($pessoaId)->save($conexao);
            }
            $conexao->commit();
        } catch (\Throwable $e) {
            $conexao->rollBack();
            throw $e;
        }

        $cadastrados = [];
        foreach ($visitantes as $visitante) {
            $cadastrados[] = $this->cadastrarVisitante($celula, $visitante['nome'], $visitante['telefone'], $data, $autorId);
        }

        return $cadastrados;
    }

    /**
     * Células com posição no mapa.
     *
     * @return list<array{id: int, nome: string, lat: float, lng: float, dia: string, horario: string, bairro: string, lider: string}>
     */
    public function noMapa(array $lista): array
    {
        $pontos = [];
        foreach ($lista as $item) {
            $celula = $item['celula'];
            if (!$celula->getAtiva() || $celula->getLatitude() === null || $celula->getLongitude() === null) {
                continue;
            }
            $pontos[] = [
                'id' => (int) $celula->getId(),
                'nome' => (string) $celula->getNome(),
                'lat' => (float) $celula->getLatitude(),
                'lng' => (float) $celula->getLongitude(),
                'dia' => self::nomeDoDia((int) $celula->getDiaDaSemana()),
                'horario' => (string) $celula->getHorario(),
                'bairro' => (string) ($celula->getBairro() ?? ''),
                'lider' => $item['lider']?->getFullName() ?? '',
            ];
        }

        return $pontos;
    }

    /** Casas a cerca de 1 km de distância caem no mesmo ponto: o site nunca mostra o endereço de ninguém. */
    public static function aproximar(float $coordenada): float
    {
        return round($coordenada, 2);
    }

    /**
     * As células que a igreja mostra no site: nome, bairro, dia e horário, e um ponto aproximado.
     *
     * @return list<array{id: int, nome: string, bairro: string, cidade: string, dia: string, horario: string, lat: ?float, lng: ?float}>
     */
    public function noSite(int $igrejaId): array
    {
        $celulas = CelulaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByAtiva(true)
            ->filterByNoSite(true)
            ->orderByDiaDaSemana()
            ->orderByHorario()
            ->orderByNome()
            ->find();
        $lista = [];
        foreach ($celulas as $celula) {
            $temPonto = $celula->getLatitude() !== null && $celula->getLongitude() !== null;
            $lista[] = [
                'id' => (int) $celula->getId(),
                'nome' => (string) $celula->getNome(),
                'bairro' => (string) ($celula->getBairro() ?? ''),
                'cidade' => (string) ($celula->getCidade() ?? ''),
                'dia' => self::nomeDoDia((int) $celula->getDiaDaSemana()),
                'horario' => (string) $celula->getHorario(),
                'lat' => $temPonto ? self::aproximar((float) $celula->getLatitude()) : null,
                'lng' => $temPonto ? self::aproximar((float) $celula->getLongitude()) : null,
            ];
        }

        return $lista;
    }

    /**
     * Células ativas de que a pessoa participa ou que ela lidera.
     *
     * @return list<Celula>
     */
    public function daPessoa(Person $pessoa): array
    {
        $id = (int) $pessoa->getId();
        $participa = array_map('intval', MembroDaCelulaQuery::create()->filterByPessoaId($id)->select(['CelulaId'])->find()->toArray());

        return iterator_to_array(CelulaQuery::create()
            ->filterByIgrejaId((int) $pessoa->getIgrejaId())
            ->filterByAtiva(true)
            ->condition('participa', 'Celula.Id IN ?', $participa === [] ? [0] : $participa)
            ->condition('lidera', 'Celula.LiderId = ?', $id)
            ->where(['participa', 'lidera'], Criteria::LOGICAL_OR)
            ->orderByNome()
            ->find(), false);
    }

    /**
     * Quantas das células que a pessoa lidera estão sem o relatório do último encontro.
     *
     * @param list<Celula> $celulas
     */
    public function relatoriosPendentes(array $celulas, int $liderId, ?\DateTimeInterface $hoje = null): int
    {
        $hoje ??= new \DateTimeImmutable();
        $pendentes = 0;
        foreach ($celulas as $celula) {
            if (!self::podeCuidar($celula, $liderId, false)) {
                continue;
            }
            $ultimo = $this->relatorios($celula, 1)[0] ?? null;
            if (self::situacaoDaSemana((int) $celula->getDiaDaSemana(), $ultimo?->getData(), $celula->getCriadaEm(), $hoje) === 'pendente') {
                $pendentes++;
            }
        }

        return $pendentes;
    }

    /** @return array<int, string> outras células da igreja, para escolher a de origem */
    public function opcoesDeOrigem(int $igrejaId, ?Celula $celula): array
    {
        $consulta = CelulaQuery::create()->filterByIgrejaId($igrejaId)->orderByNome();
        if ($celula !== null) {
            $consulta->filterById((int) $celula->getId(), Criteria::NOT_EQUAL);
        }
        $opcoes = [];
        foreach ($consulta->find() as $outra) {
            $opcoes[(int) $outra->getId()] = (string) $outra->getNome();
        }

        return $opcoes;
    }

    /** @return list<Celula> as que nasceram desta */
    public function filhas(Celula $celula): array
    {
        return iterator_to_array(CelulaQuery::create()
            ->filterByIgrejaId((int) $celula->getIgrejaId())
            ->filterByMaeId((int) $celula->getId())
            ->orderByNome()
            ->find(), false);
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, Person>
     */
    public function pessoas(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            return [];
        }
        $pessoas = [];
        foreach (IgrejaContexto::semFiltro(fn () => PersonQuery::create()->filterById($ids, Criteria::IN)->find()) as $pessoa) {
            $pessoas[(int) $pessoa->getId()] = $pessoa;
        }

        return $pessoas;
    }

    private function cadastrarVisitante(Celula $celula, string $nome, string $telefone, \DateTimeImmutable $data, ?int $autorId): Person
    {
        [$primeiro, $sobrenome] = FormularioService::partesDoNome($nome);
        $pessoa = (new Person())
            ->setIgrejaId((int) $celula->getIgrejaId())
            ->setFirstName(mb_substr($primeiro, 0, 50))
            ->setLastName(mb_substr($sobrenome, 0, 50))
            ->setCellPhone($telefone !== '' ? mb_substr($telefone, 0, 30) : null)
            ->setClsId(FormularioService::classificacaoDeVisitante())
            ->setEnteredBy($autorId ?? 0)
            ->setDateEntered(new \DateTime());
        DadosPessoaisService::registrarConsentimento($pessoa, true, DadosPessoaisService::ORIGEM_CELULA);
        $pessoa->save();
        (new ConsolidacaoService())->iniciar(
            (int) $celula->getIgrejaId(),
            $pessoa,
            $autorId,
            'celula',
            null,
            sprintf(gettext('Visitou a célula %1$s em %2$s.'), $celula->getNome(), $data->format('d/m/Y'))
        );

        return $pessoa;
    }

    private function incluir(Celula $celula, int $pessoaId): void
    {
        $existe = MembroDaCelulaQuery::create()->filterByCelulaId((int) $celula->getId())->filterByPessoaId($pessoaId)->exists();
        if (!$existe) {
            (new MembroDaCelula())
                ->setCelulaId((int) $celula->getId())
                ->setPessoaId($pessoaId)
                ->setDesde(new \DateTimeImmutable())
                ->save();
        }
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, int>
     */
    private function participantesPorCelula(array $ids): array
    {
        $contagem = [];
        $linhas = MembroDaCelulaQuery::create()
            ->filterByCelulaId($ids, Criteria::IN)
            ->groupByCelulaId()
            ->withColumn('COUNT(*)', 'total')
            ->select(['CelulaId', 'total'])
            ->find();
        foreach ($linhas as $linha) {
            $contagem[(int) $linha['CelulaId']] = (int) $linha['total'];
        }

        return $contagem;
    }

    private function pessoaDaIgreja(int $igrejaId, int $pessoaId, string $erro): int
    {
        $existe = $pessoaId > 0 && IgrejaContexto::semFiltro(fn () => PersonQuery::create()->filterByIgrejaId($igrejaId)->filterById($pessoaId)->exists());
        if (!$existe) {
            throw new InvalidArgumentException($erro);
        }

        return $pessoaId;
    }

    /**
     * Latitude e longitude digitadas à mão; [null, null] quando ficaram em branco.
     *
     * @param array<string, mixed> $dados
     *
     * @return array{0: ?float, 1: ?float}
     */
    private function coordenadas(array $dados): array
    {
        $lat = str_replace(',', '.', trim((string) ($dados['latitude'] ?? '')));
        $lng = str_replace(',', '.', trim((string) ($dados['longitude'] ?? '')));
        if ($lat === '' && $lng === '') {
            return [null, null];
        }
        if (!is_numeric($lat) || !is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
            throw new InvalidArgumentException(gettext('Latitude e longitude inválidas. Use números como -23.5505 e -46.6333, ou deixe em branco.'));
        }

        return [(float) $lat, (float) $lng];
    }

    /** Procura o endereço no mapa. Sem resposta do serviço, a célula fica sem posição por enquanto. */
    private function localizar(Celula $celula): void
    {
        try {
            $rua = trim((string) $celula->getEndereco() . ($celula->getBairro() ? ', ' . $celula->getBairro() : ''));
            $resultado = GeoUtils::lookup($rua, $celula->getCidade());
            if ($resultado->isFound() && $resultado->result !== null) {
                $ponto = $resultado->result->toLatLong();
                $celula->setLatitude((float) $ponto['Latitude'])->setLongitude((float) $ponto['Longitude']);
            }
        } catch (\Throwable $e) {
            LoggerUtils::getAppLogger()->warning('Célula: não foi possível localizar o endereço no mapa', ['erro' => $e->getMessage()]);
        }
    }

    private static function opcional(mixed $valor, int $maximo): ?string
    {
        $texto = trim((string) $valor);

        return $texto === '' ? null : mb_substr($texto, 0, $maximo);
    }
}
