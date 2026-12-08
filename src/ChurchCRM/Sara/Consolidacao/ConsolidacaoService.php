<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Consolidacao;

use ChurchCRM\model\ChurchCRM\Acompanhamento;
use ChurchCRM\model\ChurchCRM\AcompanhamentoQuery;
use ChurchCRM\model\ChurchCRM\ContatoDeAcompanhamento;
use ChurchCRM\model\ChurchCRM\ContatoDeAcompanhamentoQuery;
use ChurchCRM\model\ChurchCRM\ListOptionQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Igreja\IgrejaService;
use InvalidArgumentException;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Consolidação: o caminho de quem visitou a igreja até virar membro. Cada pessoa em
 * acompanhamento tem uma etapa, um responsável e a data do próximo contato; cada conversa
 * fica no histórico.
 */
class ConsolidacaoService
{
    public const ETAPAS = ['visitante', 'contato', 'integracao', 'membro'];

    public const TIPOS_DE_CONTATO = ['ligacao', 'whatsapp', 'visita', 'culto', 'outro'];

    /** De onde a pessoa chegou: incluída pela equipe, pelo formulário do site ou visitando uma célula. */
    public const ORIGENS = ['manual', 'site', 'celula'];

    /** Dias até o primeiro contato com quem acabou de chegar. */
    private const PRIMEIRO_CONTATO_EM_DIAS = 2;

    /** Quem virou membro continua no quadro por esse tempo, para a equipe ver o resultado. */
    private const MEMBROS_RECENTES_EM_DIAS = 30;

    public static function nomeDaEtapa(string $etapa): string
    {
        return match ($etapa) {
            'visitante' => gettext('Visitante'),
            'contato' => gettext('Em contato'),
            'integracao' => gettext('Integração'),
            'membro' => gettext('Membro'),
            default => $etapa,
        };
    }

    public static function nomeDoTipo(string $tipo): string
    {
        return match ($tipo) {
            'ligacao' => gettext('Ligação'),
            'whatsapp' => gettext('WhatsApp'),
            'visita' => gettext('Visita'),
            'culto' => gettext('Esteve no culto'),
            'etapa' => gettext('Mudança de etapa'),
            default => gettext('Outro'),
        };
    }

    /**
     * Situação do próximo contato para destacar no quadro: atrasado, hoje, em breve (até 3
     * dias), depois ou sem data.
     */
    public static function situacaoDoContato(?\DateTimeInterface $proximo, \DateTimeInterface $hoje): string
    {
        if ($proximo === null) {
            return 'sem-data';
        }
        $dias = (int) \DateTimeImmutable::createFromInterface($hoje)->setTime(0, 0)
            ->diff(\DateTimeImmutable::createFromInterface($proximo)->setTime(0, 0))
            ->format('%r%a');

        return match (true) {
            $dias < 0 => 'atrasado',
            $dias === 0 => 'hoje',
            $dias <= 3 => 'em-breve',
            default => 'depois',
        };
    }

    /**
     * Começa a acompanhar a pessoa. Quem já está em acompanhamento aberto não ganha outro.
     */
    public function iniciar(int $igrejaId, Person $pessoa, ?int $autorId, string $origem = 'manual', ?int $respostaDoSiteId = null, ?string $nota = null): Acompanhamento
    {
        $aberto = $this->abertoDaPessoa($igrejaId, (int) $pessoa->getId());
        if ($aberto !== null) {
            return $aberto;
        }
        $agora = new \DateTimeImmutable();
        $acompanhamento = (new Acompanhamento())
            ->setIgrejaId($igrejaId)
            ->setPessoaId((int) $pessoa->getId())
            ->setEtapa('visitante')
            ->setOrigem(in_array($origem, self::ORIGENS, true) ? $origem : 'manual')
            ->setRespostaDoSiteId($respostaDoSiteId)
            ->setProximoContato($agora->modify('+' . self::PRIMEIRO_CONTATO_EM_DIAS . ' days'))
            ->setCriadoEm($agora)
            ->setAtualizadoEm($agora);
        $acompanhamento->save();
        $this->anotar($acompanhamento, 'etapa', $nota ?? ($origem === 'site'
            ? gettext('Chegou pelo formulário de visitante do site.')
            : gettext('Acompanhamento iniciado.')), $autorId);

        return $acompanhamento;
    }

