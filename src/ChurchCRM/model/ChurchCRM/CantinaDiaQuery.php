<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\CantinaDiaQuery as BaseCantinaDiaQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

/**
 * Skeleton subclass for performing query and update operations on the 'cantina_dia_cdi' table.
 *
 * @template ParentQuery extends \Propel\Runtime\ActiveQuery\TypedModelCriteria|null = null
 * @extends BaseCantinaDiaQuery<ParentQuery>
 */
class CantinaDiaQuery extends BaseCantinaDiaQuery
{
    use FiltroPorIgreja;
}
