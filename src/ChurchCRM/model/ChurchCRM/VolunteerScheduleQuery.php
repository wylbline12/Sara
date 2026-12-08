<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\VolunteerScheduleQuery as BaseVolunteerScheduleQuery;
use ChurchCRM\model\ChurchCRM\Map\VolunteerScheduleTableMap;
use ChurchCRM\Sara\Igreja\FiltroPorIgrejaDoMinisterio;

/**
 * Skeleton subclass for performing query and update operations on the 'volunteer_schedule_vsch' table.
 *
 * Volunteer Management v2 (#9705).
 */
class VolunteerScheduleQuery extends BaseVolunteerScheduleQuery
{
    use FiltroPorIgrejaDoMinisterio;

    public const COLUNA_MINISTERIO_FILTRO = VolunteerScheduleTableMap::COL_VSCH_VMIN_ID;
    public const SUBCONSULTA_MINISTERIO = 'SELECT vmin_ID FROM volunteer_ministry_vmin WHERE vmin_igr_ID IN (%s)';
}
