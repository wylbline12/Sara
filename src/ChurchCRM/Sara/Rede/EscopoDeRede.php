<?php

namespace ChurchCRM\Sara\Rede;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\Portal\Auth\PortalMemberUser;
use ChurchCRM\Sara\Acesso\AcessoService;

/**
 * Modelo de equipes (G12): cada usuário vê o seu ramo da rede de discipulado, ele e todos abaixo
 * dele, em qualquer nível, e também tudo o que está ligado às outras funções que ele tem (um
 * ministério que coordena, uma equipe de escala ou uma célula que lidera; ver FuncoesDoUsuario).
 * O Master (administrador) e quem tem um papel de escritório (Pastor, Secretaria, Tesouraria) veem
 * a igreja toda.
 */
class EscopoDeRede
{
    private const PAPEIS_AMPLOS = ['pastor', 'secretaria', 'tesouraria'];

    /** @var array<int, list<int>|null> */
    private static array $cache = [];

    private static bool $resolvendo = false;

    private static bool $livre = false;

    private static ?FuncoesDoUsuario $funcoes = null;

    /** @var list<int>|null */
    private static ?array $pessoas = null;

    /** Fica restrito ao ramo quem não tem nenhum papel de escritório, inclusive quem não tem papel. */
    public static function papeisRestringem(array $papeis): bool
    {
        return array_intersect($papeis, self::PAPEIS_AMPLOS) === [];
    }

    /**
     * Pessoas que o usuário logado pode ver, ou null quando ele não é restrito ao ramo.
     *
     * @return list<int>|null
     */
    public static function ids(): ?array
    {
        if (self::$resolvendo || self::$livre) {
            return null;
        }
        self::$resolvendo = true;
        try {
            if (!AuthenticationManager::isUserAuthenticated()) {
                return null;
            }

            return self::idsDe(AuthenticationManager::getCurrentUser());
        } catch (\Throwable) {
            return null;
        } finally {
            self::$resolvendo = false;
        }
    }

    /** @return list<int>|null */
    public static function idsDe(User $usuario): ?array
    {
        $eu = (int) $usuario->getPersonId();
        if (array_key_exists($eu, self::$cache)) {
            return self::$cache[$eu];
        }
        $resultado = null;
        if (!$usuario instanceof PortalMemberUser && !$usuario->isAdmin() && self::papeisRestringem(AcessoService::papeisDe((int) $usuario->getId())) && !RedeDeDiscipulado::veTudo($usuario)) {
            $filhos = [];
            foreach (\ChurchCRM\model\ChurchCRM\RedeDiscipuladoQuery::create()->find() as $linha) {
                $filhos[(int) $linha->getDiscipuladorId()][] = (int) $linha->getDiscipuloId();
            }
            $resultado = array_merge([$eu], RedeDeDiscipulado::descendentes($filhos, $eu));
        }

        return self::$cache[$eu] = $resultado;
    }

    /**
     * O que vem das outras funções do usuário restrito, ou null quando não há restrição. Se não der
     * para ler as funções, o usuário fica só com o ramo.
     */
    public static function funcoes(): ?FuncoesDoUsuario
    {
        if (self::ids() === null) {
            return null;
        }
        if (self::$funcoes === null) {
            try {
                self::$funcoes = self::semEscopo(static fn (): FuncoesDoUsuario => FuncoesDoUsuario::de(AuthenticationManager::getCurrentUser()));
            } catch (\Throwable) {
                self::$funcoes = new FuncoesDoUsuario();
            }
        }

        return self::$funcoes;
    }

    /**
     * Pessoas que o usuário restrito pode ver: o ramo mais as pessoas ligadas às suas funções. Null
     * quando não há restrição.
     *
     * @return list<int>|null
     */
    public static function pessoas(): ?array
    {
        $ramo = self::ids();
        if ($ramo === null) {
            return null;
        }

        return self::$pessoas ??= self::unir($ramo, self::funcoes()?->pessoas ?? []);
    }

    /**
     * @param list<int> $ramo
     * @param list<int> $daFuncao
     *
     * @return list<int>
     */
    public static function unir(array $ramo, array $daFuncao): array
    {
        return array_values(array_unique(array_merge($ramo, $daFuncao)));
    }

    /** @var list<int>|null */
    private static ?array $celulas = null;

    /**
     * Células que o usuário restrito pode ver (as lideradas por alguém do seu ramo), ou null quando
     * não há restrição.
     *
     * @return list<int>|null
     */
    public static function celulas(): ?array
    {
        if (self::ids() === null) {
            return null;
        }

        return self::$celulas ??= array_map('intval', \ChurchCRM\model\ChurchCRM\CelulaQuery::create()->select(['Id'])->find()->toArray());
    }

