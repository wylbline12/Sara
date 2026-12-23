<?php

declare(strict_types=1);

namespace ChurchCRM\Sara\Revisao;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\CandidatoDaRevisao;
use ChurchCRM\model\ChurchCRM\CandidatoDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\ContatoWhatsAppQuery;
use ChurchCRM\model\ChurchCRM\DonationFundQuery;
use ChurchCRM\model\ChurchCRM\HistoricoDaRevisao;
use ChurchCRM\model\ChurchCRM\HistoricoDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\RevisaoDeVidas;
use ChurchCRM\model\ChurchCRM\RevisaoDeVidasQuery;
use ChurchCRM\model\ChurchCRM\TarefaDaRevisao;
use ChurchCRM\model\ChurchCRM\TarefaDaRevisaoQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\Sara\Aplicativo\WhatsApp\WhatsAppService;
use ChurchCRM\Sara\Rede\RedeDeDiscipulado;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\LoggerUtils;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Revisão de Vidas: o encontro de três dias num sítio. Cada pessoa convidada passa por um funil
 * de consolidação acompanhada por um líder, do primeiro contato até a inscrição. Cada etapa cria
 * a tarefa seguinte do líder, e a rotina diária cria lembretes (última chamada, véspera, conversa
 * depois do encontro, contato parado) e avisa por e-mail as tarefas que venceram. Cada tarefa nova
 * também vai para o WhatsApp do líder, quando ele aceitou receber avisos no portal.
 */
final class RevisaoDeVidasService
{
    public const ETAPAS = ['indicado', 'contato', 'convidado', 'decidiu', 'ficha', 'inscrito'];
    public const INSCRITO = 'inscrito';
    /** Dias sem mudança de etapa até a rotina pedir para retomar o contato. */
    public const DIAS_PARADO = 7;
    /** A partir de quantos dias antes do encontro começa a última chamada. */
    public const DIAS_ULTIMA_CHAMADA = 14;

    public function __construct(private readonly WhatsAppService $whatsapp = new WhatsAppService())
    {
    }

    public static function nomeDaEtapa(string $etapa): string
    {
        return match ($etapa) {
            'indicado' => gettext('Indicado'),
            'contato' => gettext('Primeiro contato'),
            'convidado' => gettext('Convidado'),
            'decidiu' => gettext('Decidiu ir'),
            'ficha' => gettext('Ficha preenchida'),
            'inscrito' => gettext('Inscrito'),
            default => $etapa,
        };
    }

    public static function proximaEtapa(string $etapa): ?string
    {
        $i = array_search($etapa, self::ETAPAS, true);

        return $i === false ? null : (self::ETAPAS[$i + 1] ?? null);
    }

    public static function etapaAnterior(string $etapa): ?string
    {
        $i = array_search($etapa, self::ETAPAS, true);

        return $i === false || $i === 0 ? null : self::ETAPAS[$i - 1];
    }

    /**
     * A tarefa que o líder recebe ao levar a pessoa a uma etapa.
     *
     * @return array{chave:string,titulo:string,vence:string}|null
     */
    public static function tarefaDaEtapa(string $etapa, string $hoje, string $inicio): ?array
    {
        $em = static fn (string $base, int $dias): string => (new \DateTimeImmutable($base))->modify(($dias >= 0 ? '+' : '') . $dias . ' days')->format('Y-m-d');
        $tarefa = match ($etapa) {
            'indicado' => [gettext('Fazer o primeiro contato'), $em($hoje, 2)],
            'contato' => [gettext('Convidar pessoalmente para a Revisão de Vidas'), $em($hoje, 3)],
            'convidado' => [gettext('Saber a resposta do convite'), $em($hoje, 3)],
            'decidiu' => [gettext('Ajudar a preencher a ficha de inscrição'), $em($hoje, 2)],
            'ficha' => [gettext('Confirmar o pagamento e entregar a ficha à secretaria'), $em($hoje, 3)],
            'inscrito' => [gettext('Lembrar do que levar e do horário de saída'), max($hoje, $em($inicio, -3))],
            default => null,
        };
        if ($tarefa === null) {
            return null;
        }
        [$titulo, $vence] = $tarefa;

        return ['chave' => 'etapa-' . $etapa, 'titulo' => $titulo, 'vence' => $vence];
    }

