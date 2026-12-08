<?php

namespace ChurchCRM\Search;

use ChurchCRM\Sara\Busca\ProvedoresDeBusca;

class SearchResultGroup implements \JsonSerializable
{
    public string $groupName;
    public array $results;
    public string $key;

    public function __construct(string $groupName, array $results, string $key = '')
    {
        $this->groupName = $groupName;
        $this->results = $results;
        $this->key = $key;
    }

    public function icon(): string
    {
        return ProvedoresDeBusca::icone($this->key);
    }

    public function jsonSerialize(): array
    {
        return [
            'text'     => $this->groupName,
            'key'      => $this->key,
            'icon'     => $this->icon(),
            'children' => $this->results,
        ];
    }
}
