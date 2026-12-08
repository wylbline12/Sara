<?php

namespace ChurchCRM\Sara\Infantil;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\model\ChurchCRM\CheckinInfantil;
use ChurchCRM\model\ChurchCRM\CheckinInfantilQuery;
use ChurchCRM\model\ChurchCRM\Event;
use ChurchCRM\model\ChurchCRM\EventQuery;
use ChurchCRM\model\ChurchCRM\Family;
use ChurchCRM\model\ChurchCRM\FamilyQuery;
use ChurchCRM\model\ChurchCRM\FichaDaCrianca;
use ChurchCRM\model\ChurchCRM\FichaDaCriancaQuery;
use ChurchCRM\model\ChurchCRM\GroupQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\Person2group2roleP2g2rQuery;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Sara\Busca\TermosDeBusca;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\Propel;

/**
 * Check-in infantil: a criança entra na sala com um código de retirada que só o responsável leva,
 * e só sai com esse código. A entrada e a saída também marcam a presença no evento.
 */
class CheckinInfantilService
{
    public const IDADE_MAXIMA = 12;

    public const MAIORIDADE = 18;

    /** Sem letras e números que se confundem (O/0, I/1, S/5, B/8...). */
    public const ALFABETO = 'ACEFHJKMNPRTWXY3479';

    public const TIPO_ESCOLA_DOMINICAL = 4;

    public const MAXIMO_POR_ENTRADA = 8;

    /** Código como a pessoa digita: maiúsculas e só os caracteres do alfabeto. */
    public static function normalizarCodigo(string $codigo): string
    {
        $codigo = strtoupper((string) preg_replace('/\s+/', '', $codigo));

        return preg_match('/^[' . self::ALFABETO . ']{4}$/', $codigo) === 1 ? $codigo : '';
    }

    /** @param list<string> $emUso */
    public static function sortearCodigo(array $emUso): string
    {
        $usados = array_flip($emUso);
        for ($tentativa = 0; $tentativa < 200; $tentativa++) {
            $codigo = '';
            for ($i = 0; $i < 4; $i++) {
                $codigo .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
            }
            if (!isset($usados[$codigo])) {
                return $codigo;
            }
        }

        throw new \RuntimeException('Não foi possível sortear um código de retirada livre.');
    }

    /** @return list<string> uma pessoa por linha, sem linhas vazias */
    public static function linhas(?string $texto): array
    {
        $linhas = array_map('trim', preg_split('/\R/u', (string) $texto) ?: []);

        return array_values(array_filter($linhas, static fn (string $l): bool => $l !== ''));
    }

    public static function ehCrianca(Person $pessoa): bool
    {
        $idade = $pessoa->getNumericAge();
        if ($idade !== null) {
            return $idade <= self::IDADE_MAXIMA;
        }

        return in_array((string) $pessoa->getFmrId(), explode(',', (string) SystemConfig::getValue('sDirRoleChild')), true);
    }

    /** Quem pode deixar e buscar: maior de idade, ou sem idade e fora dos papéis de filho. */
    public static function ehAdulto(Person $pessoa): bool
    {
        $idade = $pessoa->getNumericAge();

        return $idade === null ? !self::ehCrianca($pessoa) : $idade >= self::MAIORIDADE;
    }

    /** Eventos ativos da igreja que acontecem hoje. @return list<Event> */
    public function eventosDeHoje(int $igrejaId, ?\DateTimeImmutable $agora = null): array
    {
        $agora ??= new \DateTimeImmutable();
        $inicio = $agora->setTime(0, 0);
        $fim = $agora->setTime(23, 59, 59);

        return iterator_to_array(IgrejaContexto::semFiltro(fn () => EventQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByInActive(0)
            ->filterByStart($fim, Criteria::LESS_EQUAL)
            ->filterByEnd($inicio, Criteria::GREATER_EQUAL)
            ->orderByStart()
            ->find()), false);
    }

    public function evento(int $igrejaId, int $eventoId): ?Event
    {
        return IgrejaContexto::semFiltro(fn () => EventQuery::create()->filterByIgrejaId($igrejaId)->filterByInActive(0)->findOneById($eventoId));
    }

