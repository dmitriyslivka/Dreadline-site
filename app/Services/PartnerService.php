<?php

declare(strict_types=1);

namespace Broken\Services;

use Broken\Core\Audit;
use Broken\Core\Database;
use Broken\Core\Request;
use Broken\Core\ValidationException;
use Broken\Core\Validator;

/**
 * Partners module: tiers, partner profiles and partnership applications.
 */
final class PartnerService
{
    public const APPLICATION_STATUSES = ['pending', 'reviewing', 'approved', 'rejected', 'archived'];

    // ------------------------------------------------------------------ tiers

    /** @return list<array<string, mixed>> */
    public static function tiers(bool $onlyEnabled = false): array
    {
        return Database::all(
            'SELECT t.*, (SELECT COUNT(*) FROM partners p WHERE p.tier_id = t.id AND p.archived_at IS NULL) AS partner_count
             FROM partner_tiers t' . ($onlyEnabled ? ' WHERE t.enabled = 1' : '') . ' ORDER BY t.priority, t.id',
        );
    }

    /** @return array<string, mixed> */
    public static function findTier(int $id): array
    {
        return ServiceHelper::findOrFail('partner_tiers', $id, 'tier');
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function createTier(array $input, Request $request, int $actorId): array
    {
        $data = self::validateTier($input, null);
        Database::execute(
            'INSERT INTO partner_tiers (name, slug, display_name_uk, display_name_en, description, priority, icon_media_id, enabled, created_at, updated_at)
             VALUES (:name, :slug, :display_name_uk, :display_name_en, :description, :priority, :icon_media_id, :enabled, NOW(), NOW())',
            $data,
        );
        $row = self::findTier((int) Database::lastInsertId());
        Audit::log('partner_tier.created', 'partner_tier', (int) $row['id'], null, $row, $request, $actorId);
        return $row;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function updateTier(int $id, array $input, Request $request, int $actorId): array
    {
        $existing = self::findTier($id);
        $data = self::validateTier($input, $id);
        Database::execute(
            'UPDATE partner_tiers SET name = :name, slug = :slug, display_name_uk = :display_name_uk, display_name_en = :display_name_en,
                    description = :description, priority = :priority, icon_media_id = :icon_media_id, enabled = :enabled, updated_at = NOW()
             WHERE id = :id',
            $data + ['id' => $id],
        );
        $row = self::findTier($id);
        Audit::log('partner_tier.updated', 'partner_tier', $id, $existing, $row, $request, $actorId);
        return $row;
    }

    public static function deleteTier(int $id, Request $request, int $actorId): void
    {
        self::findTier($id);
        $inUse = (int) (Database::one('SELECT COUNT(*) AS total FROM partners WHERE tier_id = :id', ['id' => $id])['total'] ?? 0);
        if ($inUse > 0) {
            throw new ValidationException(['tier: рівень використовується ' . $inUse . ' партнерами — спочатку зміни їм рівень']);
        }
        Database::execute('DELETE FROM partner_tiers WHERE id = :id', ['id' => $id]);
        Audit::log('partner_tier.deleted', 'partner_tier', $id, null, null, $request, $actorId);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private static function validateTier(array $input, ?int $ignoreId): array
    {
        $name = Validator::string($input['name'] ?? '', 2, 60, 'name');
        $slug = Validator::slug($input['slug'] ?? ServiceHelper::slugify($name), 60, 'slug');
        $existing = Database::one('SELECT id FROM partner_tiers WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
        if ($existing !== null && (int) $existing['id'] !== $ignoreId) {
            throw new ValidationException(['slug: цей slug уже зайнятий']);
        }
        return [
            'name' => $name,
            'slug' => $slug,
            'display_name_uk' => Validator::string($input['display_name_uk'] ?? $name, 1, 80, 'display_name_uk'),
            'display_name_en' => Validator::string($input['display_name_en'] ?? $name, 1, 80, 'display_name_en'),
            'description' => Validator::nullableString($input['description'] ?? '', 500, 'description'),
            'priority' => Validator::int($input['priority'] ?? 0, 0, 10000, 'priority'),
            'icon_media_id' => Validator::nullableInt($input['icon_media_id'] ?? null, 1, 9999999999, 'icon_media_id'),
            'enabled' => Validator::boolean($input['enabled'] ?? true) ? 1 : 0,
        ];
    }

    // --------------------------------------------------------------- partners

    /**
     * @return array{rows: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public static function list(Request $request): array
    {
        $config = [
            'searchable' => ['p.name', 'p.slug', 'p.website_url', 'p.discord_url'],
            'sortable' => ['sort_order' => 'p.sort_order', 'name' => 'p.name', 'updated_at' => 'p.updated_at', 'id' => 'p.id'],
            'default_sort' => 'sort_order',
            'filters' => [
                'tier' => 't.slug',
                'tier_id' => 'p.tier_id',
                'category' => 'p.category',
                'visible' => 'p.visible',
                'featured' => 'p.featured',
                'verified' => 'p.verified',
            ],
            'date_column' => 'p.created_at',
        ];
        $query = \Broken\Core\ListQuery::from($request, $config);
        $parts = $query->compose($config);
        $base = 'FROM partners p LEFT JOIN partner_tiers t ON t.id = p.tier_id';
        $total = (int) (Database::one('SELECT COUNT(*) AS total ' . $base . $parts['where'], $parts['params'])['total'] ?? 0);
        $rows = Database::all(
            'SELECT p.id, p.name, p.slug, p.category, p.short_description_uk, p.short_description_en, p.logo_media_id,
                    p.website_url, p.discord_url, p.member_count, p.verified, p.featured, p.visible, p.sort_order,
                    p.partnership_started_at, p.partnership_ended_at, p.archived_at, p.created_at, p.updated_at,
                    t.id AS tier_id, t.name AS tier_name, t.slug AS tier_slug, t.display_name_uk AS tier_display_uk
             ' . $base . $parts['where'] . $parts['order'] . $parts['limit'],
            $parts['params'],
        );
        return ['rows' => $rows, 'meta' => $query->meta($total)];
    }

    /** @return array<string, mixed> */
    public static function find(int $id): array
    {
        $row = Database::one(
            'SELECT p.*, t.name AS tier_name, t.slug AS tier_slug
             FROM partners p LEFT JOIN partner_tiers t ON t.id = p.tier_id WHERE p.id = :id LIMIT 1',
            ['id' => $id],
        );
        if ($row === null) {
            throw new ValidationException(['id: партнера не знайдено']);
        }
        return $row;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function create(array $input, Request $request, int $actorId): array
    {
        $data = self::validate($input, null);
        Database::execute(
            'INSERT INTO partners
                (name, slug, tier_id, category, short_description_uk, short_description_en, description_uk, description_en,
                 logo_media_id, cover_media_id, website_url, discord_url, youtube_url, twitch_url, telegram_url, other_url,
                 member_count, verified, featured, visible, sort_order, partnership_started_at, partnership_ended_at, internal_notes, created_at, updated_at)
             VALUES (:name, :slug, :tier_id, :category, :short_description_uk, :short_description_en, :description_uk, :description_en,
                     :logo_media_id, :cover_media_id, :website_url, :discord_url, :youtube_url, :twitch_url, :telegram_url, :other_url,
                     :member_count, :verified, :featured, :visible, :sort_order, :partnership_started_at, :partnership_ended_at, :internal_notes, NOW(), NOW())',
            $data,
        );
        $row = self::find((int) Database::lastInsertId());
        Audit::log('partner.created', 'partner', (int) $row['id'], null, self::auditData($row), $request, $actorId);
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
            'UPDATE partners SET
                name = :name, slug = :slug, tier_id = :tier_id, category = :category,
                short_description_uk = :short_description_uk, short_description_en = :short_description_en,
                description_uk = :description_uk, description_en = :description_en,
                logo_media_id = :logo_media_id, cover_media_id = :cover_media_id,
                website_url = :website_url, discord_url = :discord_url, youtube_url = :youtube_url, twitch_url = :twitch_url,
                telegram_url = :telegram_url, other_url = :other_url, member_count = :member_count,
                verified = :verified, featured = :featured, visible = :visible, sort_order = :sort_order,
                partnership_started_at = :partnership_started_at, partnership_ended_at = :partnership_ended_at,
                internal_notes = :internal_notes, updated_at = NOW()
             WHERE id = :id',
            $data,
        );
        $row = self::find($id);
        Audit::log('partner.updated', 'partner', $id, self::auditData($existing), self::auditData($row), $request, $actorId);
        return $row;
    }

    public static function setTier(int $id, ?int $tierId, Request $request, int $actorId): array
    {
        $existing = self::find($id);
        if ($tierId !== null && $tierId > 0) {
            self::findTier($tierId);
        }
        Database::execute('UPDATE partners SET tier_id = :tier_id, updated_at = NOW() WHERE id = :id', ['tier_id' => $tierId > 0 ? $tierId : null, 'id' => $id]);
        $row = self::find($id);
        Audit::log('partner.tier_changed', 'partner', $id, ['tier' => $existing['tier_slug'] ?? null], ['tier' => $row['tier_slug'] ?? null], $request, $actorId);
        return $row;
    }

    /** @return array<string, mixed> */
    public static function setFlag(int $id, string $flag, bool $value, Request $request, int $actorId): array
    {
        if (!in_array($flag, ['visible', 'featured', 'verified'], true)) {
            throw new ValidationException(['flag: недійсний прапорець']);
        }
        $existing = self::find($id);
        Database::execute("UPDATE partners SET {$flag} = :value, updated_at = NOW() WHERE id = :id", ['value' => $value ? 1 : 0, 'id' => $id]);
        $row = self::find($id);
        Audit::log($value ? "partner.{$flag}_on" : "partner.{$flag}_off", 'partner', $id, [$flag => (int) $existing[$flag]], [$flag => $value ? 1 : 0], $request, $actorId);
        return $row;
    }

    /**
     * @param list<int> $orderedIds
     */
    public static function reorder(array $orderedIds, Request $request, int $actorId): void
    {
        Database::transaction(static function () use ($orderedIds): void {
            foreach (array_values($orderedIds) as $index => $id) {
                Database::execute('UPDATE partners SET sort_order = :sort WHERE id = :id', ['sort' => ($index + 1) * 10, 'id' => (int) $id]);
            }
        });
        Audit::log('partner.reordered', 'partner', null, null, ['order' => $orderedIds], $request, $actorId);
    }

    public static function setArchived(int $id, bool $archived, Request $request, int $actorId): array
    {
        $existing = self::find($id);
        Database::execute('UPDATE partners SET archived_at = :archived, updated_at = NOW() WHERE id = :id', ['archived' => $archived ? date('Y-m-d H:i:s') : null, 'id' => $id]);
        Audit::log($archived ? 'partner.archived' : 'partner.restored', 'partner', $id, ['archived' => $existing['archived_at'] !== null], ['archived' => $archived], $request, $actorId);
        return self::find($id);
    }

    // ---------------------------------------------------- partner applications

    /**
     * @return array{rows: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public static function applications(Request $request): array
    {
        $config = [
            'searchable' => ['pa.name', 'pa.project_name', 'pa.contact'],
            'sortable' => ['created_at' => 'pa.created_at', 'status' => 'pa.status', 'id' => 'pa.id'],
            'default_sort' => 'created_at',
            'filters' => ['status' => 'pa.status'],
            'date_column' => 'pa.created_at',
        ];
        $query = \Broken\Core\ListQuery::from($request, $config);
        $parts = $query->compose($config);
        $base = 'FROM partner_applications pa LEFT JOIN users u ON u.id = pa.applicant_user_id LEFT JOIN users a ON a.id = pa.assigned_admin_id';
        $total = (int) (Database::one('SELECT COUNT(*) AS total ' . $base . $parts['where'], $parts['params'])['total'] ?? 0);
        $rows = Database::all(
            'SELECT pa.*, u.username AS applicant_username, a.username AS assigned_admin_username
             ' . $base . $parts['where'] . $parts['order'] . $parts['limit'],
            $parts['params'],
        );
        return ['rows' => $rows, 'meta' => $query->meta($total)];
    }

    /** @return array<string, mixed> */
    public static function findApplication(int $id): array
    {
        return ServiceHelper::findOrFail('partner_applications', $id, 'application');
    }

    /**
     * Public intake: creates a pending application. Rate limiting and auth
     * are handled by the calling route.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function submitApplication(array $input, ?int $userId, string $ip): array
    {
        $data = [
            'name' => Validator::string($input['name'] ?? '', 2, 120, 'name'),
            'contact' => Validator::string($input['contact'] ?? '', 3, 190, 'contact'),
            'project_name' => Validator::string($input['project_name'] ?? '', 2, 160, 'project_name'),
            'links' => Validator::nullableString($input['links'] ?? '', 2000, 'links'),
            'audience_size' => Validator::nullableString($input['audience_size'] ?? '', 60, 'audience_size'),
            'description' => Validator::nullableString($input['description'] ?? '', 5000, 'description'),
        ];
        Database::execute(
            'INSERT INTO partner_applications (applicant_user_id, name, contact, project_name, links, audience_size, description, status, created_at, updated_at)
             VALUES (:user_id, :name, :contact, :project_name, :links, :audience_size, :description, \'pending\', NOW(), NOW())',
            $data + ['user_id' => $userId],
        );
        $id = (int) Database::lastInsertId();
        Audit::log('partner_application.submitted', 'partner_application', $id, null, ['name' => $data['name'], 'project' => $data['project_name']], null, $userId, $ip);
        return self::findApplication($id);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function updateApplication(int $id, array $input, Request $request, int $actorId): array
    {
        $existing = self::findApplication($id);
        $status = Validator::enum($input['status'] ?? (string) $existing['status'], self::APPLICATION_STATUSES, 'status');
        $comment = Validator::nullableString($input['internal_comment'] ?? (string) ($existing['internal_comment'] ?? ''), 2000, 'internal_comment');
        $assigned = Validator::nullableInt($input['assigned_admin_id'] ?? $existing['assigned_admin_id'], 1, 9999999999, 'assigned_admin_id');
        Database::execute(
            'UPDATE partner_applications SET status = :status, internal_comment = :comment, assigned_admin_id = :assigned, updated_at = NOW() WHERE id = :id',
            ['status' => $status, 'comment' => $comment, 'assigned' => $assigned, 'id' => $id],
        );
        $row = self::findApplication($id);
        Audit::log('partner_application.updated', 'partner_application', $id, ['status' => $existing['status']], ['status' => $status], $request, $actorId);
        return $row;
    }

    // -------------------------------------------------------------- validation

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private static function validate(array $input, ?int $ignoreId): array
    {
        $name = Validator::string($input['name'] ?? '', 2, 120, 'name');
        $slug = Validator::slug($input['slug'] ?? ServiceHelper::slugify($name), 120, 'slug');
        $existing = Database::one('SELECT id FROM partners WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
        if ($existing !== null && (int) $existing['id'] !== $ignoreId) {
            throw new ValidationException(['slug: цей slug уже зайнятий']);
        }
        $tierId = Validator::nullableInt($input['tier_id'] ?? null, 1, 9999999999, 'tier_id');
        if ($tierId !== null) {
            self::findTier($tierId);
        }
        return [
            'name' => $name,
            'slug' => $slug,
            'tier_id' => $tierId,
            'category' => Validator::nullableEnum($input['category'] ?? 'community', ['community', 'server', 'creator', 'media', 'organization', 'other'], 'category') ?? 'community',
            'short_description_uk' => Validator::nullableString($input['short_description_uk'] ?? '', 300, 'short_description_uk'),
            'short_description_en' => Validator::nullableString($input['short_description_en'] ?? '', 300, 'short_description_en'),
            'description_uk' => Validator::nullableString($input['description_uk'] ?? '', 65535, 'description_uk'),
            'description_en' => Validator::nullableString($input['description_en'] ?? '', 65535, 'description_en'),
            'logo_media_id' => Validator::nullableInt($input['logo_media_id'] ?? null, 1, 9999999999, 'logo_media_id'),
            'cover_media_id' => Validator::nullableInt($input['cover_media_id'] ?? null, 1, 9999999999, 'cover_media_id'),
            'website_url' => Validator::url($input['website_url'] ?? null, 300, 'website_url'),
            'discord_url' => Validator::url($input['discord_url'] ?? null, 300, 'discord_url'),
            'youtube_url' => Validator::url($input['youtube_url'] ?? null, 300, 'youtube_url'),
            'twitch_url' => Validator::url($input['twitch_url'] ?? null, 300, 'twitch_url'),
            'telegram_url' => Validator::url($input['telegram_url'] ?? null, 300, 'telegram_url'),
            'other_url' => Validator::url($input['other_url'] ?? null, 300, 'other_url'),
            'member_count' => Validator::nullableInt($input['member_count'] ?? null, 0, 100000000, 'member_count'),
            'verified' => Validator::boolean($input['verified'] ?? false) ? 1 : 0,
            'featured' => Validator::boolean($input['featured'] ?? false) ? 1 : 0,
            'visible' => Validator::boolean($input['visible'] ?? true) ? 1 : 0,
            'sort_order' => Validator::int($input['sort_order'] ?? 0, 0, 100000, 'sort_order'),
            'partnership_started_at' => Validator::date($input['partnership_started_at'] ?? null, 'partnership_started_at'),
            'partnership_ended_at' => Validator::date($input['partnership_ended_at'] ?? null, 'partnership_ended_at'),
            'internal_notes' => Validator::nullableString($input['internal_notes'] ?? '', 65535, 'internal_notes'),
        ];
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
            'tier' => $row['tier_slug'] ?? $row['tier_id'] ?? null,
            'visible' => isset($row['visible']) ? (int) $row['visible'] : null,
            'featured' => isset($row['featured']) ? (int) $row['featured'] : null,
            'verified' => isset($row['verified']) ? (int) $row['verified'] : null,
        ];
    }
}