    /**
     * Lembretes da rotina diária para um candidato. A chave evita criar o mesmo lembrete duas vezes.
     *
     * @param array{etapa:string,desistiu:bool,atualizadoEm:string} $candidato datas em Y-m-d
     * @param array{inicio:string,fim:string}                        $evento
     *
     * @return list<array{chave:string,titulo:string,vence:string}>
     */
    public static function lembretes(array $candidato, array $evento, string $hoje): array
    {
        if ($candidato['desistiu']) {
            return [];
        }
        $em = static fn (string $base, int $dias): string => (new \DateTimeImmutable($base))->modify(($dias >= 0 ? '+' : '') . $dias . ' days')->format('Y-m-d');
        $inscrito = $candidato['etapa'] === self::INSCRITO;
        $lista = [];
        if (!$inscrito && $hoje < $evento['inicio'] && $hoje >= $em($evento['inicio'], -self::DIAS_ULTIMA_CHAMADA)) {
            $lista[] = ['chave' => 'ultima-chamada', 'titulo' => gettext('Última chamada: faltam poucos dias para a Revisão de Vidas'), 'vence' => $hoje];
        }
        if (!$inscrito && $hoje < $evento['inicio'] && $hoje >= $em($candidato['atualizadoEm'], self::DIAS_PARADO)) {
            $lista[] = [
                'chave' => 'parado-' . $candidato['etapa'] . '-' . $candidato['atualizadoEm'],
                'titulo' => sprintf(gettext('Retomar o contato: está em "%s" há mais de uma semana'), self::nomeDaEtapa($candidato['etapa'])),
                'vence' => $hoje,
            ];
        }
        if ($inscrito && $hoje < $evento['inicio'] && $hoje >= $em($evento['inicio'], -2)) {
            $lista[] = ['chave' => 'vespera', 'titulo' => gettext('Confirmar a ida e o horário de saída'), 'vence' => $em($evento['inicio'], -1)];
        }
        if ($inscrito && $hoje > $evento['fim']) {
            $lista[] = ['chave' => 'pos-encontro', 'titulo' => gettext('Conversar sobre o que a pessoa viveu na Revisão e levar para a célula'), 'vence' => $em($evento['fim'], 3)];
        }

        return $lista;
    }

    /** atrasada, hoje, proxima ou concluida. */
    public static function situacaoDaTarefa(string $vence, bool $concluida, string $hoje): string
    {
        return match (true) {
            $concluida => 'concluida',
            $vence < $hoje => 'atrasada',
            $vence === $hoje => 'hoje',
            default => 'proxima',
        };
    }

    public static function vagasRestantes(?int $vagas, int $inscritos): ?int
    {
        return $vagas === null ? null : max(0, $vagas - $inscritos);
    }

    /**
     * Como anda o funil de cada líder: quantos candidatos em cada etapa, quantos desistiram e
     * quantas tarefas atrasadas. Quem está sem líder fica na chave 0.
     *
     * @param list<array{lider: ?int, etapa: string, desistiu: bool, atrasadas: int}> $linhas
     *
     * @return array<int, array{etapas: array<string, int>, total: int, desistiram: int, atrasadas: int}>
     */
    public static function resumirPorLider(array $linhas): array
    {
        $resumo = [];
        foreach ($linhas as $linha) {
            $lider = (int) ($linha['lider'] ?? 0);
            $resumo[$lider] ??= ['etapas' => array_fill_keys(self::ETAPAS, 0), 'total' => 0, 'desistiram' => 0, 'atrasadas' => 0];
            $resumo[$lider]['atrasadas'] += $linha['atrasadas'];
            if ($linha['desistiu']) {
                ++$resumo[$lider]['desistiram'];
            } elseif (isset($resumo[$lider]['etapas'][$linha['etapa']])) {
                ++$resumo[$lider]['etapas'][$linha['etapa']];
                ++$resumo[$lider]['total'];
            }
        }

        return $resumo;
    }

