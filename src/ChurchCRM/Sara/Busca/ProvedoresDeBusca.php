<?php

namespace ChurchCRM\Sara\Busca;

use ChurchCRM\Search\AddressSearchResultProvider;
use ChurchCRM\Search\BaseSearchResultProvider;
use ChurchCRM\Search\CalendarEventSearchResultProvider;
use ChurchCRM\Search\FamilySearchResultProvider;
use ChurchCRM\Search\FinanceDepositSearchResultProvider;
use ChurchCRM\Search\FinancePaymentSearchResultProvider;
use ChurchCRM\Search\GroupSearchResultProvider;
use ChurchCRM\Search\PersonSearchResultProvider;
use ChurchCRM\Search\SearchResultGroup;

/** A busca global inteira: quem procura o quê, em que ordem, e o ícone de cada grupo. */
final class ProvedoresDeBusca
{
    public const ICONES = [
        'Persons'          => 'fa-user',
        'Families'         => 'fa-house',
        'Groups'           => 'fa-users',
        'Address'          => 'fa-map-pin',
        'Deposits'         => 'fa-building',
        'Payments'         => 'fa-credit-card',
        'Calendar Events'  => 'fa-calendar',
        'Ministries'       => 'fa-hand-holding-heart',
        'Site'             => 'fa-globe',
    ];

    /** @return list<BaseSearchResultProvider> */
    public static function todos(): array
    {
        return [
            new PersonSearchResultProvider(),
            new AddressSearchResultProvider(),
            new FamilySearchResultProvider(),
            new GroupSearchResultProvider(),
            new FinanceDepositSearchResultProvider(),
            new FinancePaymentSearchResultProvider(),
            new CalendarEventSearchResultProvider(),
            new MinisterioSearchResultProvider(),
            new SiteSearchResultProvider(),
        ];
    }

    /** @return list<SearchResultGroup> só os grupos que acharam algo */
    public static function buscar(string $busca): array
    {
        $grupos = [];
        foreach (self::todos() as $provedor) {
            $grupo = $provedor->getSearchResults($busca);
            if (count($grupo->results) > 0) {
                $grupos[] = $grupo;
            }
        }

        return $grupos;
    }

    public static function icone(string $chave): string
    {
        return self::ICONES[$chave] ?? 'fa-magnifying-glass';
    }
}
