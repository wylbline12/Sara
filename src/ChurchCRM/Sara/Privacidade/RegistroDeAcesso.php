<?php

namespace ChurchCRM\Sara\Privacidade;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\model\ChurchCRM\AcessoSensivel;
use ChurchCRM\model\ChurchCRM\AcessoSensivelQuery;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use Propel\Runtime\ActiveQuery\Criteria;
use ChurchCRM\Utils\LoggerUtils;

/**
 * A auditoria da LGPD (art. 37): quem leu ou mudou um dado sensível (anotações pastorais, a ficha
 * de saúde da Revisão de Vidas), quem mexeu no financeiro, quem exportou dados de membros e quem
 * entrou como outra pessoa. Uma falha ao registrar não impede o uso, mas fica no log.
 */
final class RegistroDeAcesso
{
    public const VER = 'ver';
    public const CRIAR = 'criar';
    public const EDITAR = 'editar';
    public const EXCLUIR = 'excluir';
    public const EXPORTAR = 'exportar';
    public const ANONIMIZAR = 'anonimizar';
    public const ENTRAR = 'entrar';
    public const SAIR = 'sair';

    public const TIPO_FICHA_DA_REVISAO = 'ficha_revisao';
    public const TIPO_FINANCEIRO = 'financeiro';
    public const TIPO_EXPORTACAO = 'exportacao_membros';
    public const TIPO_ENTRAR_COMO = 'entrar_como';

    /** Quem age sem sessão (um webhook do PIX, o cron). */
    public const SISTEMA = 0;

    public const POR_PAGINA = 50;

    /**
     * @param ?int $usuarioId quem fez; null = o usuário da sessão, ou o sistema quando não há sessão
     */
    public static function registrar(string $tipo, string $acao, ?int $igrejaId, ?int $pessoaId = null, ?int $registroId = null, string $detalhe = '', ?int $usuarioId = null): void
    {
        try {
            (new AcessoSensivel())
                ->setIgrejaId($igrejaId)
                ->setUsuarioId($usuarioId ?? self::usuarioAtual())
                ->setTipo(mb_substr($tipo, 0, 30))
                ->setAcao(mb_substr($acao, 0, 20))
                ->setPessoaId($pessoaId !== null && $pessoaId > 0 ? $pessoaId : null)
                ->setRegistroId($registroId)
                ->setDetalhe(self::resumir($detalhe))
                ->setIp(mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45))
                ->setEm(new \DateTimeImmutable())
                ->save();
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->warning('Acesso a dado sensível não registrado: ' . $erro->getMessage());
        }
    }

    /** Uma exportação de dados de membros: o formato e quantas linhas ou páginas saíram. */
    public static function exportacao(string $detalhe, ?int $pessoaId = null): void
    {
        self::registrar(self::TIPO_EXPORTACAO, self::EXPORTAR, IgrejaContexto::id(), $pessoaId, null, $detalhe);
    }

    public static function resumir(string $detalhe): string
    {
        $detalhe = trim((string) preg_replace('/\s+/u', ' ', $detalhe));

        return mb_strlen($detalhe) > 255 ? mb_substr($detalhe, 0, 254) . '…' : $detalhe;
    }

    private static function usuarioAtual(): int
    {
        try {
            return (int) AuthenticationManager::getCurrentUser()->getId();
        } catch (\Throwable) {
            return self::SISTEMA;
        }
    }

    /** @return array<string, string> */
    public static function acoes(): array
    {
        return [
            self::VER => gettext('Leu'),
            self::CRIAR => gettext('Criou'),
            self::EDITAR => gettext('Editou'),
            self::EXCLUIR => gettext('Excluiu'),
            self::EXPORTAR => gettext('Exportou'),
            self::ANONIMIZAR => gettext('Anonimizou'),
            self::ENTRAR => gettext('Entrou como'),
            self::SAIR => gettext('Saiu de'),
        ];
    }

    /** @return array<string, string> */
    public static function tipos(): array
    {
        return [
            'anotacao_pastoral' => gettext('Anotações pastorais'),
            'dados_titular' => gettext('Dados do titular'),
            self::TIPO_FICHA_DA_REVISAO => gettext('Ficha de saúde da Revisão'),
            self::TIPO_FINANCEIRO => gettext('Financeiro'),
            self::TIPO_EXPORTACAO => gettext('Exportação de membros'),
            self::TIPO_ENTRAR_COMO => gettext('Entrar como outra pessoa'),
        ];
    }

    /**
     * Os registros mais recentes primeiro.
     *
     * @param array{de?: ?\DateTimeImmutable, ate?: ?\DateTimeImmutable, tipo?: string, acao?: string, usuario?: ?int, pessoa?: int} $filtros
     * @param int[]|null $igrejas null = todas
     *
     * @return array{linhas: list<array{acesso: AcessoSensivel, usuario: string, pessoa: string}>, total: int}
     */
    public static function consultar(array $filtros, ?array $igrejas, int $pagina): array
    {
        $consulta = AcessoSensivelQuery::create();
        if ($igrejas !== null) {
            $consulta->filterByIgrejaId($igrejas, Criteria::IN);
        }
        if (($filtros['de'] ?? null) !== null) {
            $consulta->filterByEm($filtros['de']->setTime(0, 0), Criteria::GREATER_EQUAL);
        }
        if (($filtros['ate'] ?? null) !== null) {
            $consulta->filterByEm($filtros['ate']->modify('+1 day')->setTime(0, 0), Criteria::LESS_THAN);
        }
        if (($filtros['tipo'] ?? '') !== '') {
            $consulta->filterByTipo($filtros['tipo']);
        }
        if (($filtros['acao'] ?? '') !== '') {
            $consulta->filterByAcao($filtros['acao']);
        }
        if (($filtros['usuario'] ?? null) !== null) {
            $consulta->filterByUsuarioId($filtros['usuario']);
        }
        if (($filtros['pessoa'] ?? 0) > 0) {
            $consulta->filterByPessoaId($filtros['pessoa']);
        }
        $total = $consulta->count();
        $acessos = iterator_to_array($consulta->orderByEm(Criteria::DESC)->orderById(Criteria::DESC)->offset(max(0, $pagina - 1) * self::POR_PAGINA)->limit(self::POR_PAGINA)->find());

        $ids = array_unique(array_filter(array_merge(
            array_map(static fn (AcessoSensivel $a): int => (int) $a->getUsuarioId(), $acessos),
            array_map(static fn (AcessoSensivel $a): int => (int) $a->getPessoaId(), $acessos)
        )));
        $nomes = [];
        if ($ids !== []) {
            foreach (PersonQuery::create()->filterById($ids, Criteria::IN)->find() as $pessoa) {
                $nomes[(int) $pessoa->getId()] = $pessoa->getFullName();
            }
        }

        return [
            'linhas' => array_map(static fn (AcessoSensivel $a): array => [
                'acesso' => $a,
                'usuario' => (int) $a->getUsuarioId() === self::SISTEMA ? gettext('Sistema') : ($nomes[(int) $a->getUsuarioId()] ?? '#' . (int) $a->getUsuarioId()),
                'pessoa' => $a->getPessoaId() !== null ? ($nomes[(int) $a->getPessoaId()] ?? '#' . (int) $a->getPessoaId()) : '',
            ], $acessos),
            'total' => $total,
        ];
    }
}
