<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\model\ChurchCRM\Base\WhatsAppNaFilaQuery as BaseWhatsAppNaFilaQuery;
use ChurchCRM\Sara\Igreja\FiltroPorIgreja;

class WhatsAppNaFilaQuery extends BaseWhatsAppNaFilaQuery
{
    use FiltroPorIgreja;
}
