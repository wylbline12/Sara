<?php

namespace ChurchCRM\Sara\Site;

use ChurchCRM\model\ChurchCRM\Pagina;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\model\ChurchCRM\VersaoDaPagina;
use ChurchCRM\model\ChurchCRM\VersaoDaPaginaQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use Propel\Runtime\ActiveQuery\Criteria;

/**
 * Histórico de uma página ou post do site: uma cópia a cada vez que é salvo com mudanças, até as
 * 30 mais recentes. Restaurar carrega a cópia no editor; só vira o conteúdo atual quando salva.
 */
final class VersoesDaPagina
{
    public const MAXIMO = 30;

    /** @return array<string, mixed> o que a versão guarda da página */
    public static function conteudo(Pagina $pagina): array
    {
        return [
            'titulo' => (string) $pagina->getTitulo(),
            'slug' => (string) $pagina->getSlug(),
            'status' => (string) $pagina->getStatus(),
            'seoTitulo' => (string) ($pagina->getSeoTitulo() ?? ''),
            'seoDescricao' => (string) ($pagina->getSeoDescricao() ?? ''),
            'resumo' => (string) ($pagina->getResumo() ?? ''),
            'capa' => (string) ($pagina->getCapa() ?? ''),
            'blocos' => json_decode((string) $pagina->getBlocos(), true) ?: [],
        ];
    }

    public function registrar(Pagina $pagina, ?int $usuarioId): void
    {
        $json = (string) json_encode(self::conteudo($pagina), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $hash = sha1($json);
        $ultima = IgrejaContexto::semFiltro(fn () => VersaoDaPaginaQuery::create()
            ->filterByPaginaId((int) $pagina->getId())
            ->orderByCriadoEm(Criteria::DESC)
            ->orderById(Criteria::DESC)
            ->findOne());
        if ($ultima !== null && $ultima->getHash() === $hash) {
            return;
        }
        (new VersaoDaPagina())
            ->setPaginaId((int) $pagina->getId())
            ->setIgrejaId((int) $pagina->getIgrejaId())
            ->setConteudo($json)
            ->setHash($hash)
            ->setCriadoEm(new \DateTimeImmutable())
            ->setCriadoPor($usuarioId)
            ->save();

        $antigas = IgrejaContexto::semFiltro(fn () => VersaoDaPaginaQuery::create()
            ->filterByPaginaId((int) $pagina->getId())
            ->orderByCriadoEm(Criteria::DESC)
            ->orderById(Criteria::DESC)
            ->offset(self::MAXIMO)
            ->limit(1000)
            ->select(['Id'])
            ->find()
            ->toArray());
        if ($antigas !== []) {
            IgrejaContexto::semFiltro(fn () => VersaoDaPaginaQuery::create()->filterById($antigas, Criteria::IN)->delete());
        }
    }

    /** @return list<array{id: int, criadoEm: string, autor: string, titulo: string, status: string}> da mais recente para a mais antiga */
    public function lista(int $igrejaId, int $paginaId): array
    {
        $versoes = IgrejaContexto::semFiltro(fn () => VersaoDaPaginaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByPaginaId($paginaId)
            ->orderByCriadoEm(Criteria::DESC)
            ->orderById(Criteria::DESC)
            ->find());
        $autores = [];
        $lista = [];
        foreach ($versoes as $versao) {
            /** @var VersaoDaPagina $versao */
            $conteudo = json_decode((string) $versao->getConteudo(), true) ?: [];
            $usuario = $versao->getCriadoPor();
            if ($usuario !== null && !isset($autores[$usuario])) {
                $autores[$usuario] = (string) IgrejaContexto::semFiltro(fn () => PersonQuery::create()->findPk($usuario))?->getFullName();
            }
            $lista[] = [
                'id' => (int) $versao->getId(),
                'criadoEm' => (string) $versao->getCriadoEm('c'),
                'autor' => $usuario === null ? '' : $autores[$usuario],
                'titulo' => (string) ($conteudo['titulo'] ?? ''),
                'status' => (string) ($conteudo['status'] ?? ''),
            ];
        }

        return $lista;
    }

    /** @return array<string, mixed>|null */
    public function versao(int $igrejaId, int $paginaId, int $id): ?array
    {
        $versao = IgrejaContexto::semFiltro(fn () => VersaoDaPaginaQuery::create()
            ->filterByIgrejaId($igrejaId)
            ->filterByPaginaId($paginaId)
            ->findPk($id));
        if ($versao === null) {
            return null;
        }
        $conteudo = json_decode((string) $versao->getConteudo(), true);

        return is_array($conteudo) ? $conteudo + ['blocos' => []] : null;
    }

    public function excluirDa(int $paginaId): void
    {
        IgrejaContexto::semFiltro(fn () => VersaoDaPaginaQuery::create()->filterByPaginaId($paginaId)->delete());
    }
}
