<?php

declare(strict_types=1);

namespace Broken\Core;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/** Calendar-driven decoration only; this does not announce any game event. */
final class SeasonalTheme
{
    public static function current(?DateTimeInterface $at = null): string
    {
        $settings = require BASE_PATH . '/config/seasonal.php';
        return self::resolve(
            (string) ($settings['mode'] ?? 'auto'),
            $at ?? new DateTimeImmutable('now'),
            (string) ($settings['timezone'] ?? 'Europe/Kyiv'),
        );
    }

    /** Pure decision function: the supplied date is never modified. */
    public static function resolve(string $mode, DateTimeInterface $at, string $timezone = 'Europe/Kyiv'): string
    {
        $mode = strtolower(trim($mode));
        if ($mode === 'halloween') {
            return 'halloween';
        }
        if ($mode !== 'auto') {
            return '';
        }

        $date = DateTimeImmutable::createFromInterface($at)->setTimezone(new DateTimeZone($timezone));
        $monthDay = (int) $date->format('md');
        return $monthDay >= 1020 && $monthDay <= 1103 ? 'halloween' : '';
    }
}