    /**
     * O resumo por líder de um quadro montado por quadro().
     *
     * @return array<int, array{etapas: array<string, int>, total: int, desistiram: int, atrasadas: int}>
     */
    public static function resumoDoQuadro(array $quadro): array
    {
        $linhas = [];
        foreach (array_merge(array_merge(...array_values($quadro['etapas'])), $quadro['desistiram']) as $cartao) {
            $c = $cartao['candidato'];
            $linhas[] = ['lider' => $c->getLiderId() === null ? null : (int) $c->getLiderId(), 'etapa' => (string) $c->getEtapa(), 'desistiu' => (bool) $c->getDesistiu(), 'atrasadas' => (int) $cartao['atrasadas']];
        }

        return self::resumirPorLider($linhas);
    }

    /** Quem acompanha pessoas no funil: líderes com equipe, quem cuida de cadastros e a liderança. */
    public static function podeAcompanhar(User $usuario): bool
    {
        return $usuario->isAdmin() || $usuario->isEditRecordsEnabled() || RedeDeDiscipulado::veTudo($usuario)
            || RedeDeDiscipulado::temDiscipulos((int) $usuario->getPersonId());
    }

    /** Quem cria e encerra as edições do encontro. */
    public static function podeGerir(User $usuario): bool
    {
        return $usuario->isAdmin() || RedeDeDiscipulado::veTudo($usuario);
    }

    /** @return list<RevisaoDeVidas> */
    public function eventos(): array
    {
        return iterator_to_array(RevisaoDeVidasQuery::create()->orderByEncerrado()->orderByInicio(Criteria::DESC)->find(), false);
    }

    public function evento(int $id): ?RevisaoDeVidas
    {
        return RevisaoDeVidasQuery::create()->findPk($id);
    }

    /**
     * Quantos candidatos visíveis há em cada etapa de cada evento.
     *
     * @return array<int, array<string, int>>
     */
    public function contagens(): array
    {
        $contagem = [];
        foreach (CandidatoDaRevisaoQuery::create()->filterByDesistiu(false)->find() as $c) {
            $evento = (int) $c->getRevisaoId();
            $contagem[$evento][(string) $c->getEtapa()] = ($contagem[$evento][(string) $c->getEtapa()] ?? 0) + 1;
        }

        return $contagem;
    }

    /** @throws \InvalidArgumentException */
    public function salvarEvento(?RevisaoDeVidas $evento, array $dados): RevisaoDeVidas
    {
        $nome = mb_substr(trim((string) ($dados['nome'] ?? '')), 0, 100);
        $inicio = DateTimeUtils::parseIsoDate($dados['inicio'] ?? '', 2000);
        $fim = DateTimeUtils::parseIsoDate($dados['fim'] ?? '', 2000);
        $ate = DateTimeUtils::parseIsoDate($dados['inscricoesAte'] ?? '', 2000);
        $vagas = trim((string) ($dados['vagas'] ?? ''));
        $valor = str_replace(',', '.', trim((string) ($dados['valor'] ?? '')));
        if ($nome === '') {
            throw new \InvalidArgumentException(gettext('Dê um nome à Revisão, por exemplo "Revisão de Vidas de março".'));
        }
        if ($inicio === '' || $fim === '' || $fim < $inicio) {
            throw new \InvalidArgumentException(gettext('Informe o primeiro e o último dia do encontro.'));
        }
        if ($vagas !== '' && (!ctype_digit($vagas) || (int) $vagas === 0)) {
            throw new \InvalidArgumentException(gettext('Vagas é um número inteiro, ou deixe em branco para não limitar.'));
        }
        if ($valor !== '' && (!is_numeric($valor) || (float) $valor < 0)) {
            throw new \InvalidArgumentException(gettext('Confira o valor da inscrição.'));
        }
        $fundo = (int) ($dados['fundo'] ?? 0);
        if ($fundo !== 0 && DonationFundQuery::create()->filterByActive('true')->findPk($fundo) === null) {
            throw new \InvalidArgumentException(gettext('Escolha um fundo ativo para lançar os pagamentos.'));
        }
        $evento ??= (new RevisaoDeVidas())->setCriadoEm(new \DateTimeImmutable());
        $evento->setNome($nome)
            ->setInicio($inicio)
            ->setFim($fim)
            ->setLocal(mb_substr(trim((string) ($dados['local'] ?? '')), 0, 150) ?: null)
            ->setVagas($vagas === '' ? null : (int) $vagas)
            ->setValor($valor === '' ? null : number_format((float) $valor, 2, '.', ''))
            ->setFundoId($fundo === 0 ? null : $fundo)
            ->setInscricoesAte($ate === '' ? null : $ate)
            ->save();

        return $evento;
    }

