<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Busca\ProvedoresDeBusca;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\PhpRenderer;

$app->get('/search', function (Request $request, Response $response): Response {
    $renderer = new PhpRenderer('templates/search/');

    $query  = trim($request->getQueryParams()['q'] ?? '');
    $groups = [];

    if (mb_strlen($query) >= 2) {
        $groups = ProvedoresDeBusca::buscar($query);
    }

    $totalResults = (int) array_sum(array_map(fn ($g) => count($g->results), $groups));

    $pageArgs = [
        'sRootPath'    => SystemURLs::getRootPath(),
        'sPageTitle'   => gettext('Search Results'),
        'query'        => $query,
        'groups'       => $groups,
        'totalResults' => $totalResults,
    ];

    return $renderer->render($response, 'search-results.php', $pageArgs);
});
