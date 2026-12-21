<?php

declare(strict_types=1);

namespace Broken\Services;

use Broken\Core\Audit;
use Broken\Core\ContentDocument;
use Broken\Core\Database;
use Broken\Core\Request;
use Broken\Core\ValidationException;
use Broken\Core\Validator;

/**
 * Site pages. System pages (is_system = 1) only manage meta/SEO for fixed
 * public routes and keep their slug; custom pages additionally carry block
 * document content rendered publicly at /pages/{slug}.
 */
final class PageService
{
    public const STATUSES = ['draft', 'published', 'archived'];

    /**
     * @return array{rows: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public static function list(Request $request): array
    {
        $config = [
            'searchable' => ['p.slug', 'p.title_uk', 'p.title_en'],
            'sortable' => ['sort_order' => 'p.sort_order', 'updated_at' => 'p.updated_at', 'slug' => 'p.slug', 'id' => 'p.id'],
            'default_sort' => 'sort_order',
            'filters' => ['status' => 'p.status', 'system' => 'p.is_system'],
        ];
        $query = \Broken\Core\ListQuery::from($request, $config);
        $parts = $query->compose($config);
        $base = 'FROM site_pages p';
        $total = (int) (Database::one('SELECT COUNT(*) AS total ' . $base . $parts['where'], $parts['params'])['total'] ?? 0);
        // List stays lightweight: content bodies are excluded.
        $rows = Database::all(
            'SELECT p.id, p.slug, p.title_uk, p.title_en, p.status, p.is_system, p.sort_order,
                    p.robots_index, p.robots_follow, p.updated_at,
                    (p.content_json IS NOT NULL AND p.content_json != \'\') AS has_content
             ' . $base . $parts['where'] . $parts['order'] . $parts['limit'],
            $parts['params'],
        );
        return ['rows' => $rows, 'meta' => $query->meta($total)];
    }

    /** @return array<string, mixed> */
    public static function find(int $id): array
    {
        $row = ServiceHelper::findOrFail('site_pages', $id, 'page');
        $row['content_rendered'] = ContentDocument::render($row['content_json'] ?? null);
        $row['content_rendered_en'] = ContentDocument::render($row['content_json_en'] ?? null);
        return $row;
    }

