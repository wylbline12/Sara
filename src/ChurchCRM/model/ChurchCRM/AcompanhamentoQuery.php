<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\AcompanhamentoQuery as BaseAcompanhamentoQuery;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use Propel\Runtime\Connection\ConnectionInterface;

class AcompanhamentoQuery extends BaseAcompanhamentoQuery
{
    /** Quem é líder de equipe só vê os acompanhamentos do seu ramo (responsável ou a própria pessoa). */
    public function preSelect(ConnectionInterface $con): void
    {
        $ramo = EscopoDeRede::ids();
        if ($ramo !== null) {
            $alias = $this->getModelAliasOrName();
            $this->condition('rede1', $alias . '.ResponsavelId IN ?', $ramo)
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

        return in_array((int) $linha->getResponsavelId(), $ramo, true) || in_array((int) $linha->getPessoaId(), $ramo, true) ? $linha : null;
    }
}