    /** Turmas da escola dominical da igreja, que servem de salas. @return array<int, string> */
    public function salas(int $igrejaId): array
    {
        $salas = [];
        $grupos = IgrejaContexto::semFiltro(fn () => GroupQuery::create()->filterByIgrejaId($igrejaId)->filterByType(self::TIPO_ESCOLA_DOMINICAL)->orderByName()->find());
        foreach ($grupos as $grupo) {
            $salas[(int) $grupo->getId()] = (string) $grupo->getName();
        }

        return $salas;
    }

    /** A turma em que a criança está matriculada, se for uma das salas. */
    public function salaDaCrianca(int $pessoaId, array $salas): ?int
    {
        if ($salas === []) {
            return null;
        }
        $vinculo = Person2group2roleP2g2rQuery::create()->filterByPersonId($pessoaId)->filterByGroupId(array_keys($salas))->findOne();

        return $vinculo === null ? null : (int) $vinculo->getGroupId();
    }

    /**
     * Famílias da igreja com crianças, pelo nome de alguém da casa ou pelo telefone.
     *
     * @return list<array{familia: Family, criancas: list<Person>}>
     */
    public function buscarFamilias(int $igrejaId, string $busca): array
    {
        $digitos = TermosDeBusca::digitos($busca);
        $palavras = $digitos === '' ? TermosDeBusca::palavras($busca) : [];
        if ($digitos === '' && ($palavras === [] || mb_strlen(trim($busca)) < 2)) {
            return [];
        }
        $familias = [];
        $pessoas = IgrejaContexto::semFiltro(function () use ($igrejaId, $digitos, $palavras) {
            $consulta = PersonQuery::create()->filterByIgrejaId($igrejaId)->filterByFamId(0, Criteria::GREATER_THAN);
            if ($digitos !== '') {
                foreach (['CellPhone', 'HomePhone'] as $coluna) {
                    $consulta->condition($coluna, TermosDeBusca::soDigitos("Person.{$coluna}") . ' LIKE ?', TermosDeBusca::like($digitos), \PDO::PARAM_STR);
                }
                $consulta->where(['CellPhone', 'HomePhone'], Criteria::LOGICAL_OR);
            } else {
                foreach ($palavras as $i => $palavra) {
                    $consulta->where("CONCAT_WS(' ', Person.FirstName, Person.LastName) LIKE ?", TermosDeBusca::like($palavra), \PDO::PARAM_STR);
                }
            }

            return $consulta->limit(60)->find();
        });
        foreach ($pessoas as $pessoa) {
            $familias[(int) $pessoa->getFamId()] = true;
        }
        $porFamilia = IgrejaContexto::semFiltro(function () use ($igrejaId, $digitos, $palavras) {
            $consulta = FamilyQuery::create()->filterByIgrejaId($igrejaId);
            if ($digitos !== '') {
                $consulta->where(TermosDeBusca::soDigitos('Family.HomePhone') . ' LIKE ?', TermosDeBusca::like($digitos), \PDO::PARAM_STR);
            } else {
                $consulta->filterByName(TermosDeBusca::like(implode(' ', $palavras)), Criteria::LIKE);
            }

            return $consulta->limit(30)->select(['Id'])->find()->getData();
        });
        foreach ($porFamilia as $familiaId) {
            $familias[(int) $familiaId] = true;
        }
        $resultado = [];
        $lista = IgrejaContexto::semFiltro(fn () => FamilyQuery::create()->filterByIgrejaId($igrejaId)->filterById(array_keys($familias) ?: [0])->orderByName()->limit(15)->find());
        foreach ($lista as $familia) {
            $criancas = $this->criancas($familia);
            if ($criancas !== []) {
                $resultado[] = ['familia' => $familia, 'criancas' => $criancas];
            }
        }

        return $resultado;
    }

    public function familia(int $igrejaId, int $familiaId): ?Family
    {
        return IgrejaContexto::semFiltro(fn () => FamilyQuery::create()->filterByIgrejaId($igrejaId)->findOneById($familiaId));
    }

    /** @return list<Person> */
    public function criancas(Family $familia): array
    {
        return array_values(array_filter(iterator_to_array($familia->getPeople(), false), static fn (Person $p): bool => self::ehCrianca($p)));
    }

    /** @return list<Person> */
    public function adultos(Family $familia): array
    {
        return array_values(array_filter(iterator_to_array($familia->getPeople(), false), static fn (Person $p): bool => self::ehAdulto($p)));
    }

