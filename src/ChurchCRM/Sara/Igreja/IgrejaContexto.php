<?php

namespace ChurchCRM\Sara\Igreja;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\model\ChurchCRM\Family;
use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;

/**
 * Cada instalação do Emauz atende uma única igreja (cada venda é uma instalação com banco próprio).
 * A igreja da instalação é a primeira cadastrada; linhas de outras igrejas, herdadas de quando o
 * sistema era multi-igreja, continuam no banco mas não aparecem.
 */
final class IgrejaContexto
{
    public const SEDE = 1;

    private static ?int $id = null;
    private static bool $resolvendo = false;
    private static int $semFiltro = 0;

    /** A igreja desta instalação. */
    public static function id(): int
    {
        if (self::$id !== null) {
            return self::$id;
        }
        try {
            $primeira = self::semFiltro(fn () => IgrejaQuery::create()->orderByOrdem()->orderById()->select(['Id'])->findOne());
        } catch (\Throwable) {
            // Banco ainda sem a tabela de igrejas (instalação em andamento).
            return self::SEDE;
        }

        return self::$id = $primeira === null ? self::SEDE : (int) $primeira;
    }

    /**
     * Igrejas que filtram as consultas agora: a da instalação para quem está logado; null quando
     * nada deve ser filtrado (instalação, CLI, páginas públicas e trechos marcados com semFiltro).
     *
     * @return int[]|null
     */
    public static function filtro(): ?array
    {
        if (self::$semFiltro > 0 || self::$resolvendo || !self::temUsuarioLogado()) {
            return null;
        }

        return [self::id()];
    }

    /** A igreja da instalação para quem está logado; null sem usuário logado. */
    public static function ativaId(): ?int
    {
        return self::temUsuarioLogado() ? self::id() : null;
    }

    /** Todo registro novo nasce na igreja da instalação. */
    public static function igrejaParaNovoRegistro(): int
    {
        return self::id();
    }

    /**
     * Se o usuário logado pode abrir este registro pelo endereço direto: ele é da igreja da
     * instalação, ou é o próprio cadastro ou a própria família. Registros sem igreja sempre passam.
     */
    public static function alcanca(object $registro): bool
    {
        if (!method_exists($registro, 'getIgrejaId')) {
            return true;
        }
        $igreja = $registro->getIgrejaId();
        if ($igreja === null || !self::temUsuarioLogado() || (int) $igreja === self::id()) {
            return true;
        }
        $eu = self::pessoaLogada();
        if ($eu === null) {
            return false;
        }
        if ($registro instanceof Person) {
            return (int) $registro->getId() === $eu;
        }
        if ($registro instanceof Family) {
            return (int) $registro->getId() === (int) self::semFiltro(fn () => PersonQuery::create()->findPk($eu)?->getFamId());
        }

        return false;
    }

    /**
     * Executa sem o filtro por igreja (ex.: leitura das páginas públicas do site).
     *
     * @template T
     *
     * @param callable(): T $fn
     *
     * @return T
     */
    public static function semFiltro(callable $fn): mixed
    {
        self::$semFiltro++;
        try {
            return $fn();
        } finally {
            self::$semFiltro--;
        }
    }

    public static function limparCache(): void
    {
        self::$id = null;
    }

    /** Endereço como o sistema o compara: minúsculo, sem porta, sem www e sem barra. */
    public static function normalizarEndereco(string $host): string
    {
        $host = strtolower(trim($host));
        $host = (string) preg_replace('#^https?://#', '', $host);
        $host = explode('/', $host)[0];
        $host = (string) preg_replace('/:\d+$/', '', $host);

        return (string) preg_replace('/^www\./', '', $host);
    }

    private static function temUsuarioLogado(): bool
    {
        return self::pessoaLogada() !== null;
    }

    private static function pessoaLogada(): ?int
    {
        if (self::$resolvendo) {
            return null;
        }
        self::$resolvendo = true;
        try {
            return AuthenticationManager::isUserAuthenticated() ? (int) AuthenticationManager::getCurrentUser()->getPersonId() : null;
        } catch (\Throwable) {
            return null;
        } finally {
            self::$resolvendo = false;
        }
    }
}
