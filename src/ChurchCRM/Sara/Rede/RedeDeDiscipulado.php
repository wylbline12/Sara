<?php

namespace ChurchCRM\Sara\Rede;

use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\RedeDiscipulado;
use ChurchCRM\model\ChurchCRM\RedeDiscipuladoQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\Sara\Acesso\AcessoService;

/**
 * A árvore de discipulado da igreja (pastor, 12, 144...). Cada pessoa pode ter mais de um
 * discipulador. O "ramo" de um líder é ele mais todos que estão abaixo dele, em qualquer nível.
 */
class RedeDeDiscipulado
{
    /** No modelo G12 cada líder forma os seus 12. É uma meta mostrada na tela, não uma trava. */
    public const DISCIPULOS_POR_LIDER = 12;

    /** Tamanho esperado de cada geração: 1 (topo), 12, 144, 1.728… */
    public static function rotuloDaGeracao(int $nivel): string
    {
        if ($nivel <= 0) {
            return gettext('Topo da rede');
        }

        return sprintf(gettext('Geração dos %s'), number_format(self::DISCIPULOS_POR_LIDER ** min($nivel, 6), 0, ',', '.'));
    }

    /** @return 'formando'|'completa'|'acima' situação dos 12 de um líder */
    public static function situacaoDos12(int $diretos): string
    {
        return match (true) {
            $diretos < self::DISCIPULOS_POR_LIDER => 'formando',
            $diretos === self::DISCIPULOS_POR_LIDER => 'completa',
            default => 'acima',
        };
    }

    /**
     * Quem um líder restrito pode colocar abaixo de alguém do seu ramo: gente que já está no ramo ou
     * que ainda não está em nenhuma equipe. Quem vê tudo pode mover qualquer pessoa.
     *
     * @param array<int, list<int>> $filhos
     */
    public static function podeReceber(array $filhos, bool $veTudo, int $eu, int $discipuloId): bool
    {
        if ($veTudo || in_array($discipuloId, self::descendentes($filhos, $eu), true)) {
            return true;
        }
        foreach ($filhos as $discipulos) {
            if (in_array($discipuloId, $discipulos, true)) {
                return false;
            }
        }

        return !isset($filhos[$discipuloId]) && $discipuloId !== $eu;
    }

    /**
     * Todos que estão abaixo da raiz, em qualquer nível (a raiz não entra). Seguro contra laços.
     *
     * @param array<int, list<int>> $filhos discipulador => discípulos diretos
     *
     * @return list<int>
     */
    public static function descendentes(array $filhos, int $raiz): array
    {
        $vistos = [$raiz => true];
        $fila = [$raiz];
        $resultado = [];
        while ($fila !== []) {
            $atual = array_shift($fila);
            foreach ($filhos[$atual] ?? [] as $filho) {
                if (!isset($vistos[$filho])) {
                    $vistos[$filho] = true;
                    $resultado[] = $filho;
                    $fila[] = $filho;
                }
            }
        }

        return $resultado;
    }

    /**
     * Ligar o discipulador ao discípulo cria um laço se for a mesma pessoa ou se o discipulador já
     * está abaixo do discípulo.
     *
     * @param array<int, list<int>> $filhos
     */
    public static function formariaLaco(array $filhos, int $discipuladorId, int $discipuloId): bool
    {
        return $discipuladorId === $discipuloId || in_array($discipuladorId, self::descendentes($filhos, $discipuloId), true);
    }

    /** @return array<int, list<int>> discipulador => discípulos diretos, da igreja informada */
    public static function filhosDaIgreja(int $igrejaId): array
    {
        $filhos = [];
        foreach (RedeDiscipuladoQuery::create()->filterByIgrejaId($igrejaId)->find() as $linha) {
            $filhos[(int) $linha->getDiscipuladorId()][] = (int) $linha->getDiscipuloId();
        }

        return $filhos;
    }

    /** @return list<int> quem está abaixo da pessoa, em qualquer nível */
    public static function ramo(int $igrejaId, int $pessoaId): array
    {
        return self::descendentes(self::filhosDaIgreja($igrejaId), $pessoaId);
    }

    /** O Master e quem gere usuários (o Pastor) enxergam e editam a rede inteira da igreja. */
    public static function veTudo(User $usuario): bool
    {
        return AcessoService::podeGerirUsuarios($usuario);
    }

    /** @param array<int, list<int>> $filhos */
    public static function podeEditar(User $operador, array $filhos, int $discipuladorId): bool
    {
        if (self::veTudo($operador)) {
            return true;
        }
        $eu = (int) $operador->getPersonId();

        return $discipuladorId === $eu || in_array($discipuladorId, self::descendentes($filhos, $eu), true);
    }

