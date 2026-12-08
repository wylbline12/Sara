<?php

declare(strict_types=1);

namespace ChurchCRM\Slim\Middleware\Request\Auth;

use ChurchCRM\Authorization\AuthorizationService;

final class EditarSiteRoleAuthMiddleware extends BaseAuthRoleMiddleware
{
    protected function hasRole(): bool
    {
        return (new AuthorizationService())->can($this->user, 'site.manage');
    }

    protected function noRoleMessage(): string
    {
        return gettext('É preciso a permissão Editar o site.');
    }

    protected function getRoleName(): string
    {
        return 'Editar o site';
    }
}
