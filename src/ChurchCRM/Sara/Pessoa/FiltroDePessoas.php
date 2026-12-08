<?php

namespace ChurchCRM\Sara\Pessoa;

use ChurchCRM\model\ChurchCRM\FiltroSalvo;
use ChurchCRM\model\ChurchCRM\FiltroSalvoQuery;
use ChurchCRM\model\ChurchCRM\GroupQuery;
use ChurchCRM\model\ChurchCRM\ListOptionQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\VolunteerMinistryQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Service\ClassificationService;
use InvalidArgumentException;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Filtros de pessoas por idade, sexo, classificação, ministério, grupo e frequência, que a igreja
 * pode salvar com um nome e reusar: na lista, no carrinho e nos envios a partir dele. Só pessoas
 * ativas e vivas entram; a igreja vem do filtro automático das consultas de pessoas.
 */
final class FiltroDePessoas
{
    public const MINISTERIO_ALGUM = 'algum';
    public const MINISTERIO_NENHUM = 'nenhum';
    public const PERIODOS = [30, 60, 90, 180, 365];
    public const LIMITE_DA_LISTA = 200;
    public const LIMITE_DO_CARRINHO = 5000;

    /**
     * @return array{idadeMin: ?int, idadeMax: ?int, genero: int, classificacoes: list<int>, ministerio: string, grupo: ?int, presencaMin: ?int, presencaDias: int}
     */
    public static function normalizar(mixed $dados): array
    {
        $dados = is_array($dados) ? $dados : [];
        $idadeMin = self::inteiro($dados['idadeMin'] ?? null, 0, 120);
        $idadeMax = self::inteiro($dados['idadeMax'] ?? null, 0, 120);
        if ($idadeMin !== null && $idadeMax !== null && $idadeMin > $idadeMax) {
            [$idadeMin, $idadeMax] = [$idadeMax, $idadeMin];
        }
        $ministerio = (string) ($dados['ministerio'] ?? '');
        if (!in_array($ministerio, ['', self::MINISTERIO_ALGUM, self::MINISTERIO_NENHUM], true)) {
            $ministerio = (string) (self::inteiro($ministerio, 1, PHP_INT_MAX) ?? '');
        }
        $classificacoes = [];
        foreach (is_array($dados['classificacoes'] ?? null) ? $dados['classificacoes'] : [] as $id) {
            if (($id = self::inteiro($id, 0, 9999)) !== null) {
                $classificacoes[] = $id;
            }
        }
        $dias = (int) ($dados['presencaDias'] ?? 90);

        return [
            'idadeMin' => $idadeMin,
            'idadeMax' => $idadeMax,
            'genero' => in_array((int) ($dados['genero'] ?? 0), [1, 2], true) ? (int) $dados['genero'] : 0,
            'classificacoes' => array_values(array_unique($classificacoes)),
            'ministerio' => $ministerio,
            'grupo' => self::inteiro($dados['grupo'] ?? null, 1, PHP_INT_MAX),
            'presencaMin' => self::inteiro($dados['presencaMin'] ?? null, 1, 365),
            'presencaDias' => in_array($dias, self::PERIODOS, true) ? $dias : 90,
        ];
    }

    /**
     * Data de nascimento como número AAAAMMDD; mês ou dia desconhecido conta como 1.
     * Quem não tem ano de nascimento fica fora de qualquer filtro de idade.
     *
     * @return array{0: ?int, 1: ?int} nascidos até (inclusive) e depois de (exclusive)
     */
    public static function limitesDeNascimento(?int $idadeMin, ?int $idadeMax, \DateTimeImmutable $hoje): array
    {
        $numero = static fn (\DateTimeImmutable $data): int => (int) $data->format('Ymd');

        return [
            $idadeMin === null ? null : $numero($hoje->modify("-{$idadeMin} years")),
            $idadeMax === null ? null : $numero($hoje->modify('-' . ($idadeMax + 1) . ' years')),
        ];
    }

