#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Config;
use App\Database;

require dirname(__DIR__) . '/vendor/autoload.php';

try {
    $config = Config::load(dirname(__DIR__) . '/.env');
    $database = $config['database'];
    $path = $database['path'];
    if ($path !== ':memory:' && !is_dir(dirname($path)) && !mkdir(dirname($path), 0775, true) && !is_dir(dirname($path))) {
        throw new RuntimeException('Database storage is unavailable.');
    }

    Database::migrate(Database::connection($database));
    fwrite(STDOUT, "Database migrated successfully.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Database migration failed safely.\n");
    exit(1);
}
