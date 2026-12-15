<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\VolunteerAssignmentQuery as BaseVolunteerAssignmentQuery;
use ChurchCRM\model\ChurchCRM\Map\VolunteerAssignmentTableMap;
use ChurchCRM\Sara\Igreja\FiltroPorIgrejaDoMinisterio;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use Propel\Runtime\Connection\ConnectionInterface;

/**
 * Skeleton subclass for performing query and update operations on the 'volunteer_assignment_vasg' table.
 *
 * Volunteer Management v2 (#9705).
 */
class VolunteerAssignmentQuery extends BaseVolunteerAssignmentQuery
{
    use FiltroPorIgrejaDoMinisterio;

    /** Quem é líder de equipe vê só as escalas de gente do seu ramo; vagas ainda sem pessoa continuam visíveis. */
    public function preSelect(ConnectionInterface $con): void
    {
        $this->filtrarPelaIgrejaDoMinisterio();
        $ramo = EscopoDeRede::ids();
        if ($ramo !== null) {
            $alias = $this->getModelAliasOrName();
            $this->condition('rede1', $alias . '.PersonId IN ?', $ramo)
                ->condition('rede2', $alias . '.PersonId IS NULL')
                ->where(['rede1', 'rede2'], 'or');
        }
        parent::preSelect($con);
    }

    public const COLUNA_MINISTERIO_FILTRO = VolunteerAssignmentTableMap::COL_VASG_VOCC_ID;
    public const SUBCONSULTA_MINISTERIO = 'SELECT vocc_ID FROM volunteer_occurrence_vocc JOIN volunteer_schedule_vsch ON vsch_ID = vocc_vsch_ID JOIN volunteer_ministry_vmin ON vmin_ID = vsch_vmin_ID WHERE vmin_igr_ID IN (%s)';
}
