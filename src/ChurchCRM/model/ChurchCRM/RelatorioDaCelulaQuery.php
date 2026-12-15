<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\RelatorioDaCelulaQuery as BaseRelatorioDaCelulaQuery;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use Propel\Runtime\Connection\ConnectionInterface;

class RelatorioDaCelulaQuery extends BaseRelatorioDaCelulaQuery
{
    /** Só as células que o usuário restrito pode ver. */
    public function preSelect(ConnectionInterface $con): void
    {
        $celulas = EscopoDeRede::celulas();
        if ($celulas !== null) {
            $this->where($this->getModelAliasOrName() . '.CelulaId IN ?', $celulas === [] ? [0] : $celulas);
        }
        parent::preSelect($con);
    }
}
