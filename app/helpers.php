<?php

declare(strict_types=1);

use Broken\Core\Auth;
use Broken\Core\Config;
use Broken\Core\Locale;
use Broken\Core\Security;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function t(string $key, mixed $default = null): mixed
{
    return Config::get('content.' . Locale::current() . '.' . $key, $default ?? $key);
}

function content(string $key, mixed $default = null): mixed
{
    return Config::get('content.' . $key, $default);
}

function path_url(string $path = '/', ?string $locale = null): string
{
    $path = '/' . ltrim($path, '/');
    $locale ??= Locale::current();
    if ($locale === 'en') {
        $path = $path === '/' ? '/en' : '/en' . $path;
    }
    return $path;
}

function safe_next_path(string $path, string $fallback = '/profile'): string
{
    $path = trim($path);
    if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\') || preg_match('/[\\r\\n]/', $path)) {
        return $fallback;
    }
    return $path;
}

function url(string $path = '/', ?string $locale = null): string
{
    return rtrim((string) Config::get('app.url', 'https://krai.network'), '/') . path_url($path, $locale);
}

function asset(string $path): string
{
    $clean = ltrim($path, '/');
    $file = PUBLIC_PATH . '/' . $clean;
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return '/' . $clean . '?v=' . rawurlencode($version);
}

function webp_uri(string $path): string
{
    $clean = ltrim($path, '/');
    $webp = preg_replace('/\.(png|jpe?g)$/i', '.webp', $clean);
    return is_string($webp) && is_file(PUBLIC_PATH . '/' . $webp) ? $webp : $clean;
}

function webp(string $path): string
{
    return asset(webp_uri($path));
}

function webp_srcset(string $path): string
{
    $base = webp_uri($path);
    $entries = [];
    static $widths = [];
    $actualWidth = static function (string $file) use (&$widths): int {
        if (!array_key_exists($file, $widths)) {
            $dimensions = is_file(PUBLIC_PATH . '/' . $file) ? @getimagesize(PUBLIC_PATH . '/' . $file) : false;
            $widths[$file] = is_array($dimensions) ? (int) $dimensions[0] : 0;
        }
        return $widths[$file];
    };
    foreach ([480, 960] as $width) {
        $variant = preg_replace('/\.webp$/i', '-' . $width . '.webp', $base);
        if (is_string($variant) && is_file(PUBLIC_PATH . '/' . $variant)) {
            $measuredWidth = $actualWidth($variant);
            if ($measuredWidth > 0) { $entries[] = asset($variant) . ' ' . $measuredWidth . 'w'; }
        }
    }
    $baseWidth = $actualWidth($base);
    $entries[] = asset($base) . ($baseWidth > 0 ? ' ' . $baseWidth . 'w' : '');
    return implode(', ', $entries);
}

function icon(string $name, string $class = ''): string
{
    $classes = trim('ui-icon ' . $class);
    return '<img class="' . e($classes) . '" src="' . e(asset('assets/icons/' . $name . '.svg')) . '" width="20" height="20" alt="" aria-hidden="true">';
}

function icon_duotone(string $name, string $class = ''): string
{
    $safeName = preg_replace('/[^a-z0-9-]/', '', strtolower($name)) ?: 'sparkle';
    $classes = trim('ui-icon ui-icon-duotone ' . $class);
    return '<img class="' . e($classes) . '" src="' . e(asset('assets/icons/duotone/' . $safeName . '-duotone.svg')) . '" width="24" height="24" alt="" aria-hidden="true">';
}

function localized(array $item, string $key, ?string $locale = null): string
{
    $locale ??= Locale::current();
    $value = $item[$key . '_' . $locale] ?? $item[$key . '_uk'] ?? $item[$key . '_en'] ?? $item[$key] ?? '';
    return is_scalar($value) ? (string) $value : '';
}

function site_settings(): array
{
    // Per-request cache ($GLOBALS resets on every request; a static would
    // stick in a reused FPM worker and serve stale admin settings).
    if (isset($GLOBALS['__site_settings']) && is_array($GLOBALS['__site_settings'])) {
        return $GLOBALS['__site_settings'];
    }
    $stored = \Broken\Core\AdminStore::json('cms.settings', []);
    $settings = is_array($stored) ? $stored : [];
    $GLOBALS['__site_settings'] = $settings;
    return $settings;
}

function site_setting(string $key, string $default = ''): string
{
    $value = site_settings()[$key] ?? $default;
    return is_scalar($value) ? trim((string) $value) : $default;
}

function discord_invite_url(): string
{
    $fallback = (string) Config::get('discord.invite_url', 'https://dsc.gg/krainw');
    return discord_invite_url_or_fallback(site_setting('discord_invite', ''), $fallback);
}

function discord_invite_url_or_fallback(string $candidate, string $fallback): string
{
    if (!is_discord_invite_url($fallback)) {
        $fallback = 'https://dsc.gg/krainw';
    }

    return is_discord_invite_url($candidate) ? $candidate : $fallback;
}

function is_discord_invite_url(string $url): bool
{
    $parts = parse_url(trim($url));
    if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
        return false;
    }

    $host = strtolower((string) ($parts['host'] ?? ''));
    $path = trim((string) ($parts['path'] ?? ''), '/');
    if ($path === '') {
        return false;
    }

    if (in_array($host, ['discord.com', 'discordapp.com'], true)) {
        return preg_match('~^invite/[a-z0-9-]+$~i', $path) === 1;
    }

    if (in_array($host, ['discord.gg', 'dsc.gg'], true)) {
        return preg_match('~^[a-z0-9-]+$~i', $path) === 1;
    }

    return false;
}

function site_support_email(): string
{
    return site_setting('support_email', 'support@krai.network');
}

function site_maintenance_banner(): array
{
    $settings = site_settings();
    $banner = is_array($settings['maintenance_banner'] ?? null) ? $settings['maintenance_banner'] : [];
    return [
        'enabled' => (bool) ($banner['enabled'] ?? false),
        'text_uk' => trim((string) ($banner['text_uk'] ?? '')),
        'text_en' => trim((string) ($banner['text_en'] ?? '')),
        'link' => trim((string) ($banner['link'] ?? '')),
    ];
}

function site_maintenance_mode_enabled(): bool
{
    return (bool) (site_settings()['maintenance_mode'] ?? false);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Security::csrfToken()) . '">';
}

function csp_nonce(): string
{
    return Security::nonce();
}

/** @return array<string, mixed>|null */
function current_user(): ?array
{
    return Auth::user();
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return is_string($value) ? $value : null;
}

function discord_avatar(?array $user): string
{
    if ($user === null || empty($user['discord_id']) || empty($user['avatar_hash'])) {
        return asset('assets/img/avatar.svg');
    }
    return 'https://cdn.discordapp.com/avatars/' . rawurlencode((string) $user['discord_id']) . '/' . rawurlencode((string) $user['avatar_hash']) . '.webp?size=96';
}
