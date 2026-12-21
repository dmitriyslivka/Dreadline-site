<?php

declare(strict_types=1);

use Broken\Core\Database;
use Broken\Core\DiscordOAuth;
use Broken\Core\Mailer;
use Broken\Core\SteamOpenID;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/app/bootstrap.php';

$checks = [
    'PHP >= 8.2' => version_compare(PHP_VERSION, '8.2.0', '>='),
    'PDO MySQL' => extension_loaded('pdo_mysql'),
    'cURL' => extension_loaded('curl'),
    'mbstring' => extension_loaded('mbstring'),
    'OpenSSL' => extension_loaded('openssl'),
    'storage/cache writable' => is_writable(BASE_PATH . '/storage/cache'),
    'storage/logs writable' => is_writable(BASE_PATH . '/storage/logs'),
    'database connection' => Database::available(),
    'Discord OAuth configured' => DiscordOAuth::configured(),
    'SMTP configured' => Mailer::configured(),
    'Steam OpenID configured' => SteamOpenID::configured(),
];

$failed = false;
foreach ($checks as $name => $passed) {
    echo sprintf("[%s] %s\n", $passed ? 'OK' : 'FAIL', $name);
    $failed = $failed || !$passed;
}

exit($failed ? 1 : 0);
