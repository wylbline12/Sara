<?php

declare(strict_types=1);

namespace ChurchCRM\Service;

use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use Tester\Assert;

require dirname(__DIR__, 2) . '/bootstrap.php';

function curl_init(string $url): object
{
    $GLOBALS['telemetryRequests'][] = $url;
    return new \stdClass();
}
function curl_setopt_array(object $handle, array $options): bool { return true; }
function curl_exec(object $handle): string { return 'Ok'; }
function curl_getinfo(object $handle, int $option): int { return 200; }

putenv('CHURCHCRM_DISABLE_POSTHOG_TELEMETRY');
putenv('PHP_TEST_DISPOSABLE_DB');
SystemURLs::init('', [], APP_ROOT);

$value = static fn (string $value) => new class($value) {
    public function __construct(private string $value) {}
    public function getValue(): string { return $this->value; }
    public function setValue(string $value): void { $this->value = $value; }
    public function getType(): string { return 'internal'; }
};
(new \ReflectionProperty(SystemConfig::class, 'configs'))->setValue(null, [
    'sInstallDataProfile' => $value('production'),
    'sInstallSource' => $value('wizard'),
    'sSystemID' => $value('church-guid'),
    'sLanguage' => $value('pt_BR'),
    'sTelemetryLevel' => $value(TelemetryService::LEVEL_FULL),
]);
(new \ReflectionProperty(TelemetryService::class, 'milestonePath'))
    ->setValue(null, sys_get_temp_dir() . '/sara-milestones-' . bin2hex(random_bytes(6)) . '.php');
$GLOBALS['telemetryRequests'] = [];

// SARA has no telemetry project: nothing leaves the server, even at the full level.
Assert::same('', \POSTHOG_PROJECT_KEY);
Assert::false(TelemetryService::isEnabled());

TelemetryService::captureSchemaInstalled(true);
TelemetryService::capturePageView('/v2/people/list');
TelemetryService::captureUpgradeStarted('7.9.0.29');
TelemetryService::captureInstallFailure('database_connection');

Assert::same([], $GLOBALS['telemetryRequests']);
