<?php

/**
 * SARA copyright line, crediting ChurchCRM (MIT),, shared by the logged-in and logged-out footers.
 *
 * Required input: $copyrightAttribution (the SystemURLs::attributed() source key).
 */

use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Service\SystemService;
use ChurchCRM\Utils\InputUtils;

?>
<b>Emauz</b> &copy; <?= InputUtils::escapeHTML((string) SystemService::getCopyrightDate()) ?> ·
<?= InputUtils::escapeHTML(gettext('baseado no')) ?> <a href="<?= InputUtils::escapeAttribute(SystemURLs::attributed('https://churchcrm.io', $copyrightAttribution)) ?>" target="_blank" rel="noopener noreferrer">ChurchCRM</a> (<?= InputUtils::escapeHTML(gettext('licença MIT')) ?>)
