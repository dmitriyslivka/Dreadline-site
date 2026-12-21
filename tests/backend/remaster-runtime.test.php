<?php
declare(strict_types=1);
use Broken\Core\Auth;
use Broken\Core\Config;
use Broken\Core\Database;
use Broken\Core\Mailer;
use Broken\Core\MonitoringService;
use Broken\Core\Security;

test('atlas: test and preview rate-limit scopes are isolated without changing per-session protection', static function (): void {
    $original = require BASE_PATH . '/config/app.php';
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
    $action = 'qa-scope-' . bin2hex(random_bytes(8));
    try {
        assert_true(Security::rateLimit($action, 1, 60));
        assert_true(!Security::rateLimit($action, 1, 60));
        $other = $original;
        $other['app']['environment'] = 'isolated-rate-test';
        Config::load($other);
        assert_true(Security::rateLimit($action, 1, 60));
        Config::load($original);
        assert_true(!Security::rateLimit($action, 1, 60));
    } finally {
        foreach ([$original['app']['environment'], 'isolated-rate-test'] as $environment) {
            $key = hash('sha256', $environment . "\0" . $original['database']['name'] . "\0" . $action . "\0" . $ip);
            $path = BASE_PATH . '/storage/rate-limits/' . $key . '.json';
            if (is_file($path)) { unlink($path); }
        }
        Config::load($original);
    }
});

test('runtime: HEAD resolves a GET route while preserving the original request method', static function (): void {
    $router = new \Broken\Core\Router();
    $receivedMethod = null;
    $router->get('/head-probe', static function (\Broken\Core\Request $request) use (&$receivedMethod): \Broken\Core\Response {
        $receivedMethod = $request->method();
        return \Broken\Core\Response::html('body');
    });
    $router->dispatch(new \Broken\Core\Request('HEAD', '/head-probe', [], []));
    assert_equal('HEAD', $receivedMethod);
});

test('runtime: limiter survives a new session and separates IPs and actions', static function (): void {
    $saved = $_SERVER['REMOTE_ADDR'] ?? null;
    $action = 'test-' . bin2hex(random_bytes(12));
    $_SERVER['REMOTE_ADDR'] = '192.0.2.10';
    try {
        assert_true(Security::rateLimit($action, 2, 60));
        $_SESSION['_rate'] = [];
        assert_true(Security::rateLimit($action, 2, 60));
        $_SESSION['_rate'] = [];
        assert_true(!Security::rateLimit($action, 2, 60));
        $_SERVER['REMOTE_ADDR'] = '192.0.2.11';
        assert_true(Security::rateLimit($action, 2, 60));
        assert_true(Security::rateLimit($action . '-other', 2, 60));
        assert_true(!Security::rateLimit($action, 0, 60));
    } finally {
        foreach (['192.0.2.10', '192.0.2.11'] as $ip) {
            foreach ([$action, $action . '-other'] as $key) {
                $path = BASE_PATH . '/storage/rate-limits/' . hash('sha256', (string) Config::get('app.environment', '') . "\0" . (string) Config::get('database.name', '') . "\0" . $key . "\0" . $ip) . '.json';
                if (is_file($path)) { unlink($path); }
            }
        }
        if ($saved === null) { unset($_SERVER['REMOTE_ADDR']); } else { $_SERVER['REMOTE_ADDR'] = $saved; }
    }
});

test('runtime: file mail is restricted to a loopback local/testing environment', static function (): void {
    $original = require BASE_PATH . '/config/app.php';
    $config = $original;
    $config['mail']['transport'] = 'file';
    $config['mail']['from_address'] = 'noreply@krai.test';
    $config['app']['environment'] = 'production';
    $config['app']['url'] = 'https://krai.network';
    try {
        Config::load($config);
        assert_true(!Mailer::configured());
        assert_throws(RuntimeException::class, static fn () => Mailer::send('test@example.test', 'Test', 'Test', '<p>Test</p>'));
        $config['app']['environment'] = 'testing';
        Config::load($config);
        assert_true(!Mailer::configured());
        $config['app']['url'] = 'http://127.0.0.1:8096';
        Config::load($config);
        assert_true(Mailer::configured());
        $before = glob(BASE_PATH . '/storage/mail/*.eml') ?: [];
        Mailer::send('test@example.test', 'Local verification', 'Local token evidence', '<p>Local token evidence</p>');
        $created = array_values(array_diff(glob(BASE_PATH . '/storage/mail/*.eml') ?: [], $before));
        assert_equal(1, count($created));
        assert_true(str_contains((string) file_get_contents($created[0]), 'Local token evidence'));
        unlink($created[0]);
    } finally { Config::load($original); }
});

