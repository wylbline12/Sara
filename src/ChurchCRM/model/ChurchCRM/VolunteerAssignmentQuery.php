<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\VolunteerAssignmentQuery as BaseVolunteerAssignmentQuery;
use ChurchCRM\model\ChurchCRM\Map\VolunteerAssignmentTableMap;
use ChurchCRM\Sara\Igreja\FiltroPorIgrejaDoMinisterio;

/**
 * Skeleton subclass for performing query and update operations on the 'volunteer_assignment_vasg' table.
 *
 * Volunteer Management v2 (#9705).
 */
class VolunteerAssignmentQuery extends BaseVolunteerAssignmentQuery
{
    use FiltroPorIgrejaDoMinisterio;

    public const COLUNA_MINISTERIO_FILTRO = VolunteerAssignmentTableMap::COL_VASG_VOCC_ID;
    public const SUBCONSULTA_MINISTERIO = 'SELECT vocc_ID FROM volunteer_occurrence_vocc JOIN volunteer_schedule_vsch ON vsch_ID = vocc_vsch_ID JOIN volunteer_ministry_vmin ON vmin_ID = vsch_vmin_ID WHERE vmin_igr_ID IN (%s)';
}
