<?php

declare(strict_types=1);

namespace Broken\Core;

final class MonitoringService
{
    /** @return list<array<string, mixed>> */
    public static function getServers(): array
    {
        return array_map(static function (array $server): array {
            return self::getServerStatus((string) ($server['slug'] ?? '')) ?? $server;
        }, NetworkData::servers());
    }

    /** @return array<string, mixed>|null */
    public static function getServerStatus(string $slug): ?array
    {
        $server = NetworkData::server($slug);
        if ($server === null) {
            return null;
        }

        // Maintenance switched on from the admin panel wins over live data.
        if (!empty($server['maintenance_admin'])) {
            return [
                ...$server,
                'status' => 'maintenance',
                'online' => null,
                'max' => null,
                'percent' => null,
                'uptime' => null,
                'uptime_seconds' => null,
                'ping' => null,
                'version' => (string) ($server['version'] ?? ''),
                'last_restart' => null,
                'monitoring_connected' => false,
                'source' => 'unavailable',
                'checked_at' => null,
                'stale' => false,
                'tps' => ['one_minute' => null, 'five_minutes' => null, 'fifteen_minutes' => null],
                'mspt' => null,
                'memory' => [],
            ];
        }

        $snapshot = self::latestSnapshot($slug);
        if ($snapshot === null) {
            return self::withoutMetrics($server);
        }

        $payload = is_string($snapshot['payload_json'] ?? null)
            ? json_decode($snapshot['payload_json'], true)
            : null;
        if (!is_array($payload) || ($payload['schema'] ?? '') !== 'krai-monitor/v1') {
            return self::withoutMetrics($server);
        }
        $players = is_array($payload['players'] ?? null) ? $payload['players'] : [];
        $performance = is_array($payload['performance'] ?? null) ? $payload['performance'] : [];
        $serverPayload = is_array($payload['server'] ?? null) ? $payload['server'] : [];
        $uptime = is_array($payload['uptime'] ?? null) ? $payload['uptime'] : [];
        $fresh = self::isFresh((string) ($snapshot['checked_at'] ?? ''));

        $status = is_scalar($payload['status'] ?? null)
            ? strtolower((string) $payload['status'])
            : ((int) $snapshot['is_online'] === 1 ? 'online' : 'offline');
        if (!in_array($status, ['online', 'warning', 'maintenance', 'offline'], true)) {
            $status = 'offline';
        }
        if (!$fresh) {
            $status = 'stale';
        }

        $online = max(0, (int) ($players['online'] ?? $snapshot['players_online'] ?? 0));
        $maximum = max(0, (int) ($players['max'] ?? $snapshot['players_max'] ?? 0));
        $tps = is_array($performance['tps'] ?? null) ? $performance['tps'] : [];
        $uptimeSeconds = is_numeric($uptime['seconds'] ?? null) ? max(0, (int) $uptime['seconds']) : null;
        $startedAt = is_string($uptime['started_at'] ?? null) ? $uptime['started_at'] : null;

        return [
            ...$server,
            'status' => $status,
            'online' => $fresh ? $online : null,
            'max' => $fresh ? $maximum : null,
            'percent' => $fresh && $maximum > 0 ? (int) round(($online / $maximum) * 100) : null,
            'uptime' => $fresh && $uptimeSeconds !== null ? self::formatDuration($uptimeSeconds) : null,
            'uptime_seconds' => $fresh ? $uptimeSeconds : null,
            'ping' => $fresh ? (is_numeric($performance['ping_ms'] ?? null) ? (int) $performance['ping_ms'] : ($snapshot['latency_ms'] ?? null)) : null,
            'version' => self::publicVersion((string) ($serverPayload['version'] ?? $server['version'] ?? '')),
            'last_restart' => $fresh && $startedAt !== null ? self::formatTimestamp($startedAt) : null,
            'monitoring_connected' => $fresh,
            'source' => $fresh ? 'live' : 'stale',
            'checked_at' => $snapshot['checked_at'] ?? null,
            'stale' => !$fresh,
            'tps' => [
                'one_minute' => $fresh ? ($tps['one_minute'] ?? null) : null,
                'five_minutes' => $fresh ? ($tps['five_minutes'] ?? null) : null,
                'fifteen_minutes' => $fresh ? ($tps['fifteen_minutes'] ?? null) : null,
            ],
            'mspt' => $fresh ? ($performance['mspt'] ?? null) : null,
            'memory' => $fresh ? ($payload['memory'] ?? []) : [],
        ];
    }

