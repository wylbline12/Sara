<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\CantinaEquipeQuery as BaseCantinaEquipeQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

/**
 * Skeleton subclass for performing query and update operations on the 'cantina_equipe_cqe' table.
 *
 * Equipe responsável pela cantina em cada dia da semana
 *
 * @template ParentQuery extends \Propel\Runtime\ActiveQuery\TypedModelCriteria|null = null
 * @extends BaseCantinaEquipeQuery<ParentQuery>
 */
class CantinaEquipeQuery extends BaseCantinaEquipeQuery
{
    use FiltroPorIgreja;
}
