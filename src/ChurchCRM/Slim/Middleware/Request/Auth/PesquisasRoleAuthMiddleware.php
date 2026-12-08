<?php

declare(strict_types=1);

namespace ChurchCRM\Slim\Middleware\Request\Auth;

use ChurchCRM\Authorization\AuthorizationService;

final class PesquisasRoleAuthMiddleware extends BaseAuthRoleMiddleware
{
    protected function hasRole(): bool
    {
        return (new AuthorizationService())->can($this->user, 'surveys.manage');
    }

    protected function noRoleMessage(): string
    {
        return gettext('É preciso a permissão Pesquisas e questionários.');
    }

    protected function getRoleName(): string
    {
        return 'Pesquisas e questionários';
    }
}