    public function encerrar(RevisaoDeVidas $evento, bool $encerrado): void
    {
        $evento->setEncerrado($encerrado)->save();
    }

    public function inscritos(RevisaoDeVidas $evento): int
    {
        return CandidatoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->filterByEtapa(self::INSCRITO)->filterByDesistiu(false)->count();
    }

    /**
     * O funil do evento: candidatos visíveis por etapa, e os que desistiram.
     *
     * @return array{etapas: array<string, list<array{candidato: CandidatoDaRevisao, pessoa: ?Person, abertas: int, atrasadas: int}>>, desistiram: list<array{candidato: CandidatoDaRevisao, pessoa: ?Person, abertas: int, atrasadas: int}>}
     */
    public function quadro(RevisaoDeVidas $evento, ?int $liderId, string $hoje): array
    {
        $consulta = CandidatoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->orderByAtualizadoEm();
        if ($liderId !== null) {
            $consulta->filterByLiderId($liderId);
        }
        $candidatos = iterator_to_array($consulta->find(), false);
        $ids = array_map(static fn (CandidatoDaRevisao $c): int => (int) $c->getId(), $candidatos);
        $pessoas = [];
        if ($candidatos !== []) {
            foreach (PersonQuery::create()->filterById(array_map(static fn (CandidatoDaRevisao $c): int => (int) $c->getPessoaId(), $candidatos))->find() as $p) {
                $pessoas[(int) $p->getId()] = $p;
            }
        }
        $abertas = [];
        $atrasadas = [];
        if ($ids !== []) {
            foreach (TarefaDaRevisaoQuery::create()->filterByCandidatoId($ids)->filterByConcluidaEm(null, Criteria::ISNULL)->find() as $t) {
                $c = (int) $t->getCandidatoId();
                $abertas[$c] = ($abertas[$c] ?? 0) + 1;
                if ((string) $t->getVenceEm('Y-m-d') < $hoje) {
                    $atrasadas[$c] = ($atrasadas[$c] ?? 0) + 1;
                }
            }
        }
        $quadro = ['etapas' => array_fill_keys(self::ETAPAS, []), 'desistiram' => []];
        foreach ($candidatos as $c) {
            $id = (int) $c->getId();
            $cartao = ['candidato' => $c, 'pessoa' => $pessoas[(int) $c->getPessoaId()] ?? null, 'abertas' => $abertas[$id] ?? 0, 'atrasadas' => $atrasadas[$id] ?? 0];
            if ($c->getDesistiu()) {
                $quadro['desistiram'][] = $cartao;
            } else {
                $quadro['etapas'][(string) $c->getEtapa()][] = $cartao;
            }
        }

        return $quadro;
    }

    /**
     * Pessoas que o usuário pode ver e que ainda não estão no funil deste evento.
     *
     * @return list<Person>
     */
    public function pessoasParaIndicar(RevisaoDeVidas $evento, string $busca): array
    {
        $busca = trim($busca);
        if (mb_strlen($busca) < 2) {
            return [];
        }
        $jaEstao = array_map('intval', CandidatoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->select(['PessoaId'])->find()->toArray());
        $consulta = PersonQuery::create()
            ->where("CONCAT(person_per.per_FirstName, ' ', person_per.per_LastName) LIKE ?", '%' . addcslashes($busca, '%_') . '%')
            ->orderByFirstName()
            ->limit(10);
        if ($jaEstao !== []) {
            $consulta->filterById($jaEstao, Criteria::NOT_IN);
        }

        return iterator_to_array($consulta->find(), false);
    }

