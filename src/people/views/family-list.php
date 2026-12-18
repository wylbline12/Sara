<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\DateTimeUtils;
use ChurchCRM\Utils\InputUtils;

$sPageTitle = gettext('Families');
require SystemURLs::getDocumentRoot() . '/Include/Header.php';
/* @var $families ObjectCollection */

$canEditRecords = AuthenticationManager::getCurrentUser()->isEditRecordsEnabled();
$familyActiveStatus ??= 'active';
$filtrosMantidos = array_filter([
    'City' => $filterCity ?? '',
    'State' => $filterState ?? '',
    'geocoded' => ($filterGeocoded ?? 'all') === 'all' ? '' : $filterGeocoded,
], static fn ($valor): bool => $valor !== '');
$statusLinks = [];
foreach (['active' => gettext('Active'), 'inactive' => gettext('Inactive'), 'all' => gettext('All')] as $status => $rotulo) {
    $query = http_build_query($status === 'active' ? $filtrosMantidos : ['familyActiveStatus' => $status] + $filtrosMantidos);
    $statusLinks[$status] = [$rotulo, SystemURLs::getRootPath() . '/people/family' . ($query !== '' ? '?' . $query : '')];
}
$filtrosAtivos = count($filtrosMantidos);
?>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <?php if ($canEditRecords): ?>
    <a href="<?= SystemURLs::getRootPath() ?>/people/family/new" class="btn btn-primary">
        <i class="fa-solid fa-people-roof me-1"></i><?= gettext('Add New Family') ?>
    </a>
    <?php endif; ?>
    <nav class="btn-group ms-sm-auto sara-pessoas-situacao" aria-label="<?= gettext('Mostrar famílias') ?>">
        <?php foreach ($statusLinks as $status => [$rotulo, $url]): ?>
        <a href="<?= InputUtils::escapeAttribute($url) ?>" class="btn <?= $familyActiveStatus === $status ? 'btn-secondary active' : 'btn-outline-secondary' ?>"<?= $familyActiveStatus === $status ? ' aria-current="page"' : '' ?>><?= $rotulo ?></a>
        <?php endforeach; ?>
    </nav>
</div>

