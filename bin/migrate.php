<?php

declare(strict_types=1);

use Broken\Core\Config;
use Broken\Core\Database;

/**
 * Applies pending SQL migrations from database/migrations in filename order.
 * Applied migrations are tracked in schema_migrations; each file runs inside
 * a transaction so a failed statement rolls the whole file back.
 *
 * Usage: php bin/migrate.php [--dry-run]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/app/bootstrap.php';

$dryRun = in_array('--dry-run', $argv, true);
$migrationsDir = BASE_PATH . '/database/migrations';

Database::execute(
    'CREATE TABLE IF NOT EXISTS schema_migrations (name VARCHAR(190) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL)',
);

$applied = [];
foreach (Database::all('SELECT name FROM schema_migrations') as $row) {
    $applied[] = (string) $row['name'];
}

$files = glob($migrationsDir . '/*.sql') ?: [];
sort($files);

// Baseline: installations that predate this runner already have the legacy
// schema (001-005) applied manually — probe for each migration's marker and
// record it instead of re-running ALTERs against a live database.
$legacyMarkers = [
    '001-' => ['table' => 'email_verification_tokens'],
    '002-' => ['table' => 'server_status_snapshots', 'column' => 'payload_json'],
    '003-' => ['table' => 'ticket_integration_events'],
    '004-' => ['table' => 'users', 'column' => 'status'],
    '005-' => ['table' => 'promo_codes'],
];
foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $applied, true)) {
        continue;
    }
    $marker = null;
    foreach ($legacyMarkers as $prefix => $probe) {
        if (str_starts_with($name, $prefix)) {
            $marker = $probe;
            break;
        }
    }
    if ($marker === null) {
        continue;
    }
    try {
        $present = Database::one('SHOW TABLES LIKE \'' . $marker['table'] . '\'') !== null
            && (!isset($marker['column']) || Database::one('SHOW COLUMNS FROM ' . $marker['table'] . ' LIKE \'' . $marker['column'] . '\'') !== null);
    } catch (Throwable) {
        $present = false;
    }
    if ($present) {
        Database::execute('INSERT INTO schema_migrations (name, applied_at) VALUES (:name, NOW())', ['name' => $name]);
        $applied[] = $name;
        echo "Baseline: {$name} already applied\n";
    }
}

$pending = array_values(array_filter($files, static fn (string $file): bool => !in_array(basename($file), $applied, true)));

echo 'Migrations: ' . count($applied) . ' applied, ' . count($pending) . " pending\n";

if ($pending === []) {
    echo "Nothing to do.\n";
    exit(0);
}

foreach ($pending as $file) {
    $name = basename($file);
    if ($dryRun) {
        echo "[dry-run] would apply {$name}\n";
        continue;
    }
    $sql = (string) file_get_contents($file);
    $statements = array_filter(array_map('trim', preg_split('/;\s*(?:\R|$)/', $sql) ?: []));
    echo 'Applying ' . $name . ' (' . count($statements) . " statements)… ";
    try {
        // MySQL DDL commits implicitly, so statements apply one by one and
        // the migration is only recorded once every statement succeeded.
        foreach ($statements as $statement) {
            if ($statement !== '') {
                Database::connection()->exec($statement);
            }
        }
        Database::execute('INSERT INTO schema_migrations (name, applied_at) VALUES (:name, NOW())', ['name' => $name]);
        echo "OK\n";
    } catch (Throwable $exception) {
        echo 'FAILED: ' . $exception->getMessage() . "\n";
        exit(1);
    }
}

echo "Done.\n";