    /** @return array<string, mixed> */
    public static function getGlobalStats(): array
    {
        // Aggregating snapshot history is the heaviest read on the site; a
        // short TTL keeps public pages cheap while admin changes stay visible
        // within seconds. Direct server rows stay uncached for freshness.
        return Cache::remember('monitoring:global:v1', 15, static function (): array {
            return self::buildGlobalStats();
        });
    }

    /** @return array<string, mixed> */
    private static function buildGlobalStats(): array
    {
        $servers = self::getServers();
        $counts = ['online' => 0, 'warning' => 0, 'offline' => 0, 'maintenance' => 0, 'pending' => 0, 'beta' => 0, 'stale' => 0, 'development' => count(NetworkData::plannedServers())];
        foreach ($servers as $server) {
            $status = (string) ($server['status'] ?? 'offline');
            $counts[$status] = ($counts[$status] ?? 0) + 1;
        }

        $monitoredRows = array_values(array_filter($servers, static fn(array $server): bool => !empty($server['monitoring_connected'])));
        $hasLiveMetrics = $monitoredRows !== [];
        $serverKeys = array_values(array_filter(array_map(static fn(array $server): string => (string) ($server['slug'] ?? ''), $monitoredRows)));
        $historyPoints = self::historyPoints($serverKeys);
        $history = self::pointValues($historyPoints);
        $historyTimes = self::pointTimes($historyPoints);
        $dailyPeakPoints = self::dailyPeakPoints($serverKeys);
        $dailyPeak = self::pointValues($dailyPeakPoints);
        $dailyPeakTimes = self::pointTimes($dailyPeakPoints);
        $totalOnline = array_sum(array_map(static fn(array $server): int => (int) ($server['online'] ?? 0), $monitoredRows));
        $pings = array_values(array_filter(array_map(static fn(array $server): mixed => $server['ping'] ?? null, $monitoredRows), 'is_numeric'));
        $uptimes = array_values(array_filter(array_map(static fn(array $server): mixed => $server['uptime_seconds'] ?? null, $monitoredRows), 'is_numeric'));
        $checked = array_values(array_filter(array_map(static fn(array $server): mixed => $server['checked_at'] ?? null, $monitoredRows), 'is_string'));
        $categories = [];
        foreach (['ours', 'franchise', 'friends', 'advertising'] as $category) {
            $categories[$category] = self::categoryStats(array_values(array_filter(
                $servers,
                static fn(array $server): bool => self::categoryKey($server) === $category
            )));
        }

        return [
            'source' => $hasLiveMetrics ? 'live' : 'unavailable',
            'last_checked' => $checked ? max($checked) : null,
            'total_online' => $hasLiveMetrics ? $totalOnline : null,
            'peak' => $history ? max($history) : ($hasLiveMetrics ? $totalOnline : null),
            'server_count' => count($monitoredRows),
            'configured_count' => count($servers),
            'uptime' => $uptimes ? self::formatDuration((int) min($uptimes)) : null,
            'ping' => $pings ? (int) round(array_sum(array_map('intval', $pings)) / count($pings)) . ' мс' : null,
            'trend' => count($dailyPeak) > 1 ? self::trend($dailyPeak) : null,
            'counts' => $counts,
            'rows' => $servers,
            'online_history' => $history,
            'online_history_times' => $historyTimes,
            'daily_peak' => $dailyPeak,
            'daily_peak_times' => $dailyPeakTimes,
            'trend_history' => $history,
            'trend_history_times' => $historyTimes,
            'categories' => $categories,
            'incidents' => (array) content('incidents', []),
            'maintenance' => (array) content('maintenance', []),
        ];
    }

    /** @return list<int> */
    public static function getOnlineHistory(): array
    {
        return (array) (self::getGlobalStats()['online_history'] ?? []);
    }

    /** @return list<array<string, mixed>> */
    public static function getIncidents(): array
    {
        return (array) (self::getGlobalStats()['incidents'] ?? []);
    }

    /** @return list<array<string, mixed>> */
    public static function getMaintenance(): array
    {
        return (array) (self::getGlobalStats()['maintenance'] ?? []);
    }

    /** @return array<string, mixed> */
    public static function payload(): array
    {
        $stats = self::getGlobalStats();
        return [
            'source' => $stats['source'],
            'checked_at' => $stats['last_checked'],
            'stats' => [
                'total_online' => $stats['total_online'],
                'peak' => $stats['peak'],
                'server_count' => $stats['server_count'],
                'configured_count' => $stats['configured_count'],
                'uptime' => $stats['uptime'],
                'ping' => $stats['ping'],
                'trend' => $stats['trend'],
            ],
            'status_counts' => $stats['counts'],
            'categories' => $stats['categories'] ?? [],
            'servers' => array_map(static function (array $server): array {
                unset($server['ip'], $server['port']);
                return $server;
            }, $stats['rows']),
            'online_history' => $stats['online_history'],
            'online_history_times' => $stats['online_history_times'],
            'daily_peak' => $stats['daily_peak'],
            'daily_peak_times' => $stats['daily_peak_times'],
            'trend_history' => $stats['trend_history'],
            'trend_history_times' => $stats['trend_history_times'],
            'incidents' => $stats['incidents'],
            'maintenance' => $stats['maintenance'],
        ];
    }

