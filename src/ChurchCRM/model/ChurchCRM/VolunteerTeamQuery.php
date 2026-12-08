<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\VolunteerTeamQuery as BaseVolunteerTeamQuery;
use ChurchCRM\model\ChurchCRM\Map\VolunteerTeamTableMap;
use ChurchCRM\Sara\Igreja\FiltroPorIgrejaDoMinisterio;

/**
 * Skeleton subclass for performing query and update operations on the 'volunteer_team_vtem' table.
 *
 * Volunteer Management v2 (#9705).
 */
class VolunteerTeamQuery extends BaseVolunteerTeamQuery
{
    use FiltroPorIgrejaDoMinisterio;

    public const COLUNA_MINISTERIO_FILTRO = VolunteerTeamTableMap::COL_VTEM_VMIN_ID;
    public const SUBCONSULTA_MINISTERIO = 'SELECT vmin_ID FROM volunteer_ministry_vmin WHERE vmin_igr_ID IN (%s)';
}
