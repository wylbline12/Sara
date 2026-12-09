<?php

namespace ChurchCRM\Sara\Gabinete;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\AnotacaoPastoral;
use ChurchCRM\model\ChurchCRM\AnotacaoPastoralQuery;
use ChurchCRM\model\ChurchCRM\Atendimento;
use ChurchCRM\model\ChurchCRM\AtendimentoQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\model\ChurchCRM\UserQuery;
use ChurchCRM\Sara\Aplicativo\NotificacoesPush;
use ChurchCRM\Sara\Privacidade\RegistroDeAcesso;
use ChurchCRM\Utils\LoggerUtils;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Gabinete pastoral: a agenda de atendimentos e as anotações confidenciais. Uma anotação é lida só
 * por quem a escreveu, a menos que o autor a abra para o cuidado pastoral da igreja; toda leitura e
 * mudança de anotação fica no registro de acesso a dados sensíveis.
 */
class GabineteService
{
    public const SOLICITADO = 'solicitado';
    public const AGENDADO = 'agendado';
    public const REALIZADO = 'realizado';
    public const CANCELADO = 'cancelado';
    public const FALTOU = 'faltou';

    public const PAINEL = 'painel';
    public const PORTAL = 'portal';

    public const SIGILO_AUTOR = 'autor';
    public const SIGILO_PASTORAL = 'pastoral';

    public const TIPO_ACESSO = 'anotacao_pastoral';

    public const ANOTACAO_MAXIMA = 5000;

    public static function podeAtender(User $usuario): bool
    {
        return $usuario->isAdmin() || $usuario->isPastoralEnabled();
    }

    /** @return array<string, string> */
    public static function tipos(): array
    {
        return [
            'aconselhamento' => gettext('Aconselhamento'),
            'casal' => gettext('Casal'),
            'visita' => gettext('Visita'),
            'oracao' => gettext('Oração'),
            'discipulado' => gettext('Discipulado'),
            'outro' => gettext('Outro'),
        ];
    }

    /** @return array<string, string> */
    public static function situacoes(): array
    {
        return [
            self::SOLICITADO => gettext('Pedido'),
            self::AGENDADO => gettext('Agendado'),
            self::REALIZADO => gettext('Realizado'),
            self::FALTOU => gettext('Não compareceu'),
            self::CANCELADO => gettext('Cancelado'),
        ];
    }

    /**
     * Quem pode atender nesta igreja: usuários com cuidado pastoral cadastrados nela, e os
     * administradores.
     *
     * @return array<int, string> id da pessoa => nome
     */
    public function pastores(int $igrejaId): array
    {
        $pastores = [];
        foreach (UserQuery::create()->find() as $usuario) {
            $pessoa = $usuario->getPerson();
            if ($pessoa === null || !self::podeAtender($usuario)) {
                continue;
            }
            if (!$usuario->isAdmin() && (int) $pessoa->getIgrejaId() !== $igrejaId) {
                continue;
            }
            $pastores[(int) $usuario->getId()] = trim($pessoa->getFirstName() . ' ' . $pessoa->getLastName());
        }
        asort($pastores, SORT_LOCALE_STRING);

        return $pastores;
    }

    // ---------------------------------------------------------------- agenda

    /**
     * Os atendimentos da semana, por dia; os cancelados ficam de fora.
     *
     * @return array<string, list<array{atendimento: Atendimento, nome: string, pastor: string}>>
     */
    public function semana(int $igrejaId, \DateTimeImmutable $segunda, ?int $pastorId): array
    {
        $consulta = AtendimentoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByStatus([self::AGENDADO, self::REALIZADO, self::FALTOU], Criteria::IN)
            ->filterByInicio($segunda, Criteria::GREATER_EQUAL)
            ->filterByInicio($segunda->modify('+7 days'), Criteria::LESS_THAN);
        if ($pastorId !== null) {
            $consulta->filterByPastorId($pastorId);
        }
        $dias = [];
        foreach ($this->comNomes($igrejaId, iterator_to_array($consulta->orderByInicio()->find())) as $linha) {
            $dias[$linha['atendimento']->getInicio()->format('Y-m-d')][] = $linha;
        }

        return $dias;
    }

