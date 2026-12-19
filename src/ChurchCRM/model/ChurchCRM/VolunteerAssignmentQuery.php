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

    /**
     * Quem é líder de equipe vê as escalas de gente que ele pode ver e todas as escalas das equipes de
     * escala ligadas às suas funções; vagas ainda sem pessoa continuam visíveis.
     */
    public function preSelect(ConnectionInterface $con): void
    {
        $this->filtrarPelaIgrejaDoMinisterio();
        $visiveis = EscopoDeRede::pessoas();
        if ($visiveis !== null) {
            $alias = $this->getModelAliasOrName();
            $condicoes = ['rede1', 'rede2'];
            $this->condition('rede1', $alias . '.PersonId IN ?', $visiveis)
                ->condition('rede2', $alias . '.PersonId IS NULL');
            $equipes = EscopoDeRede::funcoes()?->equipes ?? [];
            if ($equipes !== []) {
                $this->condition('rede3', VolunteerAssignmentTableMap::COL_VASG_VOCC_ID . ' IN (' . sprintf(self::OCORRENCIAS_DAS_EQUIPES, implode(',', array_map('intval', $equipes))) . ')');
                $condicoes[] = 'rede3';
            }
            $this->where($condicoes, 'or');
        }
        parent::preSelect($con);
    }

    private const OCORRENCIAS_DAS_EQUIPES = 'SELECT vocc_ID FROM volunteer_occurrence_vocc JOIN volunteer_schedule_vsch ON vsch_ID = vocc_vsch_ID WHERE vsch_vtem_ID IN (%s)';

    public const COLUNA_MINISTERIO_FILTRO = VolunteerAssignmentTableMap::COL_VASG_VOCC_ID;
    public const SUBCONSULTA_MINISTERIO = 'SELECT vocc_ID FROM volunteer_occurrence_vocc JOIN volunteer_schedule_vsch ON vsch_ID = vocc_vsch_ID JOIN volunteer_ministry_vmin ON vmin_ID = vsch_vmin_ID WHERE vmin_igr_ID IN (%s)';
}
