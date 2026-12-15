<?php

namespace ChurchCRM\Sara\Igreja;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\model\ChurchCRM\Family;
use ChurchCRM\model\ChurchCRM\IgrejaQuery;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\SiteQuery;
use ChurchCRM\model\ChurchCRM\User;
use ChurchCRM\model\ChurchCRM\UsuarioIgrejaQuery;
use ChurchCRM\Portal\Auth\PortalMemberUser;

/**
 * Qual igreja da rede o usuário logado está vendo, e quais ele pode ver.
 *
 * Sem usuário logado (instalação, CLI, páginas públicas) não há restrição.
 */
final class IgrejaContexto
{
    public const SESSAO = 'sara_igreja_ativa';
    public const TODAS = 0;
    public const SEDE = 1;
    /** Id que nenhuma igreja tem: o usuário não alcança a igreja deste endereço. */
    public const NENHUMA = -1;

    /** @var int[]|null */
    private static ?array $acessiveis = null;
    private static ?int $usuarioCache = null;
    private static bool $resolvendo = false;
    private static int $semFiltro = 0;
    /** @var array<string, ?int> */
    private static array $enderecos = [];

    /**
     * Igrejas que filtram as consultas agora; null quando nada deve ser filtrado.
     *
     * @return int[]|null
     */
    public static function filtro(): ?array
    {
        if (self::$semFiltro > 0 || self::$resolvendo) {
            return null;
        }
        $acessiveis = self::idsAcessiveis();
        if ($acessiveis === null) {
            return null;
        }
        $ativa = self::ativaId();

        return $ativa === self::TODAS ? $acessiveis : [$ativa];
    }

