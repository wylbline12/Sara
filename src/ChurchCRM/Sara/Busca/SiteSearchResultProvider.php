<?php

namespace ChurchCRM\Sara\Busca;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\PaginaQuery;
use ChurchCRM\model\ChurchCRM\SermaoQuery;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Site\SiteService;
use ChurchCRM\Search\BaseSearchResultProvider;
use ChurchCRM\Search\SearchResult;
use ChurchCRM\Search\SearchResultGroup;
use Propel\Runtime\ActiveQuery\Criteria;

/** Páginas, posts e pregações do site, para quem pode editar o site. */
class SiteSearchResultProvider extends BaseSearchResultProvider
{
    private const LIMITE = 10;

    public function __construct()
    {
        $this->pluralNoun = 'Site';
    }

    public function getSearchResults(string $SearchQuery): SearchResultGroup
    {
        $usuario = AuthenticationManager::getCurrentUser();
        $palavras = TermosDeBusca::palavras($SearchQuery);
        if (!$usuario->isEditarSiteEnabled() || $palavras === []) {
            return $this->formatSearchGroup();
        }
        $igrejas = IgrejaContexto::filtro();
        $raiz = SystemURLs::getRootPath();

        $paginas = IgrejaContexto::semFiltro(function () use ($palavras, $igrejas) {
            $consulta = PaginaQuery::create();
            if ($igrejas !== null) {
                $consulta->filterByIgrejaId($igrejas, Criteria::IN);
            }
            foreach ($palavras as $palavra) {
                $consulta->filterByTitulo(TermosDeBusca::like($palavra), Criteria::LIKE);
            }

            return $consulta->orderByAtualizadoEm(Criteria::DESC)->limit(self::LIMITE)->find();
        });
        foreach ($paginas as $pagina) {
            $post = $pagina->getTipo() === SiteService::POST;
            $this->searchResults[] = new SearchResult(
                'site-' . $pagina->getTipo() . '-' . $pagina->getId(),
                ($post ? gettext('Post') : gettext('Página')) . ': ' . $pagina->getTitulo(),
                $raiz . ($post ? '/v2/site/posts/' : '/v2/site/paginas/') . $pagina->getId()
            );
        }

        $sermoes = IgrejaContexto::semFiltro(function () use ($palavras, $igrejas) {
            $consulta = SermaoQuery::create();
            if ($igrejas !== null) {
                $consulta->filterByIgrejaId($igrejas, Criteria::IN);
            }
            foreach ($palavras as $i => $palavra) {
                $like = TermosDeBusca::like($palavra);
                $consulta->condition("t{$i}", 'Sermao.Titulo LIKE ?', $like)
                    ->condition("p{$i}", 'Sermao.Pregador LIKE ?', $like)
                    ->condition("s{$i}", 'Sermao.Serie LIKE ?', $like)
                    ->where(["t{$i}", "p{$i}", "s{$i}"], Criteria::LOGICAL_OR);
            }

            return $consulta->orderByData(Criteria::DESC)->limit(self::LIMITE)->find();
        });
        foreach ($sermoes as $sermao) {
            $this->searchResults[] = new SearchResult(
                'site-pregacao-' . $sermao->getId(),
                gettext('Pregação') . ': ' . $sermao->getTitulo() . ($sermao->getPregador() ? ' · ' . $sermao->getPregador() : ''),
                $raiz . '/v2/site/pregacoes/' . $sermao->getId()
            );
        }

        return $this->formatSearchGroup();
    }
}
