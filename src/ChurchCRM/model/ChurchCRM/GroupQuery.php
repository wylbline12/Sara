<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\GroupQuery as BaseGroupQuery;
use ChurchCRM\model\ChurchCRM\Map\ListOptionTableMap;
use ChurchCRM\model\ChurchCRM\Map\Person2group2roleP2g2rTableMap;
use Propel\Runtime\ActiveQuery\Criteria;
use Propel\Runtime\ActiveQuery\Join;
use Propel\Runtime\Connection\ConnectionInterface;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;
use ChurchCRM\Sara\Igreja\IgrejaContexto;
use ChurchCRM\Sara\Rede\EscopoDeRede;

/**
 * Skeleton subclass for performing query and update operations on the 'group_grp' table.
 *
 *
 *
 * You should add additional methods to this class to meet the
 * application requirements.  This class will only be generated as
 * long as it does not already exist in the output directory.
 */
class GroupQuery extends BaseGroupQuery
{
    use FiltroPorIgreja;

    public function preSelect(ConnectionInterface $con): void
    {
        $grupos = EscopoDeRede::grupos();
        if ($grupos !== null) {
            $this->where('Group.Id IN ?', $grupos === [] ? [0] : $grupos);
        }
        $this->leftJoinPerson2group2roleP2g2r();
        $this->addAsColumn('memberCount', 'COUNT(' . Person2group2roleP2g2rTableMap::COL_P2G2R_PER_ID . ')');
        $this->groupBy('Group.Id');
        $groupTypeJoin = new Join();
        $groupTypeJoin->addCondition('Group.Type', ListOptionTableMap::COL_LST_OPTIONID, self::EQUAL);
        // addForeignValueCondition expects table name and column name separately (not the full COL_ constant)
        $groupTypeJoin->addForeignValueCondition(ListOptionTableMap::TABLE_NAME, 'lst_ID', '', 3, self::EQUAL);
        $groupTypeJoin->setJoinType(Criteria::LEFT_JOIN);
        $this->addJoinObject($groupTypeJoin);
        $this->addAsColumn('groupType', ListOptionTableMap::COL_LST_OPTIONNAME);
        parent::preSelect($con);
    }

    /** Quem é restrito ao ramo só abre grupos que têm alguém da sua equipe. */
    public function findPk($key, ?ConnectionInterface $con = null)
    {
        $grupo = IgrejaContexto::semFiltro(fn () => parent::findPk($key, $con));
        $grupos = EscopoDeRede::grupos();

        return $grupo !== null && $grupos !== null && !in_array((int) $grupo->getId(), $grupos, true) ? null : $grupo;
    }
}
