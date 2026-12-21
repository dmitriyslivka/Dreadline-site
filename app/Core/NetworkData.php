<?php

declare(strict_types=1);

namespace Broken\Core;

final class NetworkData
{
    /** @return list<array<string, mixed>> */
    public static function servers(): array
    {
        // Per-request memoization: public pages hit servers() once per server
        // through MonitoringService, which would otherwise repeat the query.
        if (isset($GLOBALS['__network_servers']) && is_array($GLOBALS['__network_servers'])) {
            return $GLOBALS['__network_servers'];
        }
        $GLOBALS['__network_servers'] = self::loadServers();
        return $GLOBALS['__network_servers'];
    }

    private static function loadServers(): array
    {
        try {
            $rows = Database::all(
                'SELECT gs.*, g.name AS game_name, g.slug AS game_slug, g.enabled AS game_enabled
                 FROM game_servers gs LEFT JOIN games g ON g.id = gs.game_id
                 WHERE gs.archived_at IS NULL AND gs.visible = 1 AND gs.release_status NOT IN (\'development\', \'archived\')
                 ORDER BY gs.sort_order, gs.id',
            );
            if ($rows !== []) {
                return array_map(static fn (array $row): array => self::publicServerShape($row), $rows);
            }
            return [];
        } catch (\Throwable $exception) {
            Logger::error('network.servers_db', ['message' => $exception->getMessage()]);
            return self::configServers();
        }
    }

    /**
     * Maps a game_servers row into the public page contract the server and
     * project views already render; config-only extras live in metadata_json.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function publicServerShape(array $row): array
    {
        $metadata = json_decode((string) ($row['metadata_json'] ?? ''), true);
        $metadata = is_array($metadata) ? $metadata : [];
        $releaseStatus = (string) ($row['release_status'] ?? 'development');
        $statusMap = ['testing' => 'beta', 'coming_soon' => 'pending', 'online' => 'online', 'maintenance' => 'maintenance', 'offline' => 'offline'];
        $status = $statusMap[$releaseStatus] ?? 'pending';
        $host = (string) ($row['host'] ?? '');
        $hidden = !empty($metadata['connection_hidden']) || $host === '';
        $server = [
            'slug' => (string) $row['slug'],
            'game' => (string) ($row['game_name'] ?? $row['game'] ?? 'Game'),
            'mode' => (string) ($row['game_mode'] ?? ''),
            'category' => (string) ($metadata['category'] ?? 'ours'),
            'name_uk' => (string) $row['name'],
            'name_en' => (string) ($metadata['name_en'] ?? $row['name']),
            'description_uk' => (string) ($row['short_description_uk'] ?? $row['full_description_uk'] ?? ''),
            'description_en' => (string) ($row['short_description_en'] ?? $row['full_description_en'] ?? ''),
            'image' => (string) ($row['image_path'] ?? $metadata['image'] ?? 'assets/img/krai/network-hero.png'),
            'online' => null,
            'max' => $row['max_players'] !== null ? (int) $row['max_players'] : null,
            'uptime' => null,
            'ping' => null,
            'version' => (string) ($row['version'] ?? ''),
            'status' => $status,
            'release_status' => $releaseStatus,
            'lifecycle' => 'available',
            'monitoring_connected' => false,
            'location_uk' => (string) ($row['region'] ?? $metadata['location_uk'] ?? 'Україна'),
            'location_en' => (string) ($metadata['location_en'] ?? $row['region'] ?? 'Ukraine'),
            'tags' => (array) ($metadata['tags'] ?? []),
            'ip' => $hidden ? 'Приховано' : $host,
            'port' => $row['port'] !== null ? (int) $row['port'] : null,
            'last_restart' => null,
            'audience_uk' => (string) ($metadata['audience_uk'] ?? ''),
            'audience_en' => (string) ($metadata['audience_en'] ?? ''),
            'wipe_uk' => (string) ($metadata['wipe_uk'] ?? ''),
            'wipe_en' => (string) ($metadata['wipe_en'] ?? ''),
            'connect_uk' => (string) ($metadata['connect_uk'] ?? ''),
            'connect_en' => (string) ($metadata['connect_en'] ?? ''),
            'direction_uk' => (string) ($metadata['direction_uk'] ?? ''),
            'direction_en' => (string) ($metadata['direction_en'] ?? ''),
            'why_uk' => (string) ($metadata['why_uk'] ?? ''),
            'why_en' => (string) ($metadata['why_en'] ?? ''),
            'features_uk' => (array) ($metadata['features_uk'] ?? []),
            'features_en' => (array) ($metadata['features_en'] ?? []),
            'maintenance_admin' => (int) ($row['maintenance_mode'] ?? 0) === 1,
        ];
        if ($hidden) {
            $server['connection_hidden'] = true;
        }
        if (($row['game_name'] ?? '') === 'Minecraft') {
            $server['ip'] = (string) Config::get('minecraft.address', $server['ip']);
            $server['port'] = (int) Config::get('minecraft.port', $server['port'] ?? 25565);
            // Server version is authoritative here; client compatibility is a
            // separate claim and must not overwrite the configured version.
        }
        $allowedCategories = ['ours', 'franchise', 'friends', 'advertising'];
        $server['category'] = in_array($server['category'], $allowedCategories, true) ? $server['category'] : 'ours';
        if ($server['lifecycle'] !== 'development' && !$server['monitoring_connected'] && $releaseStatus !== 'online' && $releaseStatus !== 'maintenance' && $releaseStatus !== 'offline') {
            // No adapter yet: not safely classifiable as online or offline.
            $server['status'] = $server['status'] === 'beta' ? 'beta' : 'pending';
        }
        if ($server['maintenance_admin']) {
            $server['status'] = 'maintenance';
        }
        $online = $server['online'];
        $maximum = $server['max'];
        $server['percent'] = is_numeric($online) && is_numeric($maximum) && (int) $maximum > 0
            ? (int) round(((int) $online / (int) $maximum) * 100)
            : null;
        return $server;
    }

    /** Legacy config fallback used only when the database is unreachable. @return list<array<string, mixed>> */
    private static function configServers(): array
    {
        return array_map(static function (array $server): array {
            if (($server['game'] ?? '') === 'Minecraft') {
                $server['ip'] = (string) Config::get('minecraft.address', $server['ip'] ?? '');
                $server['port'] = (int) Config::get('minecraft.port', $server['port'] ?? 25565);
            }
            $monitoringConnected = false;
            $server['monitoring_connected'] = $monitoringConnected;
            $server['online'] = null;
            $server['ping'] = null;
            $server['uptime'] = null;
            $allowedCategories = ['ours', 'franchise', 'friends', 'advertising'];
            $category = (string) ($server['category'] ?? 'ours');
            $server['category'] = in_array($category, $allowedCategories, true) ? $category : 'ours';
            $status = (string) ($server['status'] ?? 'offline');
            $server['status'] = in_array($status, ['online', 'warning', 'offline', 'maintenance', 'pending', 'development', 'beta'], true) ? $status : 'offline';
            $online = $server['online'] ?? null;
            $maximum = $server['max'] ?? null;
            $server['percent'] = is_numeric($online) && is_numeric($maximum) && (int) $maximum > 0
                ? (int) round(((int) $online / (int) $maximum) * 100)
                : null;
            $server['audience_uk'] ??= 'Для гравців, які хочуть стабільний старт.';
            $server['audience_en'] ??= 'For players looking for a stable start.';
            $server['wipe_uk'] ??= 'Дату вайпу не оголошено';
            $server['wipe_en'] ??= 'Wipe date has not been announced';
            $server['connect_uk'] ??= 'Скопіюй IP та додай сервер у клієнті.';
            $server['connect_en'] ??= 'Copy the IP and add the server in your client.';
            return $server;
        }, (array) content('servers', []));
    }

    /** @return array<string, mixed>|null */
    public static function server(string $slug): ?array
    {
        foreach (self::servers() as $server) {
            if (($server['slug'] ?? '') === $slug) {
                return $server;
            }
        }
        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function plannedServers(): array
    {
        if (isset($GLOBALS['__network_planned']) && is_array($GLOBALS['__network_planned'])) {
            return $GLOBALS['__network_planned'];
        }
        $GLOBALS['__network_planned'] = self::loadPlannedServers();
        return $GLOBALS['__network_planned'];
    }

    private static function loadPlannedServers(): array
    {
        try {
            $rows = Database::all(
                'SELECT gs.*, g.name AS game_name FROM game_servers gs LEFT JOIN games g ON g.id = gs.game_id
                 WHERE gs.archived_at IS NULL AND gs.visible = 1 AND gs.release_status = \'development\'
                 ORDER BY gs.sort_order, gs.id',
            );
            if ($rows !== []) {
                return array_map(static function (array $row): array {
                    $metadata = json_decode((string) ($row['metadata_json'] ?? ''), true);
                    $metadata = is_array($metadata) ? $metadata : [];
                    $editorial = [];
                    foreach ((array) content('planned_servers', []) as $item) {
                        if (($item['slug'] ?? '') === $row['slug']) { $editorial = $item; break; }
                    }
                    return [
                        'slug' => (string) $row['slug'],
                        'game' => (string) ($row['game_name'] ?? 'Game'),
                        'name_uk' => (string) $row['name'],
                        'name_en' => (string) ($metadata['name_en'] ?? $editorial['name_en'] ?? $row['name']),
                        'description_uk' => (string) ($row['short_description_uk'] ?? ''),
                        'description_en' => (string) ($row['short_description_en'] ?? ''),
                        'direction_uk' => (string) ($metadata['direction_uk'] ?? ''),
                        'direction_en' => (string) ($metadata['direction_en'] ?? ''),
                        'why_uk' => (string) ($metadata['why_uk'] ?? ''),
                        'why_en' => (string) ($metadata['why_en'] ?? ''),
                        'features_uk' => (array) ($metadata['features_uk'] ?? []),
                        'features_en' => (array) ($metadata['features_en'] ?? []),
                        'image' => (string) ($row['image_path'] ?? 'assets/img/krai/network-hero.png'),
                        'status' => 'development',
                        'game_mode' => (string) ($row['game_mode'] ?? ''),
                        'max_players' => $row['max_players'] !== null ? (int) $row['max_players'] : null,
                    ];
                }, $rows);
            }
            return [];
        } catch (\Throwable $exception) {
            Logger::error('network.planned_db', ['message' => $exception->getMessage()]);
            return array_map(static function (array $server): array {
                $server['status'] = $server['status'] ?? 'development';
                return $server;
            }, (array) content('planned_servers', []));
        }
    }

    /** @return array<string, mixed>|null */
    public static function project(string $slug): ?array
    {
        foreach (array_merge(self::servers(), self::plannedServers()) as $project) {
            if (($project['slug'] ?? '') === $slug) {
                return $project;
            }
        }
        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function modes(): array
    {
        return array_map(static function (array $mode): array {
            // Keep the editorial status from content.php. A mode can be live,
            // available or queued; the page must not rewrite that product state.
            $mode['status'] = (string) ($mode['status'] ?? 'queued');
            return $mode;
        }, (array) content('modes', []));
    }

    /** @return array<string, mixed>|null */
    public static function mode(string $slug): ?array
    {
        foreach (self::modes() as $mode) {
            if (($mode['slug'] ?? '') === $slug) {
                return $mode;
            }
        }
        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function products(): array
    {
        $configured = (array) content('products', []);
        try {
            $rows = Database::all('SELECT product_key, name, game, product_type, price, currency, coin_price, old_price, is_active, metadata_json FROM product_catalog WHERE is_active = 1 ORDER BY id ASC');
            if ($rows !== []) {
                $configured = array_map(static function (array $row): array {
                    $metadata = json_decode((string) ($row['metadata_json'] ?? ''), true);
                    $metadata = is_array($metadata) ? $metadata : [];
                    return array_merge($metadata, [
                        'key' => (string) $row['product_key'],
                        'name_uk' => (string) $row['name'],
                        'name_en' => (string) ($metadata['name_en'] ?? $row['name']),
                        'description_uk' => (string) ($metadata['description_uk'] ?? ''),
                        'description_en' => (string) ($metadata['description_en'] ?? $metadata['description_uk'] ?? ''),
                        'game' => (string) $row['game'],
                        'type_uk' => (string) $row['product_type'],
                        'type_en' => (string) ($metadata['type_en'] ?? $row['product_type']),
                        'price' => (float) $row['price'],
                        'currency' => (string) $row['currency'],
                        'coins' => (int) ($row['coin_price'] ?? 0),
                        'old_price' => $row['old_price'] !== null ? (float) $row['old_price'] : null,
                        'image' => (string) ($metadata['image'] ?? 'assets/img/krai/premium.png'),
                    ]);
                }, $rows);
            }
        } catch (\Throwable $exception) {
            Logger::error('network.products_db', ['message' => $exception->getMessage()]);
        }

        return array_map(static function (array $product): array {
            $product['type_uk'] ??= 'Товар';
            $product['type_en'] ??= 'Product';
            $product['scope_uk'] ??= 'KRAI NETWORK';
            $product['scope_en'] ??= 'KRAI NETWORK';
            $product['duration_uk'] ??= 'Зарахування після підключення оплати';
            $product['duration_en'] ??= 'Credit after payments are connected';
            $product['features_uk'] ??= ['Доступ до бонусів', 'Підтримка через тікети', 'Зарахування на обраний сервер'];
            $product['features_en'] ??= ['Bonus access', 'Ticket support', 'Credit to the selected server'];
            $product['server_scope'] ??= $product['game'] ?? 'Усі ігри';
            return $product;
        }, $configured);
    }

    /** @return array<string, mixed>|null */
    public static function product(string $key): ?array
    {
        foreach (self::products() as $product) {
            if (($product['key'] ?? '') === $key) {
                return $product;
            }
        }
        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function news(): array
    {
        $configured = (array) content('news', []);
        try {
            $rows = Database::all(
                "SELECT slug, category, title_uk, title_en, subtitle_uk, subtitle_en, excerpt_uk, excerpt_en,
                        body_uk, body_en, cover_path, author_name, published_at, updated_at, featured, pinned,
                        seo_title_uk, seo_title_en, seo_description_uk, seo_description_en,
                        og_title_uk, og_title_en, og_description_uk, og_description_en, robots_index, robots_follow
                 FROM news_articles
                 WHERE status = 'published' AND (published_at IS NULL OR published_at <= NOW())
                 ORDER BY pinned DESC, published_at DESC, id DESC",
            );
            if ($rows !== []) {
                $databaseArticles = array_map(static function (array $row): array {
                    $excerptUk = (string) ($row['excerpt_uk'] ?? '');
                    $excerptEn = (string) ($row['excerpt_en'] ?? '');
                    return [
                        'slug' => (string) $row['slug'],
                        'category_uk' => (string) $row['category'],
                        'category_en' => (string) $row['category'],
                        'title_uk' => (string) $row['title_uk'],
                        'title_en' => (string) ($row['title_en'] ?? $row['title_uk']),
                        'subtitle_uk' => (string) ($row['subtitle_uk'] ?? ''),
                        'subtitle_en' => (string) ($row['subtitle_en'] ?? ''),
                        'excerpt_uk' => $excerptUk !== '' ? $excerptUk : ContentDocument::toPlainText($row['body_uk'] ?? null, 300),
                        'excerpt_en' => $excerptEn !== '' ? $excerptEn : ContentDocument::toPlainText($row['body_en'] ?? null, 300),
                        // Body entries are plain strings (legacy text) or
                        // ['html' => …] blocks rendered by ContentDocument.
                        'body_uk' => [['html' => ContentDocument::render($row['body_uk'] ?? null)]],
                        'body_en' => [['html' => ContentDocument::render($row['body_en'] ?: ($row['body_uk'] ?? null))]],
                        'image' => (string) ($row['cover_path'] ?? 'assets/img/krai/network-hero.png') ?: 'assets/img/krai/network-hero.png',
                        'author' => (string) ($row['author_name'] ?? 'KRAI NETWORK'),
                        'date' => (string) ($row['published_at'] ?? $row['updated_at'] ?? ''),
                        'featured' => (int) $row['featured'] === 1,
                        'pinned' => (int) $row['pinned'] === 1,
                        'seo_title_uk' => (string) ($row['seo_title_uk'] ?? ''),
                        'seo_title_en' => (string) ($row['seo_title_en'] ?? ''),
                        'seo_description_uk' => (string) ($row['seo_description_uk'] ?? ''),
                        'seo_description_en' => (string) ($row['seo_description_en'] ?? ''),
                        'og_title_uk' => (string) ($row['og_title_uk'] ?? ''),
                        'og_title_en' => (string) ($row['og_title_en'] ?? ''),
                        'og_description_uk' => (string) ($row['og_description_uk'] ?? ''),
                        'og_description_en' => (string) ($row['og_description_en'] ?? ''),
                        'updated_at' => (string) ($row['updated_at'] ?? $row['published_at'] ?? ''),
                        'robots_index' => (int) ($row['robots_index'] ?? 1) === 1,
                        'robots_follow' => (int) ($row['robots_follow'] ?? 1) === 1,
                    ];
                }, $rows);
                // Preserve file-backed publications when the CMS gets its first
                // article. Any CMS row owns its slug, including drafts, so an
                // unpublished CMS article cannot reappear from the fallback.
                $managedSlugs = array_column(Database::all('SELECT slug FROM news_articles'), 'slug');
                $legacyArticles = array_values(array_filter($configured, static fn(array $item): bool => !in_array((string) ($item['slug'] ?? ''), $managedSlugs, true)));
                $configured = array_merge($databaseArticles, $legacyArticles);
                usort($configured, static fn(array $a, array $b): int => ((int) !empty($b['pinned']) <=> (int) !empty($a['pinned'])) ?: strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? '')));
            }
        } catch (\Throwable $exception) {
            Logger::error('network.news_db', ['message' => $exception->getMessage()]);
        }
        return $configured;
    }

    /** @return list<array<string, mixed>> visible partners for the public page */
    public static function partners(): array
    {
        if (isset($GLOBALS['__network_partners']) && is_array($GLOBALS['__network_partners'])) {
            return $GLOBALS['__network_partners'];
        }
        $GLOBALS['__network_partners'] = self::loadPartners();
        return $GLOBALS['__network_partners'];
    }

    private static function loadPartners(): array
    {
        try {
            $rows = Database::all(
                'SELECT p.name, p.slug, p.category, p.short_description_uk, p.short_description_en, p.description_uk, p.description_en,
                        p.website_url, p.discord_url, p.youtube_url, p.twitch_url, p.telegram_url, p.other_url,
                        p.member_count, p.verified, p.featured, p.logo_media_id,
                        t.display_name_uk AS tier_uk, t.display_name_en AS tier_en, t.slug AS tier_slug, t.priority AS tier_priority
                 FROM partners p LEFT JOIN partner_tiers t ON t.id = p.tier_id AND t.enabled = 1
                 WHERE p.visible = 1 AND p.archived_at IS NULL
                 ORDER BY p.featured DESC, t.priority DESC, p.sort_order, p.name',
            );
        } catch (\Throwable $exception) {
            Logger::error('network.partners_db', ['message' => $exception->getMessage()]);
            return [];
        }
        return array_map(static function (array $row): array {
            $logo = null;
            if (!empty($row['logo_media_id'])) {
                $media = Database::one('SELECT storage_path, alt_text FROM media WHERE id = :id LIMIT 1', ['id' => (int) $row['logo_media_id']]);
                if ($media !== null) {
                    $logo = ['src' => (string) $media['storage_path'], 'alt' => (string) ($media['alt_text'] ?: $row['name'])];
                }
            }
            return [
                'name' => (string) $row['name'],
                'slug' => (string) $row['slug'],
                'category' => (string) $row['category'],
                'short_description_uk' => (string) ($row['short_description_uk'] ?? ''),
                'short_description_en' => (string) ($row['short_description_en'] ?? ''),
                'description_uk' => (string) ($row['description_uk'] ?? ''),
                'description_en' => (string) ($row['description_en'] ?? ''),
                'links' => array_filter([
                    'website' => $row['website_url'] ?? null,
                    'discord' => $row['discord_url'] ?? null,
                    'youtube' => $row['youtube_url'] ?? null,
                    'twitch' => $row['twitch_url'] ?? null,
                    'telegram' => $row['telegram_url'] ?? null,
                    'other' => $row['other_url'] ?? null,
                ]),
                'member_count' => $row['member_count'] !== null ? (int) $row['member_count'] : null,
                'verified' => (int) $row['verified'] === 1,
                'featured' => (int) $row['featured'] === 1,
                'tier_uk' => (string) ($row['tier_uk'] ?? ''),
                'tier_en' => (string) ($row['tier_en'] ?? ''),
                'tier_slug' => (string) ($row['tier_slug'] ?? ''),
                'logo' => $logo,
            ];
        }, $rows);
    }

    /** @return array<string, mixed>|null */
    public static function article(string $slug): ?array
    {
        foreach (self::news() as $article) {
            if (($article['slug'] ?? '') === $slug) {
                return $article;
            }
        }
        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function roadmap(): array
    {
        return (array) content('roadmap', []);
    }

    /** @return array<string, mixed> */
    public static function monitoring(): array
    {
        // Legacy callers share the same snapshot-only source of truth.
        return MonitoringService::getGlobalStats();
    }

    /** @return array<string, int> */
    public static function roadmapSummary(array $items): array
    {
        $summary = ['total' => count($items), 'done' => 0, 'in_progress' => 0, 'planned' => 0, 'progress' => 0];
        foreach ($items as $item) {
            $status = (string) ($item['status'] ?? 'Заплановано');
            if ($status === 'Завершено') {
                $summary['done']++;
            } elseif ($status === 'В процесі') {
                $summary['in_progress']++;
            } else {
                $summary['planned']++;
            }
            $summary['progress'] += (int) ($item['progress'] ?? 0);
        }
        $summary['progress'] = $summary['total'] ? (int) round($summary['progress'] / $summary['total']) : 0;
        return $summary;
    }
}
