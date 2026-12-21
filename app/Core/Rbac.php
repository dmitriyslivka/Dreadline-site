<?php

declare(strict_types=1);

namespace Broken\Core;

/**
 * Central RBAC registry: permissions, staff roles and role -> permission
 * resolution. Overrides for non-system roles are stored in the settings
 * table (key rbac.permissions) on top of the code defaults below, mirroring
 * the legacy admin.permissions pattern it replaces.
 */
final class Rbac
{
    public const OWNER = 'owner';

    /** @var array<string, array{label: string, group: string}>|null */
    private static ?array $permissions = null;

    /** @var array<string, array{label: string, defaults: list<string>, system: bool}>|null */
    private static ?array $roles = null;

    /** @return array<string, array{label: string, group: string}> */
    public static function permissions(): array
    {
        if (self::$permissions !== null) {
            return self::$permissions;
        }
        return self::$permissions = [
            // Legacy permissions still checked by the original HTML admin.
            'dashboard.view' => ['label' => 'Огляд панелі', 'group' => 'Загальне'],
            'users.view' => ['label' => 'Перегляд користувачів', 'group' => 'Користувачі'],
            'users.manage' => ['label' => 'Блокування та ролі користувачів', 'group' => 'Користувачі'],
            'roles.manage' => ['label' => 'Керування ролями та дозволами', 'group' => 'Користувачі'],
            'content.manage' => ['label' => 'Контент (легасі)', 'group' => 'Контент'],
            'careers.manage' => ['label' => 'Вакансії та заявки до команди', 'group' => 'Контент'],
            'servers.view' => ['label' => 'Перегляд серверів', 'group' => 'Ігрова мережа'],
            'servers.manage' => ['label' => 'Керування серверами (легасі)', 'group' => 'Ігрова мережа'],
            'support.manage' => ['label' => 'Тікети підтримки', 'group' => 'Підтримка'],
            'store.manage' => ['label' => 'Магазин (легасі)', 'group' => 'Магазин'],
            'security.manage' => ['label' => 'Безпека та 2FA', 'group' => 'Система'],
            'media.manage' => ['label' => 'Медіабібліотека (легасі)', 'group' => 'Контент'],
            'audit.view' => ['label' => 'Перегляд аудиту', 'group' => 'Система'],

            // Games / network.
            'games.view' => ['label' => 'Перегляд ігор', 'group' => 'Ігрова мережа'],
            'games.manage' => ['label' => 'Керування іграми', 'group' => 'Ігрова мережа'],
            'servers.create' => ['label' => 'Створення серверів', 'group' => 'Ігрова мережа'],
            'servers.edit' => ['label' => 'Редагування серверів', 'group' => 'Ігрова мережа'],
            'servers.maintenance' => ['label' => 'Режим техробот сервера', 'group' => 'Ігрова мережа'],
            'servers.archive' => ['label' => 'Архівація серверів', 'group' => 'Ігрова мережа'],
            'monitoring.view' => ['label' => 'Перегляд моніторингу', 'group' => 'Ігрова мережа'],

            // Content.
            'news.view' => ['label' => 'Перегляд новин', 'group' => 'Контент'],
            'news.create' => ['label' => 'Створення новин', 'group' => 'Контент'],
            'news.edit' => ['label' => 'Редагування новин', 'group' => 'Контент'],
            'news.publish' => ['label' => 'Публікація новин', 'group' => 'Контент'],
            'news.archive' => ['label' => 'Архівація новин', 'group' => 'Контент'],
            'pages.view' => ['label' => 'Перегляд сторінок', 'group' => 'Контент'],
            'pages.manage' => ['label' => 'Керування сторінками', 'group' => 'Контент'],
            'seo.manage' => ['label' => 'SEO та редиректи', 'group' => 'Контент'],
            'media.upload' => ['label' => 'Завантаження медіа', 'group' => 'Контент'],
            'media.delete' => ['label' => 'Видалення медіа', 'group' => 'Контент'],

            // Partners.
            'partners.view' => ['label' => 'Перегляд партнерів', 'group' => 'Партнери'],
            'partners.create' => ['label' => 'Створення партнерів', 'group' => 'Партнери'],
            'partners.edit' => ['label' => 'Редагування партнерів', 'group' => 'Партнери'],
            'partners.manage_tier' => ['label' => 'Рівні партнерів', 'group' => 'Партнери'],
            'partners.applications' => ['label' => 'Заявки партнерів', 'group' => 'Партнери'],

            // Store.
            'products.view' => ['label' => 'Перегляд товарів', 'group' => 'Магазин'],
            'products.manage' => ['label' => 'Керування товарами', 'group' => 'Магазин'],
            'orders.view' => ['label' => 'Перегляд замовлень', 'group' => 'Магазин'],
            'orders.manage' => ['label' => 'Обробка замовлень', 'group' => 'Магазин'],
            'orders.refund' => ['label' => 'Повернення коштів', 'group' => 'Магазин'],
            'promos.manage' => ['label' => 'Промокоди', 'group' => 'Магазин'],

            // Users / system.
            'users.notes' => ['label' => 'Внутрішні нотатки про користувачів', 'group' => 'Користувачі'],
            'settings.manage' => ['label' => 'Налаштування сайту', 'group' => 'Система'],
            'system.logs.view' => ['label' => 'Системні логи', 'group' => 'Система'],
        ];
    }

