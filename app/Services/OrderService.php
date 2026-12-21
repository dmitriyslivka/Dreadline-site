<?php

declare(strict_types=1);

namespace Broken\Services;

use Broken\Core\Audit;
use Broken\Core\Database;
use Broken\Core\PromoCode;
use Broken\Core\Request;
use Broken\Core\ValidationException;
use Broken\Core\Validator;

/**
 * Full order cycle: checkout creates an order with item snapshots, payments
 * arrive through PaymentService (or manual marking), fulfillment is executed
 * idempotently by FulfillmentService. Legacy single-item columns on orders
 * stay in sync so the profile page and legacy admin keep working.
 */
final class OrderService
{
    public const STATUSES = ['pending', 'pending_ticket', 'paid', 'fulfilled', 'cancelled', 'refunded'];
    public const PAYMENT_STATUSES = ['unpaid', 'paid', 'refunded'];
    public const FULFILLMENT_STATUSES = ['none', 'pending', 'partial', 'fulfilled', 'failed'];

    // ----------------------------------------------------------------- create

    /**
     * Creates an order from the public checkout. Prices always come from the
     * product catalog — never from client input.
     *
     * @param list<array{key: string, quantity: int}> $items
     * @return array<string, mixed> order row with items
     */
    public static function createFromCheckout(int $userId, array $items, ?string $promoCode, Request $request): array
    {
        if ($items === []) {
            throw new ValidationException(['items: кошик порожній']);
        }
        if (count($items) > 20) {
            throw new ValidationException(['items: занадто багато позицій (максимум 20)']);
        }
        $code = 'KRAI-ORD-' . strtoupper(bin2hex(random_bytes(4)));

        return Database::transaction(static function () use ($userId, $items, $promoCode, $code, $request): array {
            $prepared = [];
            $subtotal = 0.0;
            foreach ($items as $item) {
                $key = strtolower(trim(is_scalar($item['key'] ?? null) ? (string) $item['key'] : ''));
                $quantity = Validator::int($item['quantity'] ?? 1, 1, 99, 'quantity');
                if ($key === '') {
                    throw new ValidationException(['items: порожній ключ товару']);
                }
                $product = Database::one('SELECT * FROM product_catalog WHERE product_key = :key LIMIT 1', ['key' => $key]);
                if ($product === null || (int) $product['is_active'] !== 1) {
                    throw new ValidationException(["items: товар «{$key}» недоступний"]);
                }
                if ((string) $product['availability'] === 'unavailable') {
                    throw new ValidationException(["items: товар «{$key}» недоступний для покупки"]);
                }
                if ($product['purchase_limit'] !== null) {
                    $bought = (int) (Database::one(
                        'SELECT COALESCE(SUM(oi.quantity), 0) AS total FROM order_items oi JOIN orders o ON o.id = oi.order_id
                         WHERE oi.product_id = :product_id AND o.user_id = :user_id AND o.status NOT IN (\'cancelled\', \'refunded\')',
                        ['product_id' => (int) $product['id'], 'user_id' => $userId],
                    )['total'] ?? 0);
                    if ($bought + $quantity > (int) $product['purchase_limit']) {
                        throw new ValidationException(["items: ліміт покупок товару «{$key}» ({$product['purchase_limit']})"]);
                    }
                }
                $unitPrice = (float) $product['price'];
                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;
                $prepared[] = ['product' => $product, 'quantity' => $quantity, 'unit_price' => $unitPrice, 'total' => $lineTotal];
            }

            $discount = 0.0;
            $appliedPromo = null;
            if ($promoCode !== null && trim($promoCode) !== '') {
                $result = PromoCode::validate(strtoupper(trim($promoCode)), $subtotal);
                if (empty($result['ok'])) {
                    throw new ValidationException(['promo_code: ' . (string) ($result['message'] ?? 'промокод недійсний')]);
                }
                $appliedPromo = strtoupper(trim($promoCode));
                $discount = round((float) ($result['discount'] ?? 0), 2);
                Database::execute('UPDATE promo_codes SET used_count = used_count + 1 WHERE code = :code', ['code' => $appliedPromo]);
            }
            $total = max(0.0, round($subtotal - $discount, 2));

            $paymentsEnabled = (bool) (\Broken\Core\AdminStore::json('cms.settings', [])['payments_enabled'] ?? false);
            $status = $paymentsEnabled ? 'pending' : 'pending_ticket';
            $currency = (string) ($prepared[0]['product']['currency'] ?? 'UAH');

            Database::execute(
                'INSERT INTO orders (public_code, user_id, product_key, product_name, amount, currency, status, subtotal, discount, total, promo_code, payment_status, fulfillment_status, created_at, updated_at)
                 VALUES (:code, :user_id, :product_key, :product_name, :amount, :currency, :status, :subtotal, :discount, :total, :promo, \'unpaid\', \'none\', NOW(), NOW())',
                [
                    'code' => $code,
                    'user_id' => $userId,
                    'product_key' => (string) $prepared[0]['product']['product_key'],
                    'product_name' => (string) $prepared[0]['product']['name'],
                    'amount' => $total,
                    'currency' => $currency,
                    'status' => $status,
                    'subtotal' => round($subtotal, 2),
                    'discount' => $discount,
                    'total' => $total,
                    'promo' => $appliedPromo,
                ],
            );
            $orderId = (int) Database::lastInsertId();

            foreach ($prepared as $entry) {
                $product = $entry['product'];
                // Snapshot freezes name/price/features at purchase time.
                $snapshot = [
                    'product_key' => (string) $product['product_key'],
                    'name' => (string) $product['name'],
                    'game' => (string) $product['game'],
                    'product_type' => (string) $product['product_type'],
                    'price' => (float) $product['price'],
                    'currency' => (string) $product['currency'],
                    'metadata' => ServiceHelper::decodeJsonColumn($product, 'metadata_json'),
                    'fulfillment_type' => (string) $product['fulfillment_type'],
                    'fulfillment_payload' => $product['fulfillment_payload'] !== null ? json_decode((string) $product['fulfillment_payload'], true) : null,
                ];
                Database::execute(
                    'INSERT INTO order_items (order_id, product_id, product_key, product_snapshot, quantity, unit_price, total, created_at)
                     VALUES (:order_id, :product_id, :product_key, :snapshot, :quantity, :unit_price, :total, NOW())',
                    [
                        'order_id' => $orderId,
                        'product_id' => (int) $product['id'],
                        'product_key' => (string) $product['product_key'],
                        'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                        'quantity' => $entry['quantity'],
                        'unit_price' => $entry['unit_price'],
                        'total' => $entry['total'],
                    ],
                );
            }

            Audit::log('order.created', 'order', $orderId, null, ['code' => $code, 'total' => $total, 'items' => count($prepared), 'promo' => $appliedPromo], $request, $userId);
            return self::find($orderId);
        });
    }

    // ------------------------------------------------------------------- read

    /**
     * @return array{rows: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public static function list(Request $request): array
    {
        $config = [
            'searchable' => ['o.public_code', 'o.product_name', 'u.username', 'u.email'],
            'sortable' => ['created_at' => 'o.created_at', 'updated_at' => 'o.updated_at', 'total' => 'o.total', 'id' => 'o.id'],
            'default_sort' => 'created_at',
            'filters' => [
                'status' => 'o.status',
                'payment_status' => 'o.payment_status',
                'fulfillment_status' => 'o.fulfillment_status',
                'user_id' => 'o.user_id',
            ],
            'date_column' => 'o.created_at',
        ];
        $query = \Broken\Core\ListQuery::from($request, $config);
        $parts = $query->compose($config);
        $base = 'FROM orders o LEFT JOIN users u ON u.id = o.user_id';
        $total = (int) (Database::one('SELECT COUNT(*) AS total ' . $base . $parts['where'], $parts['params'])['total'] ?? 0);
        $rows = Database::all(
            'SELECT o.id, o.public_code, o.user_id, u.username, o.product_name, o.amount, o.currency, o.subtotal, o.discount, o.total,
                    o.promo_code, o.status, o.payment_status, o.fulfillment_status, o.paid_at, o.fulfilled_at, o.cancelled_at, o.created_at, o.updated_at
             ' . $base . $parts['where'] . $parts['order'] . $parts['limit'],
            $parts['params'],
        );
        return ['rows' => $rows, 'meta' => $query->meta($total)];
    }

    /** @return array<string, mixed> order with items and payments */
    public static function find(int $id): array
    {
        $order = ServiceHelper::findOrFail('orders', $id, 'order');
        $order['items'] = Database::all(
            'SELECT oi.*, fa.status AS fulfillment_status_item, fa.attempt, fa.error AS fulfillment_error, fa.executed_at
             FROM order_items oi LEFT JOIN fulfillment_attempts fa ON fa.order_item_id = oi.id AND fa.status = \'success\'
             WHERE oi.order_id = :id ORDER BY oi.id',
            ['id' => $id],
        );
        foreach ($order['items'] as &$item) {
            $item['product_snapshot'] = ServiceHelper::decodeJsonColumn($item, 'product_snapshot');
        }
        $order['payments'] = Database::all('SELECT id, provider, provider_transaction_id, amount, currency, status, created_at, updated_at FROM payments WHERE order_id = :id ORDER BY id DESC', ['id' => $id]);
        return $order;
    }

    /** @return array<string, mixed> */
    public static function findByCode(string $code): array
    {
        $row = Database::one('SELECT id FROM orders WHERE public_code = :code LIMIT 1', ['code' => $code]);
        if ($row === null) {
            throw new ValidationException(['code: замовлення не знайдено']);
        }
        return self::find((int) $row['id']);
    }

    // ----------------------------------------------------------------- modify

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function update(int $id, array $input, Request $request, int $actorId): array
    {
        $existing = self::find($id);
        $status = Validator::nullableEnum($input['status'] ?? null, self::STATUSES, 'status');
        $note = Validator::nullableString($input['staff_note'] ?? (string) ($existing['staff_note'] ?? ''), 5000, 'staff_note');
        if ($status === null) {
            Database::execute('UPDATE orders SET staff_note = :note, updated_at = NOW() WHERE id = :id', ['note' => $note, 'id' => $id]);
        } else {
            $cancelled = in_array($status, ['cancelled', 'refunded'], true) ? date('Y-m-d H:i:s') : $existing['cancelled_at'];
            Database::execute('UPDATE orders SET status = :status, staff_note = :note, cancelled_at = :cancelled, updated_at = NOW() WHERE id = :id', ['status' => $status, 'note' => $note, 'cancelled' => $cancelled, 'id' => $id]);
        }
        $row = self::find($id);
        Audit::log('order.updated', 'order', $id, ['status' => $existing['status']], ['status' => $row['status']], $request, $actorId);
        return $row;
    }

    /**
     * Marks the order as paid. Idempotent: a repeated call for an already
     * paid order returns it unchanged. Used by staff manually and by the
     * payment webhook.
     *
     * @return array<string, mixed>
     */
    public static function markPaid(int $orderId, string $provider, ?string $providerTransactionId, float $amount, Request $request, ?int $actorId = null): array
    {
        return Database::transaction(static function () use ($orderId, $provider, $providerTransactionId, $amount, $request, $actorId): array {
            $order = Database::one('SELECT * FROM orders WHERE id = :id FOR UPDATE', ['id' => $orderId]);
            if ($order === null) {
                throw new ValidationException(['id: замовлення не знайдено']);
            }
            if ((string) $order['payment_status'] === 'paid') {
                return self::find($orderId); // idempotent
            }
            Database::execute(
                'INSERT INTO payments (order_id, provider, provider_transaction_id, amount, currency, status, created_at, updated_at)
                 VALUES (:order_id, :provider, :tx, :amount, :currency, \'paid\', NOW(), NOW())',
                ['order_id' => $orderId, 'provider' => mb_substr($provider, 0, 40), 'tx' => $providerTransactionId !== null ? mb_substr($providerTransactionId, 0, 190) : ('manual-' . $order['public_code'] . '-' . time()), 'amount' => $amount, 'currency' => (string) $order['currency']],
            );
            Database::execute("UPDATE orders SET payment_status = 'paid', status = 'paid', paid_at = NOW(), updated_at = NOW() WHERE id = :id", ['id' => $orderId]);
            Audit::log('order.paid', 'order', $orderId, ['payment_status' => $order['payment_status']], ['payment_status' => 'paid', 'provider' => $provider], $request, $actorId);
            return self::find($orderId);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public static function refund(int $orderId, Request $request, int $actorId): array
    {
        return Database::transaction(static function () use ($orderId, $request, $actorId): array {
            $order = Database::one('SELECT * FROM orders WHERE id = :id FOR UPDATE', ['id' => $orderId]);
            if ($order === null) {
                throw new ValidationException(['id: замовлення не знайдено']);
            }
            if ((string) $order['status'] === 'refunded') {
                return self::find($orderId); // idempotent
            }
            Database::execute('UPDATE payments SET status = \'refunded\', updated_at = NOW() WHERE order_id = :id AND status = \'paid\'', ['id' => $orderId]);
            Database::execute("UPDATE orders SET status = 'refunded', payment_status = 'refunded', cancelled_at = NOW(), updated_at = NOW() WHERE id = :id", ['id' => $orderId]);
            Audit::log('order.refunded', 'order', $orderId, ['status' => $order['status']], ['status' => 'refunded'], $request, $actorId);
            return self::find($orderId);
        });
    }
}
