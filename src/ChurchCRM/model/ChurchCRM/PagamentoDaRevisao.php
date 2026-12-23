<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\Sara\Privacidade\AuditaAlteracaoFinanceira;
use ChurchCRM\model\ChurchCRM\Base\PagamentoDaRevisao as BasePagamentoDaRevisao;

class PagamentoDaRevisao extends BasePagamentoDaRevisao
{
    use AuditaAlteracaoFinanceira;

    protected function rotuloNaAuditoria(): string
    {
        return gettext('Pagamento da Revisão');
    }
}
