<?php

namespace ChurchCRM\Sara\Rede;

use ChurchCRM\model\ChurchCRM\Equipe;
use ChurchCRM\model\ChurchCRM\EquipeQuery;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\User;

/**
 * Equipe = um líder da rede de discipulado e todo o seu ramo. O sistema só guarda o nome da
 * equipe de cada líder; os membros vêm da própria rede.
 */
class EquipeDaRede
{
    /**
     * Líderes acima da pessoa, de qualquer nível (a pessoa fica de fora).
     *
     * @param array<int, list<int>> $filhos
     *
     * @return list<int>
     */
    public static function lideresDe(array $filhos, int $pessoaId): array
    {
        $lideres = [];
        foreach (array_keys($filhos) as $lider) {
            if ($lider !== $pessoaId && in_array($pessoaId, RedeDeDiscipulado::descendentes($filhos, $lider), true)) {
                $lideres[] = $lider;
            }
        }

        return $lideres;
    }

    /** Nome usado enquanto o líder não deu um nome à equipe. */
    public static function nomePadrao(string $nomeDoLider): string
    {
        $primeiro = trim(explode(' ', trim($nomeDoLider))[0] ?? '');

        return sprintf(gettext('Equipe de %s'), $primeiro !== '' ? $primeiro : gettext('líder'));
    }

    /** @param list<int> $lideres @return array<int, string> líder => nome da equipe */
    public static function nomes(int $igrejaId, array $lideres): array
    {
        if ($lideres === []) {
            return [];
        }
        $gravados = [];
        foreach (EquipeQuery::create()->filterByIgrejaId($igrejaId)->filterByLiderId($lideres)->find() as $linha) {
            $gravados[(int) $linha->getLiderId()] = (string) $linha->getNome();
        }
        $pessoas = RedeDeDiscipulado::nomes($lideres);
        $nomes = [];
        foreach ($lideres as $lider) {
            $nomes[$lider] = $gravados[$lider] ?? self::nomePadrao($pessoas[$lider] ?? '');
        }

        return $nomes;
    }

    public static function nome(int $igrejaId, int $liderId): string
    {
        return self::nomes($igrejaId, [$liderId])[$liderId];
    }

    /**
     * As equipes (líderes com discípulos) que o usuário pode ver: todas para quem vê a rede toda;
     * senão a própria e as do seu ramo.
     *
     * @return list<array{lider: int, nome: string, membros: int}>
     */
    public static function visiveis(int $igrejaId, User $usuario): array
    {
        $filhos = RedeDeDiscipulado::filhosDaIgreja($igrejaId);
        $lideres = array_keys($filhos);
        if (!RedeDeDiscipulado::veTudo($usuario)) {
            $eu = (int) $usuario->getPersonId();
            $permitidos = array_merge([$eu], RedeDeDiscipulado::descendentes($filhos, $eu));
            $lideres = array_values(array_intersect($lideres, $permitidos));
        }
        $nomes = self::nomes($igrejaId, $lideres);
        $equipes = [];
        foreach ($lideres as $lider) {
            $equipes[] = ['lider' => $lider, 'nome' => $nomes[$lider], 'membros' => count(RedeDeDiscipulado::descendentes($filhos, $lider))];
        }
        usort($equipes, static fn (array $a, array $b): int => strcasecmp($a['nome'], $b['nome']));

        return $equipes;
    }

    /**
     * Equipes a que a pessoa pertence (a dela, se for líder, e as de quem está acima).
     *
     * @return list<array{lider: int, nome: string}>
     */
    public static function daPessoa(int $igrejaId, int $pessoaId): array
    {
        $filhos = RedeDeDiscipulado::filhosDaIgreja($igrejaId);
        $lideres = self::lideresDe($filhos, $pessoaId);
        if (isset($filhos[$pessoaId])) {
            array_unshift($lideres, $pessoaId);
        }
        $nomes = self::nomes($igrejaId, $lideres);

        return array_map(static fn (int $l): array => ['lider' => $l, 'nome' => $nomes[$l]], $lideres);
    }

    /**
     * A equipe pedida na tela (id do líder), só se o usuário puder vê-la; senão null.
     *
     * @param list<array{lider: int, nome: string, membros: int}> $visiveis
     */
    public static function pedida(array $visiveis, mixed $valor): ?int
    {
        $id = (int) (is_scalar($valor) ? $valor : 0);

        return $id > 0 && in_array($id, array_column($visiveis, 'lider'), true) ? $id : null;
    }

    /** @return list<int> o líder e todos abaixo dele */
    public static function idsDaEquipe(int $igrejaId, int $liderId): array
    {
        return array_merge([$liderId], RedeDeDiscipulado::ramo($igrejaId, $liderId));
    }

    /**
     * Números da equipe: gente, células, visitantes em acompanhamento e vendas da cantina no período.
     *
     * @return array{membros: int, celulas: int, participantes: int, visitantes: int, cantinaVendas: int, cantinaTotal: int}
     */
    public static function indicadores(int $igrejaId, int $liderId, string $de, string $ate): array
    {
        $ids = self::idsDaEquipe($igrejaId, $liderId);
        $celulas = \ChurchCRM\model\ChurchCRM\CelulaQuery::create()->filterByIgrejaId($igrejaId)->filterByAtiva(true)->filterByLiderId($ids)->find();
        $celulaIds = [];
        foreach ($celulas as $celula) {
            $celulaIds[] = (int) $celula->getId();
        }
        $participantes = $celulaIds === [] ? 0 : \ChurchCRM\model\ChurchCRM\MembroDaCelulaQuery::create()->filterByCelulaId($celulaIds)->count();
        $visitantes = \ChurchCRM\model\ChurchCRM\AcompanhamentoQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByEncerrado(false)
            ->filterByResponsavelId($ids)
            ->count();
        $cantina = \ChurchCRM\Sara\Cantina\RelatorioDaCantina::agregar(\ChurchCRM\Sara\Cantina\RelatorioDaCantina::carregar($igrejaId, $de, $ate, $ids));

        return [
            'membros'       => count($ids),
            'celulas'       => count($celulaIds),
            'participantes' => $participantes,
            'visitantes'    => $visitantes,
            'cantinaVendas' => $cantina['vendas'],
            'cantinaTotal'  => $cantina['total'],
        ];
    }

    /** @throws \InvalidArgumentException */
    public static function salvarNome(int $igrejaId, User $operador, int $liderId, string $nome): Equipe
    {
        $nome = trim((string) preg_replace('/\s+/u', ' ', strip_tags($nome)));
        if ($nome === '') {
            throw new \InvalidArgumentException(gettext('Dê um nome à equipe.'));
        }
        if (PersonQuery::create()->filterById($liderId)->filterByIgrejaId($igrejaId)->findOne() === null) {
            throw new \InvalidArgumentException(gettext('Escolha um líder desta igreja.'));
        }
        if (!RedeDeDiscipulado::podeEditar($operador, RedeDeDiscipulado::filhosDaIgreja($igrejaId), $liderId)) {
            throw new \InvalidArgumentException(gettext('Você só pode dar nome à sua equipe ou às do seu ramo.'));
        }
        $linha = EquipeQuery::create()->filterByIgrejaId($igrejaId)->filterByLiderId($liderId)->findOne() ?? (new Equipe())->setIgrejaId($igrejaId)->setLiderId($liderId);
        $linha->setNome(mb_substr($nome, 0, 80))->save();

        return $linha;
    }
}
