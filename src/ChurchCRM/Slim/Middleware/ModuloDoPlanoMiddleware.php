<?php

namespace ChurchCRM\Slim\Middleware;

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Sara\Venda\Licenca;
use ChurchCRM\Service\FlashService;
use Laminas\Diactoros\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/** Barra o acesso direto, pelo endereço, a um módulo que o plano da licença não inclui. */
class ModuloDoPlanoMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!preg_match('#/v2(/.*)?$#', $request->getUri()->getPath(), $partes)) {
            return $handler->handle($request);
        }
        $modulo = Licenca::moduloDoEndereco(rtrim($partes[1] ?? '', '/'));
        if ($modulo === null || Licenca::tem($modulo)) {
            return $handler->handle($request);
        }

        FlashService::set(gettext('Este módulo não está incluído no plano da igreja. Fale com o suporte para mudar de plano.'), 'warning');

        return (new Response())->withStatus(302)->withHeader('Location', SystemURLs::getRootPath() . '/v2/licenca');
    }
}
