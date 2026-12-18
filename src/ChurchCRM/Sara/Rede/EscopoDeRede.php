<?php

namespace ChurchCRM\Sara\Rede;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\Portal\Auth\PortalMemberUser;
use ChurchCRM\Sara\Acesso\AcessoService;

/**
 * Modelo de equipes (G12): cada usuário vê o seu ramo da rede de discipulado, ele e todos abaixo
 * dele, em qualquer nível. O Master (administrador) e quem tem um papel de escritório (Pastor,
 * Secretaria, Tesouraria) veem a igreja toda.
 */
class EscopoDeRede
{
    private const PAPEIS_AMPLOS = ['pastor', 'secretaria', 'tesouraria'];

    /** @var array<int, list<int>|null> */
    private static array $cache = [];

    private static bool $resolvendo = false;

    private static bool $livre = false;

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

    public static function permite(int $pessoaId): bool
    {
        $ids = self::ids();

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
        self::$celulas = null;
    }
}
