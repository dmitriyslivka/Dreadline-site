<?php

declare(strict_types=1);

namespace Broken\Core;

final class Security
{
    private static ?string $nonce = null;

    public static function nonce(): string
    {
        self::$nonce ??= base64_encode(random_bytes(18));
        return self::$nonce;
    }

    /** @return array<string, string> */
    public static function headers(): array
    {
        return [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data: https://cdn.discordapp.com; style-src 'self' 'unsafe-inline'; script-src 'self' 'nonce-" . self::nonce() . "' https://www.googletagmanager.com; connect-src 'self' https://www.googletagmanager.com https://www.google-analytics.com https://*.google-analytics.com https://analytics.google.com; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
        ];
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf'];
    }

    public static function verifyCsrf(string $token): bool
    {
        return isset($_SESSION['_csrf']) && hash_equals((string) $_SESSION['_csrf'], $token);
    }

    /** @return list<string> */
    public static function adminAllowedIps(): array
    {
        $configured = Config::get('admin.allowed_ips', '');
        $values = is_array($configured) ? $configured : explode(',', (string) $configured);
        $ips = [];
        foreach ($values as $value) {
            $ip = trim((string) $value);
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
                $ips[] = $ip;
            }
        }
        return array_values(array_unique($ips));
    }

    public static function isAdminIpAllowed(string $ip): bool
    {
        $normalized = trim($ip);
        if (filter_var($normalized, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        foreach (self::adminAllowedIps() as $allowedIp) {
            if (hash_equals($allowedIp, $normalized)) {
                return true;
            }
        }
        return false;
    }

    public static function rateLimit(string $action, int $maxAttempts = 5, int $windowSeconds = 60): bool
    {
        if ($maxAttempts < 1 || $windowSeconds < 1) {
            return false;
        }
        // Do not trust X-Forwarded-For supplied by a client. A reverse proxy
        // should set REMOTE_ADDR to the validated originating address itself.
        $address = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $directory = BASE_PATH . '/storage/rate-limits';
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            Logger::error('security.rate_limit', ['message' => 'Rate limit storage is unavailable.']);
            return false;
        }
        $scope = (string) Config::get('app.environment', '') . "\0" . (string) Config::get('database.name', '');
        $key = hash('sha256', $scope . "\0" . $action . "\0" . $address);
        $handle = @fopen($directory . '/' . $key . '.json', 'c+');
        if ($handle === false) {
            Logger::error('security.rate_limit', ['message' => 'Could not open rate limit storage.']);
            return false;
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                return false;
            }
            $now = time();
            $stored = json_decode((string) stream_get_contents($handle), true);
            $bucket = array_values(array_filter(is_array($stored) ? $stored : [], static fn (mixed $time): bool => is_int($time) && $time > $now - $windowSeconds && $time <= $now));
            if (count($bucket) >= $maxAttempts) {
                return false;
            }
            $bucket[] = $now;
            rewind($handle);
            if (!ftruncate($handle, 0) || fwrite($handle, (string) json_encode($bucket)) === false || !fflush($handle)) {
                return false;
            }
            return true;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