    /** @throws \InvalidArgumentException */
    public function indicar(RevisaoDeVidas $evento, int $pessoaId, int $liderId, int $autorId): CandidatoDaRevisao
    {
        if ($evento->getEncerrado()) {
            throw new \InvalidArgumentException(gettext('Esta Revisão está encerrada.'));
        }
        if (PersonQuery::create()->findPk($pessoaId) === null) {
            throw new \InvalidArgumentException(gettext('Pessoa não encontrada na sua equipe.'));
        }
        if (CandidatoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->filterByPessoaId($pessoaId)->count() > 0) {
            throw new \InvalidArgumentException(gettext('Esta pessoa já está no funil desta Revisão.'));
        }
        $agora = new \DateTimeImmutable();
        $candidato = (new CandidatoDaRevisao())
            ->setRevisaoId((int) $evento->getId())
            ->setPessoaId($pessoaId)
            ->setLiderId($liderId > 0 ? $liderId : null)
            ->setEtapa('indicado')
            ->setCriadoEm($agora)
            ->setAtualizadoEm($agora);
        $candidato->save();
        $this->registrar($candidato, 'etapa', self::nomeDaEtapa('indicado'), $autorId);
        $this->criarTarefaDaEtapa($candidato, $evento);

        return $candidato;
    }

    public function candidato(int $id): ?CandidatoDaRevisao
    {
        return CandidatoDaRevisaoQuery::create()->findPk($id);
    }

    /** @throws \InvalidArgumentException */
    public function mover(CandidatoDaRevisao $candidato, string $etapa, int $autorId): void
    {
        if (!in_array($etapa, self::ETAPAS, true) || $candidato->getDesistiu()) {
            throw new \InvalidArgumentException(gettext('Etapa inválida.'));
        }
        if ($etapa === $candidato->getEtapa()) {
            return;
        }
        $evento = $this->evento((int) $candidato->getRevisaoId()) ?? throw new \InvalidArgumentException(gettext('Revisão não encontrada.'));
        if ($etapa === self::INSCRITO) {
            $restantes = self::vagasRestantes($evento->getVagas() === null ? null : (int) $evento->getVagas(), $this->inscritos($evento));
            if ($restantes === 0) {
                throw new \InvalidArgumentException(gettext('As vagas desta Revisão acabaram.'));
            }
        }
        $agora = new \DateTimeImmutable();
        $this->concluirAutomaticas($candidato, (string) $candidato->getEtapa(), $agora);
        $candidato->setEtapa($etapa)
            ->setInscritoEm($etapa === self::INSCRITO ? $agora : null)
            ->setAtualizadoEm($agora)
            ->save();
        $this->registrar($candidato, 'etapa', self::nomeDaEtapa($etapa), $autorId);
        $this->criarTarefaDaEtapa($candidato, $evento);
    }

    /** @throws \InvalidArgumentException */
    public function anotar(CandidatoDaRevisao $candidato, string $nota, string $proximoContato, int $autorId): void
    {
        $nota = trim($nota);
        $data = DateTimeUtils::parseIsoDate($proximoContato, 2000);
        if ($nota === '' && $data === '') {
            throw new \InvalidArgumentException(gettext('Escreva como foi a conversa ou marque o próximo contato.'));
        }
        if ($nota !== '') {
            $this->registrar($candidato, 'nota', mb_substr($nota, 0, 5000), $autorId);
        }
        if ($data !== '') {
            $candidato->setProximoContato($data);
            $this->tarefa($candidato, 'contato-' . $data, gettext('Falar de novo com a pessoa'), $data);
        }
        $candidato->setAtualizadoEm(new \DateTimeImmutable())->save();
    }

    public function desistir(CandidatoDaRevisao $candidato, string $motivo, int $autorId): void
    {
        $motivo = mb_substr(trim($motivo), 0, 200);
        $candidato->setDesistiu(true)->setMotivo($motivo !== '' ? $motivo : null)->setAtualizadoEm(new \DateTimeImmutable())->save();
        TarefaDaRevisaoQuery::create()->filterByCandidatoId((int) $candidato->getId())->filterByConcluidaEm(null, Criteria::ISNULL)->delete();
        $this->registrar($candidato, 'desistiu', $motivo, $autorId);
    }

    public function reabrir(CandidatoDaRevisao $candidato, int $autorId): void
    {
        $candidato->setDesistiu(false)->setMotivo(null)->setAtualizadoEm(new \DateTimeImmutable())->save();
        $this->registrar($candidato, 'reabriu', '', $autorId);
        $evento = $this->evento((int) $candidato->getRevisaoId());
        if ($evento !== null) {
            $this->criarTarefaDaEtapa($candidato, $evento);
        }
    }

