<?php

declare(strict_types=1);

/**
 * Minimal backend test runner (no framework). Use npm run test:backend or
 * tests/backend/run-local.ps1. The whole suite contains mutating DB fixtures
 * and is restricted to the explicit isolated local testing target.
 */

require __DIR__ . '/assert-safe-target.php';

use Broken\Core\Database;

$GLOBALS['__tests'] = ['passed' => 0, 'failed' => 0, 'failures' => []];

function test(string $name, callable $fn): void
{
    try {
        $fn();
        $GLOBALS['__tests']['passed']++;
        echo "[OK]   {$name}\n";
    } catch (Throwable $exception) {
        $GLOBALS['__tests']['failed']++;
        $GLOBALS['__tests']['failures'][] = $name;
        $details = '';
        if ($exception instanceof \Broken\Core\ValidationException) {
            $details = ' fields=' . json_encode($exception->errors, JSON_UNESCAPED_UNICODE);
        }
        echo '[FAIL] ' . $name . ': ' . $exception->getMessage() . $details . "\n";
    }
}

function assert_true(bool $condition, string $message = 'expected true'): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function assert_equal(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(($message !== '' ? $message . ': ' : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function assert_throws(string $exceptionClass, callable $fn, string $message = ''): void
{
    try {
        $fn();
    } catch (Throwable $exception) {
        assert_true($exception instanceof $exceptionClass, ($message !== '' ? $message . ': ' : '') . 'expected ' . $exceptionClass . ', got ' . $exception::class);
        return;
    }
    throw new RuntimeException(($message !== '' ? $message . ': ' : '') . 'expected ' . $exceptionClass . ' was not thrown');
}

$dbAvailable = false;
try {
    $dbAvailable = Database::available();
} catch (Throwable) {
    $dbAvailable = false;
}
if (!$dbAvailable) {
    echo "NOTE: database unavailable — DB-backed tests will be skipped.\n";
}

foreach (glob(__DIR__ . '/*.test.php') ?: [] as $file) {
    echo "\n== " . basename($file) . " ==\n";
    (static function () use ($file, $dbAvailable): void {
        require $file;
    })();
}

echo "\nPassed: {$GLOBALS['__tests']['passed']}, failed: {$GLOBALS['__tests']['failed']}\n";
exit($GLOBALS['__tests']['failed'] > 0 ? 1 : 0);
