<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\CantinaAvisoQuery as BaseCantinaAvisoQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

/**
 * Skeleton subclass for performing query and update operations on the 'cantina_aviso_cav' table.
 *
 * @template ParentQuery extends \Propel\Runtime\ActiveQuery\TypedModelCriteria|null = null
 * @extends BaseCantinaAvisoQuery<ParentQuery>
 */
class CantinaAvisoQuery extends BaseCantinaAvisoQuery
{
    use FiltroPorIgreja;
}
