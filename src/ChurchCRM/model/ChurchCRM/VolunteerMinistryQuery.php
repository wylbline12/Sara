<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\VolunteerMinistryQuery as BaseVolunteerMinistryQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

/**
 * Skeleton subclass for performing query and update operations on the 'volunteer_ministry_vmin' table.
 *
 * Volunteer Management v2 (#9705).
 */
class VolunteerMinistryQuery extends BaseVolunteerMinistryQuery
{
    use FiltroPorIgreja;

}
