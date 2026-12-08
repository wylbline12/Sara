<?php

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\Person;
use ChurchCRM\Portal\Auth\LoginAsPerson;
use ChurchCRM\Portal\Auth\PortalContext;
use ChurchCRM\Sara\Aplicativo\NotificacoesPush;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\Utils\LoggerUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Routing\RouteCollectorProxy;

// Notificações no celular: liga e desliga neste aparelho e manda uma de teste.
// Quem entrou "como outra pessoa" não inscreve o próprio aparelho na conta dela.
$group->group('/notificacoes', function (RouteCollectorProxy $notificacoes): void {
    $pessoa = static function (Request $request): Person {
        $person = PortalContext::person();
        if (!$person instanceof Person) {
            throw new HttpNotFoundException($request);
        }

        return $person;
    };

    $notificacoes->post('', function (Request $request, Response $response) use ($pessoa): Response {
        $person = $pessoa($request);
        if (LoginAsPerson::isActive()) {
            return SlimUtils::renderJSON($response, ['message' => gettext('Ao entrar como outra pessoa, não dá para ligar as notificações dela no seu aparelho.')], 403);
        }
        try {
            (new NotificacoesPush())->inscrever($person, (array) $request->getParsedBody(), $request->getHeaderLine('User-Agent'));
        } catch (InvalidArgumentException $e) {
            return SlimUtils::renderJSON($response, ['message' => $e->getMessage()], 400);
        }

        return SlimUtils::renderJSON($response, ['success' => true]);
    });

    $notificacoes->post('/desligar', function (Request $request, Response $response) use ($pessoa): Response {
        (new NotificacoesPush())->cancelar($pessoa($request), (string) (((array) $request->getParsedBody())['endpoint'] ?? ''));

        return SlimUtils::renderJSON($response, ['success' => true]);
    });

    $notificacoes->post('/teste', function (Request $request, Response $response) use ($pessoa): Response {
        $person = $pessoa($request);
        try {
            $entregues = (new NotificacoesPush())->enviar(
                (int) $person->getId(),
                gettext('Notificações ligadas'),
                gettext('É assim que os avisos das suas escalas vão chegar.'),
                SystemURLs::getRootPath() . '/portal/',
                'teste'
            );
        } catch (Throwable $e) {
            LoggerUtils::getAppLogger()->warning('Test push notification failed', ['erro' => $e->getMessage()]);
            $entregues = 0;
        }

        return $entregues > 0
            ? SlimUtils::renderJSON($response, ['success' => true])
            : SlimUtils::renderJSON($response, ['message' => gettext('Não conseguimos entregar a notificação de teste. Desligue e ligue de novo neste aparelho.')], 502);
    });
});
