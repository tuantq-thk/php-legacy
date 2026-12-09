<?php

declare(strict_types=1);

use App\Config;

$envPath = getenv('APP_ENV_FILE');

return Config::load($envPath !== false && $envPath !== '' ? $envPath : dirname(__DIR__) . '/.env');