    public function ficha(int $pessoaId): ?FichaDaCrianca
    {
        return FichaDaCriancaQuery::create()->findOneByPessoaId($pessoaId);
    }

    /** @param array<string, mixed> $dados */
    public function salvarFicha(Person $pessoa, array $dados, int $autor): FichaDaCrianca
    {
        $alergias = mb_substr(trim((string) ($dados['alergias'] ?? '')), 0, 500);
        $cuidados = mb_substr(trim((string) ($dados['cuidados'] ?? '')), 0, 2000);
        $autorizados = implode("\n", array_slice(array_map(static fn (string $l): string => mb_substr($l, 0, 120), self::linhas((string) ($dados['autorizados'] ?? ''))), 0, 10));
        $ficha = $this->ficha((int) $pessoa->getId()) ?? (new FichaDaCrianca())->setPessoaId((int) $pessoa->getId());
        $ficha->setIgrejaId((int) $pessoa->getIgrejaId())
            ->setAlergias($alergias === '' ? null : $alergias)
            ->setCuidados($cuidados === '' ? null : $cuidados)
            ->setAutorizados($autorizados === '' ? null : $autorizados)
            ->setAtualizadoEm(new \DateTimeImmutable())
            ->setAtualizadoPor($autor)
            ->save();

        return $ficha;
    }

    /** @return list<CheckinInfantil> */
    public function naSala(Event $evento): array
    {
        return iterator_to_array(CheckinInfantilQuery::create()
            ->filterByEventoId((int) $evento->getId())
            ->filterBySaidaEm(null, Criteria::ISNULL)
            ->orderBySala()
            ->orderByNome()
            ->find(), false);
    }

    /** @return list<CheckinInfantil> */
    public function jaSairam(Event $evento): array
    {
        return iterator_to_array(CheckinInfantilQuery::create()
            ->filterByEventoId((int) $evento->getId())
            ->filterBySaidaEm(null, Criteria::ISNOTNULL)
            ->orderBySaidaEm(Criteria::DESC)
            ->find(), false);
    }

    /** IDs das pessoas que já estão na sala neste evento. @return list<int> */
    public function pessoasNaSala(Event $evento): array
    {
        return array_values(array_filter(array_map(static fn (CheckinInfantil $c): int => (int) $c->getPessoaId(), $this->naSala($evento))));
    }

    /**
     * Leva as crianças para a sala com um código de retirada novo.
     *
     * @param list<array{pessoa: ?Person, nome: string, sala: ?int, alergias?: string, cuidados?: string}> $criancas
     */
    public function entrar(Event $evento, array $criancas, string $responsavel, string $telefone, ?int $responsavelId, int $autor): string
    {
        $responsavel = mb_substr(trim($responsavel), 0, 100);
        $telefone = mb_substr(trim($telefone), 0, 30);
        if ($criancas === []) {
            throw new \InvalidArgumentException(gettext('Escolha ao menos uma criança.'));
        }
        if (count($criancas) > self::MAXIMO_POR_ENTRADA) {
            throw new \InvalidArgumentException(sprintf(gettext('No máximo %d crianças por entrada.'), self::MAXIMO_POR_ENTRADA));
        }
        if ($responsavel === '') {
            throw new \InvalidArgumentException(gettext('Informe quem está deixando a criança.'));
        }
        $salas = $this->salas((int) $evento->getIgrejaId());
        $presentes = $this->pessoasNaSala($evento);
        foreach ($criancas as $crianca) {
            if (trim($crianca['nome']) === '') {
                throw new \InvalidArgumentException(gettext('Informe o nome da criança.'));
            }
            if ($crianca['sala'] !== null && !isset($salas[$crianca['sala']])) {
                throw new \InvalidArgumentException(gettext('Escolha uma sala válida.'));
            }
            if ($crianca['pessoa'] !== null && in_array((int) $crianca['pessoa']->getId(), $presentes, true)) {
                throw new \InvalidArgumentException(sprintf(gettext('%s já está na sala.'), $crianca['pessoa']->getFullName()));
            }
        }
        $conexao = Propel::getWriteConnection('default');
        $conexao->beginTransaction();
        try {
            $emUso = CheckinInfantilQuery::create()->filterByEventoId((int) $evento->getId())->select(['Codigo'])->find()->getData();
            $codigo = self::sortearCodigo(array_map('strval', $emUso));
            $agora = new \DateTimeImmutable();
            foreach ($criancas as $crianca) {
                $pessoa = $crianca['pessoa'];
                $ficha = $pessoa === null ? null : $this->ficha((int) $pessoa->getId());
                $alergias = $ficha?->getAlergias() ?? trim((string) ($crianca['alergias'] ?? ''));
                $cuidados = $ficha?->getCuidados() ?? trim((string) ($crianca['cuidados'] ?? ''));
                (new CheckinInfantil())
                    ->setIgrejaId((int) $evento->getIgrejaId())
                    ->setEventoId((int) $evento->getId())
                    ->setPessoaId($pessoa?->getId())
                    ->setNome(mb_substr(trim($crianca['nome']), 0, 100))
                    ->setSalaId($crianca['sala'])
                    ->setSala($crianca['sala'] === null ? '' : $salas[$crianca['sala']])
                    ->setCodigo($codigo)
                    ->setResponsavel($responsavel)
                    ->setTelefone($telefone)
                    ->setAlergias($alergias === '' ? null : mb_substr($alergias, 0, 500))
                    ->setCuidados($cuidados === '' ? null : mb_substr($cuidados, 0, 500))
                    ->setEntradaEm($agora)
                    ->setEntradaPor($autor)
                    ->save($conexao);
                if ($pessoa !== null) {
                    $evento->checkInPerson((int) $pessoa->getId(), $responsavelId, $conexao);
                }
            }
            $conexao->commit();
        } catch (\Throwable $erro) {
            $conexao->rollBack();

            throw $erro;
        }

        return $codigo;
    }

