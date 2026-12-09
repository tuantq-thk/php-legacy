<?php

declare(strict_types=1);

namespace App\Routes;

use App\Controllers\User\ContactController;
use App\Controllers\User\RegistrationController;
use App\Csrf;
use App\Middleware\CsrfMiddleware;
use App\Router;

function registerWebRoutes(
    Router $router,
    RegistrationController $registration,
    ContactController $contact,
    Csrf $csrf
): void {
    $csrfMiddleware = new CsrfMiddleware($csrf);

    $router->get('/', [$registration, 'show']);
    $router->post('/', [$registration, 'submit'], [$csrfMiddleware]);
    $router->get('/register', static function (): string {
        http_response_code(302);
        header('Location: /');
        return '';
    });
    $router->get('/contact', [$contact, 'show']);
    $router->post('/contact', [$contact, 'submit'], [$csrfMiddleware]);
}