    public function trocarLider(CandidatoDaRevisao $candidato, int $liderId, int $autorId): void
    {
        $candidato->setLiderId($liderId > 0 ? $liderId : null)->save();
        TarefaDaRevisaoQuery::create()->filterByCandidatoId((int) $candidato->getId())->filterByConcluidaEm(null, Criteria::ISNULL)
            ->update(['ResponsavelId' => $liderId > 0 ? $liderId : null]);
        $nome = $liderId > 0 ? (string) PersonQuery::create()->findPk($liderId)?->getFullName() : '';
        $this->registrar($candidato, 'lider', $nome, $autorId);
    }

    /** @throws \InvalidArgumentException */
    public function novaTarefa(CandidatoDaRevisao $candidato, string $titulo, string $vence): void
    {
        $titulo = mb_substr(trim($titulo), 0, 200);
        $data = DateTimeUtils::parseIsoDate($vence, 2000);
        if ($titulo === '' || $data === '') {
            throw new \InvalidArgumentException(gettext('Escreva a tarefa e o dia.'));
        }
        $tarefa = (new TarefaDaRevisao())
            ->setCandidatoId((int) $candidato->getId())
            ->setResponsavelId($candidato->getLiderId())
            ->setTitulo($titulo)
            ->setVenceEm($data)
            ->setCriadaEm(new \DateTimeImmutable());
        $tarefa->save();
        $this->avisarLiderPeloWhatsApp($tarefa, $candidato);
    }

    /** Conclui uma tarefa de um candidato que o usuário pode ver. */
    public function concluirTarefa(int $tarefaId, int $autorId): ?CandidatoDaRevisao
    {
        $tarefa = TarefaDaRevisaoQuery::create()->findPk($tarefaId);
        $candidato = $tarefa === null ? null : $this->candidato((int) $tarefa->getCandidatoId());
        if ($tarefa === null || $candidato === null || $tarefa->getConcluidaEm() !== null) {
            return $candidato;
        }
        $tarefa->setConcluidaEm(new \DateTimeImmutable())->save();
        $this->registrar($candidato, 'tarefa', (string) $tarefa->getTitulo(), $autorId);

        return $candidato;
    }

    /** @return list<TarefaDaRevisao> */
    public function tarefasDo(CandidatoDaRevisao $candidato): array
    {
        return iterator_to_array(TarefaDaRevisaoQuery::create()->filterByCandidatoId((int) $candidato->getId())
            ->orderByConcluidaEm()->orderByVenceEm()->find(), false);
    }

    /** @return list<HistoricoDaRevisao> */
    public function historicoDo(CandidatoDaRevisao $candidato): array
    {
        return iterator_to_array(HistoricoDaRevisaoQuery::create()->filterByCandidatoId((int) $candidato->getId())->orderByEm(Criteria::DESC)->find(), false);
    }

    /**
     * Tarefas abertas de quem acompanha, com o candidato e o evento, da mais antiga para a mais nova.
     *
     * @return list<array{tarefa: TarefaDaRevisao, candidato: CandidatoDaRevisao, pessoa: ?Person, evento: ?RevisaoDeVidas}>
     */
    public function tarefasAbertasDe(int $pessoaId): array
    {
        return $this->listaDeTarefas(TarefaDaRevisaoQuery::create()->filterByResponsavelId($pessoaId));
    }

    /**
     * Tarefas abertas das pessoas da equipe, sem as do próprio líder. Com $ramo null (quem vê a
     * igreja toda), as de todos os outros responsáveis.
     *
     * @param list<int>|null $ramo
     *
     * @return list<array{tarefa: TarefaDaRevisao, candidato: CandidatoDaRevisao, pessoa: ?Person, evento: ?RevisaoDeVidas}>
     */
    public function tarefasAbertasDaEquipe(int $liderId, ?array $ramo): array
    {
        if ($ramo === null) {
            return $this->listaDeTarefas(TarefaDaRevisaoQuery::create()->filterByResponsavelId($liderId, Criteria::NOT_EQUAL));
        }
        $equipe = array_values(array_diff($ramo, [$liderId]));

        return $equipe === [] ? [] : $this->listaDeTarefas(TarefaDaRevisaoQuery::create()->filterByResponsavelId($equipe));
    }

