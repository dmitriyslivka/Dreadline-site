<?php

declare(strict_types=1);

use Broken\Core\AdminStore;
use Broken\Core\Config;
use Broken\Core\Database;

/**
 * Idempotent data seeder: imports the network content currently hardcoded in
 * config/content.php into the backend tables so the admin panel becomes the
 * single source of truth without losing any live data. Safe to re-run.
 *
 * Usage: php bin/seed.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/app/bootstrap.php';

$syncPublicContent = in_array('--sync-public-content', $argv ?? [], true);
if ($syncPublicContent && (!in_array(Config::get('app.environment'), ['local', 'testing'], true)
    || !in_array(Config::get('database.host'), ['127.0.0.1', 'localhost', '::1'], true)
    || !in_array(Config::get('database.name'), ['krai_atlas', 'krai_atlas_test'], true))) {
    throw new RuntimeException('Source content refresh is restricted to the local/testing copy.');
}
$report = [];

// ------------------------------------------------------------------- games
$games = [
    ['name' => 'Minecraft', 'slug' => 'minecraft', 'short_name' => 'MC', 'sort_order' => 10],
    ['name' => 'DayZ', 'slug' => 'dayz', 'short_name' => 'DayZ', 'sort_order' => 20],
    ['name' => 'Rust', 'slug' => 'rust', 'short_name' => 'Rust', 'sort_order' => 30],
    ['name' => "Garry's Mod", 'slug' => 'gmod', 'short_name' => 'GMod', 'sort_order' => 40],
    ['name' => 'Arma Reforger', 'slug' => 'arma-reforger', 'short_name' => 'Arma', 'sort_order' => 50],
];
$gameIds = [];
foreach ($games as $game) {
    $existing = Database::one('SELECT id FROM games WHERE slug = :slug LIMIT 1', ['slug' => $game['slug']]);
    if ($existing === null) {
        Database::execute(
            'INSERT INTO games (name, slug, short_name, sort_order, enabled, created_at, updated_at) VALUES (:name, :slug, :short_name, :sort_order, 1, NOW(), NOW())',
            $game,
        );
        $gameIds[$game['slug']] = (int) Database::lastInsertId();
    } else {
        $gameIds[$game['slug']] = (int) $existing['id'];
    }
}
$report['games'] = count($gameIds);

// ------------------------------------------------- game servers from config
/** @var list<array<string, mixed>> $configServers */
$configServers = (array) Config::get('content.servers', []);
/** @var list<array<string, mixed>> $configPlanned */
$configPlanned = (array) Config::get('content.planned_servers', []);

$gameSlugByName = [
    'Minecraft' => 'minecraft',
    'DayZ' => 'dayz',
    'Rust' => 'rust',
    "Garry's Mod" => 'gmod',
    'Arma Reforger' => 'arma-reforger',
];

$releaseStatusByConfigStatus = [
    'pending' => 'coming_soon',
    'beta' => 'testing',
    'development' => 'development',
    'candidate' => 'development',
    'online' => 'online',
    'maintenance' => 'maintenance',
    'offline' => 'offline',
];

$seedServers = [];
$sort = 0;
foreach ($configServers as $server) {
    $server['__sort'] = $sort += 10;
    $seedServers[] = $server;
}
foreach ($configPlanned as $server) {
    $server['__planned'] = true;
    $server['__sort'] = $sort += 10;
    $seedServers[] = $server;
}

