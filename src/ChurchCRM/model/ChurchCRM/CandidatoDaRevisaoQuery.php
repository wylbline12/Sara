<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\CandidatoDaRevisaoQuery as BaseCandidatoDaRevisaoQuery;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use Propel\Runtime\Connection\ConnectionInterface;

class CandidatoDaRevisaoQuery extends BaseCandidatoDaRevisaoQuery
{
    /** Cada líder vê os candidatos do seu ramo: os que ele (ou alguém abaixo dele) acompanha, ou que estão no ramo. */
    public function preSelect(ConnectionInterface $con): void
    {
        $ramo = EscopoDeRede::ids();
        if ($ramo !== null) {
            $alias = $this->getModelAliasOrName();
            $this->condition('rede1', $alias . '.LiderId IN ?', $ramo)
                ->condition('rede2', $alias . '.PessoaId IN ?', $ramo)
                ->where(['rede1', 'rede2'], 'or');
        }
        parent::preSelect($con);
    }

    public function findPk($key, ?ConnectionInterface $con = null)
    {
        $linha = parent::findPk($key, $con);
        $ramo = EscopoDeRede::ids();
        if ($linha === null || $ramo === null) {
            return $linha;
        }

        return in_array((int) $linha->getLiderId(), $ramo, true) || in_array((int) $linha->getPessoaId(), $ramo, true) ? $linha : null;
    }
}
