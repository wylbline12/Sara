<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\VolunteerPositionQuery as BaseVolunteerPositionQuery;
use ChurchCRM\model\ChurchCRM\Map\VolunteerPositionTableMap;
use ChurchCRM\Sara\Igreja\FiltroPorIgrejaDoMinisterio;

/**
 * Skeleton subclass for performing query and update operations on the 'volunteer_position_vpos' table.
 *
 * Volunteer Management v2 (#9705).
 */
class VolunteerPositionQuery extends BaseVolunteerPositionQuery
{
    use FiltroPorIgrejaDoMinisterio;

    public const COLUNA_MINISTERIO_FILTRO = VolunteerPositionTableMap::COL_VPOS_VMIN_ID;
    public const SUBCONSULTA_MINISTERIO = 'SELECT vmin_ID FROM volunteer_ministry_vmin WHERE vmin_igr_ID IN (%s)';
}