    /**
     * Se o usuário logado pode abrir este registro pelo endereço direto: ele pertence a uma das
     * igrejas que o usuário acessa (não só a ativa), ou é o próprio cadastro ou a própria família.
     * Registros sem igreja (ou cuja igreja não se pode determinar) sempre passam.
     */
    public static function alcanca(object $registro): bool
    {
        if (!method_exists($registro, 'getIgrejaId')) {
            return true;
        }
        $igreja = $registro->getIgrejaId();
        $acessiveis = self::idsAcessiveis();
        if ($igreja === null || $acessiveis === null || in_array((int) $igreja, $acessiveis, true)) {
            return true;
        }
        $eu = self::$usuarioCache;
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

    public static function podeVer(?int $igrejaId): bool
    {
        if ($igrejaId === null) {
            return true;
        }
        $filtro = self::filtro();

        return $filtro === null || in_array($igrejaId, $filtro, true);
    }

    /**
     * Igreja ativa na sessão: o id de uma igreja ou TODAS. Null sem usuário logado.
     */
    public static function ativaId(): ?int
    {
        $acessiveis = self::idsAcessiveis();
        if ($acessiveis === null) {
            return null;
        }
        $naSessao = isset($_SESSION[self::SESSAO]) ? (int) $_SESSION[self::SESSAO] : self::igrejaDoEndereco();

        return self::escolherAtiva($naSessao, $acessiveis);
    }

    /**
     * A igreja guardada na sessão quando ela ainda é acessível; senão a primeira acessível.
     * TODAS só vale para quem acessa mais de uma igreja.
     *
     * @param int[] $acessiveis não vazio
     */
    public static function escolherAtiva(?int $naSessao, array $acessiveis): int
    {
        if ($naSessao === self::TODAS && count($acessiveis) > 1) {
            return self::TODAS;
        }
        if ($naSessao !== null && in_array($naSessao, $acessiveis, true)) {
            return $naSessao;
        }

        return $acessiveis[0];
    }

    /**
     * Caminho para onde voltar depois de trocar de igreja: só páginas do próprio sistema.
     */
    public static function caminhoDeRetorno(string $voltar, string $raiz): string
    {
        $caminho = (string) parse_url($voltar, PHP_URL_PATH);
        $consulta = (string) parse_url($voltar, PHP_URL_QUERY);
        $valido = parse_url($voltar, PHP_URL_HOST) === null
            && parse_url($voltar, PHP_URL_SCHEME) === null
            && str_starts_with($caminho, $raiz . '/')
            && !str_starts_with($caminho, '//')
            && !str_contains($caminho, '\\');

        if (!$valido) {
            return $raiz . '/';
        }

        return $caminho . ($consulta !== '' ? '?' . $consulta : '');
    }

    /**
     * Igreja onde um registro novo é criado: a ativa, ou a primeira acessível quando a visão é "todas".
     */
    public static function igrejaParaNovoRegistro(): ?int
    {
        $ativa = self::ativaId();
        if ($ativa === self::TODAS) {
            return self::idsAcessiveis()[0];
        }

        return $ativa;
    }

    public static function trocar(int $igrejaId): bool
    {
        $acessiveis = self::idsAcessiveis();
        if ($acessiveis === null) {
            return false;
        }
        $permitido = self::escolherAtiva($igrejaId, $acessiveis) === $igrejaId;
        if ($permitido) {
            $_SESSION[self::SESSAO] = $igrejaId;
        }

        return $permitido;
    }

    /**
     * Ids das igrejas que o usuário logado pode ver, em ordem de exibição; null sem usuário logado.
     *
     * @return int[]|null
     */
    public static function idsAcessiveis(): ?array
    {
        $usuario = self::usuarioLogado();
        if ($usuario === null) {
            self::$acessiveis = null;
            self::$usuarioCache = null;

            return null;
        }
        if (self::$acessiveis !== null && self::$usuarioCache === $usuario->getPersonId()) {
            return self::$acessiveis;
        }

        self::$resolvendo = true;
        try {
            $ids = self::resolverAcesso($usuario);
            $doEndereco = self::igrejaDoEndereco();
            if ($doEndereco !== null) {
                $ids = self::acessoPeloEndereco($ids, $doEndereco, $usuario->isAdmin());
                if ($ids === []) {
                    $ids = [self::NENHUMA];
                }
            }
        } catch (\Throwable) {
            // Banco ainda sem as tabelas de igreja (atualização pendente): nada é filtrado até ela rodar.
            return null;
        } finally {
            self::$resolvendo = false;
        }
        self::$acessiveis = $ids === [] ? [self::SEDE] : $ids;
        self::$usuarioCache = $usuario->getPersonId();

        return self::$acessiveis;
    }

    /**
     * Executa sem o filtro por igreja (ex.: verificação de conflitos de escala entre igrejas).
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
        self::$acessiveis = null;
        self::$usuarioCache = null;
        self::$enderecos = [];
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

    /**
     * Quem entra pelo endereço de uma igreja só vê essa igreja; sem acesso a ela, nada.
     * O Master continua vendo todas (o endereço só define a igreja com que ele começa).
     *
     * @param int[] $acessiveis igrejas que o usuário alcança
     *
     * @return int[]
     */
    public static function acessoPeloEndereco(array $acessiveis, int $igrejaDoEndereco, bool $master = false): array
    {
        if (!in_array($igrejaDoEndereco, $acessiveis, true)) {
            return [];
        }

        return $master ? $acessiveis : [$igrejaDoEndereco];
    }

    /** Igreja cadastrada para o endereço atual (campo Endereço da igreja ou domínio do site), ou null se nenhuma. */
    public static function igrejaDoEndereco(?string $host = null): ?int
    {
        $host = self::normalizarEndereco($host ?? (string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($host === '') {
            return null;
        }
        if (array_key_exists($host, self::$enderecos)) {
            return self::$enderecos[$host];
        }
        $id = self::semFiltro(function () use ($host): ?int {
            $igreja = IgrejaQuery::create()->filterByDominio($host)->findOne();
            if ($igreja !== null) {
                return (int) $igreja->getId();
            }
            $site = SiteQuery::create()->filterByDominio($host)->findOne();

            return $site !== null ? (int) $site->getIgrejaId() : null;
        });

        return self::$enderecos[$host] = $id;
    }

    /** Se o usuário pode usar o sistema pelo endereço atual (sem endereço cadastrado, sempre pode). */
    public static function podeEntrarPeloEndereco(User $usuario): bool
    {
        try {
            $doEndereco = self::igrejaDoEndereco();
            if ($doEndereco === null) {
                return true;
            }
            self::$resolvendo = true;
            try {
                return self::acessoPeloEndereco(self::resolverAcesso($usuario), $doEndereco, $usuario->isAdmin()) !== [];
            } finally {
                self::$resolvendo = false;
            }
        } catch (\Throwable) {
            return true;
        }
    }

    /** @return int[] */
    private static function resolverAcesso(User $usuario): array
    {
        if ($usuario instanceof PortalMemberUser) {
            $pessoa = PersonQuery::create()->findPk($usuario->getPersonId());

            return $pessoa === null ? [] : [(int) $pessoa->getIgrejaId()];
        }

        $consulta = IgrejaQuery::create()->orderByOrdem()->orderById();
        if (!$usuario->isAdmin()) {
            $permitidas = UsuarioIgrejaQuery::create()
                ->filterByUsuarioId($usuario->getPersonId())
                ->select(['IgrejaId'])
                ->find()
                ->toArray();
            if ($permitidas === []) {
                return [];
            }
            $consulta->filterById(array_map('intval', $permitidas))->filterByAtiva(true);
        }

        return array_map('intval', $consulta->select(['Id'])->find()->toArray());
    }

    private static function usuarioLogado(): ?User
    {
        if (self::$resolvendo) {
            return null;
        }
        self::$resolvendo = true;
        try {
            return AuthenticationManager::isUserAuthenticated() ? AuthenticationManager::getCurrentUser() : null;
        } catch (\Throwable) {
            return null;
        } finally {
            self::$resolvendo = false;
        }
    }
}
