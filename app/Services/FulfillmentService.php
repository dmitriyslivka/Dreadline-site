<?php

declare(strict_types=1);

namespace Broken\Services;

use Broken\Core\Audit;
use Broken\Core\Database;
use Broken\Core\Request;
use Broken\Core\ValidationException;

/**
 * Fulfillment pipeline: payment and delivery are separate states. Each order
 * item can be fulfilled once — a success attempt is required before any
 * entitlement is granted, retries append failed attempts, and repeated calls
 * never issue the reward twice.
 */
final class FulfillmentService
{
    /**
     * Manually fulfils every pending item of an order (staff confirmation).
     *
     * @return array<string, mixed> updated order
     */
    public static function fulfillOrder(int $orderId, Request $request, int $actorId): array
    {
        $order = Database::one('SELECT * FROM orders WHERE id = :id LIMIT 1', ['id' => $orderId]);
        if ($order === null) {
            throw new ValidationException(['id: замовлення не знайдено']);
        }
        if ((string) $order['payment_status'] !== 'paid') {
            throw new ValidationException(['order: спочатку має бути підтверджена оплата']);
        }

        $items = Database::all('SELECT * FROM order_items WHERE order_id = :id FOR UPDATE', ['id' => $orderId]);
        foreach ($items as $item) {
            self::fulfillItem((int) $item['id'], $request, $actorId);
        }
        self::refreshOrderState($orderId);
        Audit::log('order.fulfilled', 'order', $orderId, null, ['items' => count($items)], $request, $actorId);
        return OrderService::find($orderId);
    }

    /**
     * Called automatically after a paid webhook for items whose fulfillment
     * needs no manual action (entitlements). Command/manual items wait for
     * explicit staff confirmation through fulfillOrder().
     */
    public static function autoFulfill(int $orderId, Request $request): void
    {
        $items = Database::all(
            "SELECT oi.* FROM order_items oi WHERE oi.order_id = :id AND JSON_UNQUOTE(JSON_EXTRACT(oi.product_snapshot, '$.fulfillment_type')) = 'entitlement'",
            ['id' => $orderId],
        );
        foreach ($items as $item) {
            self::fulfillItem((int) $item['id'], $request, 0);
        }
        if ($items !== []) {
            self::refreshOrderState($orderId);
        }
    }

    /**
     * Idempotent per-item fulfillment guarded by a row lock and a success
     * attempt check.
     */
    private static function fulfillItem(int $itemId, Request $request, int $actorId): void
    {
        Database::transaction(static function () use ($itemId, $request, $actorId): void {
            $item = Database::one('SELECT oi.*, o.user_id FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.id = :id FOR UPDATE', ['id' => $itemId]);
            if ($item === null) {
                return;
            }
            $success = Database::one("SELECT id FROM fulfillment_attempts WHERE order_item_id = :id AND status = 'success' LIMIT 1", ['id' => $itemId]);
            if ($success !== null) {
                return; // already delivered — never issue twice
            }
            $attempt = (int) (Database::one('SELECT COALESCE(MAX(attempt), 0) + 1 AS next FROM fulfillment_attempts WHERE order_item_id = :id', ['id' => $itemId])['next'] ?? 1);
            $snapshot = json_decode((string) $item['product_snapshot'], true);
            $type = (string) ($snapshot['fulfillment_type'] ?? 'manual');

            try {
                if ($type === 'entitlement') {
                    $serverSlug = null;
                    if (!empty($snapshot['server_slug'])) {
                        $serverSlug = (string) $snapshot['server_slug'];
                    }
                    Database::execute(
                        'INSERT INTO entitlements (user_id, order_id, product_key, server_slug, status, starts_at, created_at, updated_at)
                         VALUES (:user_id, :order_id, :product_key, :server_slug, \'active\', NOW(), NOW(), NOW())',
                        ['user_id' => (int) $item['user_id'], 'order_id' => (int) $item['order_id'], 'product_key' => (string) $item['product_key'], 'server_slug' => $serverSlug],
                    );
                }
                // 'manual' and 'command' types are confirmed by staff through
                // fulfillOrder(); command payloads for a future game bridge
                // stay available on the item snapshot.
                Database::execute(
                    "INSERT INTO fulfillment_attempts (order_item_id, status, attempt, error, executed_at, created_at) VALUES (:item_id, 'success', :attempt, NULL, NOW(), NOW())",
                    ['item_id' => $itemId, 'attempt' => $attempt],
                );
                Audit::log('fulfillment.item_success', 'order_item', $itemId, null, ['type' => $type, 'attempt' => $attempt], $request, $actorId);
            } catch (\Throwable $exception) {
                Database::execute(
                    "INSERT INTO fulfillment_attempts (order_item_id, status, attempt, error, created_at) VALUES (:item_id, 'failed', :attempt, :error, NOW())",
                    ['item_id' => $itemId, 'attempt' => $attempt, 'error' => mb_substr($exception->getMessage(), 0, 500)],
                );
                Audit::log('fulfillment.item_failed', 'order_item', $itemId, null, ['type' => $type, 'attempt' => $attempt, 'error' => $exception->getMessage()], $request, $actorId);
                throw $exception;
            }
        });
    }

    /** Recomputes order fulfillment status from item attempt states. */
    private static function refreshOrderState(int $orderId): void
    {
        $row = Database::one(
            "SELECT
                COUNT(*) AS items,
                SUM(CASE WHEN EXISTS (SELECT 1 FROM fulfillment_attempts fa WHERE fa.order_item_id = oi.id AND fa.status = 'success') THEN 1 ELSE 0 END) AS done
             FROM order_items oi WHERE oi.order_id = :id",
            ['id' => $orderId],
        );
        $items = (int) ($row['items'] ?? 0);
        $done = (int) ($row['done'] ?? 0);
        $status = match (true) {
            $items === 0 => 'none',
            $done === 0 => 'pending',
            $done < $items => 'partial',
            default => 'fulfilled',
        };
        if ($status === 'fulfilled') {
            Database::execute("UPDATE orders SET fulfillment_status = 'fulfilled', fulfilled_at = NOW(), updated_at = NOW() WHERE id = :id", ['id' => $orderId]);
        } else {
            Database::execute('UPDATE orders SET fulfillment_status = :status, updated_at = NOW() WHERE id = :id', ['status' => $status, 'id' => $orderId]);
        }
    }
}