    /** @return list<array{tarefa: TarefaDaRevisao, candidato: CandidatoDaRevisao, pessoa: ?Person, evento: ?RevisaoDeVidas}> */
    private function listaDeTarefas(TarefaDaRevisaoQuery $consulta): array
    {
        $lista = [];
        foreach ($consulta->filterByConcluidaEm(null, Criteria::ISNULL)->orderByVenceEm()->limit(200)->find() as $t) {
            $c = $this->candidato((int) $t->getCandidatoId());
            if ($c === null) {
                continue;
            }
            $lista[] = ['tarefa' => $t, 'candidato' => $c, 'pessoa' => PersonQuery::create()->findPk((int) $c->getPessoaId()), 'evento' => $this->evento((int) $c->getRevisaoId())];
        }

        return $lista;
    }

    public function contarTarefasVencidas(int $pessoaId, string $hoje): int
    {
        return TarefaDaRevisaoQuery::create()->filterByResponsavelId($pessoaId)->filterByConcluidaEm(null, Criteria::ISNULL)
            ->filterByVenceEm($hoje, Criteria::LESS_EQUAL)->count();
    }

    /** Rotina diária (cron): cria os lembretes do funil e avisa por e-mail as tarefas que venceram. */
    public function rotina(?\DateTimeImmutable $agora = null): void
    {
        $agora ??= new \DateTimeImmutable();
        $hoje = $agora->format('Y-m-d');
        $limite = $agora->modify('-7 days')->format('Y-m-d');
        foreach (RevisaoDeVidasQuery::create()->filterByEncerrado(false)->filterByFim($limite, Criteria::GREATER_EQUAL)->find() as $evento) {
            $datas = ['inicio' => (string) $evento->getInicio('Y-m-d'), 'fim' => (string) $evento->getFim('Y-m-d')];
            foreach (CandidatoDaRevisaoQuery::create()->filterByRevisaoId((int) $evento->getId())->filterByDesistiu(false)->find() as $c) {
                $dados = ['etapa' => (string) $c->getEtapa(), 'desistiu' => false, 'atualizadoEm' => (string) $c->getAtualizadoEm('Y-m-d')];
                foreach (self::lembretes($dados, $datas, $hoje) as $lembrete) {
                    $this->tarefa($c, $lembrete['chave'], $lembrete['titulo'], $lembrete['vence']);
                }
            }
        }
        $this->avisarVencidas($agora);
    }

    private function avisarVencidas(\DateTimeImmutable $agora): void
    {
        if (!SystemConfig::hasValidMailServerSettings()) {
            return;
        }
        $porResponsavel = [];
        foreach (TarefaDaRevisaoQuery::create()->filterByConcluidaEm(null, Criteria::ISNULL)->filterByAvisadaEm(null, Criteria::ISNULL)
            ->filterByResponsavelId(null, Criteria::ISNOTNULL)->filterByVenceEm($agora->format('Y-m-d'), Criteria::LESS_EQUAL)->find() as $t) {
            $porResponsavel[(int) $t->getResponsavelId()][] = $t;
        }
        foreach ($porResponsavel as $responsavel => $tarefas) {
            $pessoa = PersonQuery::create()->findPk($responsavel);
            $email = trim((string) $pessoa?->getEmail());
            if ($email === '') {
                continue;
            }
            $linhas = [];
            foreach ($tarefas as $t) {
                $c = CandidatoDaRevisaoQuery::create()->findPk((int) $t->getCandidatoId());
                $nome = $c === null ? '' : (string) PersonQuery::create()->findPk((int) $c->getPessoaId())?->getFullName();
                $linhas[] = ['tarefa' => (string) $t->getTitulo(), 'pessoa' => $nome, 'vence' => (string) $t->getVenceEm('d/m/Y')];
            }
            try {
                if ((new LembreteDaRevisaoEmail($email, (string) $pessoa->getFirstName(), $linhas))->send()) {
                    foreach ($tarefas as $t) {
                        $t->setAvisadaEm($agora)->save();
                    }
                }
            } catch (\Throwable $erro) {
                LoggerUtils::getAppLogger()->warning('Lembrete da Revisão de Vidas não enviado: ' . $erro->getMessage());
            }
        }
    }

