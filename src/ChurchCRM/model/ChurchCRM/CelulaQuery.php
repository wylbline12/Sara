<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\CelulaQuery as BaseCelulaQuery;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use Propel\Runtime\Connection\ConnectionInterface;

class CelulaQuery extends BaseCelulaQuery
{
    /** Quem é líder de equipe só vê as células lideradas por alguém do seu ramo. */
    public function preSelect(ConnectionInterface $con): void
    {
        $ramo = EscopoDeRede::ids();
        if ($ramo !== null) {
            $this->where($this->getModelAliasOrName() . '.LiderId IN ?', $ramo);
        }
        parent::preSelect($con);
    }

    public function findPk($key, ?ConnectionInterface $con = null)
    {
        $celula = parent::findPk($key, $con);
        $ramo = EscopoDeRede::ids();

        return $celula !== null && $ramo !== null && !in_array((int) $celula->getLiderId(), $ramo, true) ? null : $celula;
    }
}
