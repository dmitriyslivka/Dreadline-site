<?php

declare(strict_types=1);

namespace Broken\Core;

use RuntimeException;

final class Auth
{
    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        $user = $_SESSION['user'] ?? null;
        return is_array($user) ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return self::adminRole() !== null;
    }

    public static function adminRole(): ?string
    {
        $user = self::user();
        if ($user === null) {
            return null;
        }

        $discordId = (string) ($user['discord_id'] ?? '');
        $ownerId = trim((string) Config::get('admin.owner_discord_id', ''));
        if ($ownerId !== '' && hash_equals($ownerId, $discordId)) {
            return 'owner';
        }

        // Role slugs come from the RBAC registry (Rbac::roles()).
        if (Rbac::roleExists((string) ($user['role'] ?? ''))) {
            return (string) $user['role'];
        }

        $allowed = array_filter(array_map('trim', explode(',', (string) Config::get('discord.admin_ids', ''))));
        return in_array($discordId, $allowed, true) ? 'admin' : null;
    }

    public static function can(string $permission): bool
    {
        $role = self::adminRole();
        if ($role === null) {
            return false;
        }
        return Rbac::can($role, $permission);
    }

    /** @return array<string, list<string>> */
    public static function permissionMap(): array
    {
        return Rbac::matrix();
    }

    /** @return list<string> */
    public static function allPermissions(): array
    {
        return Rbac::permissionSlugs();
    }

    public static function canAccessAdmin(string $ip): bool
    {
        return self::isAdmin() && Security::isAdminIpAllowed($ip);
    }

    /**
     * Re-checks the session user's moderation status against the database and
     * ends the session immediately when the account has been banned. One cheap
     * query per authenticated request keeps bans effective without waiting for
     * the session or remember cookie to expire.
     */
    public static function refreshSessionStatus(): void
    {
        $user = self::user();
        if ($user === null) {
            return;
        }
        try {
            $row = Database::one('SELECT status, role FROM users WHERE id = :id LIMIT 1', ['id' => (int) ($user['id'] ?? 0)]);
            if ($row === null || ($row['status'] ?? 'active') !== 'active') {
                self::logout();
                try {
                    Database::execute('DELETE FROM remember_tokens WHERE user_id = :user_id', ['user_id' => (int) ($user['id'] ?? 0)]);
                } catch (\Throwable) {
                    // best effort — the session itself is already gone
                }
            } else {
                // A revoked staff role must take effect on the next request.
                $_SESSION['user']['role'] = (string) ($row['role'] ?? 'player');
            }
        } catch (\Throwable $exception) {
            Logger::error('auth.refresh_status', ['message' => $exception->getMessage()]);
        }
    }

    /** @param array<string, mixed> $profile */
    public static function loginWithDiscord(array $profile): array
    {
        $discordId = (string) ($profile['id'] ?? '');
        $username = self::safeUsername((string) ($profile['global_name'] ?? $profile['username'] ?? 'Discord user'));
        if (!preg_match('/^\d{10,24}$/', $discordId) || $username === '') {
            throw new RuntimeException('Discord returned an invalid profile.');
        }

        $avatarHash = preg_match('/^[a-zA-Z0-9_]+$/', (string) ($profile['avatar'] ?? ''))
            ? (string) $profile['avatar']
            : null;
        $existing = Database::one('SELECT id FROM users WHERE discord_id = :discord_id LIMIT 1', ['discord_id' => $discordId]);
        if ($existing === null) {
            Database::execute(
                'INSERT INTO users (discord_id, username, avatar_hash, locale, last_login_at, created_at, updated_at)
                 VALUES (:discord_id, :username, :avatar_hash, :locale, NOW(), NOW(), NOW())',
                [
                    'discord_id' => $discordId,
                    'username' => $username,
                    'avatar_hash' => $avatarHash,
                    'locale' => Locale::current(),
                ],
            );
        } else {
            Database::execute(
                'UPDATE users SET username = :username, avatar_hash = :avatar_hash, last_login_at = NOW(), updated_at = NOW() WHERE id = :id',
                ['id' => $existing['id'], 'username' => $username, 'avatar_hash' => $avatarHash],
            );
        }

        $user = self::userByDiscordId($discordId);
        if ($user === null) {
            throw new RuntimeException('Could not create the local account.');
        }
        self::setSessionUser($user);
        return $user;
    }

    /** @param array<string, mixed> $profile */
    public static function linkDiscord(array $profile): array
    {
        $current = self::user();
        $discordId = (string) ($profile['id'] ?? '');
        if ($current === null || !preg_match('/^\d{10,24}$/', $discordId)) {
            throw new RuntimeException('Discord account linking is unavailable.');
        }
        $linked = Database::one('SELECT id FROM users WHERE discord_id = :discord_id LIMIT 1', ['discord_id' => $discordId]);
        if ($linked !== null && (int) $linked['id'] !== (int) $current['id']) {
            throw new RuntimeException('This Discord account is already linked to another KRAI Account.');
        }
        $avatarHash = preg_match('/^[a-zA-Z0-9_]+$/', (string) ($profile['avatar'] ?? ''))
            ? (string) $profile['avatar']
            : null;
        Database::execute('UPDATE users SET discord_id = :discord_id, avatar_hash = :avatar_hash, updated_at = NOW() WHERE id = :id', ['discord_id' => $discordId, 'avatar_hash' => $avatarHash, 'id' => $current['id']]);
        $user = self::userById((int) $current['id']);
        if ($user === null) {
            throw new RuntimeException('Could not refresh the local account.');
        }
        self::setSessionUser($user);
        return $user;
    }

    public static function loginWithEmail(string $email, string $password, bool $remember = false): array
    {
        $user = self::userByEmail($email);
        if ($user === null || empty($user['password_hash']) || !password_verify($password, (string) $user['password_hash'])) {
            throw new RuntimeException('auth_invalid');
        }
        if (empty($user['email_verified_at'])) {
            throw new RuntimeException('auth_email_unverified');
        }
        if (($user['status'] ?? 'active') !== 'active') {
            throw new RuntimeException('auth_banned');
        }
        Database::execute('UPDATE users SET last_login_at = NOW(), updated_at = NOW() WHERE id = :id', ['id' => $user['id']]);
        self::setSessionUser(self::userById((int) $user['id']) ?? $user);
        if ($remember) {
            self::remember((int) $user['id']);
        }
        return self::user() ?? $user;
    }

    public static function restoreRememberedSession(): void
    {
        if (self::check()) {
            return;
        }
        $token = (string) ($_COOKIE[(string) Config::get('app.remember_cookie_name', 'krai_atlas_remember')] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return;
        }
        try {
            $row = Database::one(
                'SELECT u.* FROM remember_tokens r JOIN users u ON u.id = r.user_id WHERE r.token_hash = :token_hash AND r.expires_at > NOW() LIMIT 1',
                ['token_hash' => hash('sha256', $token)],
            );
            if ($row === null || ($row['status'] ?? 'active') !== 'active') {
                self::forgetRememberedSession();
                return;
            }
            Database::execute('DELETE FROM remember_tokens WHERE token_hash = :token_hash', ['token_hash' => hash('sha256', $token)]);
            self::setSessionUser($row);
            self::remember((int) $row['id']);
        } catch (\Throwable $exception) {
            Logger::error('auth.remember', ['message' => $exception->getMessage()]);
        }
    }

    public static function registerWithEmail(string $email, string $nickname, string $password): array
    {
        $email = self::normalizeEmail($email);
        $nickname = self::safeUsername($nickname);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $nickname === '' || mb_strlen($nickname) < 3 || mb_strlen($nickname) > 80) {
            throw new RuntimeException('auth_invalid_fields');
        }
        if (mb_strlen($password) < 8 || mb_strlen($password) > 200) {
            throw new RuntimeException('auth_password_length');
        }
        if (self::userByEmail($email) !== null) {
            throw new RuntimeException('auth_email_exists');
        }

        Database::execute(
            'INSERT INTO users (discord_id, username, email, password_hash, locale, created_at, updated_at)
             VALUES (NULL, :username, :email, :password_hash, :locale, NOW(), NOW())',
            [
                'username' => $nickname,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'locale' => Locale::current(),
            ],
        );
        $user = self::userByEmail($email);
        if ($user === null) {
            throw new RuntimeException('Could not create the local account.');
        }
        return $user;
    }

    public static function issueEmailVerificationToken(int $userId): string
    {
        Database::execute('UPDATE email_verification_tokens SET used_at = NOW() WHERE user_id = :user_id AND used_at IS NULL', ['user_id' => $userId]);
        $token = bin2hex(random_bytes(32));
        Database::execute(
            'INSERT INTO email_verification_tokens (user_id, token_hash, expires_at, created_at)
             VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 24 HOUR), NOW())',
            ['user_id' => $userId, 'token_hash' => hash('sha256', $token)],
        );
        return $token;
    }

    /** @return array<string, mixed> */
    public static function verifyEmail(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            throw new RuntimeException('auth_token_invalid');
        }
        $hash = hash('sha256', $token);
        return Database::transaction(static function () use ($hash): array {
            $row = Database::one('SELECT user_id FROM email_verification_tokens WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE', ['token_hash' => $hash]);
            if ($row === null) {
                throw new RuntimeException('auth_token_invalid');
            }
            Database::execute('UPDATE email_verification_tokens SET used_at = NOW() WHERE token_hash = :token_hash AND used_at IS NULL', ['token_hash' => $hash]);
            Database::execute('UPDATE users SET email_verified_at = NOW(), updated_at = NOW() WHERE id = :id', ['id' => $row['user_id']]);
            $user = self::userById((int) $row['user_id']);
            if ($user === null) {
                throw new RuntimeException('Could not refresh the local account.');
            }
            return $user;
        });
    }

    /** @return array<string, mixed>|null */
    public static function issuePasswordResetToken(string $email): ?array
    {
        $user = self::userByEmail($email);
        if ($user === null || empty($user['password_hash'])) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        Database::execute('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = :user_id AND used_at IS NULL', ['user_id' => $user['id']]);
        Database::execute(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at)
             VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 1 HOUR), NOW())',
            ['user_id' => $user['id'], 'token_hash' => hash('sha256', $token)],
        );
        $user['_reset_token'] = $token;
        return $user;
    }

    public static function resetPassword(string $token, string $password): void
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token) || mb_strlen($password) < 8 || mb_strlen($password) > 200) {
            throw new RuntimeException('auth_invalid_fields');
        }
        $hash = hash('sha256', $token);
        Database::transaction(static function () use ($hash, $password): void {
            $row = Database::one('SELECT user_id FROM password_reset_tokens WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > NOW() LIMIT 1 FOR UPDATE', ['token_hash' => $hash]);
            if ($row === null) {
                throw new RuntimeException('auth_token_invalid');
            }
            Database::execute('UPDATE users SET password_hash = :password_hash, email_verified_at = COALESCE(email_verified_at, NOW()), updated_at = NOW() WHERE id = :id', ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $row['user_id']]);
            Database::execute('UPDATE password_reset_tokens SET used_at = NOW() WHERE token_hash = :token_hash', ['token_hash' => $hash]);
            Database::execute('DELETE FROM remember_tokens WHERE user_id = :id', ['id' => $row['user_id']]);
        });
    }

    /** @param array<string, mixed> $profile */
    public static function loginWithSteam(array $profile): array
    {
        $steamId = (string) ($profile['id'] ?? '');
        if (!preg_match('/^\d{17}$/', $steamId)) {
            throw new RuntimeException('Steam returned an invalid profile.');
        }
        $account = Database::one('SELECT user_id FROM oauth_accounts WHERE provider = :provider AND provider_user_id = :provider_user_id LIMIT 1', ['provider' => 'steam', 'provider_user_id' => $steamId]);
        if ($account !== null) {
            $user = self::userById((int) $account['user_id']);
        } else {
            $username = self::safeUsername((string) ($profile['username'] ?? ''));
            $username = $username !== '' ? $username : 'Steam_' . substr($steamId, -6);
            Database::execute('INSERT INTO users (discord_id, username, locale, last_login_at, created_at, updated_at) VALUES (NULL, :username, :locale, NOW(), NOW(), NOW())', ['username' => $username, 'locale' => Locale::current()]);
            $userId = Database::lastInsertId();
            self::linkOAuthAccount($userId, 'steam', $steamId, $profile);
            $user = self::userById($userId);
        }
        if ($user === null) {
            throw new RuntimeException('Could not create the local account.');
        }
        Database::execute('UPDATE users SET last_login_at = NOW(), updated_at = NOW() WHERE id = :id', ['id' => $user['id']]);
        self::setSessionUser(self::userById((int) $user['id']) ?? $user);
        return self::user() ?? $user;
    }

    /** @param array<string, mixed> $profile */
    public static function linkSteam(array $profile): array
    {
        $current = self::user();
        $steamId = (string) ($profile['id'] ?? '');
        if ($current === null || !preg_match('/^\d{17}$/', $steamId)) {
            throw new RuntimeException('Steam account linking is unavailable.');
        }
        self::linkOAuthAccount((int) $current['id'], 'steam', $steamId, $profile);
        return self::userById((int) $current['id']) ?? $current;
    }

    /** @return array<string, array<string, mixed>> */
    public static function linkedProviders(int $userId): array
    {
        $providers = [];
        foreach (Database::all('SELECT provider, provider_user_id, metadata_json FROM oauth_accounts WHERE user_id = :user_id ORDER BY id ASC', ['user_id' => $userId]) as $row) {
            $metadata = json_decode((string) ($row['metadata_json'] ?? ''), true);
            $providers[(string) $row['provider']] = [
                'id' => (string) $row['provider_user_id'],
                'metadata' => is_array($metadata) ? $metadata : [],
            ];
        }
        $user = self::userById($userId);
        if (!empty($user['discord_id'])) {
            $providers['discord'] ??= ['id' => (string) $user['discord_id'], 'metadata' => []];
        }
        return $providers;
    }

    public static function updateMinecraftNickname(int $userId, ?string $nickname): void
    {
        Database::execute(
            'UPDATE users SET minecraft_nickname = :nickname, updated_at = NOW() WHERE id = :id',
            ['nickname' => $nickname, 'id' => $userId],
        );
        if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
            $_SESSION['user']['minecraft_nickname'] = $nickname;
        }
    }

    public static function logout(): void
    {
        self::forgetRememberedSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    private static function remember(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        Database::execute('DELETE FROM remember_tokens WHERE user_id = :user_id OR expires_at <= NOW()', ['user_id' => $userId]);
        Database::execute(
            'INSERT INTO remember_tokens (user_id, token_hash, expires_at, created_at) VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 30 DAY), NOW())',
            ['user_id' => $userId, 'token_hash' => hash('sha256', $token)],
        );
        setcookie((string) Config::get('app.remember_cookie_name', 'krai_atlas_remember'), $token, [
            'expires' => time() + 30 * 86400,
            'path' => '/',
            'secure' => str_starts_with((string) Config::get('app.url', ''), 'https://'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function forgetRememberedSession(): void
    {
        $token = (string) ($_COOKIE[(string) Config::get('app.remember_cookie_name', 'krai_atlas_remember')] ?? '');
        if (preg_match('/^[a-f0-9]{64}$/i', $token)) {
            try {
                Database::execute('DELETE FROM remember_tokens WHERE token_hash = :token_hash', ['token_hash' => hash('sha256', $token)]);
            } catch (\Throwable $exception) {
                Logger::error('auth.remember_revoke', ['message' => $exception->getMessage()]);
            }
        }
        setcookie((string) Config::get('app.remember_cookie_name', 'krai_atlas_remember'), '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => str_starts_with((string) Config::get('app.url', ''), 'https://'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /** @return array<string, mixed>|null */
    private static function userById(int $id): ?array
    {
        return Database::one('SELECT id, discord_id, username, email, password_hash, email_verified_at, avatar_hash, minecraft_nickname, role, status, status_reason FROM users WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    /** @return array<string, mixed>|null */
    private static function userByDiscordId(string $discordId): ?array
    {
        return Database::one('SELECT id, discord_id, username, email, password_hash, email_verified_at, avatar_hash, minecraft_nickname, role, status, status_reason FROM users WHERE discord_id = :discord_id LIMIT 1', ['discord_id' => $discordId]);
    }

    /** @return array<string, mixed>|null */
    private static function userByEmail(string $email): ?array
    {
        return Database::one('SELECT id, discord_id, username, email, password_hash, email_verified_at, avatar_hash, minecraft_nickname, role, status, status_reason FROM users WHERE email = :email LIMIT 1', ['email' => self::normalizeEmail($email)]);
    }

    private static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private static function safeUsername(string $username): string
    {
        $username = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $username) ?? '');
        return mb_substr($username, 0, 80);
    }

    /** @param array<string, mixed> $profile */
    private static function linkOAuthAccount(int $userId, string $provider, string $providerUserId, array $profile): void
    {
        $existing = Database::one('SELECT user_id FROM oauth_accounts WHERE provider = :provider AND provider_user_id = :provider_user_id LIMIT 1', ['provider' => $provider, 'provider_user_id' => $providerUserId]);
        if ($existing !== null && (int) $existing['user_id'] !== $userId) {
            throw new RuntimeException('This account is already linked to another KRAI Account.');
        }
        $metadata = json_encode(['username' => $profile['username'] ?? '', 'avatar' => $profile['avatar'] ?? ''], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($existing === null) {
            Database::execute('INSERT INTO oauth_accounts (user_id, provider, provider_user_id, metadata_json, created_at, updated_at) VALUES (:user_id, :provider, :provider_user_id, :metadata_json, NOW(), NOW())', ['user_id' => $userId, 'provider' => $provider, 'provider_user_id' => $providerUserId, 'metadata_json' => $metadata]);
        } else {
            Database::execute('UPDATE oauth_accounts SET metadata_json = :metadata_json, updated_at = NOW() WHERE provider = :provider AND provider_user_id = :provider_user_id', ['metadata_json' => $metadata, 'provider' => $provider, 'provider_user_id' => $providerUserId]);
        }
    }

    /** @param array<string, mixed> $user */
    private static function setSessionUser(array $user): void
    {
        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
    }
}
