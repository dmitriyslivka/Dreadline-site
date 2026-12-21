<?php

declare(strict_types=1);

namespace Broken\Core;

final class MinecraftStatus
{
    /** @return array{online: bool, players: int, max: int, latency: int|null, checked_at: string} */
    public static function check(bool $force = false): array
    {
        $cacheFile = BASE_PATH . '/storage/cache/minecraft-status.json';
        if (!$force && is_file($cacheFile) && filemtime($cacheFile) > time() - 45) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $result = ['online' => false, 'players' => 0, 'max' => 0, 'latency' => null, 'checked_at' => gmdate('c')];
        $host = (string) Config::get('minecraft.host', 'mc.krai.network');
        $port = (int) Config::get('minecraft.port', 25565);
        $started = microtime(true);
        $socket = @stream_socket_client("tcp://{$host}:{$port}", $errorCode, $errorMessage, 0.9, STREAM_CLIENT_CONNECT);
        if ($socket === false) {
            self::cache($cacheFile, $result);
            return $result;
        }

        stream_set_timeout($socket, 1);
        $handshake = self::varInt(0) . self::varInt(760) . self::varInt(strlen($host)) . $host . pack('n', $port) . self::varInt(1);
        fwrite($socket, self::varInt(strlen($handshake)) . $handshake . "\x01\x00");

        self::readVarInt($socket);
        self::readVarInt($socket);
        $jsonLength = self::readVarInt($socket);
        $json = $jsonLength > 0 && $jsonLength < 1048576 ? self::readBytes($socket, $jsonLength) : '';
        fclose($socket);

        $payload = json_decode($json, true);
        if (is_array($payload) && isset($payload['players'])) {
            $result['online'] = true;
            $result['players'] = max(0, (int) ($payload['players']['online'] ?? 0));
            $result['max'] = max(0, (int) ($payload['players']['max'] ?? 0));
            $result['latency'] = (int) round((microtime(true) - $started) * 1000);
        }

        self::cache($cacheFile, $result);
        return $result;
    }

    private static function cache(string $file, array $result): void
    {
        @file_put_contents($file, (string) json_encode($result, JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    private static function varInt(int $value): string
    {
        $output = '';
        do {
            $byte = $value & 0x7F;
            $value = ($value >> 7) & (PHP_INT_MAX >> 6);
            if ($value !== 0) {
                $byte |= 0x80;
            }
            $output .= chr($byte);
        } while ($value !== 0);
        return $output;
    }

    /** @param resource $socket */
    private static function readVarInt($socket): int
    {
        $value = 0;
        $position = 0;
        while ($position < 35) {
            $char = fread($socket, 1);
            if ($char === '' || $char === false) {
                return 0;
            }
            $byte = ord($char);
            $value |= ($byte & 0x7F) << $position;
            if (($byte & 0x80) === 0) {
                return $value;
            }
            $position += 7;
        }
        return 0;
    }

    /** @param resource $socket */
    private static function readBytes($socket, int $length): string
    {
        $data = '';
        while (strlen($data) < $length && !feof($socket)) {
            $chunk = fread($socket, $length - strlen($data));
            if ($chunk === false || $chunk === '') {
                break;
            }
            $data .= $chunk;
        }
        return $data;
    }
}
