<?php

namespace ChurchCRM\Sara\Privacidade;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\model\ChurchCRM\AcessoSensivel;
use ChurchCRM\model\ChurchCRM\AcessoSensivelQuery;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use ChurchCRM\Utils\LoggerUtils;

/**
 * Registra quem leu ou mudou um dado sensível (LGPD, art. 37): anotações pastorais e o que mais
 * for marcado como sensível. Uma falha ao registrar não impede o uso, mas fica no log.
 */
final class RegistroDeAcesso
{
    public const VER = 'ver';
    public const CRIAR = 'criar';
    public const EDITAR = 'editar';
    public const EXCLUIR = 'excluir';
    public const EXPORTAR = 'exportar';
    public const ANONIMIZAR = 'anonimizar';

    public const POR_PAGINA = 50;

    public static function registrar(string $tipo, string $acao, ?int $igrejaId, ?int $pessoaId = null, ?int $registroId = null): void
    {
        try {
            $usuario = AuthenticationManager::getCurrentUser();
            (new AcessoSensivel())
                ->setIgrejaId($igrejaId)
                ->setUsuarioId((int) $usuario->getId())
                ->setTipo(mb_substr($tipo, 0, 30))
                ->setAcao(mb_substr($acao, 0, 20))
                ->setPessoaId($pessoaId !== null && $pessoaId > 0 ? $pessoaId : null)
                ->setRegistroId($registroId)
                ->setIp(mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45))
                ->setEm(new \DateTimeImmutable())
                ->save();
        } catch (\Throwable $erro) {
            LoggerUtils::getAppLogger()->warning('Acesso a dado sensível não registrado: ' . $erro->getMessage());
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
        ];
    }

    /** @return array<string, string> */
    public static function tipos(): array
    {
        return [
            'anotacao_pastoral' => gettext('Anotações pastorais'),
            'dados_titular' => gettext('Dados do titular'),
        ];
    }

    /**
     * Os registros mais recentes primeiro.
     *
     * @param array{de?: ?\DateTimeImmutable, ate?: ?\DateTimeImmutable, tipo?: string, usuario?: int, pessoa?: int} $filtros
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
        if (($filtros['usuario'] ?? 0) > 0) {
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
                'usuario' => $nomes[(int) $a->getUsuarioId()] ?? '#' . (int) $a->getUsuarioId(),
                'pessoa' => $a->getPessoaId() !== null ? ($nomes[(int) $a->getPessoaId()] ?? '#' . (int) $a->getPessoaId()) : '',
            ], $acessos),
            'total' => $total,
        ];
    }
}
