<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\CantinaVendaQuery as BaseCantinaVendaQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

/**
 * Skeleton subclass for performing query and update operations on the 'cantina_venda_cve' table.
 *
 * @template ParentQuery extends \Propel\Runtime\ActiveQuery\TypedModelCriteria|null = null
 * @extends BaseCantinaVendaQuery<ParentQuery>
 */
class CantinaVendaQuery extends BaseCantinaVendaQuery
{
    use FiltroPorIgreja;
}
