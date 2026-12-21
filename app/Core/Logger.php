<?php

declare(strict_types=1);

namespace Broken\Core;

final class Logger
{
    /** @param array<string, mixed> $context */
    public static function error(string $event, array $context = []): void
    {
        self::write('ERROR', $event, $context);
    }

    /** @param array<string, mixed> $context */
    public static function info(string $event, array $context = []): void
    {
        self::write('INFO', $event, $context);
    }

    /** @param array<string, mixed> $context */
    private static function write(string $level, string $event, array $context): void
    {
        $context = array_diff_key($context, array_flip(['token', 'access_token', 'client_secret', 'password']));
        $line = sprintf(
            "[%s] %s %s %s\n",
            gmdate('c'),
            $level,
            preg_replace('/[^a-zA-Z0-9._-]/', '', $event),
            json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );
        @file_put_contents(BASE_PATH . '/storage/logs/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}
