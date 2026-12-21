<?php

declare(strict_types=1);

namespace Broken\Core;

/** Short, bilingual editorial copy. Operational facts stay in the server data. */
final class RemasterContent
{
    private static ?array $data = null;

    public static function data(): array
    {
        return self::$data ??= require BASE_PATH . '/config/remaster-content.php';
    }

    /** @return list<array<string, mixed>> Active mode first; all seven modes retained. */
    public static function modes(?string $locale = null): array
    {
        $result = [];
        foreach (array_keys(self::data()['modes']) as $slug) {
            $result[] = self::mode($slug, $locale);
        }
        return $result;
    }

    public static function mode(string $slug, ?string $locale = null): ?array
    {
        $row = self::data()['modes'][$slug] ?? null;
        return is_array($row) ? ['slug' => $slug, ...self::translate($row, $locale)] : null;
    }

    /** @return array<string, array<string, mixed>> */
    public static function landings(?string $locale = null): array
    {
        $result = [];
        foreach (self::data()['landings'] as $slug => $row) {
            $result[$slug] = ['slug' => $slug, ...self::translate($row, $locale)];
        }
        return $result;
    }

    public static function serverMode(string $serverSlug, ?string $locale = null): ?array
    {
        foreach (self::modes($locale) as $mode) {
            if ($mode['server_slug'] === $serverSlug) {
                return $mode;
            }
        }
        return null;
    }

    public static function statusLabel(string $status, ?string $locale = null): string
    {
        $en = ($locale ?? Locale::current()) === 'en';
        return [
            'online' => $en ? 'Online' : 'Онлайн',
            'warning' => $en ? 'Online · check announcements' : 'Онлайн · перевір оголошення',
            'offline' => $en ? 'Offline' : 'Офлайн',
            'maintenance' => $en ? 'Maintenance' : 'Технічні роботи',
            'beta' => $en ? 'Closed beta' : 'Закрита бета',
            'development' => $en ? 'In development' : 'У розробці',
            'candidate' => $en ? 'Concept' : 'Концепція',
            'stale' => $en ? 'Status needs an update' : 'Статус потребує оновлення',
            'public' => $en ? 'Public server' : 'Публічний сервер',
        ][$status] ?? ($en ? 'Status unavailable' : 'Статус недоступний');
    }

    /** Address comes only from the operational source; never invent a beta address. */
    public static function connection(array $server): string
    {
        if (!empty($server['connection_hidden']) || in_array($server['status'] ?? '', ['beta', 'development', 'candidate'], true) || trim((string) ($server['ip'] ?? '')) === '') {
            return '';
        }
        $ip = trim((string) $server['ip']);
        $port = (int) ($server['port'] ?? 0);
        return $ip . ($port > 0 && $port !== 25565 ? ':' . $port : '');
    }

    /** Version in a received snapshot, not an editorial claim of client compatibility. */
    public static function snapshotVersion(array $server): string
    {
        if (!in_array($server['source'] ?? '', ['live', 'stale'], true)) {
            return '';
        }
        return trim((string) ($server['version'] ?? ''));
    }

    /** A server-row version describes the server, never a supported client range. */
    public static function serverVersion(array $server): string
    {
        $version = trim((string) ($server['version'] ?? ''));
        return in_array($version, ['', '—', '-'], true) ? '' : $version;
    }

    /** Release access and measured availability are different public facts. */
    public static function serverStatus(array $server, string $phase = 'public'): string
    {
        $status = (string) ($server['status'] ?? 'unknown');
        if (!empty($server['maintenance_admin']) || $status === 'maintenance') {
            return 'maintenance';
        }
        if (in_array($phase, ['beta', 'development', 'candidate'], true)) {
            return $phase;
        }
        if (!empty($server['stale']) || ($server['source'] ?? '') === 'stale' || $status === 'stale') {
            return 'stale';
        }
        if (($server['source'] ?? '') === 'live' && in_array($status, ['online', 'warning', 'offline'], true)) {
            return $status;
        }
        return $phase === 'public' && self::connection($server) !== '' ? 'public' : 'pending';
    }

    public static function faqSchema(array $faq): array
    {
        return [
            '@context' => 'https://schema.org', '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn (array $item): array => [
                '@type' => 'Question', 'name' => $item['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
            ], $faq),
        ];
    }

    private static function translate(array $row, ?string $locale): array
    {
        $locale = ($locale ?? Locale::current()) === 'en' ? 'en' : 'uk';
        $copy = $row[$locale];
        unset($row['uk'], $row['en']);
        return [...$row, ...$copy];
    }
}
