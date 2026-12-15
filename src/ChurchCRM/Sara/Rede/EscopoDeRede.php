<?php

namespace ChurchCRM\Sara\Rede;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\Sara\Acesso\AcessoService;

/**
 * Quem é líder de equipe vê só o seu ramo da rede de discipulado (ele e todos abaixo dele).
 * Pastor, Master e quem tem um papel amplo (secretaria, tesouraria) continuam vendo a igreja toda.
 */
class EscopoDeRede
{
    private const PAPEIS_DE_LIDER = ['lider_celula', 'lider_equipe', 'lider_ministerio'];

    /** @var array<int, list<int>|null> */
    private static array $cache = [];

    private static bool $resolvendo = false;

    /** Só quem tem apenas papéis de líder fica restrito ao ramo; sem papel nenhum, nada muda. */
    public static function papeisRestringem(array $papeis): bool
    {
        return $papeis !== [] && array_diff($papeis, self::PAPEIS_DE_LIDER) === [];
    }

    /**
     * Pessoas que o usuário logado pode ver, ou null quando ele não é restrito ao ramo.
     *
     * @return list<int>|null
     */
    public static function ids(): ?array
    {
        if (self::$resolvendo) {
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
        if (!$usuario->isAdmin() && self::papeisRestringem(AcessoService::papeisDe((int) $usuario->getId())) && !RedeDeDiscipulado::veTudo($usuario)) {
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

    public static function limparCache(): void
    {
        self::$cache = [];
        self::$celulas = null;
    }
}
