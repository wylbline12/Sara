<?php

use ChurchCRM\Slim\Middleware\CSRFMiddleware;
use ChurchCRM\Slim\Middleware\Request\Auth\AdminRoleAuthMiddleware;
use Slim\Routing\RouteCollectorProxy;

require_once __DIR__ . '/../controllers/OnboardingController.php';

$app->group('/onboarding', function (RouteCollectorProxy $group): void {
    $group->get('', [OnboardingController::class, 'inicio']);
    $group->post('/concluir', [OnboardingController::class, 'concluir'])->add(new CSRFMiddleware());
    $group->get('/{passo:[a-z]+}', [OnboardingController::class, 'ver']);
    $group->post('/{passo:[a-z]+}', [OnboardingController::class, 'salvar'])->add(new CSRFMiddleware());
})->add(new AdminRoleAuthMiddleware());
