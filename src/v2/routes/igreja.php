<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

$app->post('/igreja-ativa', 'trocarIgrejaAtiva')->add(new CSRFMiddleware());

function trocarIgrejaAtiva(Request $request, Response $response): Response
{
    $body = (array) $request->getParsedBody();
    IgrejaContexto::trocar((int) ($body['igreja'] ?? -1));

    return SlimUtils::renderRedirect($response, IgrejaContexto::caminhoDeRetorno((string) ($body['voltar'] ?? ''), SystemURLs::getRootPath()));
}
