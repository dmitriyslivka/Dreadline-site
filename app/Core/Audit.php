<?php

declare(strict_types=1);

namespace Broken\Core;

/**
 * Structured audit trail. Wraps the existing audit_logs table and enriches
 * writes with entity coordinates and before/after data. Never throws: a
 * failed audit write is logged to the app log and the action proceeds.
 */
final class Audit
{
    /**
     * @param array<string, mixed>|null $previousData
     * @param array<string, mixed>|null $newData
     */
    public static function log(
        string $action,
        string $entityType = '',
        int|string|null $entityId = null,
        ?array $previousData = null,
        ?array $newData = null,
        ?Request $request = null,
        ?int $actorId = null,
        string $ipAddress = '',
    ): void {
        $context = [];
        if ($entityType !== '') {
            $context['entity_type'] = $entityType;
            $context['entity_id'] = $entityId;
        }
        if ($previousData !== null) {
            $context['previous_data'] = self::shrink($previousData);
        }
        if ($newData !== null) {
            $context['new_data'] = self::shrink($newData);
        }
        $userId = $actorId ?? (int) (Auth::user()['id'] ?? 0);
        try {
            Database::execute(
                'INSERT INTO audit_logs (user_id, event, context_json, ip_address, entity_type, entity_id, created_at)
                 VALUES (:user_id, :event, :context_json, :ip_address, :entity_type, :entity_id, NOW())',
                [
                    'user_id' => $userId > 0 ? $userId : null,
                    'event' => mb_substr($action, 0, 100),
                    'context_json' => json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
                    'ip_address' => $ipAddress !== '' ? $ipAddress : ($request?->ip() ?? ''),
                    'entity_type' => $entityType !== '' ? mb_substr($entityType, 0, 64) : null,
                    'entity_id' => $entityId !== null && $entityId !== '' ? (int) $entityId : null,
                ],
            );
        } catch (\Throwable $exception) {
            Logger::error('audit.write', ['message' => $exception->getMessage(), 'action' => $action]);
        }
    }

    /**
     * Keeps audit rows small: long text/blob fields are truncated so the
     * before/after diff stays readable without bloating the table.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function shrink(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            if (is_string($value) && mb_strlen($value) > 500) {
                $result[$key] = mb_substr($value, 0, 500) . '…[' . mb_strlen($value) . ' chars]';
            } elseif (is_array($value)) {
                $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if (is_string($encoded) && mb_strlen($encoded) > 500) {
                    $result[$key] = mb_substr($encoded, 0, 500) . '…[truncated]';
                } else {
                    $result[$key] = $value;
                }
            } else {
                $result[$key] = $value;
            }
        }
        return $result;
    }
}
