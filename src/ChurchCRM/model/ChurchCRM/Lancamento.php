<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\Sara\Privacidade\AuditaAlteracaoFinanceira;
use ChurchCRM\model\ChurchCRM\Base\Lancamento as BaseLancamento;

class Lancamento extends BaseLancamento
{
    use AuditaAlteracaoFinanceira;

    protected function rotuloNaAuditoria(): string
    {
        return gettext('Conta');
    }
}
