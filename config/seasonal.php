<?php

declare(strict_types=1);

use Broken\Core\Config;
use Broken\Core\Env;

return [
    'mode' => (string) Env::get('SEASONAL_THEME', 'auto'),
    'timezone' => (string) Config::get('app.timezone', 'Europe/Kyiv'),
];
