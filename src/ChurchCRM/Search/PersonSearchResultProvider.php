<?php

namespace ChurchCRM\Search;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\model\ChurchCRM\PersonQuery;
use ChurchCRM\Sara\Busca\TermosDeBusca;
use ChurchCRM\Utils\LoggerUtils;
use Propel\Runtime\ActiveQuery\Criteria;

class PersonSearchResultProvider extends BaseSearchResultProvider
{
    public function __construct()
    {
        $this->pluralNoun = 'Persons';
    }

    public function getSearchResults(string $SearchQuery): SearchResultGroup
    {
        if (SystemConfig::getBooleanValue('bSearchIncludePersons')) {
            $this->addSearchResults($this->getPersonSearchResultsByPartialName($SearchQuery));
        }

        return $this->formatSearchGroup();
    }

    /**
     * Cada palavra precisa aparecer no nome completo ("ana souza" acha Ana Maria Souza); e-mail
     * casa com o texto inteiro; telefone e CPF casam pelos dígitos, com ou sem máscara.
     *
     * @return SearchResult[]
     */
    private function getPersonSearchResultsByPartialName(string $SearchQuery): array
    {
        $searchResults = [];

        try {
            $palavras = TermosDeBusca::palavras($SearchQuery);
            if ($palavras === []) {
                return [];
            }
            $people = PersonQuery::create();
            $nome = [];
            foreach ($palavras as $i => $palavra) {
                $people->condition("nome{$i}", "CONCAT_WS(' ', Person.FirstName, Person.MiddleName, Person.LastName) LIKE ?", TermosDeBusca::like($palavra), \PDO::PARAM_STR);
                $nome[] = "nome{$i}";
            }
            $people->combine($nome, Criteria::LOGICAL_AND, 'nome');
            $qualquer = ['nome'];
            $texto = TermosDeBusca::like(trim($SearchQuery));
            foreach (['Email', 'WorkEmail'] as $coluna) {
                $people->condition($coluna, "Person.{$coluna} LIKE ?", $texto, \PDO::PARAM_STR);
                $qualquer[] = $coluna;
            }
            $digitos = TermosDeBusca::digitos($SearchQuery);
            if ($digitos !== '') {
                foreach (['HomePhone', 'CellPhone', 'WorkPhone', 'Cpf'] as $coluna) {
                    $people->condition($coluna, TermosDeBusca::soDigitos("Person.{$coluna}") . ' LIKE ?', TermosDeBusca::like($digitos), \PDO::PARAM_STR);
                    $qualquer[] = $coluna;
                }
            }
            $people->where($qualquer, Criteria::LOGICAL_OR)
                ->filterByLiving()
                ->orderByLastName()
                ->orderByFirstName()
                ->limit(SystemConfig::getIntValue('bSearchIncludePersonsMax'));

            foreach ($people->find() as $person) {
                $searchResults[] = new SearchResult('person-' . $person->getId(), $person->getFullName(), $person->getViewURI());
            }
        } catch (\Exception $e) {
            LoggerUtils::getAppLogger()->warning($e->getMessage());
        }

        return $searchResults;
    }
}
