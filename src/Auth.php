<?php

declare(strict_types=1);

namespace App;

final class Auth
{
    /** @param array<string, mixed> $config */
    public function __construct(private array $config)
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            session_name('php_legacy_session');
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            ]);
            session_start();
        }
    }

    public function attempt(string $username, string $password): bool
    {
        $expectedUsername = $this->config['username'] ?? '';
        $passwordHash = $this->config['password_hash'] ?? '';
        if (!is_string($expectedUsername) || !is_string($passwordHash) || $passwordHash === '') {
            return false;
        }

        if (!hash_equals($expectedUsername, $username) || !password_verify($password, $passwordHash)) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['admin_authenticated'] = true;
        $_SESSION['admin_username'] = $expectedUsername;
        return true;
    }

    public function check(): bool
    {
        return ($_SESSION['admin_authenticated'] ?? false) === true;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }
}
