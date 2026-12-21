<?php

declare(strict_types=1);

namespace Broken\Services;

use Broken\Core\Database;

/** Shared helpers for the admin services layer. */
final class ServiceHelper
{
    private const TRANSLIT = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'h', 'ґ' => 'g', 'д' => 'd', 'е' => 'e', 'є' => 'ie',
        'ж' => 'zh', 'з' => 'z', 'и' => 'y', 'і' => 'i', 'ї' => 'i', 'й' => 'i', 'к' => 'k', 'л' => 'l',
        'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'kh', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shch', 'ь' => '', 'ю' => 'iu', 'я' => 'ia',
        '’' => '', 'ʼ' => '', "'" => '',
    ];

    /** Ukrainian-aware slug generation for names typed in the admin UI. */
    public static function slugify(string $name): string
    {
        $slug = mb_strtolower(trim($name));
        $slug = strtr($slug, self::TRANSLIT);
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $slug) ?? '');
        $slug = trim($slug, '-');
        return mb_substr($slug, 0, 100);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function decodeJsonColumn(array $row, string $column): array
    {
        $decoded = json_decode((string) ($row[$column] ?? ''), true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, mixed>
     */
    public static function findOrFail(string $table, int $id, string $label): array
    {
        $row = Database::one("SELECT * FROM {$table} WHERE id = :id LIMIT 1", ['id' => $id]);
        if ($row === null) {
            throw new \Broken\Core\ValidationException(["{$label}: запис не знайдено"]);
        }
        return $row;
    }
}
