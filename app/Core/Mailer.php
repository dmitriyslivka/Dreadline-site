<?php

declare(strict_types=1);

namespace Broken\Core;

use RuntimeException;

final class Mailer
{
    public static function configured(): bool
    {
        if (Config::get('mail.transport', 'smtp') === 'file') {
            $host = strtolower((string) parse_url((string) Config::get('app.url', ''), PHP_URL_HOST));
            return in_array(Config::get('app.environment'), ['local', 'testing'], true)
                && in_array($host, ['127.0.0.1', 'localhost', '[::1]', '::1'], true)
                && filter_var(Config::get('mail.from_address', ''), FILTER_VALIDATE_EMAIL) !== false;
        }
        if (Config::get('mail.transport', 'smtp') !== 'smtp') {
            return false;
        }
        return Config::get('mail.host', '') !== ''
            && Config::get('mail.username', '') !== ''
            && Config::get('mail.password', '') !== ''
            && filter_var(Config::get('mail.from_address', ''), FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function send(string $to, string $subject, string $text, string $html): void
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid recipient email address.');
        }
        if (!self::configured()) {
            throw new RuntimeException('Email transport is not configured.');
        }

        if (Config::get('mail.transport', 'smtp') === 'file') {
            // Development messages and verification tokens stay outside public/.
            $directory = BASE_PATH . '/storage/mail';
            if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
                throw new RuntimeException('Local mail storage is unavailable.');
            }
            $path = $directory . '/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(12)) . '.eml';
            if (file_put_contents($path, self::message($to, $subject, $text, $html), LOCK_EX) === false) {
                throw new RuntimeException('Could not save local mail.');
            }
            @chmod($path, 0600);
            return;
        }

        $host = (string) Config::get('mail.host');
        $port = (int) Config::get('mail.port', 587);
        $encryption = strtolower((string) Config::get('mail.encryption', 'tls'));
        $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
                'peer_name' => $host,
            ],
        ]);
        $errorCode = 0;
        $errorMessage = '';
        $socket = @stream_socket_client(
            $transport . $host . ':' . $port,
            $errorCode,
            $errorMessage,
            8,
            STREAM_CLIENT_CONNECT,
            $context,
        );
        if (!is_resource($socket)) {
            throw new RuntimeException('SMTP connection failed: ' . $errorMessage);
        }

        stream_set_timeout($socket, 8);
        try {
            self::expect($socket, [220]);
            self::command($socket, 'EHLO krai.network', [250]);
            if ($encryption === 'tls') {
                self::command($socket, 'STARTTLS', [220]);
                $crypto = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($crypto !== true) {
                    throw new RuntimeException('SMTP STARTTLS negotiation failed.');
                }
                self::command($socket, 'EHLO krai.network', [250]);
            }

            self::command($socket, 'AUTH LOGIN', [334]);
            self::command($socket, base64_encode((string) Config::get('mail.username')), [334]);
            self::command($socket, base64_encode((string) Config::get('mail.password')), [235]);

            $from = self::headerValue((string) Config::get('mail.from_address'));
            self::command($socket, 'MAIL FROM:<' . $from . '>', [250]);
            self::command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
            self::command($socket, 'DATA', [354]);
            self::write($socket, self::message($to, $subject, $text, $html));
            self::write($socket, "\r\n.\r\n");
            self::expect($socket, [250]);
            self::write($socket, "QUIT\r\n");
        } finally {
            fclose($socket);
        }
    }

    private static function message(string $to, string $subject, string $text, string $html): string
    {
        $boundary = '=_krai_' . bin2hex(random_bytes(12));
        $fromName = (string) Config::get('mail.from_name', 'KRAI NETWORK');
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $text = self::dotStuff(self::normalize($text));
        $html = self::dotStuff(self::normalize($html));

        return 'Date: ' . gmdate('D, d M Y H:i:s') . " +0000\r\n"
            . 'From: ' . $encodedFromName . ' <' . self::headerValue((string) Config::get('mail.from_address')) . ">\r\n"
            . 'To: ' . self::headerValue($to) . "\r\n"
            . 'Subject: ' . $encodedSubject . "\r\n"
            . "MIME-Version: 1.0\r\n"
            . 'Content-Type: multipart/alternative; boundary="' . $boundary . "\"\r\n\r\n"
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n\r\n"
            . $text . "\r\n\r\n"
            . '--' . $boundary . "\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n\r\n"
            . $html . "\r\n\r\n"
            . '--' . $boundary . "--\r\n";
    }

    private static function command($socket, string $command, array $codes): void
    {
        self::write($socket, $command . "\r\n");
        self::expect($socket, $codes);
    }

    private static function write($socket, string $value): void
    {
        if (fwrite($socket, $value) === false) {
            throw new RuntimeException('SMTP write failed.');
        }
    }

    private static function expect($socket, array $codes): void
    {
        $code = 0;
        do {
            $line = fgets($socket, 1024);
            if ($line === false) {
                throw new RuntimeException('SMTP response was empty.');
            }
            $code = (int) substr($line, 0, 3);
            $more = isset($line[3]) && $line[3] === '-';
        } while ($more);

        if (!in_array($code, $codes, true)) {
            throw new RuntimeException('SMTP returned response code ' . $code . '.');
        }
    }

    private static function normalize(string $value): string
    {
        return str_replace(["\r\n", "\r", "\n"], "\r\n", $value);
    }

    private static function dotStuff(string $value): string
    {
        return preg_replace('/^\./m', '..', $value) ?? $value;
    }

    private static function headerValue(string $value): string
    {
        return str_replace(["\r", "\n", '<', '>'], '', trim($value));
    }
}
