<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\Sara\Privacidade\AuditaAlteracaoFinanceira;
use ChurchCRM\model\ChurchCRM\Base\Contribuicao as BaseContribuicao;

class Contribuicao extends BaseContribuicao
{
    use AuditaAlteracaoFinanceira;

    protected function rotuloNaAuditoria(): string
    {
        return gettext('Contribuição online');
    }
}
