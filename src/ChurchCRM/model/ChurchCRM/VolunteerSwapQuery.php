<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\VolunteerSwapQuery as BaseVolunteerSwapQuery;
use ChurchCRM\model\ChurchCRM\Map\VolunteerSwapTableMap;
use ChurchCRM\Sara\Igreja\FiltroPorIgrejaDoMinisterio;

/**
 * Skeleton subclass for performing query and update operations on the 'volunteer_swap_vswp' table.
 *
 * Volunteer Management v2 (#9705).
 */
class VolunteerSwapQuery extends BaseVolunteerSwapQuery
{
    use FiltroPorIgrejaDoMinisterio;

    public const COLUNA_MINISTERIO_FILTRO = VolunteerSwapTableMap::COL_VSWP_VASG_ID;
    public const SUBCONSULTA_MINISTERIO = 'SELECT vasg_ID FROM volunteer_assignment_vasg JOIN volunteer_occurrence_vocc ON vocc_ID = vasg_vocc_ID JOIN volunteer_schedule_vsch ON vsch_ID = vocc_vsch_ID JOIN volunteer_ministry_vmin ON vmin_ID = vsch_vmin_ID WHERE vmin_igr_ID IN (%s)';
}
