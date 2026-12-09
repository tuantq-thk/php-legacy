<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Auth;

final class AuthMiddleware implements Middleware
{
    public function __construct(private Auth $auth, private string $loginPath = '/admin/login')
    {
    }

    public function handle(callable $next): string
    {
        if (!$this->auth->check()) {
            http_response_code(302);
            header('Location: ' . $this->loginPath);
            return '';
        }

        return (string) $next();
    }
}