    /** @return array<string, mixed>|null */
    public static function findBySlug(string $slug): ?array
    {
        $row = Database::one('SELECT id FROM site_pages WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
        return $row === null ? null : self::find((int) $row['id']);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function create(array $input, Request $request, int $actorId): array
    {
        $data = self::validate($input, null);
        \Broken\Core\Cache::forget('sitemap:v1');
        Database::execute(
            'INSERT INTO site_pages
                (slug, title_uk, title_en, description_uk, description_en, content_json, content_json_en, status,
                 seo_title_uk, seo_title_en, seo_description_uk, seo_description_en, og_image_media_id,
                 robots_index, robots_follow, is_system, sort_order, created_at, updated_at)
             VALUES (:slug, :title_uk, :title_en, :description_uk, :description_en, :content_json, :content_json_en, :status,
                     :seo_title_uk, :seo_title_en, :seo_description_uk, :seo_description_en, :og_image_media_id,
                     :robots_index, :robots_follow, 0, :sort_order, NOW(), NOW())',
            $data,
        );
        $row = self::find((int) Database::lastInsertId());
        Audit::log('page.created', 'site_page', (int) $row['id'], null, self::auditData($row), $request, $actorId);
        return $row;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function update(int $id, array $input, Request $request, int $actorId): array
    {
        $existing = self::find($id);
        $data = self::validate($input, $id, (int) $existing['is_system'] === 1);
        \Broken\Core\Cache::forget('sitemap:v1');
        $data['id'] = $id;
        Database::execute(
            'UPDATE site_pages SET
                slug = :slug, title_uk = :title_uk, title_en = :title_en, description_uk = :description_uk, description_en = :description_en,
                content_json = :content_json, content_json_en = :content_json_en, status = :status,
                seo_title_uk = :seo_title_uk, seo_title_en = :seo_title_en, seo_description_uk = :seo_description_uk,
                seo_description_en = :seo_description_en, og_image_media_id = :og_image_media_id,
                robots_index = :robots_index, robots_follow = :robots_follow, sort_order = :sort_order, updated_at = NOW()
             WHERE id = :id',
            $data,
        );
        $row = self::find($id);
        Audit::log('page.updated', 'site_page', $id, self::auditData($existing), self::auditData($row), $request, $actorId);
        return $row;
    }

    /** @return array<string, mixed> */
    public static function setStatus(int $id, string $status, Request $request, int $actorId): array
    {
        $status = Validator::enum($status, self::STATUSES, 'status');
        $existing = self::find($id);
        \Broken\Core\Cache::forget('sitemap:v1');
        Database::execute('UPDATE site_pages SET status = :status, updated_at = NOW() WHERE id = :id', ['status' => $status, 'id' => $id]);
        Audit::log('page.status_changed', 'site_page', $id, ['status' => $existing['status']], ['status' => $status], $request, $actorId);
        return self::find($id);
    }

    /**
     * Meta for a fixed public route: title/description with SEO overrides.
     * Resolved after the view has provided its editorial defaults.
     *
     * @return array{title: string, description: string, robots_index: bool, robots_follow: bool}
     */
    public static function metaFor(string $pageSlug, string $locale, array $fallback, array $seedDefaults = []): array
    {
        try {
            $row = Database::one(
                'SELECT title_uk, title_en, description_uk, description_en, seo_title_uk, seo_title_en,
                        seo_description_uk, seo_description_en, robots_index, robots_follow
                 FROM site_pages WHERE slug = :slug AND status = \'published\' LIMIT 1',
                ['slug' => $pageSlug],
            );
        } catch (\RuntimeException $error) {
            \Broken\Core\Logger::error('seo.page_metadata', ['page' => $pageSlug, 'message' => $error->getMessage()]);
            $row = null;
        }
        if ($row === null) {
            return [
                'title' => (string) ($fallback['title'] ?? 'KRAI NETWORK'),
                'description' => (string) ($fallback['description'] ?? ''),
                'robots_index' => true,
                'robots_follow' => true,
            ];
        }
        $language = $locale === 'en' ? 'en' : 'uk';
        $fields = [];
        foreach (['title', 'description'] as $field) {
            $seo = trim((string) $row['seo_' . $field . '_' . $language]);
            $pageValue = trim((string) $row[$field . '_' . $language]);
            // Seeded translation defaults yield to the route's editorial copy.
            $edited = $pageValue !== '' && $pageValue !== ($seedDefaults[$field] ?? null);
            $fields[$field] = $seo !== '' ? $seo : ($edited ? $pageValue : ($fallback[$field] ?? ''));
        }
        return $fields + [
            'robots_index' => (int) $row['robots_index'] === 1,
            'robots_follow' => (int) $row['robots_follow'] === 1,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private static function validate(array $input, ?int $ignoreId, bool $isSystem = false): array
    {
        $slug = Validator::slug($input['slug'] ?? '', 120, 'slug');
        $existing = Database::one('SELECT id FROM site_pages WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
        if ($existing !== null && (int) $existing['id'] !== $ignoreId) {
            throw new ValidationException(['slug: цей slug уже зайнятий']);
        }
        $normalizeContent = static function (mixed $document): ?string {
            if (is_array($document)) {
                return ContentDocument::encode(ContentDocument::normalize($document)['document']);
            }
            $text = trim(is_scalar($document) ? (string) $document : '');
            return $text === '' ? null : mb_substr($text, 0, 300000);
        };
        return [
            'slug' => $slug,
            'title_uk' => Validator::nullableString($input['title_uk'] ?? '', 220, 'title_uk'),
            'title_en' => Validator::nullableString($input['title_en'] ?? '', 220, 'title_en'),
            'description_uk' => Validator::nullableString($input['description_uk'] ?? '', 500, 'description_uk'),
            'description_en' => Validator::nullableString($input['description_en'] ?? '', 500, 'description_en'),
            'content_json' => $isSystem ? null : $normalizeContent($input['content_json'] ?? null),
            'content_json_en' => $isSystem ? null : $normalizeContent($input['content_json_en'] ?? null),
            'status' => Validator::enum($input['status'] ?? 'draft', self::STATUSES, 'status'),
            'seo_title_uk' => Validator::nullableString($input['seo_title_uk'] ?? '', 220, 'seo_title_uk'),
            'seo_title_en' => Validator::nullableString($input['seo_title_en'] ?? '', 220, 'seo_title_en'),
            'seo_description_uk' => Validator::nullableString($input['seo_description_uk'] ?? '', 500, 'seo_description_uk'),
            'seo_description_en' => Validator::nullableString($input['seo_description_en'] ?? '', 500, 'seo_description_en'),
            'og_image_media_id' => Validator::nullableInt($input['og_image_media_id'] ?? null, 1, 9999999999, 'og_image_media_id'),
            'robots_index' => Validator::boolean($input['robots_index'] ?? true) ? 1 : 0,
            'robots_follow' => Validator::boolean($input['robots_follow'] ?? true) ? 1 : 0,
            'sort_order' => Validator::int($input['sort_order'] ?? 0, 0, 100000, 'sort_order'),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function auditData(array $row): array
    {
        return [
            'slug' => $row['slug'] ?? '',
            'status' => $row['status'] ?? null,
            'title_uk' => $row['title_uk'] ?? null,
            'robots_index' => isset($row['robots_index']) ? (int) $row['robots_index'] : null,
        ];
    }
}
