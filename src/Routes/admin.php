<?php

declare(strict_types=1);

namespace App\Routes;

use App\Auth;
use App\Controllers\Admin\AdminAuthController;
use App\Controllers\Admin\AdminParticipantController;
use App\Csrf;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Router;

function registerAdminRoutes(
    Router $router,
    AdminAuthController $authController,
    AdminParticipantController $participants,
    Auth $auth,
    Csrf $csrf
): void {
    $authMiddleware = new AuthMiddleware($auth);
    $csrfMiddleware = new CsrfMiddleware($csrf);

    $router->get('/admin/login', [$authController, 'loginForm']);
    $router->post('/admin/login', [$authController, 'login'], [$csrfMiddleware]);
    $router->post('/admin/logout', [$authController, 'logout'], [$authMiddleware, $csrfMiddleware]);
    $router->get('/admin', [$participants, 'index'], [$authMiddleware]);
    $router->get('/admin/participants/create', [$participants, 'createForm'], [$authMiddleware]);
    $router->post('/admin/participants/create', [$participants, 'create'], [$authMiddleware, $csrfMiddleware]);
    $router->get('/admin/participants/edit', [$participants, 'editForm'], [$authMiddleware]);
    $router->post('/admin/participants/edit', [$participants, 'update'], [$authMiddleware, $csrfMiddleware]);
    $router->post('/admin/participants/delete', [$participants, 'delete'], [$authMiddleware, $csrfMiddleware]);
}