$createdServers = 0;
foreach ($seedServers as $server) {
    $slug = (string) ($server['slug'] ?? '');
    $existingServer = $slug === '' ? null : Database::one('SELECT id FROM game_servers WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
    if ($slug === '' || ($existingServer !== null && !$syncPublicContent)) {
        continue;
    }
    $gameSlug = $gameSlugByName[(string) ($server['game'] ?? '')] ?? null;
    if ($gameSlug === null) {
        // Unknown game in config: create the game row so the data is not lost.
        $gameName = (string) ($server['game'] ?? 'Unknown');
        $newSlug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $gameName) ?? $gameName);
        Database::execute('INSERT INTO games (name, slug, short_name, sort_order, enabled, created_at, updated_at) VALUES (:name, :slug, :short, 60, 1, NOW(), NOW())', ['name' => $gameName, 'slug' => $newSlug, 'short' => mb_substr($gameName, 0, 24)]);
        $gameIds[$newSlug] = (int) Database::lastInsertId();
        $gameSlug = $newSlug;
    }
    $configStatus = (string) ($server['status'] ?? 'development');
    $releaseStatus = $releaseStatusByConfigStatus[$configStatus] ?? 'development';
    $connectionHidden = !empty($server['connection_hidden']);
    $rawHost = (string) ($server['ip'] ?? '');
    $host = $connectionHidden || $rawHost === '' || str_contains($rawHost, ' ') || $rawHost === '—' ? null : $rawHost;

    // Everything the public server/project views render lives on in
    // metadata_json, so the switch to the DB loses none of the config data.
    $metadataFields = ['name_en', 'category', 'tags', 'features_uk', 'features_en', 'audience_uk', 'audience_en', 'wipe_uk', 'wipe_en', 'connect_uk', 'connect_en', 'location_uk', 'location_en', 'direction_uk', 'direction_en', 'why_uk', 'why_en', 'connection_hidden', 'lifecycle'];
    $metadata = [];
    foreach ($metadataFields as $field) {
        if (array_key_exists($field, $server) && $server[$field] !== null && $server[$field] !== []) {
            $metadata[$field] = $server[$field];
        }
    }

    Database::execute(
        'INSERT INTO game_servers
            (game_id, name, slug, short_description_uk, short_description_en, full_description_uk, full_description_en,
             host, port, version, game_mode, region, max_players, image_path, visible, featured, sort_order,
             maintenance_mode, release_status, metadata_json, created_at, updated_at)
         VALUES (:game_id, :name, :slug, :short_uk, :short_en, :full_uk, :full_en, :host, :port, :version, :mode, :region,
                 :max_players, :image, 1, 0, :sort_order, 0, :release_status, :metadata, NOW(), NOW())'
        . ($syncPublicContent ? ' ON DUPLICATE KEY UPDATE name=VALUES(name), short_description_uk=VALUES(short_description_uk), short_description_en=VALUES(short_description_en), full_description_uk=VALUES(full_description_uk), full_description_en=VALUES(full_description_en), host=VALUES(host), port=VALUES(port), version=VALUES(version), game_mode=VALUES(game_mode), region=VALUES(region), max_players=VALUES(max_players), image_path=VALUES(image_path), sort_order=VALUES(sort_order), release_status=VALUES(release_status), metadata_json=VALUES(metadata_json), updated_at=NOW()' : ''),
        [
            'game_id' => $gameIds[$gameSlug],
            'name' => (string) ($server['name_uk'] ?? $server['name_en'] ?? $slug),
            'slug' => $slug,
            'short_uk' => mb_substr((string) ($server['description_uk'] ?? ''), 0, 500) ?: null,
            'short_en' => mb_substr((string) ($server['description_en'] ?? ''), 0, 500) ?: null,
            'full_uk' => (string) ($server['description_uk'] ?? '') ?: null,
            'full_en' => (string) ($server['description_en'] ?? '') ?: null,
            'host' => $host,
            'port' => isset($server['port']) && (int) $server['port'] > 0 ? (int) $server['port'] : null,
            'version' => isset($server['version']) && $server['version'] !== '—' ? mb_substr((string) $server['version'], 0, 64) : null,
            'mode' => mb_substr((string) ($server['mode'] ?? ''), 0, 80) ?: null,
            'region' => (string) ($server['location_uk'] ?? 'Україна'),
            'max_players' => isset($server['max']) ? (int) $server['max'] : null,
            'image' => mb_substr((string) ($server['image'] ?? ''), 0, 255) ?: null,
            'sort_order' => (int) ($server['__sort'] ?? 0),
            'release_status' => $releaseStatus,
            'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ],
    );
    $createdServers++;
}
$report['game_servers_seeded'] = $createdServers;
if ($syncPublicContent) {
    $report['game_servers_refreshed_from_source'] = true;
    \Broken\Core\Cache::forget('monitoring:global:v1');
    \Broken\Core\Cache::forget('sitemap:v1');
}

// --------------------------------------------------------- news categories
$categories = [
    ['name' => 'Новини', 'slug' => 'news'],
    ['name' => 'Оновлення', 'slug' => 'updates'],
    ['name' => 'Minecraft', 'slug' => 'minecraft'],
    ['name' => 'DayZ', 'slug' => 'dayz'],
    ['name' => 'Rust', 'slug' => 'rust'],
    ['name' => "Garry's Mod", 'slug' => 'gmod'],
    ['name' => 'KRAI NETWORK', 'slug' => 'krai-network'],
    ['name' => 'Технічні роботи', 'slug' => 'maintenance'],
];
$createdCategories = 0;
foreach ($categories as $index => $category) {
    if (Database::one('SELECT id FROM news_categories WHERE slug = :slug LIMIT 1', ['slug' => $category['slug']]) === null) {
        Database::execute('INSERT INTO news_categories (name, slug, enabled, sort_order, created_at, updated_at) VALUES (:name, :slug, 1, :sort, NOW(), NOW())', ['name' => $category['name'], 'slug' => $category['slug'], 'sort' => ($index + 1) * 10]);
        $createdCategories++;
    }
}
$report['news_categories_seeded'] = $createdCategories;

