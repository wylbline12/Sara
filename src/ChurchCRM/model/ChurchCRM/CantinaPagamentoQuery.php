<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\CantinaPagamentoQuery as BaseCantinaPagamentoQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

/**
 * Skeleton subclass for performing query and update operations on the 'cantina_pagamento_cpg' table.
 *
 * @template ParentQuery extends \Propel\Runtime\ActiveQuery\TypedModelCriteria|null = null
 * @extends BaseCantinaPagamentoQuery<ParentQuery>
 */
class CantinaPagamentoQuery extends BaseCantinaPagamentoQuery
{
    use FiltroPorIgreja;
}
