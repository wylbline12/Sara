<?php

namespace ChurchCRM\model\ChurchCRM;

use ChurchCRM\Sara\Privacidade\AuditaAlteracaoFinanceira;
use ChurchCRM\model\ChurchCRM\Base\ExtratoItem as BaseExtratoItem;

class ExtratoItem extends BaseExtratoItem
{
    use AuditaAlteracaoFinanceira;

    protected function rotuloNaAuditoria(): string
    {
        return gettext('Linha do extrato');
    }

    protected function fazParteDeUmLote(): bool
    {
        return true;
    }
}
