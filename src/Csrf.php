<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class Csrf
{
    public function token(): string
    {
        if (!isset($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }

    public function validate(string $token): void
    {
        $expected = $_SESSION['_csrf'] ?? '';
        if (!is_string($expected) || $expected === '' || !hash_equals($expected, $token)) {
            throw new RuntimeException('CSRF token is invalid.');
        }
    }
}