// Assign existing legacy articles without a category to "Новини".
Database::execute('UPDATE news_articles SET category_id = (SELECT id FROM news_categories WHERE slug = \'news\') WHERE category_id IS NULL');

// ------------------------------------------------------------ partner tiers
$tiers = [
    ['name' => 'Bronze', 'slug' => 'bronze', 'uk' => 'Бронза', 'en' => 'Bronze', 'priority' => 10],
    ['name' => 'Silver', 'slug' => 'silver', 'uk' => 'Срібло', 'en' => 'Silver', 'priority' => 20],
    ['name' => 'Gold', 'slug' => 'gold', 'uk' => 'Золото', 'en' => 'Gold', 'priority' => 30],
    ['name' => 'Diamond', 'slug' => 'diamond', 'uk' => 'Діамант', 'en' => 'Diamond', 'priority' => 40],
];
$createdTiers = 0;
foreach ($tiers as $tier) {
    if (Database::one('SELECT id FROM partner_tiers WHERE slug = :slug LIMIT 1', ['slug' => $tier['slug']]) === null) {
        Database::execute(
            'INSERT INTO partner_tiers (name, slug, display_name_uk, display_name_en, priority, enabled, created_at, updated_at) VALUES (:name, :slug, :uk, :en, :priority, 1, NOW(), NOW())',
            $tier,
        );
        $createdTiers++;
    }
}
$report['partner_tiers_seeded'] = $createdTiers;

// ------------------------------------------------------------- site pages
/** @var array<string, mixed> $pageMetaOverrides */
$pageMetaOverrides = (array) AdminStore::json('cms.page_meta', []);
$pageSeeds = [];
foreach (['uk', 'en'] as $locale) {
    /** @var array<string, mixed> $pages */
    $pages = (array) Config::get('content.' . $locale . '.pages', []);
    foreach ($pages as $key => $meta) {
        $pageSeeds[$key] ??= [];
        if (is_array($meta)) {
            $pageSeeds[$key]['title_' . $locale] = (string) ($meta['title'] ?? '');
            $pageSeeds[$key]['description_' . $locale] = (string) ($meta['description'] ?? '');
        }
    }
}
foreach (['home', 'partners', 'opportunities', 'wiki'] as $extra) {
    $pageSeeds[$extra] ??= [];
}
// Admin overrides from the legacy settings JSON win over config defaults.
foreach ($pageMetaOverrides as $locale => $pages) {
    if (!is_array($pages)) {
        continue;
    }
    foreach ($pages as $key => $meta) {
        if (!is_array($meta)) {
            continue;
        }
        $pageSeeds[$key] ??= [];
        $pageSeeds[$key]['title_' . $locale] = (string) ($meta['title'] ?? ($pageSeeds[$key]['title_' . $locale] ?? ''));
        $pageSeeds[$key]['description_' . $locale] = (string) ($meta['description'] ?? ($pageSeeds[$key]['description_' . $locale] ?? ''));
    }
}

$createdPages = 0;
$sortOrder = 0;
foreach ($pageSeeds as $slug => $fields) {
    $sortOrder += 10;
    if (Database::one('SELECT id FROM site_pages WHERE slug = :slug LIMIT 1', ['slug' => $slug]) !== null) {
        continue;
    }
    Database::execute(
        'INSERT INTO site_pages (slug, title_uk, title_en, description_uk, description_en, status, is_system, sort_order, created_at, updated_at)
         VALUES (:slug, :title_uk, :title_en, :description_uk, :description_en, \'published\', 1, :sort_order, NOW(), NOW())',
        [
            'slug' => $slug,
            'title_uk' => $fields['title_uk'] ?? null,
            'title_en' => $fields['title_en'] ?? null,
            'description_uk' => $fields['description_uk'] ?? null,
            'description_en' => $fields['description_en'] ?? null,
            'sort_order' => $sortOrder,
        ],
    );
    $createdPages++;
}
$report['site_pages_seeded'] = $createdPages;

// ------------------------------------------------------- default site settings
$settings = (array) AdminStore::json('cms.settings', []);
$changed = false;
foreach ([
    'registration_enabled' => true,
    'store_enabled' => true,
    'payments_enabled' => false,
    'default_locale' => 'uk',
] as $key => $default) {
    if (!array_key_exists($key, $settings)) {
        $settings[$key] = $default;
        $changed = true;
    }
}
if ($changed) {
    AdminStore::putJson('cms.settings', $settings);
}
$report['settings_defaults'] = $changed ? 'added' : 'present';

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PHP_EOL;
