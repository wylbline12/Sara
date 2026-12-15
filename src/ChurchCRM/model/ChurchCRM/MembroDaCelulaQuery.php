<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\MembroDaCelulaQuery as BaseMembroDaCelulaQuery;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use Propel\Runtime\Connection\ConnectionInterface;

class MembroDaCelulaQuery extends BaseMembroDaCelulaQuery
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