    /** As crianças ainda na sala com este código. @return list<CheckinInfantil> */
    public function porCodigo(Event $evento, string $codigo, bool $soNaSala = true): array
    {
        $codigo = self::normalizarCodigo($codigo);
        if ($codigo === '') {
            return [];
        }
        $consulta = CheckinInfantilQuery::create()->filterByEventoId((int) $evento->getId())->filterByCodigo($codigo)->orderByNome();
        if ($soNaSala) {
            $consulta->filterBySaidaEm(null, Criteria::ISNULL);
        }

        return iterator_to_array($consulta->find(), false);
    }

    /**
     * Entrega as crianças escolhidas do código a quem veio buscar.
     *
     * @param list<int> $ids
     *
     * @return list<CheckinInfantil>
     */
    public function sair(Event $evento, string $codigo, array $ids, string $retiradoPor, int $autor): array
    {
        $retiradoPor = mb_substr(trim($retiradoPor), 0, 100);
        if ($retiradoPor === '') {
            throw new \InvalidArgumentException(gettext('Informe quem está buscando a criança.'));
        }
        $escolhidas = array_values(array_filter($this->porCodigo($evento, $codigo), static fn (CheckinInfantil $c): bool => in_array((int) $c->getId(), $ids, true)));
        if ($escolhidas === []) {
            throw new \InvalidArgumentException(gettext('Escolha ao menos uma criança deste código.'));
        }
        $agora = new \DateTimeImmutable();
        foreach ($escolhidas as $checkin) {
            $checkin->setSaidaEm($agora)->setSaidaPor($autor)->setRetiradoPor($retiradoPor)->save();
            if ($checkin->getPessoaId() !== null) {
                $evento->checkOutPerson((int) $checkin->getPessoaId());
            }
        }

        return $escolhidas;
    }

    /** Quem pode buscar a criança: o que está na ficha. @return list<string> */
    public function autorizados(CheckinInfantil $checkin): array
    {
        return $checkin->getPessoaId() === null ? [] : self::linhas($this->ficha((int) $checkin->getPessoaId())?->getAutorizados());
    }

    /** @return array{criancas: int, salas: array<string, int>, alergias: int} */
    public function resumo(Event $evento): array
    {
        $salas = [];
        $alergias = 0;
        $naSala = $this->naSala($evento);
        foreach ($naSala as $checkin) {
            $sala = (string) $checkin->getSala() !== '' ? (string) $checkin->getSala() : gettext('Sem sala');
            $salas[$sala] = ($salas[$sala] ?? 0) + 1;
            $alergias += $checkin->getAlergias() ? 1 : 0;
        }

        return ['criancas' => count($naSala), 'salas' => $salas, 'alergias' => $alergias];
    }
}
