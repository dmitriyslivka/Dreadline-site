<?php

declare(strict_types=1);

namespace Broken\Services;

use Broken\Core\Audit;
use Broken\Core\Config;
use Broken\Core\Database;
use Broken\Core\Request;
use Broken\Core\ValidationException;
use Broken\Core\Validator;

/**
 * Game servers: the critical module. game_servers is the single source of
 * truth for the public site, monitoring ingest and the admin API. Live
 * monitoring state lives separately in server_monitoring and history in
 * server_status_snapshots.
 */
final class GameServerService
{
    public const RELEASE_STATUSES = ['development', 'testing', 'coming_soon', 'online', 'maintenance', 'offline', 'archived'];

    /** Release statuses rendered as "future directions" on the public site. */
    public const FUTURE_STATUSES = ['development', 'testing', 'coming_soon'];

    /**
     * @return array{rows: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public static function list(Request $request): array
    {
        $config = [
            'searchable' => ['gs.name', 'gs.slug', 'gs.host', 'gs.game_mode'],
            'sortable' => [
                'sort_order' => 'gs.sort_order',
                'name' => 'gs.name',
                'status' => 'gs.release_status',
                'updated_at' => 'gs.updated_at',
                'id' => 'gs.id',
            ],
            'default_sort' => 'sort_order',
            'filters' => [
                'game' => 'g.slug',
                'game_id' => 'gs.game_id',
                'release_status' => 'gs.release_status',
                'visible' => 'gs.visible',
                'featured' => 'gs.featured',
            ],
        ];
        $query = \Broken\Core\ListQuery::from($request, $config);
        $parts = $query->compose($config);
        $base = 'FROM game_servers gs LEFT JOIN games g ON g.id = gs.game_id LEFT JOIN server_monitoring sm ON sm.server_id = gs.id';
        $total = (int) (Database::one('SELECT COUNT(*) AS total ' . $base . $parts['where'], $parts['params'])['total'] ?? 0);
        $rows = Database::all(
            'SELECT gs.id, gs.game_id, gs.name, gs.slug, gs.game_mode, gs.host, gs.port, gs.query_port, gs.version,
                    gs.region, gs.max_players, gs.release_status, gs.release_date, gs.visible, gs.featured,
                    gs.maintenance_mode, gs.sort_order, gs.archived_at, gs.updated_at,
                    g.name AS game_name, g.slug AS game_slug,
                    sm.online, sm.current_players, sm.ping, sm.queried_at, sm.failure_count, sm.last_online_at, sm.last_error
             ' . $base . $parts['where'] . $parts['order'] . $parts['limit'],
            $parts['params'],
        );
        return ['rows' => $rows, 'meta' => $query->meta($total)];
    }

    /** @return array<string, mixed> server row joined with its game and monitoring state */
    public static function find(int $id): array
    {
        $row = Database::one(
            'SELECT gs.*, g.name AS game_name, g.slug AS game_slug,
                    sm.online, sm.current_players, sm.max_players AS monitor_max, sm.ping, sm.current_map,
                    sm.queried_at, sm.failure_count, sm.last_online_at, sm.last_error
             FROM game_servers gs
             LEFT JOIN games g ON g.id = gs.game_id
             LEFT JOIN server_monitoring sm ON sm.server_id = gs.id
             WHERE gs.id = :id LIMIT 1',
            ['id' => $id],
        );
        if ($row === null) {
            throw new ValidationException(['id: сервер не знайдено']);
        }
        $row['metadata'] = ServiceHelper::decodeJsonColumn($row, 'metadata_json');
        return $row;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function create(array $input, Request $request, int $actorId): array
    {
        $data = self::validate($input, null);
        Database::transaction(static function () use ($data): void {
            Database::execute(
                'INSERT INTO game_servers
                    (game_id, name, slug, internal_name, short_description_uk, short_description_en, full_description_uk, full_description_en,
                     host, port, query_port, connection_string, version, game_mode, region, language, max_players, image_path,
                     icon_media_id, cover_media_id, visible, featured, sort_order, maintenance_mode, release_status, release_date, metadata_json, created_at, updated_at)
                 VALUES (:game_id, :name, :slug, :internal_name, :short_description_uk, :short_description_en, :full_description_uk, :full_description_en,
                         :host, :port, :query_port, :connection_string, :version, :game_mode, :region, :language, :max_players, :image_path,
                         :icon_media_id, :cover_media_id, :visible, :featured, :sort_order, :maintenance_mode, :release_status, :release_date, :metadata_json, NOW(), NOW())',
                $data,
            );
            Database::execute('INSERT IGNORE INTO server_monitoring (server_id) VALUES (:id)', ['id' => (int) Database::lastInsertId()]);
        });
        $row = self::find((int) Database::lastInsertId() ?: self::idBySlug((string) $data['slug']));
        Audit::log('server.created', 'game_server', (int) $row['id'], null, self::auditData($row), $request, $actorId);
        return $row;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function update(int $id, array $input, Request $request, int $actorId): array
    {
        $existing = self::find($id);
        $data = self::validate($input, $id);
        $data['id'] = $id;
        Database::execute(
            'UPDATE game_servers SET
                game_id = :game_id, name = :name, slug = :slug, internal_name = :internal_name,
                short_description_uk = :short_description_uk, short_description_en = :short_description_en,
                full_description_uk = :full_description_uk, full_description_en = :full_description_en,
                host = :host, port = :port, query_port = :query_port, connection_string = :connection_string,
                version = :version, game_mode = :game_mode, region = :region, language = :language,
                max_players = :max_players, image_path = :image_path, icon_media_id = :icon_media_id, cover_media_id = :cover_media_id,
                visible = :visible, featured = :featured, sort_order = :sort_order, maintenance_mode = :maintenance_mode,
                release_status = :release_status, release_date = :release_date, metadata_json = :metadata_json, updated_at = NOW()
             WHERE id = :id',
            $data,
        );
        $row = self::find($id);
        Audit::log('server.updated', 'game_server', $id, self::auditData($existing), self::auditData($row), $request, $actorId);
        return $row;
    }

    /** Toggles a boolean flag (visible / featured / maintenance_mode) with audit. */
    public static function setFlag(int $id, string $flag, bool $value, Request $request, int $actorId): array
    {
        if (!in_array($flag, ['visible', 'featured', 'maintenance_mode'], true)) {
            throw new ValidationException(['flag: недійсний прапорець']);
        }
        $existing = self::find($id);
        Database::execute("UPDATE game_servers SET {$flag} = :value, updated_at = NOW() WHERE id = :id", ['value' => $value ? 1 : 0, 'id' => $id]);
        $row = self::find($id);
        $actions = [
            'visible' => $value ? 'server.shown' : 'server.hidden',
            'featured' => $value ? 'server.featured' : 'server.unfeatured',
            'maintenance_mode' => $value ? 'server.maintenance_on' : 'server.maintenance_off',
        ];
        Audit::log($actions[$flag], 'game_server', $id, [$flag => (int) $existing[$flag]], [$flag => $value ? 1 : 0], $request, $actorId);
        return $row;
    }

    /**
     * @param list<int> $orderedIds
     */
    public static function reorder(array $orderedIds, Request $request, int $actorId): void
    {
        Database::transaction(static function () use ($orderedIds): void {
            foreach (array_values($orderedIds) as $index => $id) {
                Database::execute('UPDATE game_servers SET sort_order = :sort WHERE id = :id', ['sort' => ($index + 1) * 10, 'id' => (int) $id]);
            }
        });
        Audit::log('server.reordered', 'game_server', null, null, ['order' => $orderedIds], $request, $actorId);
    }

    public static function setArchived(int $id, bool $archived, Request $request, int $actorId): array
    {
        $existing = self::find($id);
        Database::execute('UPDATE game_servers SET archived_at = :archived, release_status = :status, updated_at = NOW() WHERE id = :id', [
            'archived' => $archived ? date('Y-m-d H:i:s') : null,
            'status' => $archived ? 'archived' : 'development',
            'id' => $id,
        ]);
        Audit::log($archived ? 'server.archived' : 'server.restored', 'game_server', $id, ['release_status' => $existing['release_status']], ['release_status' => $archived ? 'archived' : 'development'], $request, $actorId);
        return self::find($id);
    }

    // ------------------------------------------------------------- ingest

    /**
     * Validates and stores a monitoring payload (krai-monitor/v1) for a server
     * slug: upserts server_monitoring live state and appends a history
     * snapshot. Used by the /api/monitoring/ingest endpoint.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function ingest(string $serverKey, array $payload): array
    {
        $server = Database::one('SELECT id, game_id, release_status FROM game_servers WHERE slug = :slug LIMIT 1', ['slug' => $serverKey]);
        if ($server === null) {
            throw new ValidationException(['server_key: невідомий сервер']);
        }
        $players = is_array($payload['players'] ?? null) ? $payload['players'] : [];
        $performance = is_array($payload['performance'] ?? null) ? $payload['performance'] : [];
        $online = (bool) ($payload['online'] ?? false);
        $status = is_scalar($payload['status'] ?? null) ? strtolower(trim((string) $payload['status'])) : 'offline';
        if (!in_array($status, ['online', 'warning', 'maintenance', 'offline'], true)) {
            $status = $online ? 'online' : 'offline';
        }
        $isOnline = $status !== 'offline';
        $failed = $isOnline ? 0 : 1;

        return Database::transaction(static function () use ($server, $serverKey, $payload, $players, $performance, $isOnline, $failed, $status): array {
            Database::execute(
                'INSERT INTO server_status_snapshots (server_key, is_online, players_online, players_max, latency_ms, payload_json, checked_at)
                 VALUES (:server_key, :online, :players, :max, :latency, :payload, UTC_TIMESTAMP())',
                [
                    'server_key' => substr($serverKey, 0, 64),
                    'online' => $isOnline ? 1 : 0,
                    'players' => max(0, (int) ($players['online'] ?? 0)),
                    'max' => max(0, (int) ($players['max'] ?? 0)),
                    'latency' => isset($performance['ping_ms']) && is_numeric($performance['ping_ms']) ? max(0, (int) $performance['ping_ms']) : null,
                    'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                ],
            );
            $exists = Database::one('SELECT server_id FROM server_monitoring WHERE server_id = :id', ['id' => (int) $server['id']]) !== null;
            if ($exists) {
                // Native prepares do not allow a named parameter to repeat, so
                // each SQL occurrence gets its own bound name.
                Database::execute(
                    'UPDATE server_monitoring SET
                        online = :online, current_players = :players, max_players = :max, ping = :ping,
                        current_map = :map, queried_at = UTC_TIMESTAMP(),
                        failure_count = CASE WHEN :online2 = 1 THEN 0 ELSE failure_count + 1 END,
                        last_online_at = CASE WHEN :online3 = 1 THEN UTC_TIMESTAMP() ELSE last_online_at END,
                        last_error = :error, last_payload_json = :payload
                     WHERE server_id = :id',
                    [
                        'online' => $isOnline ? 1 : 0,
                        'online2' => $isOnline ? 1 : 0,
                        'online3' => $isOnline ? 1 : 0,
                        'players' => max(0, (int) ($players['online'] ?? 0)),
                        'max' => max(0, (int) ($players['max'] ?? 0)),
                        'ping' => isset($performance['ping_ms']) && is_numeric($performance['ping_ms']) ? max(0, (int) $performance['ping_ms']) : null,
                        'map' => isset($payload['map']) && is_scalar($payload['map']) ? mb_substr((string) $payload['map'], 0, 120) : null,
                        'error' => $isOnline ? null : mb_substr((string) ($payload['error'] ?? 'server offline'), 0, 500),
                        'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                        'id' => (int) $server['id'],
                    ],
                );
            } else {
                Database::execute(
                    'INSERT INTO server_monitoring (server_id, online, current_players, max_players, ping, current_map, queried_at, failure_count, last_online_at, last_error, last_payload_json)
                     VALUES (:id, :online, :players, :max, :ping, :map, UTC_TIMESTAMP(), :failed, :last_online, :error, :payload)',
                    [
                        'id' => (int) $server['id'],
                        'online' => $isOnline ? 1 : 0,
                        'players' => max(0, (int) ($players['online'] ?? 0)),
                        'max' => max(0, (int) ($players['max'] ?? 0)),
                        'ping' => isset($performance['ping_ms']) && is_numeric($performance['ping_ms']) ? max(0, (int) $performance['ping_ms']) : null,
                        'map' => isset($payload['map']) && is_scalar($payload['map']) ? mb_substr((string) $payload['map'], 0, 120) : null,
                        'failed' => $failed,
                        'last_online' => $isOnline ? date('Y-m-d H:i:s') : null,
                        'error' => $isOnline ? null : mb_substr((string) ($payload['error'] ?? 'server offline'), 0, 500),
                        'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                    ],
                );
            }
            return ['server_id' => (int) $server['id'], 'status' => $status];
        });
    }

    // ----------------------------------------------------------- validation

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private static function validate(array $input, ?int $ignoreId): array
    {
        $gameId = Validator::int($input['game_id'] ?? 0, 1, 9999999999, 'game_id');
        if (Database::one('SELECT id FROM games WHERE id = :id LIMIT 1', ['id' => $gameId]) === null) {
            throw new ValidationException(['game_id: гру не знайдено']);
        }
        $name = Validator::string($input['name'] ?? '', 2, 120, 'name');
        $slug = Validator::slug($input['slug'] ?? ServiceHelper::slugify($name), 100, 'slug');
        $existing = Database::one('SELECT id FROM game_servers WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
        if ($existing !== null && (int) $existing['id'] !== $ignoreId) {
            throw new ValidationException(['slug: цей slug уже зайнятий']);
        }
        $metadata = $input['metadata'] ?? [];
        if (!is_array($metadata)) {
            $metadata = [];
        }
        return [
            'game_id' => $gameId,
            'name' => $name,
            'slug' => $slug,
            'internal_name' => Validator::nullableString($input['internal_name'] ?? '', 120, 'internal_name'),
            'short_description_uk' => Validator::nullableString($input['short_description_uk'] ?? '', 500, 'short_description_uk'),
            'short_description_en' => Validator::nullableString($input['short_description_en'] ?? '', 500, 'short_description_en'),
            'full_description_uk' => trim((string) ($input['full_description_uk'] ?? '')) !== '' ? mb_substr(trim((string) $input['full_description_uk']), 0, 65535) : null,
            'full_description_en' => trim((string) ($input['full_description_en'] ?? '')) !== '' ? mb_substr(trim((string) $input['full_description_en']), 0, 65535) : null,
            'host' => Validator::nullableString($input['host'] ?? '', 255, 'host'),
            'port' => Validator::nullableInt($input['port'] ?? null, 1, 65535, 'port'),
            'query_port' => Validator::nullableInt($input['query_port'] ?? null, 1, 65535, 'query_port'),
            'connection_string' => Validator::nullableString($input['connection_string'] ?? '', 255, 'connection_string'),
            'version' => Validator::nullableString($input['version'] ?? '', 64, 'version'),
            'game_mode' => Validator::nullableString($input['game_mode'] ?? '', 80, 'game_mode'),
            'region' => Validator::nullableString($input['region'] ?? 'Україна', 64, 'region'),
            'language' => Validator::nullableEnum($input['language'] ?? 'uk', ['uk', 'en', 'uk,en'], 'language') ?? 'uk',
            'max_players' => Validator::nullableInt($input['max_players'] ?? null, 1, 100000, 'max_players'),
            'image_path' => Validator::nullableString($input['image_path'] ?? '', 255, 'image_path'),
            'icon_media_id' => Validator::nullableInt($input['icon_media_id'] ?? null, 1, 9999999999, 'icon_media_id'),
            'cover_media_id' => Validator::nullableInt($input['cover_media_id'] ?? null, 1, 9999999999, 'cover_media_id'),
            'visible' => Validator::boolean($input['visible'] ?? true) ? 1 : 0,
            'featured' => Validator::boolean($input['featured'] ?? false) ? 1 : 0,
            'sort_order' => Validator::int($input['sort_order'] ?? 0, 0, 100000, 'sort_order'),
            'maintenance_mode' => Validator::boolean($input['maintenance_mode'] ?? false) ? 1 : 0,
            'release_status' => Validator::enum($input['release_status'] ?? 'development', self::RELEASE_STATUSES, 'release_status'),
            'release_date' => Validator::date($input['release_date'] ?? null, 'release_date'),
            'metadata_json' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        ];
    }

    private static function idBySlug(string $slug): int
    {
        return (int) (Database::one('SELECT id FROM game_servers WHERE slug = :slug LIMIT 1', ['slug' => $slug])['id'] ?? 0);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function auditData(array $row): array
    {
        return [
            'name' => $row['name'] ?? '',
            'slug' => $row['slug'] ?? '',
            'game' => $row['game_name'] ?? $row['game_slug'] ?? null,
            'release_status' => $row['release_status'] ?? null,
            'visible' => isset($row['visible']) ? (int) $row['visible'] : null,
            'featured' => isset($row['featured']) ? (int) $row['featured'] : null,
            'maintenance_mode' => isset($row['maintenance_mode']) ? (int) $row['maintenance_mode'] : null,
            'host' => $row['host'] ?? null,
            'port' => $row['port'] ?? null,
        ];
    }
}
