<?php

declare(strict_types=1);

use Broken\Core\SeasonalTheme;

require dirname(__DIR__) . '/app/bootstrap.php';

$checks = 0;
$expect = static function (bool $condition, string $message) use (&$checks): void {
    $checks++;
    if (!$condition) { throw new RuntimeException($message); }
};
$kyiv = new DateTimeZone('Europe/Kyiv');
$cases = [
    ['2026-10-19 23:59:59', ''],
    ['2026-10-20 00:00:00', 'halloween'],
    ['2026-10-31 23:59:59', 'halloween'],
    ['2026-11-01 00:00:00', 'halloween'],
    ['2026-11-03 23:59:59', 'halloween'],
    ['2026-11-04 00:00:00', ''],
    ['2026-01-01 00:00:00', ''],
    ['2026-12-31 23:59:59', ''],
    ['2027-10-20 00:00:00', 'halloween'],
    ['2028-11-03 23:59:59', 'halloween'],
];
foreach ($cases as [$date, $expected]) {
    $expect(SeasonalTheme::resolve('auto', new DateTimeImmutable($date, $kyiv)) === $expected, 'Incorrect Kyiv season boundary: ' . $date);
}

foreach ([
    ['2026-10-19T20:59:59Z', ''],
    ['2026-10-19T21:00:00Z', 'halloween'],
    ['2026-11-03T21:59:59Z', 'halloween'],
    ['2026-11-03T22:00:00Z', ''],
] as [$date, $expected]) {
    $expect(SeasonalTheme::resolve('auto', new DateTimeImmutable($date)) === $expected, 'UTC input must follow Kyiv calendar dates: ' . $date);
}

$inside = new DateTimeImmutable('2026-10-31 12:00:00', $kyiv);
$outside = new DateTimeImmutable('2026-07-01 12:00:00', $kyiv);
$expect(SeasonalTheme::resolve('off', $inside) === '', 'Forced off must override the active date window.');
$expect(SeasonalTheme::resolve('halloween', $outside) === 'halloween', 'Forced Halloween must work outside its automatic window.');
$expect(SeasonalTheme::resolve('unrecognized', $inside) === '', 'Unknown configuration must not enable decorations.');
$mutable = new DateTime('2026-10-19T21:00:00Z');
$before = $mutable->format('c');
SeasonalTheme::resolve('auto', $mutable);
$expect($mutable->format('c') === $before, 'Season evaluation must not change a caller’s mutable date.');

$previous = $_ENV['SEASONAL_THEME'] ?? null;
try {
    $_ENV['SEASONAL_THEME'] = 'auto';
    $expect(SeasonalTheme::current($inside) === 'halloween' && SeasonalTheme::current($outside) === '', 'The current() API must use automatic configured dates.');
    $_ENV['SEASONAL_THEME'] = 'off';
    $expect(SeasonalTheme::current($inside) === '', 'The current() API must honor forced off.');
    $_ENV['SEASONAL_THEME'] = 'halloween';
    $expect(SeasonalTheme::current($outside) === 'halloween', 'The current() API must honor forced Halloween.');
} finally {
    if ($previous === null) { unset($_ENV['SEASONAL_THEME']); } else { $_ENV['SEASONAL_THEME'] = $previous; }
}

echo 'PASS: ' . $checks . " seasonal date, timezone and configuration checks.\n";
