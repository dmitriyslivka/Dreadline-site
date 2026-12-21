<?php

declare(strict_types=1);

use Broken\Core\Database;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/app/bootstrap.php';

$schema = (string) file_get_contents(BASE_PATH . '/database/schema.sql');
$statements = preg_split('/;\s*(?:\R|$)/', $schema) ?: [];
$pdo = Database::connection();

foreach ($statements as $statement) {
    $statement = trim($statement);
    if ($statement !== '') {
        $pdo->exec($statement);
    }
}

echo "KRAI NETWORK database installed successfully.\n";
