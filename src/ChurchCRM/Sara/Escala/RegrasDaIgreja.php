<?php

namespace ChurchCRM\Sara\Escala;

use ChurchCRM\model\ChurchCRM\ExclusividadeMinisterio;
use ChurchCRM\model\ChurchCRM\ExclusividadeMinisterioQuery;
use ChurchCRM\model\ChurchCRM\RegraConflito;
use ChurchCRM\model\ChurchCRM\RegraConflitoQuery;
use ChurchCRM\model\ChurchCRM\VolunteerMinistryQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use Propel\Runtime\ActiveQuery\Criteria;

/** Ajustes do motor de conflitos de uma igreja: cada regra e os pares de ministérios exclusivos. */
class RegrasDaIgreja
{
    /** @return array<string, array{nome: string, descricao: string, unidade: ?string}> */
    public static function rotulos(): array
    {
        return [
            'sobreposicao' => [
                'nome' => gettext('Mesmo horário'),
                'descricao' => gettext('A pessoa já está escalada em outro ministério ou igreja no mesmo horário.'),
                'unidade' => null,
            ],
            'indisponibilidade' => [
                'nome' => gettext('Indisponibilidade declarada'),
                'descricao' => gettext('A pessoa avisou que não pode servir nesse dia ou horário.'),
                'unidade' => null,
            ],
            'exclusividade' => [
                'nome' => gettext('Ministérios exclusivos'),
                'descricao' => gettext('Os pares de ministérios abaixo não podem ser acumulados no mesmo culto.'),
                'unidade' => null,
            ],
            'intervalo_minimo' => [
                'nome' => gettext('Intervalo mínimo'),
                'descricao' => gettext('Tempo mínimo entre o fim de um serviço e o começo do seguinte.'),
                'unidade' => gettext('minutos'),
            ],
            'limite_mensal' => [
                'nome' => gettext('Limite por mês'),
                'descricao' => gettext('Número máximo de escalas da mesma pessoa no mês, somando todos os ministérios.'),
                'unidade' => gettext('escalas'),
            ],
            'consecutivas' => [
                'nome' => gettext('Semanas seguidas'),
                'descricao' => gettext('Número máximo de semanas seguidas servindo no mesmo dia da semana.'),
                'unidade' => gettext('semanas'),
            ],
        ];
    }

    /** @return array<string, array{ativa: bool, severidade: string, valor: ?int}> */
    public static function daIgreja(int $igrejaId): array
    {
        $regras = Configuracao::PADRAO;
        $linhas = RegraConflitoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByMinisterioId(null, Criteria::ISNULL)
            ->find();
        foreach ($linhas as $linha) {
            if (isset($regras[$linha->getRegra()])) {
                $regras[$linha->getRegra()] = [
                    'ativa' => (bool) $linha->getAtiva(),
                    'severidade' => (string) $linha->getSeveridade(),
                    'valor' => $linha->getValor() === null ? $regras[$linha->getRegra()]['valor'] : (int) $linha->getValor(),
                ];
            }
        }

        return $regras;
    }

    /**
     * Grava as regras vindas do formulário: regra[ativa], regra[severidade], regra[valor].
     *
     * @param array<string, mixed> $dados
     *
     * @return list<string> erros
     */
    public static function salvar(int $igrejaId, array $dados): array
    {
        $erros = [];
        $novas = [];
        foreach (self::rotulos() as $regra => $rotulo) {
            $campo = is_array($dados[$regra] ?? null) ? $dados[$regra] : [];
            $severidade = ($campo['severidade'] ?? '') === Conflito::BLOQUEIO ? Conflito::BLOQUEIO : Conflito::ALERTA;
            $valor = null;
            if ($rotulo['unidade'] !== null) {
                $valor = filter_var($campo['valor'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1440]]);
                if ($valor === false) {
                    $erros[] = sprintf(gettext('%s: informe um número inteiro entre 1 e 1440.'), $rotulo['nome']);
                    continue;
                }
            }
            $novas[$regra] = [!empty($campo['ativa']), $severidade, $valor];
        }
        if ($erros !== []) {
            return $erros;
        }
        foreach ($novas as $regra => [$ativa, $severidade, $valor]) {
            $linha = RegraConflitoQuery::create()
                ->filterByIgrejaId($igrejaId)
                ->filterByMinisterioId(null, Criteria::ISNULL)
                ->filterByRegra($regra)
                ->findOne() ?? (new RegraConflito())->setIgrejaId($igrejaId)->setRegra($regra);
            $linha->setAtiva($ativa)->setSeveridade($severidade)->setValor($valor)->save();
        }

        return [];
    }

    /** @return list<array{id: int, a: string, b: string}> */
    public static function exclusividades(int $igrejaId): array
    {
        $nomes = self::ministerios($igrejaId);
        $lista = [];
        foreach (ExclusividadeMinisterioQuery::create()->filterByIgrejaId($igrejaId)->orderById()->find() as $par) {
            $lista[] = [
                'id' => (int) $par->getId(),
                'a' => $nomes[(int) $par->getMinisterioA()] ?? '#' . $par->getMinisterioA(),
                'b' => $nomes[(int) $par->getMinisterioB()] ?? '#' . $par->getMinisterioB(),
            ];
        }

        return $lista;
    }

    /** @return array<int, string> ministérios ativos da igreja, por nome */
    public static function ministerios(int $igrejaId): array
    {
        $nomes = [];
        $ministerios = IgrejaContexto::semFiltro(fn () => VolunteerMinistryQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByActive(true)
            ->orderByName()
            ->find());
        foreach ($ministerios as $ministerio) {
            $nomes[(int) $ministerio->getId()] = (string) $ministerio->getName();
        }

        return $nomes;
    }

    /** @return ?string erro */
    public static function adicionarExclusividade(int $igrejaId, int $a, int $b): ?string
    {
        $ministerios = self::ministerios($igrejaId);
        if ($a === $b || !isset($ministerios[$a], $ministerios[$b])) {
            return gettext('Escolha dois ministérios diferentes desta igreja.');
        }
        [$a, $b] = [min($a, $b), max($a, $b)];
        $existe = ExclusividadeMinisterioQuery::create()->filterByMinisterioA($a)->filterByMinisterioB($b)->count() > 0;
        if (!$existe) {
            (new ExclusividadeMinisterio())->setIgrejaId($igrejaId)->setMinisterioA($a)->setMinisterioB($b)->save();
        }

        return null;
    }

    public static function removerExclusividade(int $igrejaId, int $id): void
    {
        ExclusividadeMinisterioQuery::create()->filterByIgrejaId($igrejaId)->filterById($id)->delete();
    }
}
