<?php

declare(strict_types=1);

namespace Broken\Core;

/**
 * DB-backed media library. Files stay in public/assets/uploads/admin (the
 * directory the legacy media page already reads) while metadata, alt texts
 * and reference checks live in the media table. Extends — not replaces —
 * the existing upload flow (same MIME whitelist, size cap and WebP copy).
 */
final class MediaLibrary
{
    public const UPLOAD_DIR = '/assets/uploads/admin';
    private const MAX_BYTES = 10485760; // 10 MB

    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /**
     * Validates and stores an uploaded image, creates the DB row and the
     * WebP copy. Accepts the standard $_FILES entry; CLI callers (tests) may
     * pass a plain temp path.
     *
     * @param array<string, mixed>|null $file
     * @return array<string, mixed> created media row
     */
    public static function store(?array $file, int $uploadedBy): array
    {
        $error = is_array($file) ? (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
        $size = is_array($file) ? (int) ($file['size'] ?? 0) : 0;
        if ($error !== UPLOAD_ERR_OK || $size < 1 || $size > self::MAX_BYTES || !is_array($file) || !is_string($file['tmp_name'] ?? null)) {
            throw new ValidationException(['image: файл не прийнято (максимум 10 МБ)']);
        }
        // CLI tests pass a plain temp path instead of an is_uploaded_file target.
        $tmpPath = (string) $file['tmp_name'];
        if (PHP_SAPI === 'cli' ? !is_file($tmpPath) : !is_uploaded_file($tmpPath)) {
            throw new ValidationException(['image: файл не прийнято']);
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        if (!isset(self::MIME_EXTENSIONS[$mime]) || @getimagesize($tmpPath) === false) {
            throw new ValidationException(['image: дозволені лише коректні JPG, PNG, WEBP або GIF']);
        }
        [$width, $height] = getimagesize($tmpPath) ?: [null, null];

        $directory = PUBLIC_PATH . self::UPLOAD_DIR;
        if (!is_dir($directory)) {
            @mkdir($directory, 0750, true);
        }
        $filename = date('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.' . self::MIME_EXTENSIONS[$mime];
        $moved = PHP_SAPI === 'cli' ? @rename($tmpPath, $directory . '/' . $filename) : move_uploaded_file($tmpPath, $directory . '/' . $filename);
        if (!$moved) {
            throw new ValidationException(['image: не вдалося зберегти файл']);
        }
        if (in_array($mime, ['image/jpeg', 'image/png'], true) && function_exists('imagewebp')) {
            $source = $mime === 'image/jpeg' ? @imagecreatefromjpeg($directory . '/' . $filename) : @imagecreatefrompng($directory . '/' . $filename);
            if ($source !== false) {
                imagewebp($source, $directory . '/' . $filename . '.webp', 82);
                imagedestroy($source);
            }
        }

        Database::execute(
            'INSERT INTO media (filename, original_filename, mime_type, size, width, height, storage_path, alt_text, title, uploaded_by, created_at)
             VALUES (:filename, :original, :mime, :size, :width, :height, :path, :alt, :title, :uploaded_by, NOW())',
            [
                'filename' => $filename,
                'original' => mb_substr((string) ($file['name'] ?? $filename), 0, 255),
                'mime' => $mime,
                'size' => $size,
                'width' => $width !== null ? (int) $width : null,
                'height' => $height !== null ? (int) $height : null,
                'path' => self::UPLOAD_DIR . '/' . $filename,
                'alt' => '',
                'title' => '',
                'uploaded_by' => $uploadedBy > 0 ? $uploadedBy : null,
            ],
        );
        return self::find((int) Database::lastInsertId()) ?? throw new ValidationException(['image: запис медіа не створено']);
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }
        return Database::one('SELECT * FROM media WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    /**
     * @param array<string, mixed> $criteria
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public static function search(array $criteria = []): array
    {
        $where = [];
        $params = [];
        if (!empty($criteria['q'])) {
            $where[] = '(m.filename LIKE :q OR m.original_filename LIKE :q OR m.alt_text LIKE :q OR m.title LIKE :q)';
            $params['q'] = '%' . $criteria['q'] . '%';
        }
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $limit = max(1, min(100, (int) ($criteria['limit'] ?? 24)));
        $offset = ((max(1, (int) ($criteria['page'] ?? 1)) - 1) * $limit);
        $total = (int) (Database::one('SELECT COUNT(*) AS total FROM media m' . $whereSql, $params)['total'] ?? 0);
        $rows = Database::all('SELECT m.* FROM media m' . $whereSql . ' ORDER BY m.id DESC LIMIT ' . $limit . ' OFFSET ' . $offset, $params);
        return ['rows' => $rows, 'total' => $total];
    }

    /** @return array<string, mixed> updated row */
    public static function updateMeta(int $id, ?string $altText, ?string $title): array
    {
        $existing = self::find($id);
        if ($existing === null) {
            throw new ValidationException(['id: медіа не знайдено']);
        }
        Database::execute(
            'UPDATE media SET alt_text = :alt, title = :title WHERE id = :id',
            ['alt' => mb_substr(trim((string) $altText), 0, 300), 'title' => mb_substr(trim((string) $title), 0, 200), 'id' => $id],
        );
        return self::find($id) ?? $existing;
    }

    /**
     * Deletes a media file after verifying nothing references it.
     *
     * @return list<string> human-readable reference list (throws when not empty)
     */
    public static function references(int $id): array
    {
        $media = self::find($id);
        if ($media === null) {
            throw new ValidationException(['id: медіа не знайдено']);
        }
        $path = (string) $media['storage_path'];
        $like = '%' . $media['filename'] . '%';
        $references = [];

        // Direct media_id references.
        $checks = [
            ['games', 'icon_media_id', 'ігри (іконка)'],
            ['games', 'cover_media_id', 'ігри (обкладинка)'],
            ['game_servers', 'icon_media_id', 'ігрові сервери (іконка)'],
            ['game_servers', 'cover_media_id', 'ігрові сервери (обкладинка)'],
            ['partners', 'logo_media_id', 'партнери (лого)'],
            ['partners', 'cover_media_id', 'партнери (обкладинка)'],
            ['news_categories', 'icon_media_id', 'категорії новин (іконка)'],
            ['news_articles', 'cover_media_id', 'новини (обкладинка)'],
            ['news_articles', 'og_image_media_id', 'новини (OG-зображення)'],
            ['site_pages', 'og_image_media_id', 'сторінки (OG-зображення)'],
        ];
        foreach ($checks as [$table, $column, $label]) {
            $count = (int) (Database::one("SELECT COUNT(*) AS total FROM {$table} WHERE {$column} = :id", ['id' => $id])['total'] ?? 0);
            if ($count > 0) {
                $references[] = $label;
            }
        }

        // Path references inside JSON payloads and block documents.
        $pathChecks = [
            ['product_catalog', 'metadata_json', 'товари'],
            ['news_articles', 'body_uk', 'новини (текст UK)'],
            ['news_articles', 'body_en', 'новини (текст EN)'],
            ['site_pages', 'content_json', 'сторінки (контент UK)'],
            ['site_pages', 'content_json_en', 'сторінки (контент EN)'],
        ];
        foreach ($pathChecks as [$table, $column, $label]) {
            $count = (int) (Database::one("SELECT COUNT(*) AS total FROM {$table} WHERE {$column} LIKE :like", ['like' => $like])['total'] ?? 0);
            if ($count > 0) {
                $references[] = $label;
            }
        }

        return $references;
    }

    public static function delete(int $id): void
    {
        $media = self::find($id);
        if ($media === null) {
            throw new ValidationException(['id: медіа не знайдено']);
        }
        $references = self::references($id);
        if ($references !== []) {
            throw new ValidationException(['Файл використовується: ' . implode('; ', $references)]);
        }
        Database::execute('DELETE FROM media WHERE id = :id', ['id' => $id]);
        $path = PUBLIC_PATH . $media['storage_path'];
        if (is_file($path)) {
            @unlink($path);
        }
        if (is_file($path . '.webp')) {
            @unlink($path . '.webp');
        }
    }
}