    /** @param array<string, mixed> $criterios já normalizados */
    public function consulta(array $criterios, ?\DateTimeImmutable $hoje = null): PersonQuery
    {
        $hoje ??= new \DateTimeImmutable('today');
        $consulta = PersonQuery::create()->filterByLiving()->filterByDateDeactivated(null);
        (new ClassificationService())->excludeInactive($consulta);

        [$ate, $depois] = self::limitesDeNascimento($criterios['idadeMin'], $criterios['idadeMax'], $hoje);
        $nascimento = '(person_per.per_BirthYear * 10000 + COALESCE(NULLIF(person_per.per_BirthMonth, 0), 1) * 100 + COALESCE(NULLIF(person_per.per_BirthDay, 0), 1))';
        if ($ate !== null || $depois !== null) {
            $consulta->where('person_per.per_BirthYear > 0');
        }
        if ($ate !== null) {
            $consulta->where("{$nascimento} <= {$ate}");
        }
        if ($depois !== null) {
            $consulta->where("{$nascimento} > {$depois}");
        }
        if ($criterios['genero'] !== 0) {
            $consulta->filterByGender($criterios['genero']);
        }
        if ($criterios['classificacoes'] !== []) {
            $consulta->filterByClsId($criterios['classificacoes'], Criteria::IN);
        }

        $serve = 'SELECT 1 FROM volunteer_qualification_vqal q JOIN volunteer_position_vpos p ON p.vpos_ID = q.vqal_vpos_ID'
            . ' WHERE q.vqal_per_ID = person_per.per_ID AND q.vqal_Active = 1';
        $ministerio = $criterios['ministerio'];
        if ($ministerio === self::MINISTERIO_ALGUM) {
            $consulta->where("EXISTS ({$serve})");
        } elseif ($ministerio === self::MINISTERIO_NENHUM) {
            $consulta->where("NOT EXISTS ({$serve})");
        } elseif ($ministerio !== '') {
            $consulta->where("EXISTS ({$serve} AND p.vpos_vmin_ID = " . (int) $ministerio . ')');
        }

        if ($criterios['grupo'] !== null) {
            $consulta->where('EXISTS (SELECT 1 FROM person2group2role_p2g2r g WHERE g.p2g2r_per_ID = person_per.per_ID AND g.p2g2r_grp_ID = ' . (int) $criterios['grupo'] . ')');
        }
        if ($criterios['presencaMin'] !== null) {
            $desde = $hoje->modify('-' . (int) $criterios['presencaDias'] . ' days')->format('Y-m-d');
            $consulta->where("(SELECT COUNT(*) FROM event_attend a WHERE a.person_id = person_per.per_ID AND a.checkin_date >= '{$desde}') >= " . (int) $criterios['presencaMin']);
        }

        return $consulta;
    }

    /** @return array{total: int, pessoas: list<array{id: int, nome: string, idade: string, classificacao: string, telefone: string, email: string, url: string}>} */
    public function resultado(array $criterios): array
    {
        $total = $this->consulta($criterios)->count();
        $classes = $this->nomesDasClassificacoes();
        $pessoas = [];
        foreach ($this->consulta($criterios)->orderByLastName()->orderByFirstName()->limit(self::LIMITE_DA_LISTA)->find() as $pessoa) {
            /** @var Person $pessoa */
            $pessoas[] = [
                'id' => (int) $pessoa->getId(),
                'nome' => $pessoa->getFullName(),
                'idade' => (string) ($pessoa->getNumericAge() ?? ''),
                'classificacao' => $classes[(int) $pessoa->getClsId()] ?? '',
                'telefone' => (string) ($pessoa->getCellPhone() ?: $pessoa->getHomePhone()),
                'email' => (string) $pessoa->getEmail(),
                'url' => $pessoa->getViewURI(),
            ];
        }

        return ['total' => $total, 'pessoas' => $pessoas];
    }

    /** @return list<int> */
    public function ids(array $criterios): array
    {
        return array_map('intval', $this->consulta($criterios)
            ->select(['Id'])
            ->limit(self::LIMITE_DO_CARRINHO)
            ->find()
            ->getData());
    }