    /** @return list<string> */
    public static function permissionSlugs(): array
    {
        return array_keys(self::permissions());
    }

    /** @return array<string, array{label: string, defaults: list<string>, system: bool}> */
    public static function roles(): array
    {
        if (self::$roles !== null) {
            return self::$roles;
        }

        $contentSet = ['dashboard.view', 'content.manage', 'news.view', 'news.create', 'news.edit', 'news.publish', 'news.archive', 'pages.view', 'pages.manage', 'seo.manage', 'media.manage', 'media.upload', 'media.delete', 'audit.view'];

        return self::$roles = [
            'owner' => ['label' => 'Owner', 'defaults' => self::permissionSlugs(), 'system' => true],
            'admin' => ['label' => 'Адміністратор', 'defaults' => array_values(array_diff(self::permissionSlugs(), ['roles.manage'])), 'system' => false],
            'content_manager' => ['label' => 'Контент-менеджер', 'defaults' => $contentSet, 'system' => false],
            // Legacy slug kept as an alias so existing accounts keep working.
            'content_editor' => ['label' => 'Редактор контенту', 'defaults' => $contentSet, 'system' => false],
            'smm_manager' => ['label' => 'SMM-менеджер', 'defaults' => ['dashboard.view', 'content.manage', 'news.view', 'news.create', 'news.edit', 'pages.view', 'seo.manage', 'media.manage', 'media.upload', 'media.delete', 'partners.view', 'audit.view'], 'system' => false],
            'support' => ['label' => 'Підтримка', 'defaults' => ['dashboard.view', 'support.manage', 'users.view', 'audit.view'], 'system' => false],
            'moderator' => ['label' => 'Модератор', 'defaults' => ['dashboard.view', 'users.view', 'users.manage', 'support.manage', 'audit.view'], 'system' => false],
            'developer' => ['label' => 'Розробник', 'defaults' => ['dashboard.view', 'games.view', 'games.manage', 'servers.view', 'servers.manage', 'servers.create', 'servers.edit', 'servers.maintenance', 'servers.archive', 'monitoring.view', 'media.upload', 'settings.manage', 'system.logs.view', 'audit.view'], 'system' => false],
            'partner_manager' => ['label' => 'Партнер-менеджер', 'defaults' => ['dashboard.view', 'partners.view', 'partners.create', 'partners.edit', 'partners.manage_tier', 'partners.applications', 'media.upload', 'audit.view'], 'system' => false],
            'store_manager' => ['label' => 'Менеджер магазину', 'defaults' => ['dashboard.view', 'store.manage', 'products.view', 'products.manage', 'orders.view', 'orders.manage', 'promos.manage', 'users.view', 'audit.view'], 'system' => false],
            'auditor' => ['label' => 'Аудитор', 'defaults' => ['dashboard.view', 'audit.view', 'system.logs.view'], 'system' => false],
            'monitoring_operator' => ['label' => 'Оператор моніторингу', 'defaults' => ['dashboard.view', 'servers.view', 'servers.manage', 'servers.maintenance', 'monitoring.view', 'audit.view'], 'system' => false],
        ];
    }

