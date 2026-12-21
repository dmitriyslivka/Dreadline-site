<?php

declare(strict_types=1);

namespace Broken\Core;

use RuntimeException;

final class SteamOpenID
{
    private const ENDPOINT = 'https://steamcommunity.com/openid/login';
    private const API = 'https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v0002/';

    public static function configured(): bool
    {
        return (string) Config::get('steam.return_url', '') !== ''
            && (string) Config::get('steam.realm', '') !== ''
            && (string) Config::get('steam.web_api_key', '') !== '';
    }

    public static function authorizationUrl(string $returnPath = '/profile', ?int $linkUserId = null): string
    {
        if (!self::configured()) {
            throw new RuntimeException('Steam login is not configured.');
        }

        $state = bin2hex(random_bytes(24));
        $_SESSION['steam_oauth_state'] = $state;
        $_SESSION['steam_oauth_started'] = time();
        $_SESSION['steam_oauth_return'] = self::safeReturnPath($returnPath);
        if ($linkUserId !== null) {
            $_SESSION['steam_oauth_link_user_id'] = $linkUserId;
        } else {
            unset($_SESSION['steam_oauth_link_user_id']);
        }

        $returnUrl = (string) Config::get('steam.return_url');
        $separator = str_contains($returnUrl, '?') ? '&' : '?';
        $callback = $returnUrl . $separator . 'state=' . rawurlencode($state);

        return self::ENDPOINT . '?' . http_build_query([
            'openid.ns' => 'http://specs.openid.net/auth/2.0',
            'openid.mode' => 'checkid_setup',
            'openid.return_to' => $callback,
            'openid.realm' => (string) Config::get('steam.realm'),
            'openid.identity' => 'http://specs.openid.net/auth/2.0/identifier_select',
            'openid.claimed_id' => 'http://specs.openid.net/auth/2.0/identifier_select',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** @param array<string, mixed> $params @return array<string, mixed> */
    public static function profile(array $params): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The cURL PHP extension is required.');
        }

        $state = self::value($params, 'state');
        $expectedState = (string) ($_SESSION['steam_oauth_state'] ?? '');
        $started = (int) ($_SESSION['steam_oauth_started'] ?? 0);
        unset($_SESSION['steam_oauth_state'], $_SESSION['steam_oauth_started']);
        if ($expectedState === '' || !hash_equals($expectedState, $state) || $started < time() - 600) {
            throw new RuntimeException('The Steam login session has expired.');
        }

        $openId = self::openIdParams($params);
        $returnTo = (string) ($openId['openid.return_to'] ?? '');
        if (!self::validReturnTo($returnTo, $state) || ($openId['openid.mode'] ?? '') !== 'id_res') {
            throw new RuntimeException('Steam returned an invalid authorization response.');
        }

        $verification = $openId;
        $verification['openid.mode'] = 'check_authentication';
        $response = self::request(self::ENDPOINT, $verification, true);
        if (!preg_match('/(?:^|\R)is_valid\s*:\s*true(?:\R|$)/i', $response)) {
            throw new RuntimeException('Steam authorization could not be verified.');
        }

        $claimedId = (string) ($openId['openid.claimed_id'] ?? '');
        if (!preg_match('~/(?:id|profiles)/(\d{17})(?:/|$)~', $claimedId, $matches)) {
            throw new RuntimeException('Steam returned an invalid account identifier.');
        }
        $steamId = $matches[1];
        $summary = self::playerSummary($steamId);

        return [
            'id' => $steamId,
            'username' => trim((string) ($summary['personaname'] ?? '')),
            'avatar' => trim((string) ($summary['avatarfull'] ?? $summary['avatar'] ?? '')),
        ];
    }

    public static function consumeReturnPath(): string
    {
        $returnPath = (string) ($_SESSION['steam_oauth_return'] ?? '/profile');
        unset($_SESSION['steam_oauth_return']);
        return self::safeReturnPath($returnPath);
    }

    public static function consumeLinkUserId(): ?int
    {
        $userId = $_SESSION['steam_oauth_link_user_id'] ?? null;
        unset($_SESSION['steam_oauth_link_user_id']);
        return is_numeric($userId) ? (int) $userId : null;
    }

    /** @param array<string, mixed> $params @return array<string, string> */
    private static function openIdParams(array $params): array
    {
        $result = [];
        foreach ($params as $key => $value) {
            if (!is_scalar($value)) {
                continue;
            }
            $key = (string) $key;
            if (str_starts_with($key, 'openid.')) {
                $result[$key] = (string) $value;
            } elseif (str_starts_with($key, 'openid_')) {
                $result['openid.' . substr($key, 7)] = (string) $value;
            }
        }
        return $result;
    }

    private static function validReturnTo(string $returnTo, string $state): bool
    {
        $expected = (string) Config::get('steam.return_url');
        $actualParts = parse_url($returnTo);
        $expectedParts = parse_url($expected);
        if (!is_array($actualParts) || !is_array($expectedParts)) {
            return false;
        }
        if (($actualParts['scheme'] ?? '') !== ($expectedParts['scheme'] ?? '')
            || ($actualParts['host'] ?? '') !== ($expectedParts['host'] ?? '')
            || ($actualParts['path'] ?? '') !== ($expectedParts['path'] ?? '')) {
            return false;
        }
        parse_str((string) ($actualParts['query'] ?? ''), $query);
        return isset($query['state']) && hash_equals($state, (string) $query['state']);
    }

    /** @return array<string, mixed> */
    private static function playerSummary(string $steamId): array
    {
        $url = (string) Config::get('steam.web_api_key') !== ''
            ? self::API . '?' . http_build_query(['key' => Config::get('steam.web_api_key'), 'steamids' => $steamId, 'format' => 'json'], '', '&', PHP_QUERY_RFC3986)
            : '';
        if ($url === '') {
            return [];
        }
        try {
            $payload = json_decode(self::request($url), true, 512, JSON_THROW_ON_ERROR);
            $players = $payload['response']['players'] ?? [];
            return is_array($players) && isset($players[0]) && is_array($players[0]) ? $players[0] : [];
        } catch (\Throwable $exception) {
            Logger::error('steam.profile', ['message' => $exception->getMessage()]);
            return [];
        }
    }

    private static function request(string $url, array $fields = [], bool $form = false): string
    {
        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('Steam request could not start.');
        }
        if ($form) {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($fields, '', '&', PHP_QUERY_RFC3986));
            curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded', 'Accept: text/plain']);
        } else {
            curl_setopt($curl, CURLOPT_HTTPHEADER, ['Accept: application/json']);
        }
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'KRAI-NETWORK/1.0',
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        if (!is_string($body) || $status < 200 || $status >= 300) {
            Logger::error('steam.request', ['status' => $status, 'error' => $error]);
            throw new RuntimeException('Steam request failed.');
        }
        return $body;
    }

    private static function value(array $params, string $key): string
    {
        $value = $params[$key] ?? '';
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function safeReturnPath(string $path): string
    {
        $path = trim($path);
        if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\') || preg_match('/[\r\n]/', $path)) {
            return '/profile';
        }
        return $path;
    }
}
