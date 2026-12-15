<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\CantinaClienteQuery as BaseCantinaClienteQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

/**
 * Skeleton subclass for performing query and update operations on the 'cantina_cliente_ccl' table.
 *
 * @template ParentQuery extends \Propel\Runtime\ActiveQuery\TypedModelCriteria|null = null
 * @extends BaseCantinaClienteQuery<ParentQuery>
 */
class CantinaClienteQuery extends BaseCantinaClienteQuery
{
    use FiltroPorIgreja;
}
