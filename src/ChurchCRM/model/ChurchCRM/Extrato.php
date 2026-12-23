<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\Sara\Privacidade\AuditaAlteracaoFinanceira;
use ChurchCRM\model\ChurchCRM\Base\Extrato as BaseExtrato;

class Extrato extends BaseExtrato
{
    use AuditaAlteracaoFinanceira;

    protected function rotuloNaAuditoria(): string
    {
        return gettext('Extrato bancário');
    }
}
