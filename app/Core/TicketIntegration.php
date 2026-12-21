<?php

declare(strict_types=1);

namespace Broken\Core;

use Throwable;

final class TicketIntegration
{
    public static function enabled(): bool
    {
        return (bool) Config::get('support.integration.enabled', false)
            && self::baseUrl() !== ''
            && self::secret() !== '';
    }

    /** @param array<string, mixed> $payload @return array<string, mixed>|null */
    public static function create(array $payload): ?array
    {
        return self::request('POST', '/tickets', $payload);
    }

    /** @param array<string, mixed> $payload @return array<string, mixed>|null */
    public static function sendMessage(array $payload): ?array
    {
        return self::request('POST', '/tickets/message', $payload);
    }

    /** @return array<string, mixed>|null */
    public static function updateStatus(array $payload): ?array
    {
        return self::request('POST', '/tickets/status', $payload);
    }

    public static function verifyWebhook(Request $request): bool
    {
        $secret = self::secret();
        $timestamp = trim((string) ($_SERVER['HTTP_X_KRAI_TIMESTAMP'] ?? ''));
        $nonce = trim((string) ($_SERVER['HTTP_X_KRAI_NONCE'] ?? ''));
        $signature = trim((string) ($_SERVER['HTTP_X_KRAI_SIGNATURE'] ?? ''));
        if ($secret === '' || !ctype_digit($timestamp) || !preg_match('/^[A-Za-z0-9._:-]{8,128}$/', $nonce) || !preg_match('/^[a-f0-9]{64}$/i', $signature)) {
            return false;
        }
        if (abs(time() - (int) $timestamp) > 300) {
            return false;
        }
        $body = $request->rawBody();
        $expected = hash_hmac('sha256', $timestamp . '.' . $nonce . '.' . $body, $secret);
        return hash_equals($expected, $signature);
    }

    /** @param array<string, mixed> $payload */
    public static function webhook(Request $request, array $payload): Response
    {
        if (!self::verifyWebhook($request)) {
            return Response::json(['ok' => false, 'error' => 'UNAUTHORIZED'], 401);
        }
        $eventId = trim((string) ($payload['event_id'] ?? ''));
        $event = trim((string) ($payload['event'] ?? ''));
        if ($eventId === '' || $event === '') {
            return Response::json(['ok' => false, 'error' => 'INVALID_EVENT'], 422);
        }
        try {
            $inserted = Database::execute(
                'INSERT IGNORE INTO ticket_integration_events (event_id, event_name, payload_json, status, created_at) VALUES (:event_id, :event_name, :payload, :status, NOW())',
                ['event_id' => $eventId, 'event_name' => $event, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'status' => 'received'],
            );
            if ($inserted === 0) {
                return Response::json(['ok' => true, 'duplicate' => true]);
            }
            self::processWebhook($event, $payload);
            Database::execute('UPDATE ticket_integration_events SET status = :status, processed_at = NOW() WHERE event_id = :event_id', ['status' => 'processed', 'event_id' => $eventId]);
            return Response::json(['ok' => true]);
        } catch (Throwable $exception) {
            Logger::error('ticket.integration.webhook', ['event' => $event, 'event_id' => $eventId, 'message' => $exception->getMessage()]);
            try {
                Database::execute('UPDATE ticket_integration_events SET status = :status, error_message = :error WHERE event_id = :event_id', ['status' => 'failed', 'error' => mb_substr($exception->getMessage(), 0, 500), 'event_id' => $eventId]);
            } catch (Throwable) {
            }
            return Response::json(['ok' => false, 'error' => 'EVENT_FAILED'], 500);
        }
    }

