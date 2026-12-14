<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\CantinaProdutoQuery as BaseCantinaProdutoQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

/**
 * Skeleton subclass for performing query and update operations on the 'cantina_produto_cpr' table.
 *
 * Produto à venda na cantina da igreja
 *
 * @template ParentQuery extends \Propel\Runtime\ActiveQuery\TypedModelCriteria|null = null
 * @extends BaseCantinaProdutoQuery<ParentQuery>
 */
class CantinaProdutoQuery extends BaseCantinaProdutoQuery
{
    use FiltroPorIgreja;
}
