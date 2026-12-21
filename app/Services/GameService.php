<?php

declare(strict_types=1);

namespace Broken\Services;

use Broken\Core\Audit;
use Broken\Core\Database;
use Broken\Core\Request;
use Broken\Core\ValidationException;
use Broken\Core\Validator;

/**
 * Games CRUD: the master list of game titles the network runs. Games are
 * referenced by servers and products, so deleting is expressed as
 * disable/archive — never a hard delete.
 */
final class GameService
{
    /**
     * @return array{rows: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public static function list(Request $request): array
    {
        $query = \Broken\Core\ListQuery::from($request, [
            'searchable' => ['g.name', 'g.slug', 'g.short_name'],
            'sortable' => ['sort_order' => 'g.sort_order', 'name' => 'g.name', 'updated_at' => 'g.updated_at', 'id' => 'g.id'],
            'default_sort' => 'sort_order',
            'filters' => ['enabled' => 'g.enabled', 'game' => 'g.slug'],
            'date_column' => null,
        ]);
        $parts = $query->compose([
            'searchable' => ['g.name', 'g.slug', 'g.short_name'],
            'sortable' => ['sort_order' => 'g.sort_order', 'name' => 'g.name', 'updated_at' => 'g.updated_at', 'id' => 'g.id'],
            'filters' => ['enabled' => 'g.enabled', 'game' => 'g.slug'],
        ]);
        $base = 'FROM games g';
        $total = (int) (Database::one('SELECT COUNT(*) AS total ' . $base . $parts['where'], $parts['params'])['total'] ?? 0);
        $rows = Database::all(
            'SELECT g.id, g.name, g.slug, g.short_name, g.description_uk, g.description_en,
                    g.icon_media_id, g.cover_media_id, g.sort_order, g.enabled, g.archived_at, g.updated_at,
                    (SELECT COUNT(*) FROM game_servers gs WHERE gs.game_id = g.id AND gs.archived_at IS NULL) AS server_count
             ' . $base . $parts['where'] . $parts['order'] . $parts['limit'],
            $parts['params'],
        );
        return ['rows' => $rows, 'meta' => $query->meta($total)];
    }

    /** @return list<array<string, mixed>> enabled games for select inputs */
    public static function options(): array
    {
        return Database::all('SELECT id, name, slug FROM games WHERE enabled = 1 AND archived_at IS NULL ORDER BY sort_order, name');
    }

    /** @return array<string, mixed> */
    public static function find(int $id): array
    {
        return ServiceHelper::findOrFail('games', $id, 'game');
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed> created row
     */
    public static function create(array $input, Request $request, int $actorId): array
    {
        $data = self::validate($input, null);
        Database::execute(
            'INSERT INTO games (name, slug, short_name, description_uk, description_en, icon_media_id, cover_media_id, sort_order, enabled, created_at, updated_at)
             VALUES (:name, :slug, :short_name, :description_uk, :description_en, :icon_media_id, :cover_media_id, :sort_order, :enabled, NOW(), NOW())',
            $data,
        );
        $row = self::find((int) Database::lastInsertId());
        Audit::log('game.created', 'game', (int) $row['id'], null, self::auditData($row), $request, $actorId);
        return $row;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed> updated row
     */
    public static function update(int $id, array $input, Request $request, int $actorId): array
    {
        $existing = self::find($id);
        $data = self::validate($input, $id);
        Database::execute(
            'UPDATE games SET name = :name, slug = :slug, short_name = :short_name, description_uk = :description_uk, description_en = :description_en,
                    icon_media_id = :icon_media_id, cover_media_id = :cover_media_id, sort_order = :sort_order, enabled = :enabled, updated_at = NOW()
             WHERE id = :id',
            $data + ['id' => $id],
        );
        $row = self::find($id);
        Audit::log('game.updated', 'game', $id, self::auditData($existing), self::auditData($row), $request, $actorId);
        return $row;
    }

    public static function setEnabled(int $id, bool $enabled, Request $request, int $actorId): array
    {
        $existing = self::find($id);
        Database::execute('UPDATE games SET enabled = :enabled, updated_at = NOW() WHERE id = :id', ['enabled' => $enabled ? 1 : 0, 'id' => $id]);
        Audit::log($enabled ? 'game.enabled' : 'game.disabled', 'game', $id, ['enabled' => (int) $existing['enabled']], ['enabled' => $enabled ? 1 : 0], $request, $actorId);
        return self::find($id);
    }

    public static function setArchived(int $id, bool $archived, Request $request, int $actorId): array
    {
        self::find($id);
        Database::execute('UPDATE games SET archived_at = :archived, updated_at = NOW() WHERE id = :id', ['archived' => $archived ? date('Y-m-d H:i:s') : null, 'id' => $id]);
        Audit::log($archived ? 'game.archived' : 'game.restored', 'game', $id, null, ['archived' => $archived], $request, $actorId);
        return self::find($id);
    }

    /**
     * @param list<int> $orderedIds
     */
    public static function reorder(array $orderedIds, Request $request, int $actorId): void
    {
        Database::transaction(static function () use ($orderedIds): void {
            foreach (array_values($orderedIds) as $index => $id) {
                Database::execute('UPDATE games SET sort_order = :sort WHERE id = :id', ['sort' => ($index + 1) * 10, 'id' => (int) $id]);
            }
        });
        Audit::log('game.reordered', 'game', null, null, ['order' => $orderedIds], $request, $actorId);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private static function validate(array $input, ?int $ignoreId): array
    {
        $name = Validator::string($input['name'] ?? '', 2, 80, 'name');
        $slug = Validator::slug($input['slug'] ?? ServiceHelper::slugify($name), 80, 'slug');
        $existing = Database::one('SELECT id FROM games WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
        if ($existing !== null && (int) $existing['id'] !== $ignoreId) {
            throw new ValidationException(['slug: цей slug уже зайнятий']);
        }
        return [
            'name' => $name,
            'slug' => $slug,
            'short_name' => Validator::nullableString($input['short_name'] ?? '', 24, 'short_name'),
            'description_uk' => Validator::nullableString($input['description_uk'] ?? '', 500, 'description_uk'),
            'description_en' => Validator::nullableString($input['description_en'] ?? '', 500, 'description_en'),
            'icon_media_id' => Validator::nullableInt($input['icon_media_id'] ?? null, 1, 9999999999, 'icon_media_id'),
            'cover_media_id' => Validator::nullableInt($input['cover_media_id'] ?? null, 1, 9999999999, 'cover_media_id'),
            'sort_order' => Validator::int($input['sort_order'] ?? 0, 0, 100000, 'sort_order'),
            'enabled' => Validator::boolean($input['enabled'] ?? true) ? 1 : 0,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function auditData(array $row): array
    {
        return ['name' => $row['name'], 'slug' => $row['slug'], 'enabled' => (int) $row['enabled'], 'sort_order' => (int) $row['sort_order']];
    }
}