test('runtime: beta without a measurement never claims live metrics', static function (): void {
    $saved = $GLOBALS['__network_servers'] ?? null;
    $GLOBALS['__network_servers'] = [[
        'slug' => 'test-no-snapshot-' . bin2hex(random_bytes(6)), 'status' => 'beta',
        'online' => 123, 'max' => 500, 'ping' => 77, 'monitoring_connected' => true,
        'preview_ping_min' => 40, 'preview_ping_max' => 80,
    ]];
    try {
        $row = MonitoringService::getServerStatus($GLOBALS['__network_servers'][0]['slug']);
        assert_equal('beta', $row['status']);
        assert_equal('unavailable', $row['source']);
        assert_equal(false, $row['monitoring_connected']);
        foreach (['online','max','percent','ping','checked_at','uptime','mspt'] as $key) { assert_equal(null, $row[$key], $key); }
    } finally {
        if ($saved === null) { unset($GLOBALS['__network_servers']); } else { $GLOBALS['__network_servers'] = $saved; }
    }
});

test('runtime: a public release does not claim online status without a measurement', static function (): void {
    $saved = $GLOBALS['__network_servers'] ?? null;
    $slug = 'test-unmeasured-' . bin2hex(random_bytes(6));
    $GLOBALS['__network_servers'] = [['slug' => $slug, 'status' => 'online', 'release_status' => 'online', 'version' => '1.21.11']];
    try {
        $row = MonitoringService::getServerStatus($slug);
        assert_equal('unknown', $row['status']);
        assert_equal('online', $row['release_status']);
        assert_equal('unavailable', $row['source']);
        assert_equal(false, $row['monitoring_connected']);
        assert_equal(null, $row['online']);
        assert_equal('1.21.11', $row['version']);
    } finally {
        if ($saved === null) { unset($GLOBALS['__network_servers']); } else { $GLOBALS['__network_servers'] = $saved; }
    }
});