    /** Frase curta com o que o filtro pede, para a lista de filtros salvos. */
    public function descrever(array $criterios): string
    {
        $partes = [];
        [$min, $max] = [$criterios['idadeMin'], $criterios['idadeMax']];
        if ($min !== null && $max !== null) {
            $partes[] = $min === $max ? sprintf(gettext('%d anos'), $min) : sprintf(gettext('%d a %d anos'), $min, $max);
        } elseif ($min !== null) {
            $partes[] = sprintf(gettext('%d anos ou mais'), $min);
        } elseif ($max !== null) {
            $partes[] = sprintf(gettext('até %d anos'), $max);
        }
        if ($criterios['genero'] !== 0) {
            $partes[] = $criterios['genero'] === 1 ? gettext('Homens') : gettext('Mulheres');
        }
        if ($criterios['classificacoes'] !== []) {
            $classes = $this->nomesDasClassificacoes();
            $partes[] = implode(', ', array_map(static fn (int $id): string => $classes[$id] ?? gettext('Sem classificação'), $criterios['classificacoes']));
        }
        $ministerio = $criterios['ministerio'];
        if ($ministerio === self::MINISTERIO_ALGUM) {
            $partes[] = gettext('Serve em algum ministério');
        } elseif ($ministerio === self::MINISTERIO_NENHUM) {
            $partes[] = gettext('Sem ministério');
        } elseif ($ministerio !== '') {
            $nome = VolunteerMinistryQuery::create()->findPk((int) $ministerio)?->getName();
            $partes[] = sprintf(gettext('Serve em %s'), $nome ?? gettext('ministério removido'));
        }
        if ($criterios['grupo'] !== null) {
            $nome = GroupQuery::create()->findPk($criterios['grupo'])?->getName();
            $partes[] = sprintf(gettext('Grupo %s'), $nome ?? gettext('removido'));
        }
        if ($criterios['presencaMin'] !== null) {
            $partes[] = sprintf(gettext('%d+ presenças em %d dias'), $criterios['presencaMin'], $criterios['presencaDias']);
        }

        return $partes === [] ? gettext('Todas as pessoas ativas') : implode(' · ', $partes);
    }

    /** @return array<int, string> classificação de pessoa (lista 1) por id */
    public function nomesDasClassificacoes(): array
    {
        $nomes = [0 => gettext('Sem classificação')];
        foreach (ListOptionQuery::create()->filterById(1)->orderByOptionSequence()->find() as $opcao) {
            $nomes[(int) $opcao->getOptionId()] = gettext((string) $opcao->getOptionName());
        }

        return $nomes;
    }

    /** @return list<FiltroSalvo> */
    public function salvos(int $igrejaId): array
    {
        return iterator_to_array(IgrejaContexto::semFiltro(fn () => FiltroSalvoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->orderByNome()
            ->find()));
    }

    public function salvo(int $igrejaId, int $id): ?FiltroSalvo
    {
        $filtro = IgrejaContexto::semFiltro(fn () => FiltroSalvoQuery::create()->findPk($id));

        return $filtro !== null && (int) $filtro->getIgrejaId() === $igrejaId ? $filtro : null;
    }

    /** @throws InvalidArgumentException sem nome ou filtro de outra igreja */
    public function salvar(int $igrejaId, ?int $id, string $nome, array $criterios, ?int $usuarioId): FiltroSalvo
    {
        $nome = mb_substr(trim($nome), 0, 100);
        if ($nome === '') {
            throw new InvalidArgumentException(gettext('Dê um nome ao filtro.'));
        }
        $agora = new \DateTimeImmutable();
        $filtro = $id === null
            ? (new FiltroSalvo())->setIgrejaId($igrejaId)->setCriadoEm($agora)->setCriadoPor($usuarioId)
            : ($this->salvo($igrejaId, $id) ?? throw new InvalidArgumentException(gettext('Filtro não encontrado.')));
        $filtro->setNome($nome)
            ->setCriterios((string) json_encode(self::normalizar($criterios)))
            ->setAtualizadoEm($agora)
            ->save();

        return $filtro;
    }

    public function excluir(int $igrejaId, int $id): bool
    {
        $filtro = $this->salvo($igrejaId, $id);
        if ($filtro === null) {
            return false;
        }
        $filtro->delete();

        return true;
    }

    /** @return array<string, mixed> */
    public static function criteriosDo(FiltroSalvo $filtro): array
    {
        return self::normalizar(json_decode((string) $filtro->getCriterios(), true));
    }

    private static function inteiro(mixed $valor, int $min, int $max): ?int
    {
        if ($valor === null || $valor === '' || filter_var($valor, FILTER_VALIDATE_INT) === false) {
            return null;
        }
        $valor = (int) $valor;

        return $valor < $min || $valor > $max ? null : $valor;
    }
}