    /** @throws \InvalidArgumentException */
    public static function adicionar(int $igrejaId, User $operador, int $discipuloId, int $discipuladorId, \DateTimeImmutable $agora): RedeDiscipulado
    {
        foreach ([$discipuloId, $discipuladorId] as $id) {
            if ($id <= 0 || EscopoDeRede::semEscopo(fn () => PersonQuery::create()->filterById($id)->filterByIgrejaId($igrejaId)->findOne()) === null) {
                throw new \InvalidArgumentException(gettext('Escolha pessoas desta igreja.'));
            }
        }
        $filhos = self::filhosDaIgreja($igrejaId);
        if (!self::podeEditar($operador, $filhos, $discipuladorId)) {
            throw new \InvalidArgumentException(gettext('Você só pode colocar discípulos abaixo de você ou de quem está no seu ramo.'));
        }
        if (!self::podeReceber($filhos, self::veTudo($operador), (int) $operador->getPersonId(), $discipuloId)) {
            throw new \InvalidArgumentException(gettext('Essa pessoa já está na equipe de outro líder. Peça ao pastor para movê-la.'));
        }
        if (self::formariaLaco($filhos, $discipuladorId, $discipuloId)) {
            throw new \InvalidArgumentException(gettext('Essa ligação criaria um círculo: a pessoa não pode discipular quem está acima dela.'));
        }
        $existente = RedeDiscipuladoQuery::create()->filterByIgrejaId($igrejaId)->filterByDiscipuloId($discipuloId)->filterByDiscipuladorId($discipuladorId)->findOne();
        if ($existente !== null) {
            return $existente;
        }
        $linha = (new RedeDiscipulado())
            ->setIgrejaId($igrejaId)
            ->setDiscipuloId($discipuloId)
            ->setDiscipuladorId($discipuladorId)
            ->setCriadoEm($agora);
        $linha->save();

        return $linha;
    }

    /** @throws \InvalidArgumentException */
    public static function remover(int $igrejaId, User $operador, int $discipuloId, int $discipuladorId): void
    {
        if (!self::podeEditar($operador, self::filhosDaIgreja($igrejaId), $discipuladorId)) {
            throw new \InvalidArgumentException(gettext('Você não pode alterar esta parte da rede.'));
        }
        RedeDiscipuladoQuery::create()->filterByIgrejaId($igrejaId)->filterByDiscipuloId($discipuloId)->filterByDiscipuladorId($discipuladorId)->delete();
    }

    /**
     * Pessoas da igreja que podem entrar na rede pelas mãos do operador: o ramo dele e quem ainda
     * não está em nenhuma equipe (todas, para quem vê tudo).
     *
     * @return array<int, string> id => nome
     */
    public static function candidatos(int $igrejaId, User $operador, int $limite = 1000): array
    {
        $filhos = self::filhosDaIgreja($igrejaId);
        $veTudo = self::veTudo($operador);
        $eu = (int) $operador->getPersonId();
        $pessoas = EscopoDeRede::semEscopo(fn () => PersonQuery::create()->filterByIgrejaId($igrejaId)->orderByFirstName()->orderByLastName()->limit($limite)->find());
        $candidatos = [];
        foreach ($pessoas as $pessoa) {
            $id = (int) $pessoa->getId();
            if (self::podeReceber($filhos, $veTudo, $eu, $id)) {
                $candidatos[$id] = $pessoa->getFullName();
            }
        }

        return $candidatos;
    }

    /** @return list<int> quem tem discípulos e não tem discipulador acima: o topo de cada árvore */
    public static function raizes(int $igrejaId): array
    {
        $filhos = self::filhosDaIgreja($igrejaId);
        $comDiscipulador = [];
        foreach ($filhos as $lista) {
            foreach ($lista as $id) {
                $comDiscipulador[$id] = true;
            }
        }

        return array_values(array_filter(array_keys($filhos), static fn (int $id): bool => !isset($comDiscipulador[$id])));
    }

    public static function temDiscipulos(int $pessoaId): bool
    {
        return RedeDiscipuladoQuery::create()->filterByDiscipuladorId($pessoaId)->count() > 0;
    }

    /**
     * Árvore a partir de uma raiz, com no máximo $profundidade níveis; repete uma pessoa que tem
     * dois discipuladores, mas nunca entra em círculo.
     *
     * @param array<int, list<int>> $filhos
     * @param array<int, string>    $nomes
     *
     * @return array{id: int, nome: string, filhos: list<array<string, mixed>>}
     */
    public static function arvore(array $filhos, array $nomes, int $raiz, int $profundidade = 8, array $caminho = []): array
    {
        $caminho[$raiz] = true;
        $no = ['id' => $raiz, 'nome' => $nomes[$raiz] ?? ('#' . $raiz), 'filhos' => []];
        if ($profundidade > 0) {
            foreach ($filhos[$raiz] ?? [] as $filho) {
                if (!isset($caminho[$filho])) {
                    $no['filhos'][] = self::arvore($filhos, $nomes, $filho, $profundidade - 1, $caminho);
                }
            }
        }

        return $no;
    }

    /** @param list<int> $ids @return array<int, string> */
    public static function nomes(array $ids): array
    {
        $nomes = [];
        if ($ids === []) {
            return $nomes;
        }
        foreach (PersonQuery::create()->filterById(array_values(array_unique($ids)))->find() as $pessoa) {
            $nomes[(int) $pessoa->getId()] = $pessoa->getFullName();
        }

        return $nomes;
    }
}
