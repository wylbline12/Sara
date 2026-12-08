<?php

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\model\ChurchCRM\EventTypeQuery;
use ChurchCRM\model\ChurchCRM\VolunteerNotification;
use ChurchCRM\model\ChurchCRM\VolunteerNotificationQuery;
use ChurchCRM\model\ChurchCRM\ContatoWhatsAppQuery;
use ChurchCRM\Sara\Aplicativo\WhatsApp\AvisosPorWhatsApp;
use ChurchCRM\Sara\Aplicativo\WhatsApp\FalhaNoWhatsApp;
use ChurchCRM\Sara\Escala\RegrasDaIgreja;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Service\FlashService;
use ChurchCRM\Service\SystemService;
use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\Volunteer\Service\VolunteerEventService;
use ChurchCRM\Volunteer\Service\VolunteerScheduleService;
use ChurchCRM\Volunteer\Service\VolunteerScheduleTopUp;
use ChurchCRM\view\PageHeader;
use Propel\Runtime\ActiveQuery\Criteria;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\PhpRenderer;

// Served at /admin/ministry-settings — the '/admin' prefix comes from
// MvcAppFactory::create(), and AdminRoleAuthMiddleware gates the whole app, so
// this page is administrators-only without any check of its own.
//
// The one home of the Volunteer Management settings, following the Member Portal
// precedent. They are deliberately in no System Settings category.
$ministrySettingsHandler = function (Request $request, Response $response): Response {
    $renderer = new PhpRenderer(__DIR__ . '/../views/');

    // Delivery health, installation-wide (this is an administrator's page, so
    // no coordinator scoping): terminal failures are the number to act on,
    // queued rows say whether the drain is keeping up, and the last timer-job
    // run says whether it is running at all.
    $failedCount = VolunteerNotificationQuery::create()
        ->filterByStatus(VolunteerNotification::STATUS_FAILED)
        ->count();
    $pendingCount = VolunteerNotificationQuery::create()
        ->filterByStatus(VolunteerNotification::STATUS_PENDING)
        ->count();
    $recentFailures = [];
    foreach (
        VolunteerNotificationQuery::create()
            ->filterByStatus(VolunteerNotification::STATUS_FAILED)
            ->orderByLastAttemptDate('DESC')
            ->limit(10)
            ->find() as $row
    ) {
        $person = $row->getPerson();
        $recentFailures[] = [
            'type' => (string) $row->getType(),
            'person' => $person === null ? '' : $person->getFullName(),
            'lastAttempt' => $row->getLastAttemptDate('Y-m-d H:i') ?? '',
            'error' => (string) ($row->getLastError() ?? ''),
        ];
    }

    // D31: the choices for the ministry events' default type. Empty means "the type named
    // Other", which the label says only when there is one.
    $otherTypeId = null;
    $eventTypeChoices = [];
    foreach (EventTypeQuery::create()->filterByActive(1)->orderByName()->find() as $type) {
        $eventTypeChoices[] = ['value' => (string) $type->getId(), 'label' => (string) $type->getName()];
        if (strcasecmp((string) $type->getName(), VolunteerEventService::OTHER_EVENT_TYPE_NAME) === 0) {
            $otherTypeId ??= (int) $type->getId();
        }
    }
    array_unshift($eventTypeChoices, [
        'value' => '',
        'label' => $otherTypeId === null
            ? gettext('None: the event type is chosen for each event')
            : sprintf(gettext('Not set: use "%s"'), VolunteerEventService::OTHER_EVENT_TYPE_NAME),
    ]);

    $headerButtons = PageHeader::buttons([
        ['label' => gettext('Open the Ministry Dashboard'), 'url' => '/ministries/dashboard', 'icon' => 'fa-arrow-up-right-from-square'],
    ]);

    return $renderer->render($response, 'ministry-settings.php', [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => gettext('Ministry Settings'),
        'sPageSubtitle' => gettext('Choose how far ahead schedules are filled and when reminders go out, and check that the background jobs are running.'),
        'aBreadcrumbs' => PageHeader::breadcrumbs([
            [gettext('Admin'), '/admin/'],
            [gettext('Ministry Settings')],
        ]),
        'sPageHeaderButtons' => $headerButtons,
        'iLeadHours' => (int) SystemConfig::getValue('iVolunteerReminderLeadHours'),
        'iHorizonWeeks' => VolunteerScheduleService::horizonWeeks(),
        'iMinHorizonWeeks' => VolunteerScheduleService::MIN_HORIZON_WEEKS,
        'iMaxHorizonWeeks' => VolunteerScheduleService::MAX_HORIZON_WEEKS,
        'aEventTypeChoices' => $eventTypeChoices,
        'aLastTopUp' => VolunteerScheduleTopUp::lastResult(),
        'iFailedCount' => $failedCount,
        'iPendingCount' => $pendingCount,
        'aRecentFailures' => $recentFailures,
        'sLastTimerJobsRun' => (string) SystemConfig::getValue(SystemService::TIMER_JOBS_LAST_RUN_CONFIG),
        // The supported entry point for the outbox drain is the CLI runner —
        // the same command src/cli/timerjobs.php documents.
        'sTimerJobsHint' => '0,15,30,45 * * * * /usr/bin/php /path/to/churchcrm/cli/timerjobs.php',
        'aWhatsApp' => [
            'configurado' => AvisosPorWhatsApp::configurado(),
            'contatos' => ContatoWhatsAppQuery::create()
                ->_if(IgrejaContexto::filtro() !== null)->filterByIgrejaId(IgrejaContexto::filtro(), Criteria::IN)->_endif()
                ->count(),
        ],
    ] + dadosDosConflitos());
};

