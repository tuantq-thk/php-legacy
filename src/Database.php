<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    /** @param array<string, mixed> $config */
    public static function connection(array $config): PDO
    {
        if (($config['driver'] ?? '') !== 'sqlite') {
            throw new RuntimeException('Database storage is unavailable.');
        }

        $path = $config['path'] ?? '';
        if (!is_string($path) || $path === '') {
            throw new RuntimeException('Database storage is unavailable.');
        }

        if ($path !== ':memory:') {
            $parent = dirname($path);
            if (!is_dir($parent) || !is_writable($parent) || (is_file($path) && !is_writable($path))) {
                throw new RuntimeException('Database storage is unavailable.');
            }
        }

        try {
            $pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON');
            return $pdo;
        } catch (PDOException $exception) {
            throw new RuntimeException('Database storage is unavailable.', 0, $exception);
        }
    }

    public static function migrate(PDO $pdo): void
    {
        $schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
        if ($schema === false) {
            throw new RuntimeException('Database schema is unavailable.');
        }

        try {
            $pdo->exec($schema);
        } catch (PDOException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'unique constraint failed')) {
                throw new RuntimeException('Database migration found participant emails that differ only by case.', 0, $exception);
            }
            throw new RuntimeException('Database migration failed.', 0, $exception);
        }
    }
}