<div class="card sara-pessoas-lista">
    <div class="card-header flex-wrap gap-2">
        <h3 class="card-title">
            <?= gettext('Families') ?>
            <span class="badge bg-secondary-lt ms-1" id="families-count"><?= count($families) ?></span>
        </h3>
        <div class="card-actions btn-list">
            <button id="toggleFamilyFilters" type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#family-filters-panel" aria-expanded="<?= $filtrosAtivos > 0 ? 'true' : 'false' ?>" aria-controls="family-filters-panel">
                <i class="fa-solid fa-sliders me-1" aria-hidden="true"></i><?= gettext('Filters') ?>
                <?php if ($filtrosAtivos > 0): ?>
                <span class="badge bg-primary text-primary-fg ms-1"><?= $filtrosAtivos ?></span>
                <?php endif; ?>
            </button>
        </div>
    </div>
    <div id="family-filters-panel" class="collapse<?= $filtrosAtivos > 0 ? ' show' : '' ?>">
        <div class="card-body border-bottom bg-body-tertiary">
            <form id="family-filters" method="get" action="<?= SystemURLs::getRootPath() ?>/people/family/">
                <input type="hidden" id="familyActiveStatus" name="familyActiveStatus" value="<?= InputUtils::escapeAttribute($familyActiveStatus) ?>">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label" for="filterCity"><?= gettext('City') ?></label>
                        <input type="text" class="form-control family-filter-field" id="filterCity" name="City" value="<?= InputUtils::escapeAttribute($filterCity ?? '') ?>" placeholder="<?= gettext('City') ?>">
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label" for="filterState"><?= gettext('State') ?></label>
                        <input type="text" class="form-control family-filter-field" id="filterState" name="State" value="<?= InputUtils::escapeAttribute($filterState ?? '') ?>" placeholder="<?= gettext('State') ?>">
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label" for="filterGeocoded"><?= gettext('Address Status') ?></label>
                        <select id="filterGeocoded" name="geocoded" class="form-select family-filter-field">
                            <option value="all" <?= (isset($filterGeocoded) && $filterGeocoded === 'all') ? 'selected' : '' ?>><?= gettext('All') ?></option>
                            <option value="unverified" <?= (isset($filterGeocoded) && $filterGeocoded === 'unverified') ? 'selected' : '' ?>><?= gettext('Unverified Addresses') ?></option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <button id="ClearFamilyFilter" type="button" class="btn btn-ghost-secondary w-100">
                            <i class="fa-solid fa-xmark me-1"></i><?= gettext('Clear Filter') ?>
                        </button>
                    </div>
                </div>
                <?php if (!empty($filterPropertyId)): ?>
                    <input type="hidden" id="filterProperty" name="Property" value="<?= (int) $filterPropertyId ?>">
                    <div class="mt-3">
                        <span class="badge bg-primary-lt text-primary" id="family-property-filter">
                            <i class="fa-solid fa-tag me-1"></i><?= InputUtils::escapeHTML($filterPropertyName) ?>
                        </span>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <div class="table-clip-x">
        <table class="table table-vcenter table-hover card-table mb-0" id="families">
            <thead>
                <tr>
                    <th data-priority="1"><?= gettext('Name') ?></th>
                    <th data-priority="4"><?= gettext('Address') ?></th>
                    <th data-priority="5"><?= gettext('Address Status') ?></th>
                    <th data-priority="3"><?= gettext('Home Phone') ?></th>
                    <th data-priority="6"><?= gettext('Email') ?></th>
                    <th data-priority="7"><?= gettext('Created') ?></th>
                    <th data-priority="8"><?= gettext('Edited') ?></th>
                    <th class="text-end no-export w-1" data-priority="2"><?= gettext('Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($families as $family) {
                    /* @var Family $family */
                    $memberCount = count($family->getPeople());
                    $isInCart = $family->checkAgainstCart();
                    $iniciais = mb_strtoupper(mb_substr((string) $family->getName(), 0, 2));
                    $temFoto = $family->getPhoto() && $family->getPhoto()->hasUploadedPhoto();
                ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($temFoto): ?>
                            <button type="button" class="avatar avatar-sm rounded-circle flex-shrink-0 border-0 sara-iniciais view-family-photo" data-family-id="<?= $family->getId() ?>" data-iniciais="<?= InputUtils::escapeAttribute($iniciais) ?>" title="<?= gettext('View Photo') ?>" aria-label="<?= InputUtils::escapeAttribute(gettext('View Photo') . ': ' . $family->getName()) ?>"><i class="fa-solid fa-camera sara-iniciais-foto" aria-hidden="true"></i></button>
                            <?php else: ?>
                            <span class="avatar avatar-sm rounded-circle flex-shrink-0 sara-iniciais" data-iniciais="<?= InputUtils::escapeAttribute($iniciais) ?>" aria-hidden="true"></span>
                            <?php endif; ?>
                            <div class="min-w-0">
                                <a href="<?= $family->getViewURI() ?>" class="fw-semibold text-nowrap"><?= InputUtils::escapeHTML($family->getName()) ?></a>
                                <div class="small text-secondary text-nowrap">
                                    <?= $memberCount === 1 ? gettext('1 membro') : sprintf(gettext('%d membros'), $memberCount) ?>
                                    <?php if ($family->getNeedsReview()) { ?>
                                    <span class="badge bg-warning-lt ms-1" title="<?= gettext('Pending review') ?>"><i class="fa-solid fa-user-clock me-1"></i><?= gettext('Pending review') ?></span>
                                    <?php } ?>
                                    <?php if (!$family->isActive()) { ?>
                                    <span class="badge bg-secondary-lt ms-1" title="<?= gettext('Inactive') ?>"><i class="fa-solid fa-power-off me-1"></i><?= gettext('Inactive') ?></span>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="text-nowrap"><?= InputUtils::escapeHTML($family->getAddress1()) ?></span>
                        <?php if ($family->getAddress2()): ?>
                            <br><?= InputUtils::escapeHTML($family->getAddress2()) ?>
                        <?php endif; ?>
                        <div class="small text-secondary"><?= $family->getCityStateShort() ?></div>
                    </td>
                    <td data-order="<?= $family->hasLatitudeAndLongitude() ? 2 : ($family->hasAddress() ? 1 : 0) ?>">
                        <?php if ($family->hasLatitudeAndLongitude()): ?>
                            <span class="badge bg-success-lt" title="<?= gettext('Geocoded') ?>">
                                <i class="fa-solid fa-check me-1"></i><?= gettext('Geocoded') ?>
                            </span>
                        <?php elseif ($family->hasAddress()): ?>
                            <span class="badge bg-warning-lt" title="<?= gettext('Unverified') ?>">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i><?= gettext('Unverified') ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap"><?= InputUtils::escapeHTML($family->getHomePhone()) ?></td>
                    <td><?php $familyEmail = $family->getEmailRecipient()?->getEmail();
                    if ($familyEmail): ?><a href="mailto:<?= InputUtils::escapeAttribute($familyEmail) ?>" target="_blank" rel="noopener noreferrer"><?= InputUtils::escapeHTML($familyEmail) ?></a><?php endif; ?></td>
                    <td class="text-nowrap" data-order="<?= $family->getDateEntered()?->format('Y-m-d') ?>"><?= $family->getDateEntered() !== null ? DateTimeUtils::formatForDatePicker($family->getDateEntered()->format('Y-m-d')) : '' ?></td>
                    <td class="text-nowrap" data-order="<?= $family->getDateLastEdited()?->format('Y-m-d') ?>"><?= $family->getDateLastEdited() !== null ? DateTimeUtils::formatForDatePicker($family->getDateLastEdited()->format('Y-m-d')) : '' ?></td>
                    <td class="w-1">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-ghost-secondary" type="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">
                                <i class="fa-solid fa-ellipsis-vertical"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <a class="dropdown-item" href="<?= SystemURLs::getRootPath() ?>/people/family/<?= $family->getId() ?>">
                                    <i class="fa-solid fa-eye me-2"></i><?= gettext('View') ?>
                                </a>
                                <?php if (AuthenticationManager::getCurrentUser()->isEditRecordsEnabled()): ?>
                                <a class="dropdown-item" href="<?= SystemURLs::getRootPath() ?>/people/family/<?= $family->getId() ?>/edit">
                                    <i class="fa-solid fa-pencil me-2"></i><?= gettext('Edit') ?>
                                </a>
                                <?php endif; ?>
                                <div class="dropdown-divider"></div>
                                <button type="button"
                                    class="dropdown-item <?= $isInCart ? 'RemoveFromCart text-danger' : 'AddToCart' ?>"
                                    data-cart-id="<?= $family->getId() ?>"
                                    data-cart-type="family"
                                    data-label-add="<?= gettext('Add to Cart') ?>"
                                    data-label-remove="<?= gettext('Remove from Cart') ?>">
                                    <i class="<?= $isInCart ? 'fa-solid fa-cart-arrow-down' : 'fa-solid fa-cart-plus' ?> me-2"></i>
                                    <span class="cart-label"><?= $isInCart ? gettext('Remove from Cart') : gettext('Add to Cart') ?></span>
                                </button>
                                <div class="dropdown-divider"></div>
                                <button type="button" class="dropdown-item text-danger delete-family" data-family_id="<?= $family->getId() ?>" data-family_name="<?= InputUtils::escapeAttribute($family->getName()) ?>">
                                    <i class="fa-solid fa-trash me-2"></i><?= gettext('Delete') ?>
                                </button>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<script src="<?= SystemURLs::assetVersioned('/skin/v2/people-family-list.min.js') ?>"></script>
<?php
require SystemURLs::getDocumentRoot() . '/Include/Footer.php';
