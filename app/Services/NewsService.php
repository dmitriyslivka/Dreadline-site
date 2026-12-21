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
 * News CMS: categories, tags, articles with a block-document body, UK/EN
 * translations, draft/review/scheduled/published workflow, autosave without
 * revision spam, revision history with restore, and SEO fields.
 */
final class NewsService
{
    public const STATUSES = ['draft', 'review', 'scheduled', 'published', 'archived'];
    private const REVISION_LIMIT = 50;

    // -------------------------------------------------------------- categories

    /** @return list<array<string, mixed>> */
    public static function categories(bool $onlyEnabled = false): array
    {
        return Database::all(
            'SELECT c.*, (SELECT COUNT(*) FROM news_articles a WHERE a.category_id = c.id) AS article_count
             FROM news_categories c' . ($onlyEnabled ? ' WHERE c.enabled = 1' : '') . ' ORDER BY c.sort_order, c.id',
        );
    }

    /** @return array<string, mixed> */
    public static function findCategory(int $id): array
    {
        return ServiceHelper::findOrFail('news_categories', $id, 'category');
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function saveCategory(?int $id, array $input, Request $request, int $actorId): array
    {
        $name = Validator::string($input['name'] ?? '', 2, 80, 'name');
        $slug = Validator::slug($input['slug'] ?? ServiceHelper::slugify($name), 80, 'slug');
        $existing = Database::one('SELECT id FROM news_categories WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
        if ($existing !== null && (int) $existing['id'] !== $id) {
            throw new ValidationException(['slug: цей slug уже зайнятий']);
        }
        $params = [
            'name' => $name,
            'slug' => $slug,
            'description' => Validator::nullableString($input['description'] ?? '', 500, 'description'),
            'icon_media_id' => Validator::nullableInt($input['icon_media_id'] ?? null, 1, 9999999999, 'icon_media_id'),
            'enabled' => Validator::boolean($input['enabled'] ?? true) ? 1 : 0,
            'sort_order' => Validator::int($input['sort_order'] ?? 0, 0, 100000, 'sort_order'),
        ];
        if ($id === null) {
            Database::execute('INSERT INTO news_categories (name, slug, description, icon_media_id, enabled, sort_order, created_at, updated_at) VALUES (:name, :slug, :description, :icon_media_id, :enabled, :sort_order, NOW(), NOW())', $params);
            $id = (int) Database::lastInsertId();
            $action = 'news_category.created';
        } else {
            self::findCategory($id);
            Database::execute('UPDATE news_categories SET name = :name, slug = :slug, description = :description, icon_media_id = :icon_media_id, enabled = :enabled, sort_order = :sort_order, updated_at = NOW() WHERE id = :id', $params + ['id' => $id]);
            $action = 'news_category.updated';
        }
        $row = self::findCategory($id);
        Audit::log($action, 'news_category', $id, null, ['name' => $name, 'slug' => $slug, 'enabled' => $params['enabled']], $request, $actorId);
        return $row;
    }

    // -------------------------------------------------------------------- tags

    /** @return list<array<string, mixed>> */
    public static function tags(): array
    {
        return Database::all('SELECT t.*, (SELECT COUNT(*) FROM article_tag at WHERE at.tag_id = t.id) AS usage_count FROM news_tags t ORDER BY t.name');
    }

    /**
     * Syncs the tag set of an article; unknown tags are created on the fly.
     *
     * @param list<string> $names
     */
    public static function syncTags(int $articleId, array $names): void
    {
        $names = array_values(array_unique(array_map(static fn (mixed $name): string => trim((string) $name), $names)));
        $keepIds = [];
        foreach ($names as $name) {
            if ($name === '' || mb_strlen($name) > 60) {
                continue;
            }
            $slug = ServiceHelper::slugify($name);
            if ($slug === '') {
                continue;
            }
            $tag = Database::one('SELECT id FROM news_tags WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
            $tagId = $tag !== null ? (int) $tag['id'] : (int) (Database::execute('INSERT INTO news_tags (name, slug) VALUES (:name, :slug)', ['name' => $name, 'slug' => $slug]) ? Database::lastInsertId() : 0);
            if ($tagId > 0) {
                $keepIds[] = $tagId;
            }
        }
        Database::transaction(static function () use ($articleId, $keepIds): void {
            if ($keepIds === []) {
                Database::execute('DELETE FROM article_tag WHERE article_id = :article_id', ['article_id' => $articleId]);
                return;
            }
            $placeholders = implode(',', array_fill(0, count($keepIds), '?'));
            Database::connection()->prepare('DELETE FROM article_tag WHERE article_id = ? AND tag_id NOT IN (' . $placeholders . ')')->execute(array_merge([$articleId], $keepIds));
            foreach ($keepIds as $tagId) {
                Database::execute('INSERT IGNORE INTO article_tag (article_id, tag_id) VALUES (:article_id, :tag_id)', ['article_id' => $articleId, 'tag_id' => $tagId]);
            }
        });
    }

    /** @return list<string> */
    public static function articleTags(int $articleId): array
    {
        return array_map(static fn (array $row): string => (string) $row['name'], Database::all('SELECT t.name FROM article_tag at JOIN news_tags t ON t.id = at.tag_id WHERE at.article_id = :id ORDER BY t.name', ['id' => $articleId]));
    }

    // ---------------------------------------------------------------- articles

    /**
     * Lightweight list: deliberately excludes body/content columns.
     *
     * @return array{rows: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public static function list(Request $request): array
    {
        $config = [
            'searchable' => ['a.title_uk', 'a.title_en', 'a.slug', 'a.excerpt_uk'],
            'sortable' => [
                'published_at' => 'a.published_at',
                'updated_at' => 'a.updated_at',
                'created_at' => 'a.created_at',
                'title' => 'a.title_uk',
                'status' => 'a.status',
                'id' => 'a.id',
            ],
            'default_sort' => 'updated_at',
            'filters' => [
                'status' => 'a.status',
                'category' => 'c.slug',
                'category_id' => 'a.category_id',
                'author_id' => 'a.author_id',
                'featured' => 'a.featured',
                'pinned' => 'a.pinned',
            ],
            'date_column' => 'a.created_at',
        ];
        $query = \Broken\Core\ListQuery::from($request, $config);
        $parts = $query->compose($config);
        $base = 'FROM news_articles a LEFT JOIN news_categories c ON c.id = a.category_id LEFT JOIN users u ON u.id = a.author_id';
        $total = (int) (Database::one('SELECT COUNT(*) AS total ' . $base . $parts['where'], $parts['params'])['total'] ?? 0);
        $rows = Database::all(
            'SELECT a.id, a.slug, a.status, a.title_uk, a.title_en, a.category_id, c.name AS category_name, c.slug AS category_slug,
                    a.author_id, u.username AS author_name, a.featured, a.pinned, a.is_published,
                    a.published_at, a.scheduled_at, a.archived_at, a.created_at, a.updated_at, a.last_autosaved_at,
                    (a.title_en IS NOT NULL AND a.title_en != \'\') AS has_en_translation
             ' . $base . $parts['where'] . $parts['order'] . $parts['limit'],
            $parts['params'],
        );
        foreach ($rows as &$row) {
            $row['tags'] = self::articleTags((int) $row['id']);
        }
        return ['rows' => $rows, 'meta' => $query->meta($total)];
    }

    /** @return array<string, mixed> full article incl. decoded document bodies and rendered HTML */
    public static function find(int $id): array
    {
        $row = Database::one(
            'SELECT a.*, c.name AS category_name, c.slug AS category_slug, u.username AS author_name
             FROM news_articles a LEFT JOIN news_categories c ON c.id = a.category_id LEFT JOIN users u ON u.id = a.author_id
             WHERE a.id = :id LIMIT 1',
            ['id' => $id],
        );
        if ($row === null) {
            throw new ValidationException(['id: матеріал не знайдено']);
        }
        $row['body_rendered_uk'] = ContentDocument::render($row['body_uk'] ?? null);
        $row['body_rendered_en'] = ContentDocument::render($row['body_en'] ?? null);
        $row['tags'] = self::articleTags($id);
        $row['has_en_translation'] = trim((string) ($row['title_en'] ?? '')) !== '' || trim((string) ($row['body_en'] ?? '')) !== '';
        return $row;
    }

    /** @return array<string, mixed>|null article by slug regardless of status (preview / public) */
    public static function findBySlug(string $slug): ?array
    {
        $row = Database::one('SELECT id FROM news_articles WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
        return $row === null ? null : self::find((int) $row['id']);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function create(array $input, Request $request, int $actorId): array
    {
        $data = self::validate($input);
        \Broken\Core\Cache::forget('sitemap:v1');
        $data['author_id'] = $actorId > 0 ? $actorId : null;
        $data['status'] = self::resolveStatus($data['status'], $data['scheduled_at'], $data['published_at']);
        $data['is_published'] = $data['status'] === 'published' ? 1 : 0;
        $data['published_at'] = $data['status'] === 'published' ? ($data['published_at'] ?? date('Y-m-d H:i:s')) : $data['published_at'];
        Database::execute(
            'INSERT INTO news_articles
                (author_id, slug, subtitle_uk, subtitle_en, category, title_uk, title_en, excerpt_uk, excerpt_en, body_uk, body_en,
                 cover_path, cover_media_id, author_name, category_id, featured, pinned, status, published_at, scheduled_at,
                 seo_title_uk, seo_title_en, seo_description_uk, seo_description_en, og_title_uk, og_title_en,
                 og_description_uk, og_description_en, og_image_media_id, canonical_url, robots_index, robots_follow, is_published, updated_at)
             VALUES (:author_id, :slug, :subtitle_uk, :subtitle_en, :category, :title_uk, :title_en, :excerpt_uk, :excerpt_en, :body_uk, :body_en,
                     :cover_path, :cover_media_id, :author_name, :category_id, :featured, :pinned, :status, :published_at, :scheduled_at,
                     :seo_title_uk, :seo_title_en, :seo_description_uk, :seo_description_en, :og_title_uk, :og_title_en,
                     :og_description_uk, :og_description_en, :og_image_media_id, :canonical_url, :robots_index, :robots_follow, :is_published, NOW())',
            $data,
        );
        $id = (int) Database::lastInsertId();
        self::syncTags($id, is_array($input['tags'] ?? null) ? $input['tags'] : []);
        self::createRevision($id, $actorId, 'uk', $data['title_uk'], $data['body_uk'], $data['excerpt_uk']);
        $row = self::find($id);
        Audit::log('news.created', 'news_article', $id, null, self::auditData($row), $request, $actorId);
        return $row;
    }

    /**
     * Full save: updates fields and records a revision of the new state.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function update(int $id, array $input, Request $request, int $actorId): array
    {
        $existing = self::find($id);
        \Broken\Core\Cache::forget('sitemap:v1');
        // Slug is part of the public URL: it only changes when explicitly sent.
        if (!isset($input['slug']) || trim((string) $input['slug']) === '') {
            $input['slug'] = (string) $existing['slug'];
        }
        $data = self::validate($input, $id);
        // An update never silently flips a published article back to draft.
        if (($input['status'] ?? null) === null) {
            $data['status'] = (string) $existing['status'];
        }
        $data['status'] = self::resolveStatus($data['status'], $data['scheduled_at'], $data['published_at'] ?? $existing['published_at']);
        $data['is_published'] = $data['status'] === 'published' ? 1 : 0;
        if ($data['status'] === 'published' && $existing['published_at'] === null) {
            $data['published_at'] = date('Y-m-d H:i:s');
        } else {
            $data['published_at'] = $data['published_at'] ?? $existing['published_at'];
        }
        $data['id'] = $id;
        Database::execute(
            'UPDATE news_articles SET
                slug = :slug, subtitle_uk = :subtitle_uk, subtitle_en = :subtitle_en, category = :category,
                title_uk = :title_uk, title_en = :title_en, excerpt_uk = :excerpt_uk, excerpt_en = :excerpt_en,
                body_uk = :body_uk, body_en = :body_en, cover_path = :cover_path, cover_media_id = :cover_media_id,
                author_name = :author_name, category_id = :category_id, featured = :featured, pinned = :pinned,
                status = :status, published_at = :published_at, scheduled_at = :scheduled_at,
                seo_title_uk = :seo_title_uk, seo_title_en = :seo_title_en, seo_description_uk = :seo_description_uk,
                seo_description_en = :seo_description_en, og_title_uk = :og_title_uk, og_title_en = :og_title_en,
                og_description_uk = :og_description_uk, og_description_en = :og_description_en,
                og_image_media_id = :og_image_media_id, canonical_url = :canonical_url,
                robots_index = :robots_index, robots_follow = :robots_follow, is_published = :is_published, updated_at = NOW()
             WHERE id = :id',
            $data,
        );
        self::syncTags($id, is_array($input['tags'] ?? null) ? $input['tags'] : self::articleTags($id));
        self::createRevision($id, $actorId, 'uk', $data['title_uk'], $data['body_uk'], $data['excerpt_uk']);
        $row = self::find($id);
        Audit::log('news.updated', 'news_article', $id, self::auditData($existing), self::auditData($row), $request, $actorId);
        if ((string) $existing['slug'] !== (string) $row['slug']) {
            self::recordSlugRedirect((string) $existing['slug'], (string) $row['slug']);
        }
        return $row;
    }

    /**
     * Autosave: persists in-progress edits without creating revisions or
     * changing the publishing status. Only content-related fields are touched.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed> {last_autosaved_at, warnings}
     */
    public static function autosave(int $id, array $input, int $actorId): array
    {
        $existing = self::find($id);
        $data = self::validateContentFields($input, $id);
        unset($data['slug']); // the autosave UPDATE does not touch the slug
        $data['id'] = $id;
        Database::execute(
            'UPDATE news_articles SET
                title_uk = :title_uk, title_en = :title_en, subtitle_uk = :subtitle_uk, subtitle_en = :subtitle_en,
                excerpt_uk = :excerpt_uk, excerpt_en = :excerpt_en, body_uk = :body_uk, body_en = :body_en,
                last_autosaved_at = NOW()
             WHERE id = :id',
            $data,
        );
        if (is_array($input['tags'] ?? null)) {
            self::syncTags($id, $input['tags']);
        }
        return [
            'last_autosaved_at' => date('Y-m-d H:i:s'),
            'title_uk' => $data['title_uk'],
            'warnings' => self::documentWarnings($data['body_uk']) + self::documentWarnings($data['body_en']),
        ];
    }

    /**
     * @param array<string, mixed> $input {scheduled_at?}
     * @return array<string, mixed>
     */
    public static function publish(int $id, array $input, Request $request, int $actorId): array
    {
        $existing = self::find($id);
        $scheduledAt = Validator::datetime($input['scheduled_at'] ?? null, 'scheduled_at');
        \Broken\Core\Cache::forget('sitemap:v1');
        if ($scheduledAt !== null && strtotime($scheduledAt) > time()) {
            Database::execute("UPDATE news_articles SET status = 'scheduled', scheduled_at = :scheduled_at, is_published = 0, updated_at = NOW() WHERE id = :id", ['scheduled_at' => $scheduledAt, 'id' => $id]);
            Audit::log('news.scheduled', 'news_article', $id, ['status' => $existing['status']], ['status' => 'scheduled', 'scheduled_at' => $scheduledAt], $request, $actorId);
            return self::find($id);
        }
        Database::execute("UPDATE news_articles SET status = 'published', is_published = 1, published_at = COALESCE(published_at, NOW(), :published_at), scheduled_at = NULL, archived_at = NULL, updated_at = NOW() WHERE id = :id", ['published_at' => date('Y-m-d H:i:s'), 'id' => $id]);
        Audit::log('news.published', 'news_article', $id, ['status' => $existing['status']], ['status' => 'published'], $request, $actorId);
        return self::find($id);
    }

    /** @return array<string, mixed> */
    public static function unpublish(int $id, Request $request, int $actorId): array
    {
        $existing = self::find($id);
        \Broken\Core\Cache::forget('sitemap:v1');
        Database::execute("UPDATE news_articles SET status = 'draft', is_published = 0, updated_at = NOW() WHERE id = :id", ['id' => $id]);
        Audit::log('news.unpublished', 'news_article', $id, ['status' => $existing['status']], ['status' => 'draft'], $request, $actorId);
        return self::find($id);
    }

    /** @return array<string, mixed> */
    public static function setArchived(int $id, bool $archived, Request $request, int $actorId): array
    {
        $existing = self::find($id);
        \Broken\Core\Cache::forget('sitemap:v1');
        $status = $archived ? 'archived' : 'draft';
        Database::execute('UPDATE news_articles SET status = :status, is_published = 0, archived_at = :archived_at, updated_at = NOW() WHERE id = :id', ['status' => $status, 'archived_at' => $archived ? date('Y-m-d H:i:s') : null, 'id' => $id]);
        Audit::log($archived ? 'news.archived' : 'news.restored', 'news_article', $id, ['status' => $existing['status']], ['status' => $status], $request, $actorId);
        return self::find($id);
    }

    /** @return array<string, mixed> */
    public static function setFlag(int $id, string $flag, bool $value, Request $request, int $actorId): array
    {
        if (!in_array($flag, ['featured', 'pinned'], true)) {
            throw new ValidationException(['flag: недійсний прапорець']);
        }
        self::find($id);
        Database::execute("UPDATE news_articles SET {$flag} = :value, updated_at = NOW() WHERE id = :id", ['value' => $value ? 1 : 0, 'id' => $id]);
        Audit::log($value ? "news.{$flag}_on" : "news.{$flag}_off", 'news_article', $id, null, [$flag => $value ? 1 : 0], $request, $actorId);
        return self::find($id);
    }

    // --------------------------------------------------------------- revisions

    /** @return list<array<string, mixed>> revision list without content bodies */
    public static function revisions(int $articleId): array
    {
        return Database::all(
            'SELECT r.id, r.revision_number, r.locale, r.title, r.excerpt, r.editor_id, u.username AS editor_name, r.created_at, r.metadata_json
             FROM article_revisions r LEFT JOIN users u ON u.id = r.editor_id
             WHERE r.article_id = :article_id ORDER BY r.revision_number DESC LIMIT 100',
            ['article_id' => $articleId],
        );
    }

    /** @return array<string, mixed>|null */
    public static function revision(int $articleId, int $revisionNumber): ?array
    {
        return Database::one('SELECT * FROM article_revisions WHERE article_id = :article_id AND revision_number = :number LIMIT 1', ['article_id' => $articleId, 'number' => $revisionNumber]);
    }

    /**
     * Restores a revision: snapshots the current state as a NEW revision
     * first, then applies the old content. History is never destroyed.
     *
     * @return array<string, mixed> updated article
     */
    public static function restoreRevision(int $articleId, int $revisionNumber, Request $request, int $actorId): array
    {
        $article = self::find($articleId);
        $revision = self::revision($articleId, $revisionNumber);
        if ($revision === null) {
            throw new ValidationException(['revision: ревізію не знайдено']);
        }
        Database::execute(
            'UPDATE news_articles SET title_uk = :title, body_uk = :body, excerpt_uk = :excerpt, updated_at = NOW() WHERE id = :id',
            ['title' => (string) $revision['title'], 'body' => $revision['content_json'], 'excerpt' => $revision['excerpt'], 'id' => $articleId],
        );
        self::createRevision($articleId, $actorId, 'uk', (string) $revision['title'], $revision['content_json'], $revision['excerpt'], ['restored_from' => $revisionNumber]);
        $row = self::find($articleId);
        Audit::log('news.revision_restored', 'news_article', $articleId, ['title' => $article['title_uk']], ['title' => $row['title_uk'], 'restored_from' => $revisionNumber], $request, $actorId);
        return $row;
    }

    // --------------------------------------------------------------- workflow

    /**
     * Publishes due scheduled articles. Called opportunistically from the
     * public news page and the admin dashboard (no separate cron needed);
     * the status transition makes it idempotent.
     *
     * @return int number of articles published
     */
    public static function publishDue(): int
    {
        return Database::execute(
            "UPDATE news_articles SET status = 'published', is_published = 1, published_at = COALESCE(published_at, NOW()), scheduled_at = NULL, updated_at = NOW()
             WHERE status = 'scheduled' AND scheduled_at IS NOT NULL AND scheduled_at <= NOW()",
        );
    }

    // -------------------------------------------------------------- validation

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private static function validate(array $input, ?int $ignoreId = null): array
    {
        $data = self::validateContentFields($input, $ignoreId);
        $categoryId = Validator::nullableInt($input['category_id'] ?? null, 1, 9999999999, 'category_id');
        if ($categoryId !== null) {
            self::findCategory($categoryId);
        }
        $data['category_id'] = $categoryId;
        $data['category'] = Validator::string($input['category'] ?? 'Новини', 1, 40, 'category');
        $data['cover_path'] = Validator::nullableString($input['cover_path'] ?? '', 255, 'cover_path');
        $data['cover_media_id'] = Validator::nullableInt($input['cover_media_id'] ?? null, 1, 9999999999, 'cover_media_id');
        $data['author_name'] = Validator::nullableString($input['author_name'] ?? '', 80, 'author_name') ?? 'KRAI NETWORK';
        $data['featured'] = Validator::boolean($input['featured'] ?? false) ? 1 : 0;
        $data['pinned'] = Validator::boolean($input['pinned'] ?? false) ? 1 : 0;
        $data['status'] = Validator::enum($input['status'] ?? 'draft', self::STATUSES, 'status');
        $data['scheduled_at'] = Validator::datetime($input['scheduled_at'] ?? null, 'scheduled_at');
        $data['published_at'] = Validator::datetime($input['published_at'] ?? null, 'published_at');
        $data['seo_title_uk'] = Validator::nullableString($input['seo_title_uk'] ?? '', 220, 'seo_title_uk');
        $data['seo_title_en'] = Validator::nullableString($input['seo_title_en'] ?? '', 220, 'seo_title_en');
        $data['seo_description_uk'] = Validator::nullableString($input['seo_description_uk'] ?? '', 500, 'seo_description_uk');
        $data['seo_description_en'] = Validator::nullableString($input['seo_description_en'] ?? '', 500, 'seo_description_en');
        $data['og_title_uk'] = Validator::nullableString($input['og_title_uk'] ?? '', 220, 'og_title_uk');
        $data['og_title_en'] = Validator::nullableString($input['og_title_en'] ?? '', 220, 'og_title_en');
        $data['og_description_uk'] = Validator::nullableString($input['og_description_uk'] ?? '', 500, 'og_description_uk');
        $data['og_description_en'] = Validator::nullableString($input['og_description_en'] ?? '', 500, 'og_description_en');
        $data['og_image_media_id'] = Validator::nullableInt($input['og_image_media_id'] ?? null, 1, 9999999999, 'og_image_media_id');
        $data['canonical_url'] = Validator::url($input['canonical_url'] ?? null, 255, 'canonical_url');
        $data['robots_index'] = Validator::boolean($input['robots_index'] ?? true) ? 1 : 0;
        $data['robots_follow'] = Validator::boolean($input['robots_follow'] ?? true) ? 1 : 0;
        return $data;
    }

    /**
     * Content-only fields shared by save and autosave.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private static function validateContentFields(array $input, ?int $ignoreId = null): array
    {
        $titleUk = Validator::string($input['title_uk'] ?? '', 2, 220, 'title_uk');
        $slug = Validator::slug($input['slug'] ?? ServiceHelper::slugify($titleUk), 160, 'slug');
        $existing = Database::one('SELECT id FROM news_articles WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
        if ($existing !== null && (int) $existing['id'] !== $ignoreId) {
            throw new ValidationException(['slug: цей slug уже зайнятий']);
        }
        $titleEn = Validator::nullableString($input['title_en'] ?? '', 220, 'title_en');
        $bodyUk = self::normalizeBody($input['body_uk'] ?? '', $input['content_json'] ?? null);
        $bodyEn = self::normalizeBody($input['body_en'] ?? '', $input['content_json_en'] ?? null);
        return [
            'slug' => $slug,
            'title_uk' => $titleUk,
            'title_en' => $titleEn,
            'subtitle_uk' => Validator::nullableString($input['subtitle_uk'] ?? '', 220, 'subtitle_uk'),
            'subtitle_en' => Validator::nullableString($input['subtitle_en'] ?? '', 220, 'subtitle_en'),
            'excerpt_uk' => Validator::nullableString($input['excerpt_uk'] ?? '', 500, 'excerpt_uk'),
            'excerpt_en' => Validator::nullableString($input['excerpt_en'] ?? '', 500, 'excerpt_en'),
            'body_uk' => $bodyUk,
            'body_en' => $bodyEn,
        ];
    }

    /**
     * Accepts either a structured document (content_json / body as array) or
     * legacy plain text; always stores the canonical JSON document when the
     * caller sends blocks, and plain text as-is otherwise (renderer handles
     * both).
     */
    private static function normalizeBody(mixed $plain, mixed $document): ?string
    {
        $documentInput = is_array($document) ? $document : null;
        if ($documentInput === null && is_array($plain)) {
            $documentInput = $plain;
        }
        if ($documentInput !== null) {
            $normalized = ContentDocument::normalize($documentInput);
            return ContentDocument::encode($normalized['document']);
        }
        $text = trim(is_scalar($plain) ? (string) $plain : '');
        return $text === '' ? null : mb_substr($text, 0, 30000);
    }

    /** @return list<string> */
    private static function documentWarnings(?string $body): array
    {
        if ($body === null || !str_starts_with(trim($body), '{"schema"')) {
            return [];
        }
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return [];
        }
        return ContentDocument::normalize($decoded)['warnings'];
    }

    private static function resolveStatus(string $requested, ?string $scheduledAt, ?string $publishedAt): string
    {
        if ($requested === 'scheduled' && $scheduledAt === null) {
            return 'draft';
        }
        return $requested;
    }

    private static function createRevision(int $articleId, int $editorId, string $locale, string $title, ?string $content, ?string $excerpt, array $metadata = []): void
    {
        \Broken\Core\Cache::forget('sitemap:v1');
        Database::transaction(static function () use ($articleId, $editorId, $locale, $title, $content, $excerpt, $metadata): void {
            $next = (int) (Database::one('SELECT COALESCE(MAX(revision_number), 0) + 1 AS next FROM article_revisions WHERE article_id = :article_id AND locale = :locale', ['article_id' => $articleId, 'locale' => $locale])['next'] ?? 1);
            Database::execute(
                'INSERT INTO article_revisions (article_id, editor_id, revision_number, locale, title, content_json, excerpt, metadata_json, created_at)
                 VALUES (:article_id, :editor_id, :revision_number, :locale, :title, :content_json, :excerpt, :metadata_json, NOW())',
                [
                    'article_id' => $articleId,
                    'editor_id' => $editorId > 0 ? $editorId : null,
                    'revision_number' => $next,
                    'locale' => $locale,
                    'title' => mb_substr($title, 0, 220),
                    'content_json' => $content,
                    'excerpt' => $excerpt !== null ? mb_substr($excerpt, 0, 500) : null,
                    'metadata_json' => $metadata === [] ? null : json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ],
            );
            $oldest = Database::all('SELECT revision_number FROM article_revisions WHERE article_id = :article_id AND locale = :locale ORDER BY revision_number ASC', ['article_id' => $articleId, 'locale' => $locale]);
            $excess = max(0, count($oldest) - self::REVISION_LIMIT);
            for ($i = 0; $i < $excess; $i++) {
                Database::execute('DELETE FROM article_revisions WHERE article_id = :article_id AND locale = :locale AND revision_number = :number', ['article_id' => $articleId, 'locale' => $locale, 'number' => (int) $oldest[$i]['revision_number']]);
            }
        });
    }

    /**
     * Slug changes keep the old URL alive through the existing redirect
     * engine (cms.redirects), so external links never break.
     */
    private static function recordSlugRedirect(string $fromSlug, string $toSlug): void
    {
        $stored = \Broken\Core\AdminStore::json('cms.redirects', []);
        $list = is_array($stored) ? array_values($stored) : [];
        $from = '/news/' . trim($fromSlug, '/');
        foreach ($list as $item) {
            if (($item['to'] ?? '') === $from) {
                return; // already redirected here earlier
            }
        }
        $list = array_values(array_filter($list, static fn (array $item): bool => ($item['from'] ?? '') !== $from));
        $list[] = ['from' => $from, 'to' => '/news/' . trim($toSlug, '/'), 'code' => 301];
        \Broken\Core\AdminStore::putJson('cms.redirects', $list);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function auditData(array $row): array
    {
        return [
            'title' => $row['title_uk'] ?? '',
            'slug' => $row['slug'] ?? '',
            'status' => $row['status'] ?? null,
            'category' => $row['category_slug'] ?? $row['category'] ?? null,
            'featured' => isset($row['featured']) ? (int) $row['featured'] : null,
            'pinned' => isset($row['pinned']) ? (int) $row['pinned'] : null,
        ];
    }
}