/** A igreja cujas regras de conflito a página ajusta: a ativa; null quando "todas" está escolhida. */
function igrejaDasRegras(): ?int
{
    $ativa = IgrejaContexto::ativaId();

    return $ativa === IgrejaContexto::TODAS ? null : ($ativa ?? IgrejaContexto::SEDE);
}

/** @return array<string, mixed> */
function dadosDosConflitos(): array
{
    $igreja = igrejaDasRegras();
    $flash = FlashService::take();

    return [
        'iIgrejaRegras' => $igreja,
        'aRotulosRegras' => RegrasDaIgreja::rotulos(),
        'aRegras' => $igreja === null ? [] : RegrasDaIgreja::daIgreja($igreja),
        'aExclusividades' => $igreja === null ? [] : RegrasDaIgreja::exclusividades($igreja),
        'aMinisterios' => $igreja === null ? [] : RegrasDaIgreja::ministerios($igreja),
        'sGlobalMessage' => $flash['message'] ?? '',
        'sGlobalMessageClass' => $flash['class'] ?? 'success',
    ];
}

function voltarParaConflitos(Response $response, array $erros, string $sucesso): Response
{
    if ($erros === []) {
        FlashService::set($sucesso);
    } else {
        FlashService::set(implode(' ', $erros), 'danger');
    }

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/admin/ministry-settings#conflitos');
}

$app->post('/ministry-settings/conflitos', function (Request $request, Response $response): Response {
    $igreja = igrejaDasRegras();
    $erros = $igreja === null
        ? [gettext('Escolha uma igreja no topo da página para ajustar as regras.')]
        : RegrasDaIgreja::salvar($igreja, (array) $request->getParsedBody());

    return voltarParaConflitos($response, $erros, gettext('Regras de conflito salvas.'));
})->add(new CSRFMiddleware());

$app->post('/ministry-settings/exclusividades', function (Request $request, Response $response): Response {
    $igreja = igrejaDasRegras();
    $dados = (array) $request->getParsedBody();
    $erro = $igreja === null
        ? gettext('Escolha uma igreja no topo da página para ajustar as regras.')
        : RegrasDaIgreja::adicionarExclusividade($igreja, (int) ($dados['a'] ?? 0), (int) ($dados['b'] ?? 0));

    return voltarParaConflitos($response, $erro === null ? [] : [$erro], gettext('Par de ministérios exclusivos adicionado.'));
})->add(new CSRFMiddleware());

$app->post('/ministry-settings/exclusividades/{id:[0-9]+}/remover', function (Request $request, Response $response, array $args): Response {
    $igreja = igrejaDasRegras();
    if ($igreja !== null) {
        RegrasDaIgreja::removerExclusividade($igreja, (int) $args['id']);
    }

    return voltarParaConflitos($response, [], gettext('Par de ministérios removido.'));
})->add(new CSRFMiddleware());

$app->post('/ministry-settings/whatsapp/teste', function (Request $request, Response $response): Response {
    try {
        (new AvisosPorWhatsApp())->testar((string) (((array) $request->getParsedBody())['telefone'] ?? ''));
        FlashService::set(gettext('Mensagem de teste enviada. Confira o WhatsApp do número.'));
    } catch (InvalidArgumentException $e) {
        FlashService::set($e->getMessage(), 'danger');
    } catch (FalhaNoWhatsApp $e) {
        FlashService::set(gettext('O teste não foi entregue:') . ' ' . $e->getMessage(), 'danger');
    }

    return SlimUtils::renderRedirect($response, SystemURLs::getRootPath() . '/admin/ministry-settings#whatsapp');
})->add(new CSRFMiddleware());

$app->get('/ministry-settings', $ministrySettingsHandler);
$app->get('/ministry-settings/', $ministrySettingsHandler);
