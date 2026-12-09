<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class Config
{
    /** @return array<string, array<string, mixed>> */
    public static function load(string $path): array
    {
        if (!is_file($path)) {
            throw new RuntimeException('Environment configuration is unavailable.');
        }

        $env = self::parse($path);
        $root = dirname($path);

        $value = static function (string $key, string $default = '') use ($env): string {
            $system = getenv($key);
            return $system !== false ? $system : ($env[$key] ?? $default);
        };

        $databasePath = $value('DB_DATABASE', 'database/app.sqlite');
        if ($databasePath !== ':memory:' && !str_starts_with($databasePath, '/')) {
            $databasePath = $root . '/' . ltrim($databasePath, '/');
        }

        return [
            'app' => [
                'name' => $value('APP_NAME', 'PHP thuần'),
                'environment' => $value('APP_ENV', 'local'),
            ],
            'database' => [
                'driver' => strtolower($value('DB_CONNECTION', 'sqlite')),
                'path' => $databasePath,
            ],
            'admin' => [
                'username' => $value('ADMIN_USERNAME', 'admin'),
                'password_hash' => $value('ADMIN_PASSWORD_HASH'),
            ],
            'mail' => [
                'host' => $value('MAIL_HOST'),
                'port' => (int) $value('MAIL_PORT', '587'),
                'username' => $value('MAIL_USERNAME'),
                'password' => $value('MAIL_PASSWORD'),
                'from_address' => $value('MAIL_FROM_ADDRESS'),
                'to_address' => $value('MAIL_TO_ADDRESS'),
                'encryption' => strtolower($value('MAIL_ENCRYPTION')),
            ],
        ];
    }

    /** @return array<string, string> */
    private static function parse(string $path): array
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Environment configuration is unavailable.');
        }

        $values = [];
        foreach (preg_split('/\R/', $contents) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (str_starts_with($line, 'export ')) {
                $line = trim(substr($line, 7));
            }

            $separator = strpos($line, '=');
            if ($separator === false) {
                throw new RuntimeException('Invalid environment configuration.');
            }

            $key = trim(substr($line, 0, $separator));
            if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
                throw new RuntimeException('Invalid environment configuration.');
            }

            $value = trim(substr($line, $separator + 1));
            $quote = $value[0] ?? '';
            if (strlen($value) >= 2 && $value[0] === $value[-1] && in_array($quote, ['"', "'"], true)) {
                $value = substr($value, 1, -1);
                if ($quote === '"') {
                    $value = stripcslashes($value);
                }
            } else {
                $value = preg_replace('/\s+#.*$/', '', $value) ?? $value;
            }

            $values[$key] = $value;
        }

        return $values;
    }
}
