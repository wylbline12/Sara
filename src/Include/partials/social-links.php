<?php

/**
 * The church's own social profile links (Admin → church info), shared by the logged-in and logged-out footers.
 *
 * Optional input: $socialLinkSeparator (raw HTML placed between links, default none).
 */

use ChurchCRM\dto\ChurchMetaData;
use ChurchCRM\Utils\InputUtils;

$socialLinks = ChurchMetaData::getChurchSocialLinks();
$socialLinkSeparator ??= '';

foreach ($socialLinks as $index => $socialLink) {
    if ($index > 0) {
        echo $socialLinkSeparator;
    }
    ?>
<a href="<?= InputUtils::escapeAttribute($socialLink['url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= InputUtils::escapeAttribute($socialLink['label']) ?>">
  <i class="<?= InputUtils::escapeAttribute($socialLink['icon']) ?>"></i>
</a>
    <?php
}
