<?php

namespace ChurchCRM\Sara\Busca;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\VolunteerMinistryQuery;
use ChurchCRM\Search\BaseSearchResultProvider;
use ChurchCRM\Search\SearchResult;
use ChurchCRM\Search\SearchResultGroup;
use ChurchCRM\Volunteer\Service\VolunteerAuthorizationService;
use Propel\Runtime\ActiveQuery\Criteria;

/** Ministérios que a pessoa pode administrar: todos para o gestor geral, os dela para o coordenador. */
class MinisterioSearchResultProvider extends BaseSearchResultProvider
{
    private const LIMITE = 10;

    public function __construct()
    {
        $this->pluralNoun = 'Ministries';
    }

    public function getSearchResults(string $SearchQuery): SearchResultGroup
    {
        $usuario = AuthenticationManager::getCurrentUser();
        $palavras = TermosDeBusca::palavras($SearchQuery);
        $autorizacao = new VolunteerAuthorizationService();
        $global = $autorizacao->isGlobalManager($usuario);
        $meus = $global ? [] : $autorizacao->getManagedMinistryIds($usuario);
        if ($palavras === [] || (!$global && $meus === [])) {
            return $this->formatSearchGroup();
        }

        $consulta = VolunteerMinistryQuery::create()->filterByActive(true);
        if (!$global) {
            $consulta->filterById($meus, Criteria::IN);
        }
        foreach ($palavras as $palavra) {
            $consulta->filterByName(TermosDeBusca::like($palavra), Criteria::LIKE);
        }
        foreach ($consulta->orderByName()->limit(self::LIMITE)->find() as $ministerio) {
            $this->searchResults[] = new SearchResult(
                'ministerio-' . $ministerio->getId(),
                (string) $ministerio->getName(),
                SystemURLs::getRootPath() . '/ministries/' . $ministerio->getId()
            );
        }

        return $this->formatSearchGroup();
    }
}
