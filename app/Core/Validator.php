<?php

declare(strict_types=1);

namespace Broken\Core;

/**
 * Small functional validator used by the admin API services. Every helper
 * either returns a normalised value or throws ValidationException, so
 * controllers stay one-liners and error messages are user-facing.
 */
final class Validator
{
    public static function string(mixed $value, int $min = 1, int $max = 255, string $field = 'value'): string
    {
        $string = trim(is_scalar($value) ? (string) $value : '');
        $length = mb_strlen($string);
        if ($length < $min || $length > $max) {
            throw new ValidationException(["{$field}: довжина має бути від {$min} до {$max} символів"]);
        }
        return $string;
    }

    public static function nullableString(mixed $value, int $max, string $field = 'value'): ?string
    {
        $string = trim(is_scalar($value) ? (string) $value : '');
        return $string === '' ? null : self::string($string, 1, $max, $field);
    }

    public static function slug(mixed $value, int $max = 100, string $field = 'slug'): string
    {
        $slug = strtolower(trim(is_scalar($value) ? (string) $value : ''));
        if (!preg_match('/^[a-z0-9][a-z0-9-]{1,' . ($max - 1) . '}$/', $slug)) {
            throw new ValidationException(["{$field}: дозволені латиниця, цифри та дефіс (2-{$max} символів)"]);
        }
        return $slug;
    }

    public static function int(mixed $value, int $min, int $max, string $field = 'value'): int
    {
        $int = is_numeric($value) ? (int) $value : null;
        if ($int === null || $int < $min || $int > $max) {
            throw new ValidationException(["{$field}: має бути цілим числом від {$min} до {$max}"]);
        }
        return $int;
    }

    public static function nullableInt(mixed $value, int $min, int $max, string $field = 'value'): ?int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        return self::int($value, $min, $max, $field);
    }

    public static function float(mixed $value, float $min, float $max, string $field = 'value'): float
    {
        $float = is_numeric($value) ? (float) $value : null;
        if ($float === null || $float < $min || $float > $max) {
            throw new ValidationException(["{$field}: має бути числом від {$min} до {$max}"]);
        }
        return $float;
    }

    public static function nullableFloat(mixed $value, float $min, float $max, string $field = 'value'): ?float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        return self::float($value, $min, $max, $field);
    }

    public static function boolean(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on', 'yes'], true);
    }

    /**
     * @param list<string> $allowed
     */
    public static function enum(mixed $value, array $allowed, string $field = 'value'): string
    {
        $string = trim(is_scalar($value) ? (string) $value : '');
        if (!in_array($string, $allowed, true)) {
            throw new ValidationException(["{$field}: недійсне значення (дозволено: " . implode(', ', $allowed) . ')']);
        }
        return $string;
    }

    public static function nullableEnum(mixed $value, array $allowed, string $field = 'value'): ?string
    {
        $string = trim(is_scalar($value) ? (string) $value : '');
        return $string === '' ? null : self::enum($string, $allowed, $field);
    }

    /**
     * Accepts internal paths (/x/y) and http(s) URLs only.
     */
    public static function url(mixed $value, int $max = 300, string $field = 'url'): ?string
    {
        $url = trim(is_scalar($value) ? (string) $value : '');
        if ($url === '') {
            return null;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_contains($url, "\r") && !str_contains($url, "\n")) {
            return mb_substr($url, 0, $max);
        }
        if (preg_match('~^https?://[^\s]+$~i', $url) !== 1 || mb_strlen($url) > $max) {
            throw new ValidationException(["{$field}: має бути шляхом /… або http(s)-посиланням"]);
        }
        // Block obvious credential/inline schemes in otherwise valid URLs.
        if (preg_match('~^(https?://)(?!/)[^\s]+@~i', $url) === 1) {
            throw new ValidationException(["{$field}: недійсне посилання"]);
        }
        return $url;
    }

    public static function datetime(mixed $value, string $field = 'datetime'): ?string
    {
        $string = trim(is_scalar($value) ? (string) $value : '');
        if ($string === '') {
            return null;
        }
        $timestamp = strtotime($string);
        if ($timestamp === false) {
            throw new ValidationException(["{$field}: недійсна дата"]);
        }
        return date('Y-m-d H:i:s', $timestamp);
    }

    public static function date(mixed $value, string $field = 'date'): ?string
    {
        $string = trim(is_scalar($value) ? (string) $value : '');
        if ($string === '') {
            return null;
        }
        $timestamp = strtotime($string);
        if ($timestamp === false) {
            throw new ValidationException(["{$field}: недійсна дата"]);
        }
        return date('Y-m-d', $timestamp);
    }

    /**
     * @return list<string>
     */
    public static function stringList(mixed $value, int $maxItems, int $maxLen, string $field = 'items'): array
    {
        $items = [];
        foreach (is_array($value) ? $value : [] as $item) {
            $string = trim(is_scalar($item) ? (string) $item : '');
            if ($string !== '') {
                $items[] = mb_substr($string, 0, $maxLen);
            }
            if (count($items) >= $maxItems) {
                break;
            }
        }
        return $items;
    }

    /**
     * @param list<int> $items
     * @return list<int>
     */
    public static function intList(mixed $value, int $min, int $max, int $maxItems, string $field = 'ids'): array
    {
        $items = [];
        foreach (is_array($value) ? $value : [] as $item) {
            if (is_numeric($item)) {
                $int = self::int($item, $min, $max, $field);
                if (!in_array($int, $items, true)) {
                    $items[] = $int;
                }
            }
            if (count($items) >= $maxItems) {
                break;
            }
        }
        return $items;
    }
}