    /** @return array<string, mixed>|null */
    private static function latestSnapshot(string $serverKey): ?array
    {
        try {
            return Database::one('SELECT id, is_online, players_online, players_max, latency_ms, payload_json, checked_at FROM server_status_snapshots WHERE server_key = :server_key AND payload_json IS NOT NULL ORDER BY checked_at DESC, id DESC LIMIT 1', ['server_key' => $serverKey]);
        } catch (\Throwable) {
            return null;
        }
    }

    private static function isFresh(string $checkedAt): bool
    {
        $timestamp = strtotime($checkedAt . ' UTC');
        if ($timestamp === false) {
            return false;
        }
        $staleAfter = max(30, (int) Config::get('monitoring.stale_after', 120));
        return $timestamp <= time() + 30 && time() - $timestamp <= $staleAfter;
    }

    private static function formatDuration(int $seconds): string
    {
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        return $days > 0 ? $days . 'д ' . $hours . 'г' : ($hours > 0 ? $hours . 'г ' . $minutes . 'хв' : $minutes . 'хв');
    }

    private static function publicVersion(string $version): string
    {
        $version = trim($version);
        if ($version === '') {
            return '';
        }
        return (string) preg_replace('/-(?:R\d+(?:\.\d+)*|SNAPSHOT)(?:-SNAPSHOT)?$/i', '', $version);
    }

    /** @param array<string, mixed> $server */
    private static function withoutMetrics(array $server): array
    {
        // A release state or configured capacity is not a measurement.
        $configuredStatus = (string) ($server['status'] ?? 'unknown');
        $status = in_array($configuredStatus, ['online', 'warning', 'offline'], true) ? 'unknown' : $configuredStatus;
        return [...$server, 'status' => $status, 'release_status' => $server['release_status'] ?? $configuredStatus,
            'online' => null, 'max' => null, 'percent' => null,
            'uptime' => null, 'uptime_seconds' => null, 'ping' => null,
            'last_restart' => null, 'monitoring_connected' => false,
            'source' => 'unavailable', 'checked_at' => null, 'stale' => false,
            'tps' => ['one_minute' => null, 'five_minutes' => null, 'fifteen_minutes' => null],
            'mspt' => null, 'memory' => []];
    }

    private static function formatTimestamp(string $timestamp): ?string
    {
        $time = strtotime($timestamp);
        return $time === false ? null : date('d.m.Y, H:i', $time);
    }

    /** @param array<string, mixed> $server */
    private static function categoryKey(array $server): string
    {
        $category = (string) ($server['category'] ?? 'ours');
        return in_array($category, ['ours', 'franchise', 'friends', 'advertising'], true) ? $category : 'ours';
    }

    /** @param list<array<string, mixed>> $servers @return array<string, mixed> */
    private static function categoryStats(array $servers): array
    {
        $counts = ['online' => 0, 'warning' => 0, 'offline' => 0, 'maintenance' => 0, 'pending' => 0, 'beta' => 0, 'stale' => 0];
        foreach ($servers as $server) {
            $status = (string) ($server['status'] ?? 'offline');
            $counts[$status] = ($counts[$status] ?? 0) + 1;
        }

        $monitoredRows = array_values(array_filter($servers, static fn(array $server): bool => !empty($server['monitoring_connected'])));
        $hasLiveMetrics = $monitoredRows !== [];
        $serverKeys = array_values(array_filter(array_map(static fn(array $server): string => (string) ($server['slug'] ?? ''), $monitoredRows)));
        $historyPoints = self::historyPoints($serverKeys);
        $history = self::pointValues($historyPoints);
        $historyTimes = self::pointTimes($historyPoints);
        $dailyPeakPoints = self::dailyPeakPoints($serverKeys);
        $dailyPeak = self::pointValues($dailyPeakPoints);
        $dailyPeakTimes = self::pointTimes($dailyPeakPoints);
        $totalOnline = array_sum(array_map(static fn(array $server): int => (int) ($server['online'] ?? 0), $monitoredRows));
        $pings = array_values(array_filter(array_map(static fn(array $server): mixed => $server['ping'] ?? null, $monitoredRows), 'is_numeric'));
        $uptimes = array_values(array_filter(array_map(static fn(array $server): mixed => $server['uptime_seconds'] ?? null, $monitoredRows), 'is_numeric'));
        $checked = array_values(array_filter(array_map(static fn(array $server): mixed => $server['checked_at'] ?? null, $monitoredRows), 'is_string'));

        return [
            'source' => $hasLiveMetrics ? 'live' : 'unavailable',
            'last_checked' => $checked ? max($checked) : null,
            'total_online' => $hasLiveMetrics ? $totalOnline : null,
            'peak' => $history ? max($history) : ($hasLiveMetrics ? $totalOnline : null),
            'server_count' => count($monitoredRows),
            'configured_count' => count($servers),
            'uptime' => $uptimes ? self::formatDuration((int) min($uptimes)) : null,
            'ping' => $pings ? (int) round(array_sum(array_map('intval', $pings)) / count($pings)) . ' мс' : null,
            'trend' => count($dailyPeak) > 1 ? self::trend($dailyPeak) : null,
            'counts' => $counts,
            'online_history' => $history,
            'online_history_times' => $historyTimes,
            'daily_peak' => $dailyPeak,
            'daily_peak_times' => $dailyPeakTimes,
            'trend_history' => $history,
            'trend_history_times' => $historyTimes,
        ];
    }

