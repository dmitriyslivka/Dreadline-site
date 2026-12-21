<?php

declare(strict_types=1);

use Broken\Core\Config;
use Broken\Core\Env;
use Broken\Core\Logger;

define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', BASE_PATH . '/public');

spl_autoload_register(static function (string $class): void {
    $prefix = 'Broken\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

Env::load(BASE_PATH . '/.env');
Config::load(require BASE_PATH . '/config/app.php');

date_default_timezone_set((string) Config::get('app.timezone', 'Europe/Kyiv'));
ini_set('display_errors', Config::get('app.debug', false) ? '1' : '0');
error_reporting(E_ALL);

set_exception_handler(static function (Throwable $exception): void {
    Logger::error('app.exception', [
        'type' => $exception::class,
        'message' => $exception->getMessage(),
        'file' => basename($exception->getFile()),
        'line' => $exception->getLine(),
    ]);
    http_response_code(500);
    if (Config::get('app.debug', false)) {
        echo '<pre>' . htmlspecialchars((string) $exception, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
    } else {
        echo 'Internal server error. Check storage/logs/app.log.';
    }
    exit(PHP_SAPI === 'cli' ? 1 : 0);
});

$secure = str_starts_with((string) Config::get('app.url', ''), 'https://');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');
$sessionDirectory = BASE_PATH . '/storage/sessions';
if (!is_dir($sessionDirectory)) {
    mkdir($sessionDirectory, 0700, true);
}
session_save_path($sessionDirectory);
session_name((string) Config::get('app.session_name', 'krai_atlas_session'));
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require BASE_PATH . '/app/helpers.php';
if (!isset($_SESSION['user']) && isset($_COOKIE[(string) Config::get('app.remember_cookie_name', 'krai_atlas_remember')])) {
    \Broken\Core\Auth::restoreRememberedSession();
}
\Broken\Core\Auth::refreshSessionStatus();
