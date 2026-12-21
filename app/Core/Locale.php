<?php

declare(strict_types=1);

namespace Broken\Core;

final class Locale
{
    private static string $current = 'uk';

    /** @return array{0: string, 1: string} */
    public static function extract(string $path): array
    {
        if ($path === '/en' || str_starts_with($path, '/en/')) {
            $clean = substr($path, 3) ?: '/';
            return ['en', $clean];
        }

        return ['uk', $path];
    }

    public static function set(string $locale): void
    {
        self::$current = in_array($locale, ['uk', 'en'], true) ? $locale : 'uk';
    }

    public static function current(): string
    {
        return self::$current;
    }
}