    private static function processWebhook(string $event, array $payload): void
    {
        $ticket = is_array($payload['ticket'] ?? null) ? $payload['ticket'] : [];
        $code = trim((string) ($ticket['site_code'] ?? ''));
        $channelId = trim((string) ($ticket['channel_id'] ?? ''));
        $ticketRow = $code !== ''
            ? Database::one('SELECT id, public_code, user_id FROM support_tickets WHERE public_code = :code LIMIT 1', ['code' => $code])
            : null;
        if ($ticketRow === null && $channelId !== '') {
            $ticketRow = Database::one('SELECT id, public_code, user_id FROM support_tickets WHERE discord_channel_id = :channel_id LIMIT 1', ['channel_id' => $channelId]);
        }
        if ($event === 'ticket.created' && $ticketRow === null) {
            $discordId = trim((string) ($ticket['discord_user_id'] ?? ''));
            $user = $discordId !== '' ? Database::one('SELECT id, username FROM users WHERE discord_id = :discord_id LIMIT 1', ['discord_id' => $discordId]) : null;
            if ($user === null) {
                return;
            }
            $newCode = 'DIS-' . strtoupper(bin2hex(random_bytes(4)));
            $subject = mb_substr((string) ($ticket['subject'] ?? 'Звернення з Discord'), 0, 120);
            $initialMessage = is_array($payload['message'] ?? null) ? $payload['message'] : [];
            $message = mb_substr((string) ($initialMessage['body'] ?? $payload['message'] ?? 'Звернення створено в Discord.'), 0, 5000);
            Database::execute(
                'INSERT INTO support_tickets (public_code, user_id, subject, message, status, source, discord_channel_id, created_at, updated_at) VALUES (:code, :user_id, :subject, :message, :status, :source, :channel_id, NOW(), NOW())',
                ['code' => $newCode, 'user_id' => $user['id'], 'subject' => $subject, 'message' => $message, 'status' => self::mapStatus((string) ($ticket['status'] ?? 'OPEN')), 'source' => 'discord', 'channel_id' => $channelId ?: null],
            );
            $ticketRow = ['id' => Database::lastInsertId(), 'public_code' => $newCode, 'user_id' => $user['id']];
            Database::execute('INSERT INTO ticket_messages (ticket_id, user_id, discord_message_id, author_name, body, source, created_at) VALUES (:ticket_id, :user_id, :discord_message_id, :author_name, :body, :source, NOW())', ['ticket_id' => $ticketRow['id'], 'user_id' => $user['id'], 'discord_message_id' => $initialMessage['id'] ?? null, 'author_name' => $initialMessage['author_name'] ?? ($user['username'] ?? 'Гравець'), 'body' => $message, 'source' => 'discord']);
        }
        if ($ticketRow === null) {
            return;
        }
        if ($event === 'ticket.message') {
            $message = is_array($payload['message'] ?? null) ? $payload['message'] : [];
            $discordMessageId = trim((string) ($message['id'] ?? ''));
            if ($discordMessageId === '') {
                return;
            }
            $authorDiscordId = trim((string) ($message['author_discord_id'] ?? ''));
            $author = $authorDiscordId !== '' ? Database::one('SELECT id FROM users WHERE discord_id = :discord_id LIMIT 1', ['discord_id' => $authorDiscordId]) : null;
            Database::execute('INSERT IGNORE INTO ticket_messages (ticket_id, user_id, discord_message_id, author_name, body, source, created_at) VALUES (:ticket_id, :user_id, :discord_message_id, :author_name, :body, :source, :created_at)', [
                'ticket_id' => $ticketRow['id'],
                'user_id' => $author['id'] ?? null,
                'discord_message_id' => $discordMessageId,
                'author_name' => mb_substr((string) ($message['author_name'] ?? 'Discord'), 0, 80),
                'body' => mb_substr((string) ($message['body'] ?? ''), 0, 5000),
                'source' => 'discord',
                'created_at' => self::safeDateTime($message['created_at'] ?? null),
            ]);
        }
        if ($event === 'ticket.updated') {
            $status = self::mapStatus((string) ($ticket['status'] ?? 'OPEN'));
            Database::execute('UPDATE support_tickets SET status = :status, closed_at = CASE WHEN :close_status IN (\'closed\', \'resolved\') THEN COALESCE(closed_at, NOW()) ELSE NULL END, updated_at = NOW() WHERE id = :id', ['status' => $status, 'close_status' => $status, 'id' => $ticketRow['id']]);
        }
        if (isset($ticket['channel_id']) && $ticket['channel_id'] !== '') {
            Database::execute('UPDATE support_tickets SET discord_channel_id = :channel_id, updated_at = NOW() WHERE id = :id', ['channel_id' => $ticket['channel_id'], 'id' => $ticketRow['id']]);
        }
    }

    private static function mapStatus(string $status): string
    {
        return match (strtoupper($status)) {
            'CLOSED', 'DELETED' => 'closed',
            'WAITING_USER' => 'waiting_user',
            'WAITING_STAFF', 'OPEN', 'CLAIMED' => 'in_progress',
            default => 'open',
        };
    }

    private static function safeDateTime(mixed $value): string
    {
        $candidate = is_scalar($value) ? trim((string) $value) : '';
        if ($candidate === '') {
            return date('Y-m-d H:i:s');
        }
        $timestamp = strtotime($candidate);
        return $timestamp === false ? date('Y-m-d H:i:s') : date('Y-m-d H:i:s', $timestamp);
    }

    /** @param array<string, mixed> $payload @return array<string, mixed>|null */
    private static function request(string $method, string $path, array $payload): ?array
    {
        if (!self::enabled() || !function_exists('curl_init')) {
            return null;
        }
        $event = match ($path) {
            '/tickets' => 'ticket.created',
            '/tickets/message' => 'ticket.message',
            '/tickets/status' => 'ticket.updated',
            default => 'ticket.integration',
        };
        $payload['event'] = $event;
        $payload['event_id'] = 'site-' . bin2hex(random_bytes(16));
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($body)) {
            return null;
        }
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $signature = hash_hmac('sha256', $timestamp . '.' . $nonce . '.' . $body, self::secret());
        $curl = curl_init(self::baseUrl() . $path);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'X-Krai-Timestamp: ' . $timestamp, 'X-Krai-Nonce: ' . $nonce, 'X-Krai-Signature: ' . $signature],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => (int) Config::get('support.integration.timeout', 6),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        if (!is_string($response) || $status < 200 || $status >= 300) {
            Logger::error('ticket.integration.request', ['path' => $path, 'status' => $status, 'error' => $error]);
            return null;
        }
        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : null;
    }

    private static function baseUrl(): string
    {
        return rtrim((string) Config::get('support.integration.bot_url', ''), '/');
    }

    private static function secret(): string
    {
        return (string) Config::get('support.integration.secret', '');
    }
}
