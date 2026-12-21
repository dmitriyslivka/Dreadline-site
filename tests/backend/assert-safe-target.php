<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use Broken\Core\Config;

// Check before the runner, schema installer, seeder or fixture touches a DB.
if (PHP_SAPI !== 'cli'
    || Config::get('app.environment') !== 'testing'
    || Config::get('database.name') !== 'krai_atlas_test'
    || !in_array(Config::get('database.host'), ['127.0.0.1', 'localhost', '::1'], true)) {
    $message = "Refusing backend tests outside the isolated loopback krai_atlas_test database. Run npm run test:backend or tests/backend/run-local.ps1.\n";
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $message);
    } else {
        http_response_code(403);
        echo 'Backend tests are CLI only.';
    }
    exit(2);
}