    /**
     * O quadro da igreja, etapa por etapa. Com responsável, só os dele.
     *
     * @return array<string, list<array{acompanhamento: Acompanhamento, pessoa: Person, situacao: string}>>
     */
    public function quadro(int $igrejaId, ?int $responsavelId = null, ?\DateTimeInterface $hoje = null): array
    {
        $hoje ??= new \DateTimeImmutable();
        $consulta = AcompanhamentoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->condition('aberto', 'Acompanhamento.Encerrado = ?', false)
            ->condition('membro', 'Acompanhamento.Etapa = ?', 'membro')
            ->condition('recente', 'Acompanhamento.AtualizadoEm >= ?', \DateTimeImmutable::createFromInterface($hoje)->modify('-' . self::MEMBROS_RECENTES_EM_DIAS . ' days')->format('Y-m-d H:i:s'))
            ->combine(['membro', 'recente'], Criteria::LOGICAL_AND, 'membroRecente')
            ->where(['aberto', 'membroRecente'], Criteria::LOGICAL_OR);
        if ($responsavelId !== null) {
            $consulta->filterByResponsavelId($responsavelId);
        }
        $acompanhamentos = $consulta->orderByProximoContato(Criteria::ASC)->orderByCriadoEm(Criteria::DESC)->find();

        $pessoas = [];
        $ids = array_map(static fn (Acompanhamento $a): int => (int) $a->getPessoaId(), iterator_to_array($acompanhamentos, false));
        if ($ids !== []) {
            foreach (IgrejaContexto::semFiltro(fn () => PersonQuery::create()->filterById($ids, Criteria::IN)->find()) as $pessoa) {
                $pessoas[(int) $pessoa->getId()] = $pessoa;
            }
        }

        $quadro = array_fill_keys(self::ETAPAS, []);
        foreach ($acompanhamentos as $acompanhamento) {
            $pessoa = $pessoas[(int) $acompanhamento->getPessoaId()] ?? null;
            if ($pessoa === null || !isset($quadro[(string) $acompanhamento->getEtapa()])) {
                continue;
            }
            $quadro[(string) $acompanhamento->getEtapa()][] = [
                'acompanhamento' => $acompanhamento,
                'pessoa' => $pessoa,
                'situacao' => $acompanhamento->getEtapa() === 'membro' ? 'concluido' : self::situacaoDoContato($acompanhamento->getProximoContato(), $hoje),
            ];
        }

        return $quadro;
    }

    public function acompanhamento(int $igrejaId, int $id): ?Acompanhamento
    {
        return AcompanhamentoQuery::create()->filterByIgrejaId($igrejaId)->findOneById($id);
    }

    /** @return list<ContatoDeAcompanhamento> do mais recente ao mais antigo */
    public function historico(Acompanhamento $acompanhamento): array
    {
        return iterator_to_array(ContatoDeAcompanhamentoQuery::create()
            ->filterByAcompanhamentoId((int) $acompanhamento->getId())
            ->orderByEm(Criteria::DESC)
            ->orderById(Criteria::DESC)
            ->find(), false);
    }

    /**
     * Registra uma conversa e, se informado, quando falar de novo.
     */
    public function registrarContato(Acompanhamento $acompanhamento, string $tipo, string $nota, ?\DateTimeInterface $proximo, ?int $autorId): void
    {
        if (!in_array($tipo, self::TIPOS_DE_CONTATO, true)) {
            throw new InvalidArgumentException(gettext('Escolha como foi o contato.'));
        }
        $nota = trim($nota);
        if ($nota === '' && $tipo === 'outro') {
            throw new InvalidArgumentException(gettext('Conte em poucas palavras como foi o contato.'));
        }
        $this->anotar($acompanhamento, $tipo, mb_substr($nota, 0, 2000), $autorId);
        if ($acompanhamento->getEtapa() === 'visitante') {
            $this->mudarEtapa($acompanhamento, 'contato', $autorId);
        }
        $acompanhamento->setProximoContato($proximo)->setAtualizadoEm(new \DateTimeImmutable())->save();
    }

    /** Responsável e próxima data, ajustados na ficha. */
    public function ajustar(int $igrejaId, Acompanhamento $acompanhamento, ?int $responsavelId, ?\DateTimeInterface $proximo): void
    {
        if ($responsavelId !== null && !in_array($responsavelId, array_column($this->responsaveis($igrejaId), 'id'), true)) {
            throw new InvalidArgumentException(gettext('Escolha um responsável da equipe desta igreja.'));
        }
        $acompanhamento->setResponsavelId($responsavelId)
            ->setProximoContato($proximo)
            ->setAtualizadoEm(new \DateTimeImmutable())
            ->save();
    }

