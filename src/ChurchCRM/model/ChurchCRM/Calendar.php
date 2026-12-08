<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\Calendar as BaseCalendar;
use ChurchCRM\Sara\Igreja\PertenceAIgreja;
use ChurchCRM\model\ChurchCRM\Map\CalendarTableMap;
use Propel\Runtime\Connection\ConnectionInterface;

/**
 * Skeleton subclass for representing a row from the 'calendars' table.
 *
 *
 *
 * You should add additional methods to this class to meet the
 * application requirements.  This class will only be generated as
 * long as it does not already exist in the output directory.
 */
class Calendar extends BaseCalendar
{
    use PertenceAIgreja;

    public const COLUNA_IGREJA = CalendarTableMap::COL_CALENDAR_IGR_ID;

    public function preInsert(?ConnectionInterface $con = null): bool
    {
        $this->atribuirIgrejaAtiva();

        return parent::preInsert($con);
    }

}
