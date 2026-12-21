<?php

declare(strict_types=1);

namespace Broken\Core;

use RuntimeException;

final class DiscordOAuth
{
    private const API = 'https://discord.com/api/v10';

    public static function configured(): bool
    {
        return Config::get('discord.client_id', '') !== ''
            && Config::get('discord.client_secret', '') !== ''
            && Config::get('discord.redirect_uri', '') !== '';
    }

    public static function authorizationUrl(string $returnPath = '/profile', ?int $linkUserId = null): string
    {
        if (!self::configured()) {
            throw new RuntimeException('Discord OAuth is not configured.');
        }

        $state = bin2hex(random_bytes(24));
        $_SESSION['discord_oauth_state'] = $state;
        $_SESSION['discord_oauth_started'] = time();
        $_SESSION['discord_oauth_return'] = self::safeReturnPath($returnPath);
        if ($linkUserId !== null) {
            $_SESSION['discord_oauth_link_user_id'] = $linkUserId;
        } else {
            unset($_SESSION['discord_oauth_link_user_id']);
        }

        return 'https://discord.com/oauth2/authorize?' . http_build_query([
            'client_id' => Config::get('discord.client_id'),
            'redirect_uri' => Config::get('discord.redirect_uri'),
            'response_type' => 'code',
            'scope' => 'identify',
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public static function consumeReturnPath(): string
    {
        $returnPath = (string) ($_SESSION['discord_oauth_return'] ?? '/profile');
        unset($_SESSION['discord_oauth_return']);
        return self::safeReturnPath($returnPath);
    }

    public static function consumeLinkUserId(): ?int
    {
        $userId = $_SESSION['discord_oauth_link_user_id'] ?? null;
        unset($_SESSION['discord_oauth_link_user_id']);
        return is_numeric($userId) ? (int) $userId : null;
    }

    /** @return array<string, mixed> */
    public static function profile(string $code, string $state): array
    {
        $expected = (string) ($_SESSION['discord_oauth_state'] ?? '');
        $started = (int) ($_SESSION['discord_oauth_started'] ?? 0);
        unset($_SESSION['discord_oauth_state'], $_SESSION['discord_oauth_started']);

        if ($expected === '' || !hash_equals($expected, $state) || $started < time() - 600) {
            throw new RuntimeException('The Discord login session has expired.');
        }

        $token = self::request('/oauth2/token', [
            'client_id' => Config::get('discord.client_id'),
            'client_secret' => Config::get('discord.client_secret'),
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => Config::get('discord.redirect_uri'),
        ], null, true);

        $accessToken = (string) ($token['access_token'] ?? '');
        if ($accessToken === '') {
            throw new RuntimeException('Discord did not return an access token.');
        }

        return self::request('/users/@me', [], $accessToken);
    }

    /** @param array<string, mixed> $fields @return array<string, mixed> */
    private static function request(string $path, array $fields = [], ?string $token = null, bool $form = false): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The cURL PHP extension is required.');
        }

        $url = self::API . $path;
        $curl = curl_init($url);
        $headers = ['Accept: application/json', 'User-Agent: KRAI-NETWORK/1.0'];
        if ($token !== null) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        if ($form) {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($fields, '', '&', PHP_QUERY_RFC3986));
        }

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        $decoded = is_string($body) ? json_decode($body, true) : null;
        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            Logger::error('discord.oauth', ['status' => $status, 'error' => $error]);
            throw new RuntimeException('Discord authorization failed.');
        }

        return $decoded;
    }

    private static function safeReturnPath(string $path): string
    {
        $path = trim($path);
        if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\') || preg_match('/[\\r\\n]/', $path)) {
            return '/profile';
        }
        return $path;
    }
}