    /** Ao mudar de etapa, a tarefa da etapa anterior e o pedido de retomar o contato deixam de valer. */
    private function concluirAutomaticas(CandidatoDaRevisao $candidato, string $etapaAnterior, \DateTimeImmutable $agora): void
    {
        $abertas = TarefaDaRevisaoQuery::create()->filterByCandidatoId((int) $candidato->getId())->filterByConcluidaEm(null, Criteria::ISNULL)->find();
        foreach ($abertas as $t) {
            $chave = (string) $t->getChave();
            if ($chave === 'etapa-' . $etapaAnterior || str_starts_with($chave, 'parado-')) {
                $t->setConcluidaEm($agora)->save();
            }
        }
    }

    private function criarTarefaDaEtapa(CandidatoDaRevisao $candidato, RevisaoDeVidas $evento): void
    {
        $tarefa = self::tarefaDaEtapa((string) $candidato->getEtapa(), (new \DateTimeImmutable())->format('Y-m-d'), (string) $evento->getInicio('Y-m-d'));
        if ($tarefa !== null) {
            $this->tarefa($candidato, $tarefa['chave'], $tarefa['titulo'], $tarefa['vence']);
        }
    }

    private function tarefa(CandidatoDaRevisao $candidato, string $chave, string $titulo, string $vence): void
    {
        $chave = mb_substr($chave, 0, 40);
        $existe = TarefaDaRevisaoQuery::create()->filterByCandidatoId((int) $candidato->getId())->filterByChave($chave)->findOne();
        if ($existe !== null) {
            if ($existe->getConcluidaEm() !== null && str_starts_with($chave, 'etapa-')) {
                $existe->setConcluidaEm(null)->setAvisadaEm(null)->setVenceEm($vence)->setResponsavelId($candidato->getLiderId())->save();
                $this->avisarLiderPeloWhatsApp($existe, $candidato);
            }

            return;
        }
        $tarefa = (new TarefaDaRevisao())
            ->setCandidatoId((int) $candidato->getId())
            ->setResponsavelId($candidato->getLiderId())
            ->setTitulo($titulo)
            ->setChave($chave)
            ->setVenceEm($vence)
            ->setCriadaEm(new \DateTimeImmutable());
        $tarefa->save();
        $this->avisarLiderPeloWhatsApp($tarefa, $candidato);
    }

    /**
     * Põe na fila do WhatsApp o aviso da tarefa nova para o líder que aceitou receber avisos no portal.
     * Uma falha aqui nunca impede a tarefa de ser criada.
     */
    private function avisarLiderPeloWhatsApp(TarefaDaRevisao $tarefa, CandidatoDaRevisao $candidato): void
    {
        $liderId = (int) $tarefa->getResponsavelId();
        if ($liderId <= 0 || !WhatsAppService::avisosConfigurados()) {
            return;
        }

        try {
            $contato = ContatoWhatsAppQuery::create()->findOneByPessoaId($liderId);
            if ($contato === null) {
                return;
            }
            $pessoa = (string) PersonQuery::create()->findPk((int) $candidato->getPessoaId())?->getFullName();
            $this->whatsapp->enfileirarAviso(
                '+' . $contato->getTelefone(),
                gettext('Nova tarefa da Revisão de Vidas'),
                sprintf(gettext('%s: %s, até %s'), (string) $tarefa->getTitulo(), $pessoa, (string) $tarefa->getVenceEm('d/m/Y')),
                rtrim(SystemURLs::getURL(), '/') . '/v2/revisao/tarefas',
                'revisao-tarefa:' . $tarefa->getId(),
                $liderId
            );
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->warning('Aviso de tarefa da Revisão de Vidas não foi para o WhatsApp: ' . $erro->getMessage());
        }
    }

    public function registrar(CandidatoDaRevisao $candidato, string $tipo, string $nota, int $autorId): void
    {
        (new HistoricoDaRevisao())
            ->setCandidatoId((int) $candidato->getId())
            ->setTipo($tipo)
            ->setNota($nota !== '' ? $nota : null)
            ->setAutorId($autorId > 0 ? $autorId : null)
            ->setEm(new \DateTimeImmutable())
            ->save();
    }
}
