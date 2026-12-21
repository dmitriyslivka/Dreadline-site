<?php

declare(strict_types=1);

namespace Broken\Core;

/**
 * Tiny file cache for expensive aggregate reads (monitoring history
 * aggregation, sitemap). Stored under storage/cache; TTL in seconds.
 * Values are serialized JSON — only plain arrays/scalars are cached.
 * $GLOBALS is deliberately not used: file cache survives across FPM
 * requests, which is the point.
 */
final class Cache
{
    private static function path(string $key): string
    {
        $scope = (string) Config::get('app.environment', '') . "\0" . (string) Config::get('app.url', '') . "\0" . (string) Config::get('database.name', '');
        $hash = hash('sha256', $scope . "\0" . $key);
        return BASE_PATH . '/storage/cache/' . substr($hash, 0, 2) . '/' . $hash . '.json';
    }

    /** @return mixed null on miss/expiry */
    public static function get(string $key): mixed
    {
        $path = self::path($key);
        if (!is_file($path)) {
            return null;
        }
        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }
        $payload = json_decode($raw, true);
        if (!is_array($payload) || !isset($payload['expires_at']) || !isset($payload['value'])) {
            return null;
        }
        if ($payload['expires_at'] < microtime(true)) {
            @unlink($path);
            return null;
        }
        return $payload['value'];
    }

    /** @param mixed $value plain arrays/scalars only */
    public static function put(string $key, mixed $value, int $ttlSeconds): void
    {
        $path = self::path($key);
        $directory = dirname($path);
        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }
        $payload = json_encode(['expires_at' => microtime(true) + $ttlSeconds, 'value' => $value], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payload !== false) {
            @file_put_contents($path, $payload, LOCK_EX);
        }
    }

    /**
     * Returns the cached value or computes, stores and returns the result.
     *
     * @template T
     * @param callable():T $compute
     * @return T
     */
    public static function remember(string $key, int $ttlSeconds, callable $compute): mixed
    {
        $cached = self::get($key);
        if ($cached !== null) {
            return $cached;
        }
        $value = $compute();
        self::put($key, $value, $ttlSeconds);
        return $value;
    }

    public static function forget(string $key): void
    {
        $path = self::path($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
