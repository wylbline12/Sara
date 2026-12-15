<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\EquipeQuery as BaseEquipeQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

/**
 * Skeleton subclass for performing query and update operations on the 'equipe_eqp' table.
 *
 * @template ParentQuery extends \Propel\Runtime\ActiveQuery\TypedModelCriteria|null = null
 * @extends BaseEquipeQuery<ParentQuery>
 */
class EquipeQuery extends BaseEquipeQuery
{
    use FiltroPorIgreja;
}