if (Database::available() && Config::get('database.name') === 'krai_atlas_test') {
    test('atlas: revoking a staff role invalidates that privilege on the next request', static function (): void {
        $previous = $_SESSION['user'] ?? null;
        $user = Auth::registerWithEmail('qa-role-' . bin2hex(random_bytes(8)) . '@example.test', 'AtlasRoleFixture', bin2hex(random_bytes(16)));
        try {
            Database::execute("UPDATE users SET role = 'admin' WHERE id = :id", ['id' => $user['id']]);
            $_SESSION['user'] = [...$user, 'role' => 'admin'];
            assert_equal('admin', Auth::adminRole());
            Database::execute("UPDATE users SET role = 'player' WHERE id = :id", ['id' => $user['id']]);
            Auth::refreshSessionStatus();
            assert_equal(null, Auth::adminRole());
        } finally {
            Database::execute('DELETE FROM users WHERE id = :id', ['id' => $user['id']]);
            if ($previous === null) { unset($_SESSION['user']); } else { $_SESSION['user'] = $previous; }
        }
    });
    test('runtime: only fresh valid snapshots expose measurements; stale/future/invalid snapshots do not', static function (): void {
        $saved = $GLOBALS['__network_servers'] ?? null;
        $slug = 'test-runtime-' . bin2hex(random_bytes(6));
        $GLOBALS['__network_servers'] = [['slug' => $slug, 'status' => 'beta', 'version' => '1.21.11']];
        $payload = ['schema' => 'krai-monitor/v1', 'status' => 'online', 'players' => ['online' => 7, 'max' => 100],
            'performance' => ['ping_ms' => 42, 'mspt' => 5, 'tps' => ['one_minute' => 20]], 'server' => ['version' => '1.21.11-R0.1-SNAPSHOT']];
        try {
            Database::execute('INSERT INTO server_status_snapshots (server_key, is_online, players_online, players_max, latency_ms, payload_json, checked_at) VALUES (:key, 1, 7, 100, 42, :payload, UTC_TIMESTAMP())', ['key' => $slug, 'payload' => json_encode($payload)]);
            $fresh = MonitoringService::getServerStatus($slug);
            assert_equal('live', $fresh['source']);
            assert_equal(7, $fresh['online']);
            assert_equal(42, $fresh['ping']);
            assert_equal('1.21.11', $fresh['version']);
            Database::execute('UPDATE server_status_snapshots SET checked_at = UTC_TIMESTAMP() - INTERVAL 1 DAY WHERE server_key = :key', ['key' => $slug]);
            $stale = MonitoringService::getServerStatus($slug);
            assert_equal('stale', $stale['source']);
            foreach (['online','ping','mspt'] as $key) { assert_equal(null, $stale[$key]); }
            assert_equal(null, $stale['tps']['one_minute']);
            Database::execute('UPDATE server_status_snapshots SET checked_at = UTC_TIMESTAMP() + INTERVAL 1 DAY WHERE server_key = :key', ['key' => $slug]);
            assert_equal(false, MonitoringService::getServerStatus($slug)['monitoring_connected']);
            Database::execute("UPDATE server_status_snapshots SET checked_at = UTC_TIMESTAMP(), payload_json = '{}' WHERE server_key = :key", ['key' => $slug]);
            assert_equal('unavailable', MonitoringService::getServerStatus($slug)['source']);
        } finally {
            Database::execute('DELETE FROM server_status_snapshots WHERE server_key = :key', ['key' => $slug]);
            if ($saved === null) { unset($GLOBALS['__network_servers']); } else { $GLOBALS['__network_servers'] = $saved; }
        }
    });
    test('runtime: email verification/reset tokens are single-use and reset revokes remember tokens', static function (): void {
        $email = 'runtime-' . bin2hex(random_bytes(8)) . '@example.test';
        $password = bin2hex(random_bytes(16));
        $user = Auth::registerWithEmail($email, 'RuntimeFixture', $password);
        try {
            assert_throws(RuntimeException::class, static fn () => Auth::loginWithEmail($email, $password));
            $verification = Auth::issueEmailVerificationToken((int) $user['id']);
            assert_equal(hash('sha256', $verification), Database::one('SELECT token_hash FROM email_verification_tokens WHERE user_id = :id ORDER BY id DESC LIMIT 1', ['id' => $user['id']])['token_hash']);
            Auth::verifyEmail($verification);
            assert_throws(RuntimeException::class, static fn () => Auth::verifyEmail($verification));
            $reset = Auth::issuePasswordResetToken($email);
            Database::execute('INSERT INTO remember_tokens (user_id, token_hash, expires_at, created_at) VALUES (:id, :hash, DATE_ADD(NOW(), INTERVAL 1 DAY), NOW())', ['id' => $user['id'], 'hash' => hash('sha256', random_bytes(32))]);
            $newPassword = bin2hex(random_bytes(16));
            Auth::resetPassword($reset['_reset_token'], $newPassword);
            assert_throws(RuntimeException::class, static fn () => Auth::resetPassword($reset['_reset_token'], $password));
            $stored = Database::one('SELECT password_hash, email_verified_at FROM users WHERE id = :id', ['id' => $user['id']]);
            assert_true(password_verify($newPassword, $stored['password_hash']));
            assert_true(!password_verify($password, $stored['password_hash']));
            assert_true($stored['email_verified_at'] !== null);
            assert_equal(0, (int) Database::one('SELECT COUNT(*) AS count FROM remember_tokens WHERE user_id = :id', ['id' => $user['id']])['count']);
            assert_equal(null, Auth::issuePasswordResetToken('unknown-' . $email));
        } finally { Database::execute('DELETE FROM users WHERE id = :id', ['id' => $user['id']]); }
    });
}
