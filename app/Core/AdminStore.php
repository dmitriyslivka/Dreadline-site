<?php

declare(strict_types=1);

namespace Broken\Core;

final class AdminStore
{
    public static function json(string $key, mixed $default = null): mixed
    {
        try {
            $row = Database::one('SELECT setting_value FROM settings WHERE setting_key = :setting_key LIMIT 1', ['setting_key' => $key]);
            if ($row === null) {
                return $default;
            }
            $value = json_decode((string) ($row['setting_value'] ?? ''), true);
            return $value === null && (string) ($row['setting_value'] ?? '') !== 'null' ? $default : $value;
        } catch (\Throwable $exception) {
            Logger::error('admin.setting_read', ['key' => $key, 'message' => $exception->getMessage()]);
            return $default;
        }
    }

    public static function putJson(string $key, mixed $value): void
    {
        Database::execute(
            'INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (:key, :value, NOW()) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()',
            ['key' => $key, 'value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)],
        );
    }

    public static function totpSecret(): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        try {
            $bytes = random_bytes(20);
        } catch (\Throwable) {
            $bytes = hash('sha256', uniqid('', true), true);
        }
        $buffer = 0;
        $bits = 0;
        foreach (unpack('C*', $bytes) ?: [] as $byte) {
            $buffer = ($buffer << 8) | $byte;
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $secret .= $alphabet[($buffer >> $bits) & 31];
            }
        }
        if ($bits > 0) {
            $secret .= $alphabet[($buffer << (5 - $bits)) & 31];
        }
        return substr($secret, 0, 32);
    }

    public static function verifyTotp(string $secret, string $code, ?int $time = null): bool
    {
        $code = preg_replace('/\D+/', '', $code) ?? '';
        if (strlen($code) !== 6 || $secret === '') {
            return false;
        }
        $key = self::base32Decode($secret);
        if ($key === '') {
            return false;
        }
        $counter = intdiv($time ?? time(), 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            $binaryCounter = pack('N*', 0, $counter + $offset);
            $hash = hash_hmac('sha1', $binaryCounter, $key, true);
            $index = ord($hash[19]) & 0x0f;
            $number = ((ord($hash[$index]) & 0x7f) << 24)
                | ((ord($hash[$index + 1]) & 0xff) << 16)
                | ((ord($hash[$index + 2]) & 0xff) << 8)
                | (ord($hash[$index + 3]) & 0xff);
            if (hash_equals(str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT), $code)) {
                return true;
            }
        }
        return false;
    }

    private static function base32Decode(string $value): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $value = strtoupper(preg_replace('/[^A-Z2-7]/', '', $value) ?? '');
        $buffer = 0;
        $bits = 0;
        $output = '';
        for ($index = 0, $length = strlen($value); $index < $length; $index++) {
            $position = strpos($alphabet, $value[$index]);
            if ($position === false) {
                return '';
            }
            $buffer = ($buffer << 5) | $position;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $output .= chr(($buffer >> $bits) & 0xff);
            }
        }
        return $output;
    }
}