    /** @return list<array{atendimento: Atendimento, nome: string, pastor: string}> */
    public function solicitacoes(int $igrejaId): array
    {
        return $this->comNomes($igrejaId, iterator_to_array(AtendimentoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByStatus(self::SOLICITADO)
            ->orderByCriadoEm()
            ->limit(100)
            ->find()));
    }

    /** @return list<array{atendimento: Atendimento, nome: string, pastor: string}> */
    public function proximos(int $igrejaId, ?int $pastorId, int $quantos = 5): array
    {
        $consulta = AtendimentoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByStatus(self::AGENDADO)
            ->filterByInicio(new \DateTimeImmutable('-1 hour'), Criteria::GREATER_EQUAL);
        if ($pastorId !== null) {
            $consulta->filterByPastorId($pastorId);
        }

        return $this->comNomes($igrejaId, iterator_to_array($consulta->orderByInicio()->limit($quantos)->find()));
    }

    /** @return array{solicitados: int, semana: int, realizados: int, pendentes: int} */
    public function resumo(int $igrejaId, \DateTimeImmutable $segunda, ?int $pastorId): array
    {
        $pastor = $pastorId !== null ? ' AND atd_Pastor = ' . (int) $pastorId : '';
        $comando = Propel::getConnection()->prepare(
            "SELECT
                SUM(atd_Status = 'solicitado') solicitados,
                SUM(atd_Status IN ('agendado','realizado','faltou') AND atd_Inicio >= ? AND atd_Inicio < ?{$pastor}) semana,
                SUM(atd_Status = 'realizado' AND atd_Inicio >= ?{$pastor}) realizados,
                SUM(atd_Status = 'agendado' AND atd_Inicio < ?{$pastor}) pendentes
             FROM atendimento_atd WHERE atd_igr_ID = ?"
        );
        $comando->execute([
            $segunda->format('Y-m-d H:i:s'),
            $segunda->modify('+7 days')->format('Y-m-d H:i:s'),
            (new \DateTimeImmutable('-30 days'))->format('Y-m-d H:i:s'),
            (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            $igrejaId,
        ]);
        $linha = $comando->fetch(\PDO::FETCH_ASSOC) ?: [];

        return [
            'solicitados' => (int) ($linha['solicitados'] ?? 0),
            'semana' => (int) ($linha['semana'] ?? 0),
            'realizados' => (int) ($linha['realizados'] ?? 0),
            'pendentes' => (int) ($linha['pendentes'] ?? 0),
        ];
    }

    public function atendimento(int $igrejaId, int $id): ?Atendimento
    {
        return AtendimentoQuery::create()->filterByIgrejaId($igrejaId)->findPk($id);
    }

    /** @return list<array{atendimento: Atendimento, nome: string, pastor: string}> */
    public function daPessoa(int $igrejaId, int $pessoaId): array
    {
        return $this->comNomes($igrejaId, iterator_to_array(AtendimentoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByPessoaId($pessoaId)
            ->orderByCriadoEm(Criteria::DESC)
            ->limit(100)
            ->find()));
    }

    // ---------------------------------------------------------------- marcar

    /**
     * Marca um atendimento novo, agenda um pedido que chegou pelo portal ou remarca um já
     * agendado. Um horário que bate com outro do mesmo pastor só passa com "marcar assim mesmo".
     *
     * @param array<string, mixed> $dados
     *
     * @return array{atendimento: ?Atendimento, erros: array<string, string>, conflito: ?string}
     */
    public function marcar(int $igrejaId, array $dados, int $autor, ?Atendimento $atendimento = null): array
    {
        $erros = [];
        $novo = $atendimento === null;
        $pessoa = max(0, (int) ($dados['pessoa'] ?? 0));
        $nome = mb_substr(trim((string) ($dados['nome'] ?? '')), 0, 100);
        if ($novo) {
            if ($pessoa > 0) {
                if (!isset($this->nomes($igrejaId, [$pessoa])[$pessoa])) {
                    $erros['pessoa'] = gettext('Pessoa não encontrada nesta igreja.');
                }
                $nome = '';
            } elseif ($nome === '') {
                $erros['pessoa'] = gettext('Diga quem será atendido: escolha a pessoa ou escreva o nome.');
            }
        }
        $pastores = $this->pastores($igrejaId);
        $pastor = (int) ($dados['pastor'] ?? 0);
        if (!isset($pastores[$pastor])) {
            $erros['pastor'] = gettext('Escolha quem vai atender.');
        }
        $inicio = Agenda::lerHorario((string) ($dados['data'] ?? ''), (string) ($dados['hora'] ?? ''));
        if ($inicio === null) {
            $erros['data'] = gettext('Informe a data e a hora.');
        }
        $duracao = Agenda::duracao($dados['duracao'] ?? 60);
        $tipo = (string) ($dados['tipo'] ?? '');
        if (!array_key_exists($tipo, self::tipos())) {
            $tipo = $atendimento?->getTipo() ?? 'aconselhamento';
        }
        if ($erros !== []) {
            return ['atendimento' => null, 'erros' => $erros, 'conflito' => null];
        }
        if (($dados['forcar'] ?? '') !== '1') {
            $conflito = $this->conflito($igrejaId, $pastor, $inicio, $duracao, $atendimento?->getId());
            if ($conflito !== null) {
                return ['atendimento' => null, 'erros' => [], 'conflito' => $conflito];
            }
        }
        $agora = new \DateTimeImmutable();
        $antes = $atendimento?->getInicio();
        $atendimento ??= (new Atendimento())
            ->setIgrejaId($igrejaId)
            ->setPessoaId($pessoa > 0 ? $pessoa : null)
            ->setNome($nome)
            ->setContato(mb_substr(trim((string) ($dados['contato'] ?? '')), 0, 100))
            ->setOrigem(self::PAINEL)
            ->setCriadoPor($autor)
            ->setCriadoEm($agora);
        $atendimento->setPastorId($pastor)
            ->setTipo($tipo)
            ->setInicio($inicio)
            ->setDuracao($duracao)
            ->setLocal(mb_substr(trim((string) ($dados['local'] ?? '')), 0, 100))
            ->setAtualizadoEm($agora);
        if (!$novo && isset($dados['motivo'])) {
            $atendimento->setMotivo(mb_substr(trim((string) $dados['motivo']), 0, 500));
        } elseif ($novo) {
            $atendimento->setMotivo(mb_substr(trim((string) ($dados['motivo'] ?? '')), 0, 500));
        }
        if (in_array($atendimento->getStatus(), [null, '', self::SOLICITADO, self::CANCELADO, self::FALTOU], true)) {
            $atendimento->setStatus(self::AGENDADO);
        }
        $atendimento->save();
        if ($antes === null || $antes->format('Y-m-d H:i') !== $inicio->format('Y-m-d H:i')) {
            $this->avisarPessoa($atendimento, $pastores[$pastor]);
        }

        return ['atendimento' => $atendimento, 'erros' => [], 'conflito' => null];
    }

    /** O atendimento agendado do mesmo pastor que ocupa o horário, descrito para o aviso. */
    public function conflito(int $igrejaId, int $pastorId, \DateTimeImmutable $inicio, int $duracao, ?int $ignorar = null): ?string
    {
        $candidatos = AtendimentoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByPastorId($pastorId)
            ->filterByStatus(self::AGENDADO)
            ->filterByInicio($inicio->modify('-' . Agenda::DURACAO_MAXIMA . ' minutes'), Criteria::GREATER_THAN)
            ->filterByInicio($inicio->modify('+' . $duracao . ' minutes'), Criteria::LESS_THAN)
            ->find();
        foreach ($candidatos as $outro) {
            if ($ignorar !== null && (int) $outro->getId() === $ignorar) {
                continue;
            }
            $outroInicio = \DateTimeImmutable::createFromInterface($outro->getInicio());
            if (Agenda::sobrepoe($inicio, $duracao, $outroInicio, (int) $outro->getDuracao())) {
                $nome = $this->nomeDe($igrejaId, $outro);

                return sprintf(
                    gettext('Nesse horário já há um atendimento com %s, das %s às %s.'),
                    $nome,
                    $outroInicio->format('H:i'),
                    $outroInicio->modify('+' . (int) $outro->getDuracao() . ' minutes')->format('H:i')
                );
            }
        }

        return null;
    }

    /**
     * Pedido de atendimento feito pelo portal: a pessoa diz o tipo, o motivo (se quiser) e quando
     * pode. O cuidado pastoral recebe um aviso e marca o horário.
     *
     * @param array<string, mixed> $dados
     *
     * @return array{atendimento: ?Atendimento, erros: array<string, string>}
     */
    public function solicitar(int $igrejaId, int $pessoaId, array $dados): array
    {
        $tipo = (string) ($dados['tipo'] ?? '');
        $preferencia = mb_substr(trim((string) ($dados['preferencia'] ?? '')), 0, 200);
        $erros = [];
        if (!array_key_exists($tipo, self::tipos())) {
            $erros['tipo'] = gettext('Escolha o tipo de conversa.');
        }
        if ($preferencia === '') {
            $erros['preferencia'] = gettext('Diga os dias e horários em que você pode.');
        }
        $abertos = AtendimentoQuery::create()->filterByIgrejaId($igrejaId)->filterByPessoaId($pessoaId)->filterByStatus(self::SOLICITADO)->count();
        if ($abertos >= 3) {
            $erros['tipo'] = gettext('Você já tem pedidos esperando resposta. O gabinete vai falar com você.');
        }
        if ($erros !== []) {
            return ['atendimento' => null, 'erros' => $erros];
        }
        $agora = new \DateTimeImmutable();
        $atendimento = (new Atendimento())
            ->setIgrejaId($igrejaId)
            ->setPessoaId($pessoaId)
            ->setTipo($tipo)
            ->setStatus(self::SOLICITADO)
            ->setMotivo(mb_substr(trim((string) ($dados['motivo'] ?? '')), 0, 500))
            ->setPreferencia($preferencia)
            ->setOrigem(self::PORTAL)
            ->setCriadoPor(null)
            ->setCriadoEm($agora)
            ->setAtualizadoEm($agora);
        $atendimento->save();
        $this->avisarGabinete($atendimento);

        return ['atendimento' => $atendimento, 'erros' => []];
    }

    public function mudarStatus(Atendimento $atendimento, string $status): bool
    {
        $permitidos = [
            self::SOLICITADO => [self::CANCELADO],
            self::AGENDADO => [self::REALIZADO, self::FALTOU, self::CANCELADO],
            self::REALIZADO => [self::AGENDADO],
            self::FALTOU => [self::AGENDADO],
            self::CANCELADO => [],
        ];
        if (!in_array($status, $permitidos[(string) $atendimento->getStatus()] ?? [], true)) {
            return false;
        }
        $atendimento->setStatus($status)->setAtualizadoEm(new \DateTimeImmutable())->save();

        return true;
    }

    /** A própria pessoa desiste pelo portal, antes do atendimento. */
    public function cancelarPelaPessoa(Atendimento $atendimento): bool
    {
        if (!in_array($atendimento->getStatus(), [self::SOLICITADO, self::AGENDADO], true)) {
            return false;
        }
        $atendimento->setStatus(self::CANCELADO)->setAtualizadoEm(new \DateTimeImmutable())->save();

        return true;
    }

    // ------------------------------------------------------------- anotações

    /**
     * As anotações que o usuário pode ler, de uma pessoa ou de um atendimento. A leitura fica
     * registrada quando há alguma.
     *
     * @return list<array{anotacao: AnotacaoPastoral, autor: string, minha: bool}>
     */
    public function anotacoes(int $igrejaId, int $usuarioId, ?int $pessoaId, ?int $atendimentoId = null): array
    {
        $consulta = AnotacaoPastoralQuery::create()->filterByIgrejaId($igrejaId);
        if ($atendimentoId !== null) {
            $consulta->filterByAtendimentoId($atendimentoId);
        } elseif ($pessoaId !== null) {
            $consulta->filterByPessoaId($pessoaId);
        } else {
            return [];
        }
        $consulta->condition('minha', 'AnotacaoPastoral.AutorId = ?', $usuarioId)
            ->condition('aberta', 'AnotacaoPastoral.Sigilo = ?', self::SIGILO_PASTORAL)
            ->where(['minha', 'aberta'], Criteria::LOGICAL_OR);
        $anotacoes = iterator_to_array($consulta->orderByCriadaEm(Criteria::DESC)->find());
        if ($anotacoes === []) {
            return [];
        }
        RegistroDeAcesso::registrar(self::TIPO_ACESSO, RegistroDeAcesso::VER, $igrejaId, $pessoaId);
        $autores = $this->nomesDeQualquerIgreja(array_map(fn (AnotacaoPastoral $a): int => (int) $a->getAutorId(), $anotacoes));
        $lista = [];
        foreach ($anotacoes as $anotacao) {
            $lista[] = [
                'anotacao' => $anotacao,
                'autor' => $autores[(int) $anotacao->getAutorId()] ?? gettext('Usuário removido'),
                'minha' => (int) $anotacao->getAutorId() === $usuarioId,
            ];
        }

        return $lista;
    }

    public function anotar(int $igrejaId, int $autor, ?int $pessoaId, ?int $atendimentoId, string $texto, string $sigilo): ?string
    {
        $texto = trim(str_replace("\r\n", "\n", $texto));
        if ($texto === '') {
            return gettext('Escreva a anotação.');
        }
        if (mb_strlen($texto) > self::ANOTACAO_MAXIMA) {
            return sprintf(gettext('A anotação pode ter até %d caracteres.'), self::ANOTACAO_MAXIMA);
        }
        $agora = new \DateTimeImmutable();
        $anotacao = (new AnotacaoPastoral())
            ->setIgrejaId($igrejaId)
            ->setPessoaId($pessoaId !== null && $pessoaId > 0 ? $pessoaId : null)
            ->setAtendimentoId($atendimentoId)
            ->setAutorId($autor)
            ->setTexto($texto)
            ->setSigilo($sigilo === self::SIGILO_PASTORAL ? self::SIGILO_PASTORAL : self::SIGILO_AUTOR)
            ->setCriadaEm($agora)
            ->setAtualizadaEm($agora);
        $anotacao->save();
        RegistroDeAcesso::registrar(self::TIPO_ACESSO, RegistroDeAcesso::CRIAR, $igrejaId, $pessoaId, (int) $anotacao->getId());

        return null;
    }

    /** Só quem escreveu muda ou apaga a anotação. */
    public function anotacaoDoAutor(int $igrejaId, int $autor, int $id): ?AnotacaoPastoral
    {
        return AnotacaoPastoralQuery::create()->filterByIgrejaId($igrejaId)->filterByAutorId($autor)->findPk($id);
    }

    public function editarAnotacao(AnotacaoPastoral $anotacao, string $texto, string $sigilo): ?string
    {
        $texto = trim(str_replace("\r\n", "\n", $texto));
        if ($texto === '' || mb_strlen($texto) > self::ANOTACAO_MAXIMA) {
            return gettext('Escreva a anotação.');
        }
        $anotacao->setTexto($texto)
            ->setSigilo($sigilo === self::SIGILO_PASTORAL ? self::SIGILO_PASTORAL : self::SIGILO_AUTOR)
            ->setAtualizadaEm(new \DateTimeImmutable())
            ->save();
        RegistroDeAcesso::registrar(self::TIPO_ACESSO, RegistroDeAcesso::EDITAR, (int) $anotacao->getIgrejaId(), $anotacao->getPessoaId(), (int) $anotacao->getId());

        return null;
    }

    public function excluirAnotacao(AnotacaoPastoral $anotacao): void
    {
        RegistroDeAcesso::registrar(self::TIPO_ACESSO, RegistroDeAcesso::EXCLUIR, (int) $anotacao->getIgrejaId(), $anotacao->getPessoaId(), (int) $anotacao->getId());
        $anotacao->delete();
    }

    // ---------------------------------------------------------------- avisos

    private function avisarPessoa(Atendimento $atendimento, string $pastor): void
    {
        if ($atendimento->getPessoaId() === null) {
            return;
        }
        try {
            $inicio = $atendimento->getInicio();
            $corpo = sprintf(gettext('%s às %s com %s'), $inicio->format('d/m'), $inicio->format('H:i'), $pastor);
            if ((string) $atendimento->getLocal() !== '') {
                $corpo .= ' · ' . $atendimento->getLocal();
            }
            (new NotificacoesPush())->enviar((int) $atendimento->getPessoaId(), gettext('Seu atendimento foi marcado'), $corpo, SystemURLs::getURL() . '/portal/gabinete', 'gabinete-' . (int) $atendimento->getId());
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->warning('Aviso de atendimento não enviado: ' . $erro->getMessage());
        }
    }

    /** Avisa o cuidado pastoral de que chegou um pedido; o aviso não diz quem nem por quê. */
    private function avisarGabinete(Atendimento $atendimento): void
    {
        try {
            $push = new NotificacoesPush();
            $tipo = self::tipos()[(string) $atendimento->getTipo()] ?? '';
            foreach (array_keys($this->pastores((int) $atendimento->getIgrejaId())) as $pastor) {
                $push->enviar($pastor, gettext('Novo pedido de atendimento'), $tipo, SystemURLs::getURL() . '/v2/gabinete', 'gabinete-pedido-' . (int) $atendimento->getId());
            }
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->warning('Aviso de pedido de atendimento não enviado: ' . $erro->getMessage());
        }
    }

    // ---------------------------------------------------------------- apoio

    public function nomeDe(int $igrejaId, Atendimento $atendimento): string
    {
        if ($atendimento->getPessoaId() === null) {
            return (string) $atendimento->getNome();
        }

        return $this->nomes($igrejaId, [(int) $atendimento->getPessoaId()])[(int) $atendimento->getPessoaId()] ?? gettext('Pessoa removida');
    }

    /**
     * @param list<Atendimento> $atendimentos
     *
     * @return list<array{atendimento: Atendimento, nome: string, pastor: string}>
     */
    private function comNomes(int $igrejaId, array $atendimentos): array
    {
        $nomes = $this->nomes($igrejaId, array_map(fn (Atendimento $a): int => (int) $a->getPessoaId(), $atendimentos));
        $pastores = $this->nomesDeQualquerIgreja(array_map(fn (Atendimento $a): int => (int) $a->getPastorId(), $atendimentos));
        $lista = [];
        foreach ($atendimentos as $atendimento) {
            $lista[] = [
                'atendimento' => $atendimento,
                'nome' => $atendimento->getPessoaId() !== null ? ($nomes[(int) $atendimento->getPessoaId()] ?? gettext('Pessoa removida')) : (string) $atendimento->getNome(),
                'pastor' => $pastores[(int) $atendimento->getPastorId()] ?? '',
            ];
        }

        return $lista;
    }

    /** @param list<int> $ids @return array<int, string> */
    public function nomes(int $igrejaId, array $ids): array
    {
        return $this->buscarNomes($ids, $igrejaId);
    }

    /**
     * Nomes de pastores e autores, que podem ser administradores cadastrados em outra igreja.
     *
     * @param list<int> $ids
     *
     * @return array<int, string>
     */
    private function nomesDeQualquerIgreja(array $ids): array
    {
        return $this->buscarNomes($ids, null);
    }

    /** @param list<int> $ids @return array<int, string> */
    private function buscarNomes(array $ids, ?int $igrejaId): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            return [];
        }
        $sql = 'SELECT per_ID, per_FirstName, per_LastName FROM person_per WHERE per_ID IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        $parametros = $ids;
        if ($igrejaId !== null) {
            $sql .= ' AND per_igr_ID = ?';
            $parametros[] = $igrejaId;
        }
        $comando = Propel::getConnection()->prepare($sql);
        $comando->execute($parametros);
        $nomes = [];
        foreach ($comando->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $nomes[(int) $linha['per_ID']] = trim($linha['per_FirstName'] . ' ' . $linha['per_LastName']);
        }

        return $nomes;
    }
}
