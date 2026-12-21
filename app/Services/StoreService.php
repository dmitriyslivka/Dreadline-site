<?php

declare(strict_types=1);

namespace Broken\Services;

use Broken\Core\Audit;
use Broken\Core\Database;
use Broken\Core\Request;
use Broken\Core\ValidationException;
use Broken\Core\Validator;

/**
 * Store: product categories and the product catalog. Extends the existing
 * product_catalog table (public store already reads it) with category /
 * game / server links, featured + sort and fulfillment configuration.
 */
final class StoreService
{
    public const FULFILLMENT_TYPES = ['manual', 'entitlement', 'command'];
    public const AVAILABILITY = ['available', 'preorder', 'unavailable'];

    // -------------------------------------------------------------- categories

    /** @return list<array<string, mixed>> */
    public static function categories(bool $onlyEnabled = false): array
    {
        return Database::all(
            'SELECT c.*, (SELECT COUNT(*) FROM product_catalog p WHERE p.category_id = c.id) AS product_count
             FROM store_categories c' . ($onlyEnabled ? ' WHERE c.enabled = 1' : '') . ' ORDER BY c.sort_order, c.id',
        );
    }

    /** @return array<string, mixed> */
    public static function findCategory(int $id): array
    {
        return ServiceHelper::findOrFail('store_categories', $id, 'category');
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function saveCategory(?int $id, array $input, Request $request, int $actorId): array
    {
        $name = Validator::string($input['name'] ?? '', 2, 80, 'name');
        $slug = Validator::slug($input['slug'] ?? ServiceHelper::slugify($name), 80, 'slug');
        $existing = Database::one('SELECT id FROM store_categories WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
        if ($existing !== null && (int) $existing['id'] !== $id) {
            throw new ValidationException(['slug: цей slug уже зайнятий']);
        }
        $params = [
            'name' => $name,
            'slug' => $slug,
            'description' => Validator::nullableString($input['description'] ?? '', 500, 'description'),
            'enabled' => Validator::boolean($input['enabled'] ?? true) ? 1 : 0,
            'sort_order' => Validator::int($input['sort_order'] ?? 0, 0, 100000, 'sort_order'),
        ];
        if ($id === null) {
            Database::execute('INSERT INTO store_categories (name, slug, description, enabled, sort_order, created_at, updated_at) VALUES (:name, :slug, :description, :enabled, :sort_order, NOW(), NOW())', $params);
            $id = (int) Database::lastInsertId();
            $action = 'store_category.created';
        } else {
            self::findCategory($id);
            Database::execute('UPDATE store_categories SET name = :name, slug = :slug, description = :description, enabled = :enabled, sort_order = :sort_order, updated_at = NOW() WHERE id = :id', $params + ['id' => $id]);
            $action = 'store_category.updated';
        }
        $row = self::findCategory($id);
        Audit::log($action, 'store_category', $id, null, ['name' => $name, 'slug' => $slug], $request, $actorId);
        return $row;
    }

    // ---------------------------------------------------------------- products

    /**
     * @return array{rows: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public static function products(Request $request): array
    {
        $config = [
            'searchable' => ['p.name', 'p.product_key', 'p.game'],
            'sortable' => ['sort_order' => 'p.sort_order', 'price' => 'p.price', 'updated_at' => 'p.updated_at', 'name' => 'p.name', 'id' => 'p.id'],
            'default_sort' => 'sort_order',
            'filters' => [
                'category' => 'c.slug',
                'category_id' => 'p.category_id',
                'game' => 'g.slug',
                'game_id' => 'p.game_id',
                'server_id' => 'p.server_id',
                'availability' => 'p.availability',
                'active' => 'p.is_active',
                'featured' => 'p.featured',
                'type' => 'p.product_type',
            ],
        ];
        $query = \Broken\Core\ListQuery::from($request, $config);
        $parts = $query->compose($config);
        $base = 'FROM product_catalog p LEFT JOIN store_categories c ON c.id = p.category_id LEFT JOIN games g ON g.id = p.game_id';
        $total = (int) (Database::one('SELECT COUNT(*) AS total ' . $base . $parts['where'], $parts['params'])['total'] ?? 0);
        $rows = Database::all(
            'SELECT p.id, p.product_key, p.name, p.game, p.game_id, g.slug AS game_slug, p.server_id, p.category_id, c.name AS category_name,
                    p.product_type, p.price, p.currency, p.coin_price, p.old_price, p.is_active, p.featured, p.sort_order,
                    p.fulfillment_type, p.availability, p.release_date, p.purchase_limit, p.updated_at
             ' . $base . $parts['where'] . $parts['order'] . $parts['limit'],
            $parts['params'],
        );
        return ['rows' => $rows, 'meta' => $query->meta($total)];
    }

    /** @return array<string, mixed> product with decoded metadata */
    public static function findProduct(int $id): array
    {
        $row = ServiceHelper::findOrFail('product_catalog', $id, 'product');
        $row['metadata'] = ServiceHelper::decodeJsonColumn($row, 'metadata_json');
        return $row;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function saveProduct(?int $id, array $input, Request $request, int $actorId): array
    {
        $existing = $id !== null ? self::findProduct($id) : null;
        $data = self::validateProduct($input, $id);

        if ($id === null) {
            Database::execute(
                'INSERT INTO product_catalog
                    (product_key, category_id, game_id, server_id, name, game, product_type, price, currency, coin_price, old_price,
                     is_active, featured, sort_order, fulfillment_type, fulfillment_payload, availability, release_date, purchase_limit, metadata_json, created_at, updated_at)
                 VALUES (:product_key, :category_id, :game_id, :server_id, :name, :game, :product_type, :price, :currency, :coin_price, :old_price,
                         :is_active, :featured, :sort_order, :fulfillment_type, :fulfillment_payload, :availability, :release_date, :purchase_limit, :metadata_json, NOW(), NOW())',
                $data,
            );
            $id = (int) Database::lastInsertId();
            $action = 'store.product_created';
        } else {
            $data['id'] = $id;
            Database::execute(
                'UPDATE product_catalog SET
                    product_key = :product_key, category_id = :category_id, game_id = :game_id, server_id = :server_id,
                    name = :name, game = :game, product_type = :product_type, price = :price, currency = :currency,
                    coin_price = :coin_price, old_price = :old_price, is_active = :is_active, featured = :featured,
                    sort_order = :sort_order, fulfillment_type = :fulfillment_type, fulfillment_payload = :fulfillment_payload,
                    availability = :availability, release_date = :release_date, purchase_limit = :purchase_limit,
                    metadata_json = :metadata_json, updated_at = NOW()
                 WHERE id = :id',
                $data,
            );
            $action = 'store.product_updated';
        }
        $row = self::findProduct($id);
        Audit::log($action, 'product', $id, $existing !== null ? self::productAuditData($existing) : null, self::productAuditData($row), $request, $actorId);
        return $row;
    }

    /** @return array<string, mixed> */
    public static function setProductFlag(int $id, string $flag, bool $value, Request $request, int $actorId): array
    {
        if (!in_array($flag, ['is_active', 'featured'], true)) {
            throw new ValidationException(['flag: недійсний прапорець']);
        }
        self::findProduct($id);
        Database::execute("UPDATE product_catalog SET {$flag} = :value, updated_at = NOW() WHERE id = :id", ['value' => $value ? 1 : 0, 'id' => $id]);
        Audit::log($flag === 'is_active' ? ($value ? 'store.product_enabled' : 'store.product_disabled') : ($value ? 'store.product_featured' : 'store.product_unfeatured'), 'product', $id, null, [$flag => $value ? 1 : 0], $request, $actorId);
        return self::findProduct($id);
    }

    /**
     * @param list<int> $orderedIds
     */
    public static function reorderProducts(array $orderedIds, Request $request, int $actorId): void
    {
        Database::transaction(static function () use ($orderedIds): void {
            foreach (array_values($orderedIds) as $index => $id) {
                Database::execute('UPDATE product_catalog SET sort_order = :sort WHERE id = :id', ['sort' => ($index + 1) * 10, 'id' => (int) $id]);
            }
        });
        Audit::log('store.products_reordered', 'product', null, null, ['order' => $orderedIds], $request, $actorId);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private static function validateProduct(array $input, ?int $ignoreId): array
    {
        $key = strtolower(Validator::string($input['product_key'] ?? '', 2, 80, 'product_key'));
        if (!preg_match('/^[a-z0-9][a-z0-9-]{1,79}$/', $key)) {
            throw new ValidationException(['product_key: дозволені латиниця, цифри та дефіс']);
        }
        $existing = Database::one('SELECT id FROM product_catalog WHERE product_key = :key LIMIT 1', ['key' => $key]);
        if ($existing !== null && (int) $existing['id'] !== $ignoreId) {
            throw new ValidationException(['product_key: цей ключ уже зайнятий']);
        }
        $categoryId = Validator::nullableInt($input['category_id'] ?? null, 1, 9999999999, 'category_id');
        if ($categoryId !== null) {
            self::findCategory($categoryId);
        }
        $gameId = Validator::nullableInt($input['game_id'] ?? null, 1, 9999999999, 'game_id');
        $gameName = null;
        if ($gameId !== null) {
            $game = GameService::find($gameId);
            $gameName = (string) $game['name'];
        } else {
            $gameName = Validator::string($input['game'] ?? '', 1, 40, 'game');
        }
        $serverId = Validator::nullableInt($input['server_id'] ?? null, 1, 9999999999, 'server_id');
        if ($serverId !== null) {
            GameServerService::find($serverId);
        }
        $metadata = [
            'name_en' => Validator::nullableString($input['name_en'] ?? '', 120, 'name_en'),
            'description_uk' => Validator::nullableString($input['description_uk'] ?? '', 500, 'description_uk'),
            'description_en' => Validator::nullableString($input['description_en'] ?? '', 500, 'description_en'),
            'type_en' => Validator::nullableString($input['type_en'] ?? '', 40, 'type_en'),
            'image' => Validator::nullableString($input['image'] ?? '', 255, 'image'),
            'scope_uk' => Validator::nullableString($input['scope_uk'] ?? '', 160, 'scope_uk'),
            'scope_en' => Validator::nullableString($input['scope_en'] ?? '', 160, 'scope_en'),
            'duration_uk' => Validator::nullableString($input['duration_uk'] ?? '', 160, 'duration_uk'),
            'duration_en' => Validator::nullableString($input['duration_en'] ?? '', 160, 'duration_en'),
            'features_uk' => Validator::stringList($input['features_uk'] ?? [], 20, 160, 'features_uk'),
            'features_en' => Validator::stringList($input['features_en'] ?? [], 20, 160, 'features_en'),
        ];
        return [
            'product_key' => $key,
            'category_id' => $categoryId,
            'game_id' => $gameId,
            'server_id' => $serverId,
            'name' => Validator::string($input['name'] ?? '', 2, 120, 'name'),
            'game' => $gameName,
            'product_type' => Validator::string($input['product_type'] ?? 'Товар', 1, 40, 'product_type'),
            'price' => Validator::float($input['price'] ?? 0, 0, 99999999, 'price'),
            'currency' => strtoupper(Validator::enum($input['currency'] ?? 'UAH', ['UAH', 'USD', 'EUR'], 'currency')),
            'coin_price' => Validator::nullableInt($input['coin_price'] ?? null, 0, 100000000, 'coin_price'),
            'old_price' => Validator::nullableFloat($input['old_price'] ?? null, 0, 99999999, 'old_price'),
            'is_active' => Validator::boolean($input['is_active'] ?? true) ? 1 : 0,
            'featured' => Validator::boolean($input['featured'] ?? false) ? 1 : 0,
            'sort_order' => Validator::int($input['sort_order'] ?? 0, 0, 100000, 'sort_order'),
            'fulfillment_type' => Validator::enum($input['fulfillment_type'] ?? 'manual', self::FULFILLMENT_TYPES, 'fulfillment_type'),
            'fulfillment_payload' => self::validateFulfillmentPayload($input['fulfillment_payload'] ?? null),
            'availability' => Validator::enum($input['availability'] ?? 'available', self::AVAILABILITY, 'availability'),
            'release_date' => Validator::date($input['release_date'] ?? null, 'release_date'),
            'purchase_limit' => Validator::nullableInt($input['purchase_limit'] ?? null, 1, 100000, 'purchase_limit'),
            'metadata_json' => json_encode(array_filter($metadata, static fn(mixed $value): bool => $value !== null && $value !== []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        ];
    }

    private static function validateFulfillmentPayload(mixed $payload): ?string
    {
        if ($payload === null || (is_string($payload) && trim($payload) === '')) {
            return null;
        }
        if (is_array($payload)) {
            return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }
        return mb_substr(trim((string) $payload), 0, 2000);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function productAuditData(array $row): array
    {
        return [
            'product_key' => $row['product_key'] ?? '',
            'name' => $row['name'] ?? '',
            'price' => $row['price'] ?? null,
            'currency' => $row['currency'] ?? null,
            'is_active' => isset($row['is_active']) ? (int) $row['is_active'] : null,
            'availability' => $row['availability'] ?? null,
            'fulfillment_type' => $row['fulfillment_type'] ?? null,
        ];
    }
}
