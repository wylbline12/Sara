<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\VolunteerOccurrenceQuery as BaseVolunteerOccurrenceQuery;
use ChurchCRM\model\ChurchCRM\Map\VolunteerOccurrenceTableMap;
use ChurchCRM\Sara\Igreja\FiltroPorIgrejaDoMinisterio;

/**
 * Skeleton subclass for performing query and update operations on the 'volunteer_occurrence_vocc' table.
 *
 * Volunteer Management v2 (#9705).
 */
class VolunteerOccurrenceQuery extends BaseVolunteerOccurrenceQuery
{
    use FiltroPorIgrejaDoMinisterio;

    public const COLUNA_MINISTERIO_FILTRO = VolunteerOccurrenceTableMap::COL_VOCC_VSCH_ID;
    public const SUBCONSULTA_MINISTERIO = 'SELECT vsch_ID FROM volunteer_schedule_vsch JOIN volunteer_ministry_vmin ON vmin_ID = vsch_vmin_ID WHERE vmin_igr_ID IN (%s)';
}
