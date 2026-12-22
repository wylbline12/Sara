<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\ExtratoQuery as BaseExtratoQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

class ExtratoQuery extends BaseExtratoQuery
{
    use FiltroPorIgreja;
}
