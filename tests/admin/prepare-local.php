<?php
declare(strict_types=1);
require dirname(__DIR__) . '/backend/assert-safe-target.php';
use Broken\Core\Auth;
use Broken\Core\Database;
$email = 'atlas-qa-owner@example.test';
$file = BASE_PATH . '/storage/local-runtime/admin-qa-credentials.json';
$row = Database::one('SELECT id FROM users WHERE email = :email', ['email' => $email]);
$credentials = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
if ($row === null || !is_array($credentials)) {
    $password = bin2hex(random_bytes(16));
    if ($row === null) { $row = Auth::registerWithEmail($email, 'AtlasQAOwner', $password); }
    Database::execute("UPDATE users SET role = 'owner', email_verified_at = NOW(), password_hash = :hash WHERE id = :id", ['id' => $row['id'], 'hash' => password_hash($password, PASSWORD_DEFAULT)]);
    file_put_contents($file, json_encode(['email' => $email, 'password' => $password, 'url' => 'http://127.0.0.1:8097'], JSON_PRETTY_PRINT), LOCK_EX);
    @chmod($file, 0600);
}
echo "Private QA owner ready in the isolated test database.\n";
$credentials = json_decode((string) file_get_contents($file), true);
if (empty($credentials['playerPassword'])) {
    $playerPassword = bin2hex(random_bytes(16));
    $playerEmail = 'atlas-qa-player@example.test';
    $player = Database::one('SELECT id FROM users WHERE email = :email', ['email' => $playerEmail]);
    if ($player === null) { $player = Auth::registerWithEmail($playerEmail, 'AtlasQAPlayer', $playerPassword); }
    Database::execute("UPDATE users SET role = 'player', email_verified_at = NOW(), password_hash = :hash WHERE id = :id", ['id' => $player['id'], 'hash' => password_hash($playerPassword, PASSWORD_DEFAULT)]);
    $credentials['playerEmail'] = $playerEmail;
    $credentials['playerPassword'] = $playerPassword;
    file_put_contents($file, json_encode($credentials, JSON_PRETTY_PRINT), LOCK_EX);
}
$scope = (string) \Broken\Core\Config::get('app.environment') . "\0" . (string) \Broken\Core\Config::get('database.name');
foreach (['auth-login', 'admin-api-write', 'partner-apply', 'career-submit'] as $action) {
    $path = BASE_PATH . '/storage/rate-limits/' . hash('sha256', $scope . "\0" . $action . "\0" . '127.0.0.1') . '.json';
    if (is_file($path)) { unlink($path); }
}
