<?php
declare(strict_types=1);
require __DIR__ . '/assert-safe-target.php';
use Broken\Core\Auth;
use Broken\Core\Config;
use Broken\Core\Database;
if (Config::get('app.environment') !== 'testing' || Config::get('database.name') !== 'krai_atlas_test') {
    throw new RuntimeException('The test fixture is restricted to the private krai_atlas_test database.');
}
if (Database::one('SELECT id FROM users LIMIT 1') === null) {
    $user = Auth::registerWithEmail('actor@example.test', 'LocalTestActor', bin2hex(random_bytes(20)));
    Auth::verifyEmail(Auth::issueEmailVerificationToken((int) $user['id']));
}
echo "Private database test actor is ready.\n";