    /** @param list<string> $serverKeys @return list<array{time: string, value: int}> */
    private static function historyPoints(array $serverKeys): array
    {
        $rows = self::snapshotRows($serverKeys, 1);
        if ($rows === []) {
            return [];
        }
        $buckets = [];
        foreach ($rows as $row) {
            $time = strtotime((string) ($row['checked_at'] ?? '') . ' UTC');
            if ($time === false) {
                continue;
            }
            $bucket = intdiv($time, 300);
            $buckets[$bucket]['value'] = max($buckets[$bucket]['value'] ?? 0, (int) ($row['players_online'] ?? 0));
            $buckets[$bucket]['time'] ??= gmdate('c', $bucket * 300);
        }
        ksort($buckets);
        return array_values($buckets);
    }

    /** @param list<string> $serverKeys @return list<array{time: string, value: int}> */
    private static function dailyPeakPoints(array $serverKeys): array
    {
        $rows = self::snapshotRows($serverKeys, 7);
        if ($rows === []) {
            return [];
        }
        $peaks = [];
        foreach ($rows as $row) {
            $time = strtotime((string) ($row['checked_at'] ?? '') . ' UTC');
            if ($time === false) {
                continue;
            }
            $day = gmdate('Y-m-d', $time);
            $peaks[$day]['value'] = max($peaks[$day]['value'] ?? 0, (int) ($row['players_online'] ?? 0));
            $peaks[$day]['time'] ??= gmdate('c', strtotime($day . ' 00:00:00 UTC'));
        }
        ksort($peaks);
        if (count($peaks) > 7) {
            $peaks = array_slice($peaks, -7, null, true);
        }
        return array_values($peaks);
    }

    /** @param list<array{time: string, value: int}> $points @return list<int> */
    private static function pointValues(array $points): array
    {
        return array_values(array_map(static fn(array $point): int => (int) $point['value'], $points));
    }

    /** @param list<array{time: string, value: int}> $points @return list<string> */
    private static function pointTimes(array $points): array
    {
        return array_values(array_map(static fn(array $point): string => $point['time'], $points));
    }

    /** @param list<string> $serverKeys @return list<array<string, mixed>> */
    private static function snapshotRows(array $serverKeys, int $days): array
    {
        if ($serverKeys === []) {
            return [];
        }
        $params = [];
        $placeholders = [];
        foreach (array_values(array_unique($serverKeys)) as $index => $key) {
            $name = 'server_' . $index;
            $placeholders[] = ':' . $name;
            $params[$name] = $key;
        }
        try {
            return Database::all('SELECT players_online, checked_at FROM server_status_snapshots WHERE server_key IN (' . implode(',', $placeholders) . ') AND payload_json IS NOT NULL AND checked_at >= UTC_TIMESTAMP() - INTERVAL ' . max(1, $days) . ' DAY ORDER BY checked_at ASC', $params);
        } catch (\Throwable) {
            return [];
        }
    }

    /** @param list<int> $values */
    private static function trend(array $values): ?string
    {
        if (count($values) < 2) {
            return null;
        }
        $previous = (int) $values[count($values) - 2];
        $current = (int) $values[count($values) - 1];
        if ($previous <= 0) {
            return null;
        }
        return sprintf('%+.0f%%', (($current - $previous) / $previous) * 100);
    }
}