    /** @var list<int>|null */
    private static ?array $grupos = null;

    /**
     * Grupos que o usuário restrito pode ver (os que têm alguém do seu ramo e os das suas funções),
     * ou null quando não há restrição.
     *
     * @return list<int>|null
     */
    public static function grupos(): ?array
    {
        $ramo = self::ids();
        if ($ramo === null) {
            return null;
        }

        return self::$grupos ??= self::unir(array_map('intval', \ChurchCRM\model\ChurchCRM\Person2group2roleP2g2rQuery::create()
            ->filterByPersonId($ramo)
            ->select(['GroupId'])
            ->find()
            ->toArray()), self::funcoes()?->grupos ?? []);
    }

    /** @var list<int>|null */
    private static ?array $eventosDeOutrasEquipes = null;

    /**
     * Eventos voltados só a grupos que o usuário restrito não vê. Ele ainda vê esses eventos quando
     * o contato do evento é do seu ramo (ver eventoVisivel). Null quando não há restrição.
     *
     * @return list<int>|null
     */
    public static function eventosDeOutrasEquipes(): ?array
    {
        $grupos = self::grupos();
        if ($grupos === null) {
            return null;
        }
        if (self::$eventosDeOutrasEquipes === null) {
            $publico = [];
            foreach (\ChurchCRM\model\ChurchCRM\EventAudienceQuery::create()->select(['EventId', 'GroupId'])->find()->toArray() as $linha) {
                $publico[(int) $linha['EventId']][] = (int) $linha['GroupId'];
            }
            self::$eventosDeOutrasEquipes = self::eventosForaDosGrupos($publico, $grupos, self::funcoes()?->eventos ?? []);
        }

        return self::$eventosDeOutrasEquipes;
    }

    /**
     * Eventos cujo público é só de grupos fora da lista. Evento sem público (o culto, um evento da
     * igreja toda) nunca entra: é de todos. Nem entra o evento de um ministério que o usuário coordena.
     *
     * @param array<int, list<int>> $publicoPorEvento evento => grupos do público
     * @param list<int>             $gruposVisiveis
     * @param list<int>             $eventosDasFuncoes
     *
     * @return list<int>
     */
    public static function eventosForaDosGrupos(array $publicoPorEvento, array $gruposVisiveis, array $eventosDasFuncoes = []): array
    {
        $fora = [];
        foreach ($publicoPorEvento as $evento => $grupos) {
            if ($grupos !== [] && array_intersect($grupos, $gruposVisiveis) === [] && !in_array((int) $evento, $eventosDasFuncoes, true)) {
                $fora[] = (int) $evento;
            }
        }

        return $fora;
    }

    /**
     * Um evento é visível para o ramo quando é da igreja toda, quando o público inclui um grupo do
     * ramo ou quando o contato principal ou o secundário é do ramo.
     *
     * @param list<int>|null $ramo
     * @param list<int>|null $deOutrasEquipes
     */
    public static function eventoVisivel(?array $ramo, ?array $deOutrasEquipes, int $eventoId, int $contato, int $contatoSecundario): bool
    {
        if ($ramo === null || $deOutrasEquipes === null || !in_array($eventoId, $deOutrasEquipes, true)) {
            return true;
        }

        return in_array($contato, $ramo, true) || in_array($contatoSecundario, $ramo, true);
    }

    /**
     * Roda sem o filtro do ramo, para conferências do próprio sistema (por exemplo, achar quem ainda
     * não está em nenhuma equipe). O filtro da igreja continua valendo.
     *
     * @template T
     *
     * @param callable(): T $acao
     *
     * @return T
     */
    public static function semEscopo(callable $acao): mixed
    {
        $antes = self::$resolvendo;
        self::$resolvendo = true;
        try {
            return $acao();
        } finally {
            self::$resolvendo = $antes;
        }
    }

    public static function permite(int $pessoaId): bool
    {
        $ids = self::pessoas();

        return $ids === null || in_array($pessoaId, $ids, true);
    }

    /**
     * Roda sem o filtro do ramo: para o que o sistema faz sozinho (aviso de pagamento, rotina) e
     * não em nome de quem está logado.
     *
     * @template T
     *
     * @param callable(): T $tarefa
     *
     * @return T
     */
    public static function semFiltro(callable $tarefa): mixed
    {
        $antes = self::$livre;
        self::$livre = true;
        try {
            return $tarefa();
        } finally {
            self::$livre = $antes;
        }
    }

    public static function limparCache(): void
    {
        self::$cache = [];
        self::$funcoes = null;
        self::$pessoas = null;
        self::$celulas = null;
        self::$grupos = null;
        self::$eventosDeOutrasEquipes = null;
    }
}
