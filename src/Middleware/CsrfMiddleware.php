<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Csrf;
use RuntimeException;

final class CsrfMiddleware implements Middleware
{
    public function __construct(private Csrf $csrf)
    {
    }

    public function handle(callable $next): string
    {
        try {
            $this->csrf->validate((string) ($_POST['_csrf'] ?? ''));
        } catch (RuntimeException) {
            http_response_code(419);
            return '419 Page Expired';
        }

        return (string) $next();
    }
}
