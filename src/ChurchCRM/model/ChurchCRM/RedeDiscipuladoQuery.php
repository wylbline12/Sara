<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\RedeDiscipuladoQuery as BaseRedeDiscipuladoQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

/**
 * Skeleton subclass for performing query and update operations on the 'rede_discipulado_rde' table.
 *
 * @template ParentQuery extends \Propel\Runtime\ActiveQuery\TypedModelCriteria|null = null
 * @extends BaseRedeDiscipuladoQuery<ParentQuery>
 */
class RedeDiscipuladoQuery extends BaseRedeDiscipuladoQuery
{
    use FiltroPorIgreja;
}