    /**
     * Leva a pessoa para outra etapa. Chegar a "membro" encerra o acompanhamento e muda a
     * classificação da pessoa para membro, quando a igreja tem essa classificação.
     */
    public function mudarEtapa(Acompanhamento $acompanhamento, string $etapa, ?int $autorId): void
    {
        if (!in_array($etapa, self::ETAPAS, true)) {
            throw new InvalidArgumentException(gettext('Etapa desconhecida.'));
        }
        if ($etapa === $acompanhamento->getEtapa()) {
            return;
        }
        $de = (string) $acompanhamento->getEtapa();
        $membro = $etapa === 'membro';
        $acompanhamento->setEtapa($etapa)
            ->setEncerrado($membro)
            ->setMotivo(null)
            ->setProximoContato($membro ? null : $acompanhamento->getProximoContato())
            ->setAtualizadoEm(new \DateTimeImmutable())
            ->save();
        $this->anotar($acompanhamento, 'etapa', sprintf(gettext('De %1$s para %2$s.'), self::nomeDaEtapa($de), self::nomeDaEtapa($etapa)), $autorId);

        $classificacao = $membro ? self::classificacao(['Membro', 'Member']) : 0;
        if ($classificacao > 0) {
            $pessoa = IgrejaContexto::semFiltro(fn () => PersonQuery::create()->findPk($acompanhamento->getPessoaId()));
            $pessoa?->setClsId($classificacao)->save();
        }
    }

    /** Termina o acompanhamento de quem não seguiu (mudou de cidade, foi para outra igreja). */
    public function encerrar(Acompanhamento $acompanhamento, string $motivo, ?int $autorId): void
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new InvalidArgumentException(gettext('Diga por que o acompanhamento termina.'));
        }
        $acompanhamento->setEncerrado(true)
            ->setMotivo(mb_substr($motivo, 0, 200))
            ->setProximoContato(null)
            ->setAtualizadoEm(new \DateTimeImmutable())
            ->save();
        $this->anotar($acompanhamento, 'etapa', sprintf(gettext('Acompanhamento encerrado: %s'), $motivo), $autorId);
    }

    /** Volta a acompanhar quem tinha sido encerrado, na mesma etapa em que parou. */
    public function reabrir(Acompanhamento $acompanhamento, ?int $autorId): void
    {
        $acompanhamento->setEncerrado(false)
            ->setMotivo(null)
            ->setEtapa($acompanhamento->getEtapa() === 'membro' ? 'integracao' : $acompanhamento->getEtapa())
            ->setProximoContato(new \DateTimeImmutable())
            ->setAtualizadoEm(new \DateTimeImmutable())
            ->save();
        $this->anotar($acompanhamento, 'etapa', gettext('Acompanhamento reaberto.'), $autorId);
    }

    /** @return list<array{id: int, nome: string}> a equipe que acessa a igreja */
    public function responsaveis(int $igrejaId): array
    {
        $lista = [];
        foreach (IgrejaService::usuariosComAcesso($igrejaId) as $usuario) {
            if ($usuario['acessa'] || $usuario['admin']) {
                $lista[] = ['id' => $usuario['id'], 'nome' => $usuario['nome']];
            }
        }

        return $lista;
    }

    /**
     * Pessoas da igreja que batem com a busca e ainda não estão em acompanhamento aberto.
     *
     * @return list<Person>
     */
    public function candidatos(int $igrejaId, string $busca): array
    {
        $busca = trim($busca);
        if (mb_strlen($busca) < 2) {
            return [];
        }
        $emAcompanhamento = array_map('intval', AcompanhamentoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByEncerrado(false)
            ->select(['PessoaId'])
            ->find()
            ->toArray());
        $termo = '%' . addcslashes($busca, '%_') . '%';
        $consulta = PersonQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->where("CONCAT(person_per.per_FirstName, ' ', person_per.per_LastName) LIKE ?", $termo)
            ->orderByFirstName()
            ->limit(10);
        if ($emAcompanhamento !== []) {
            $consulta->filterById($emAcompanhamento, Criteria::NOT_IN);
        }

        return iterator_to_array(IgrejaContexto::semFiltro(fn () => $consulta->find()), false);
    }

    public function abertoDaPessoa(int $igrejaId, int $pessoaId): ?Acompanhamento
    {
        return AcompanhamentoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByPessoaId($pessoaId)
            ->filterByEncerrado(false)
            ->findOne();
    }

    private function anotar(Acompanhamento $acompanhamento, string $tipo, string $nota, ?int $autorId): void
    {
        (new ContatoDeAcompanhamento())
            ->setAcompanhamentoId((int) $acompanhamento->getId())
            ->setTipo($tipo)
            ->setNota($nota !== '' ? $nota : null)
            ->setAutorId($autorId)
            ->setEm(new \DateTimeImmutable())
            ->save();
    }

    /** @param list<string> $nomes */
    private static function classificacao(array $nomes): int
    {
        $opcao = ListOptionQuery::create()->filterById(1)->filterByOptionName($nomes, Criteria::IN)->findOne();

        return $opcao === null ? 0 : (int) $opcao->getOptionId();
    }
}
