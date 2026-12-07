<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\VolunteerMinistry as BaseVolunteerMinistry;
use ChurchCRM\Volunteer\Service\VolunteerClassLinkService;
use Propel\Runtime\Connection\ConnectionInterface;
use ChurchCRM\Sara\Igreja\PertenceAIgreja;
use ChurchCRM\model\ChurchCRM\Map\VolunteerMinistryTableMap;

/**
 * Skeleton subclass for representing a row from the 'volunteer_ministry_vmin' table.
 *
 * Volunteer Management v2 (#9705). An organizational area that owns teams, positions, schedules and coordinator scope.
 *
 * Deliberately holds no business logic and no pre* authorization hooks: the
 * Group and Person2group2roleP2g2r models gate saves through AuthService, which
 * reads $_SESSION flags an API-key caller never sets, so a non-admin coordinator
 * could not save through the ORM at all. V2 authorizes in middleware and
 * services instead (#9706).
 */
class VolunteerMinistry extends BaseVolunteerMinistry
{
    use PertenceAIgreja;

    public const COLUNA_IGREJA = VolunteerMinistryTableMap::COL_VMIN_IGR_ID;

    public function preInsert(?ConnectionInterface $con = null): bool
    {
        $this->atribuirIgrejaAtiva();

        return parent::preInsert($con);
    }

    public function postDelete(?ConnectionInterface $con = null): void
    {
        VolunteerClassLinkService::forgetLinkedTeams();
        parent::postDelete($con);
    }
}
