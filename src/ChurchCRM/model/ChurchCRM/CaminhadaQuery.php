<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\CaminhadaQuery as BaseCaminhadaQuery;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use Propel\Runtime\Connection\ConnectionInterface;

class CaminhadaQuery extends BaseCaminhadaQuery
{
    /** Quem é líder de equipe vê só as caminhadas de gente do seu ramo (a pessoa ou o mentor). */
    public function preSelect(ConnectionInterface $con): void
    {
        $ramo = EscopoDeRede::ids();
        if ($ramo !== null) {
            $alias = $this->getModelAliasOrName();
            $this->condition('rede1', $alias . '.PessoaId IN ?', $ramo)
                ->condition('rede2', $alias . '.MentorId IN ?', $ramo)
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

        return in_array((int) $linha->getPessoaId(), $ramo, true) || in_array((int) $linha->getMentorId(), $ramo, true) ? $linha : null;
    }
}
