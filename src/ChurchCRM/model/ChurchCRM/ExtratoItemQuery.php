<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\ExtratoItemQuery as BaseExtratoItemQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

class ExtratoItemQuery extends BaseExtratoItemQuery
{
    use FiltroPorIgreja;
}