    public static function roleExists(string $slug): bool
    {
        return isset(self::roles()[$slug]);
    }

    /** @return list<string> all staff role slugs (never includes player) */
    public static function roleSlugs(): array
    {
        return array_keys(self::roles());
    }

    public static function roleLabel(string $slug): string
    {
        return self::roles()[$slug]['label'] ?? $slug;
    }

    /**
     * Effective permission list for a role: stored override on top of the
     * code defaults. The owner role always resolves to every permission.
     *
     * @return list<string>
     */
    public static function rolePermissions(string $slug): array
    {
        if ($slug === self::OWNER) {
            return self::permissionSlugs();
        }
        $role = self::roles()[$slug] ?? null;
        if ($role === null) {
            return [];
        }
        $override = self::overrides()[$slug] ?? null;
        $permissions = is_array($override) ? $override : $role['defaults'];
        return array_values(array_intersect(array_map('strval', $permissions), self::permissionSlugs()));
    }

    public static function can(string $role, string $permission): bool
    {
        return in_array($permission, self::rolePermissions($role), true);
    }

    /**
     * Full matrix for the editor UI: every editable (non-owner) role mapped
     * to its effective permissions.
     *
     * @return array<string, list<string>>
     */
    public static function matrix(): array
    {
        $matrix = [];
        foreach (self::roles() as $slug => $role) {
            if ($role['system']) {
                continue;
            }
            $matrix[$slug] = self::rolePermissions($slug);
        }
        return $matrix;
    }

    /**
     * Persists a permission matrix {role => [permissions]}. Only roles present
     * in the input change; others keep their current override or defaults.
     * Unknown permission slugs are dropped; the owner role cannot be changed.
     *
     * @param array<string, mixed> $matrix
     */
    public static function saveMatrix(array $matrix): void
    {
        $clean = self::overrides();
        foreach (self::roles() as $slug => $role) {
            if ($role['system'] || !array_key_exists($slug, $matrix)) {
                continue;
            }
            $values = is_array($matrix[$slug]) ? $matrix[$slug] : [];
            $clean[$slug] = array_values(array_intersect(array_map('strval', $values), self::permissionSlugs()));
        }
        AdminStore::putJson('rbac.permissions', $clean);
        unset($GLOBALS['__rbac_overrides']);
    }

    /** @return array<string, list<string>> */
    private static function overrides(): array
    {
        if (isset($GLOBALS['__rbac_overrides']) && is_array($GLOBALS['__rbac_overrides'])) {
            return $GLOBALS['__rbac_overrides'];
        }
        $stored = AdminStore::json('rbac.permissions', null);
        if (is_array($stored)) {
            return $GLOBALS['__rbac_overrides'] = $stored;
        }
        // One-time import of the legacy matrix so customised panels survive.
        $legacy = AdminStore::json('admin.permissions', null);
        if (is_array($legacy)) {
            $imported = [];
            foreach (self::roles() as $slug => $role) {
                if (isset($legacy[$slug]) && is_array($legacy[$slug]) && !$role['system']) {
                    $imported[$slug] = array_values(array_map('strval', $legacy[$slug]));
                }
            }
            if ($imported !== []) {
                return $GLOBALS['__rbac_overrides'] = $imported;
            }
        }
        return $GLOBALS['__rbac_overrides'] = [];
    }
}
