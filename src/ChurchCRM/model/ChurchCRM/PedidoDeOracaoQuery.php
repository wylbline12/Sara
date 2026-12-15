<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\PedidoDeOracaoQuery as BasePedidoDeOracaoQuery;
use ChurchCRM\Sara\Rede\EscopoDeRede;
use Propel\Runtime\Connection\ConnectionInterface;

class PedidoDeOracaoQuery extends BasePedidoDeOracaoQuery
{
    /** Quem é líder de equipe vê só os pedidos de oração de gente do seu ramo. */
    public function preSelect(ConnectionInterface $con): void
    {
        $ramo = EscopoDeRede::ids();
        if ($ramo !== null) {
            $this->where($this->getModelAliasOrName() . '.PessoaId IN ?', $ramo);
        }
        parent::preSelect($con);
    }

    public function findPk($key, ?ConnectionInterface $con = null)
    {
        $linha = parent::findPk($key, $con);
        $ramo = EscopoDeRede::ids();

        return $linha !== null && $ramo !== null && !in_array((int) $linha->getPessoaId(), $ramo, true) ? null : $linha;
    }
}
