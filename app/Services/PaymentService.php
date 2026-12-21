<?php

declare(strict_types=1);

namespace Broken\Services;

use Broken\Core\Audit;
use Broken\Core\Config;
use Broken\Core\Database;
use Broken\Core\Request;
use Broken\Core\ValidationException;

/**
 * Provider-independent payment intake. The webhook is authenticated with an
 * HMAC signature (PAYMENT_WEBHOOK_SECRET), idempotent through the unique
 * (provider, provider_transaction_id) index, and every call is audited.
 */
final class PaymentService
{
    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed> response body
     */
    public static function handleWebhook(Request $request, array $payload): array
    {
        $secret = (string) Config::get('payments.webhook_secret', '');
        if ($secret === '') {
            return ['ok' => false, 'error' => 'PAYMENTS_WEBHOOK_NOT_CONFIGURED'];
        }
        if (!self::verifySignature($request, $secret)) {
            Audit::log('payment.webhook_rejected', 'payment', null, null, ['reason' => 'bad_signature'], $request);
            return ['ok' => false, 'error' => 'INVALID_SIGNATURE'];
        }

        $event = is_scalar($payload['event'] ?? null) ? (string) $payload['event'] : '';
        $paymentInput = is_array($payload['payment'] ?? null) ? $payload['payment'] : [];
        $orderCode = trim((string) ($paymentInput['order_code'] ?? $payload['order_code'] ?? ''));
        $provider = mb_substr(trim((string) ($paymentInput['provider'] ?? 'webhook')), 0, 40);
        $transactionId = trim((string) ($paymentInput['provider_transaction_id'] ?? ''));
        $amount = is_numeric($paymentInput['amount'] ?? null) ? (float) $paymentInput['amount'] : null;
        $status = strtolower(trim((string) ($paymentInput['status'] ?? 'paid')));

        if ($event === '' || $orderCode === '' || $transactionId === '') {
            return ['ok' => false, 'error' => 'INVALID_PAYLOAD'];
        }

        // Idempotency: a retried webhook must not produce a second result.
        $existing = Database::one('SELECT id, order_id, status FROM payments WHERE provider = :provider AND provider_transaction_id = :tx LIMIT 1', ['provider' => $provider, 'tx' => $transactionId]);
        if ($existing !== null) {
            Audit::log('payment.webhook_duplicate', 'payment', (int) $existing['id'], null, ['provider' => $provider, 'tx' => $transactionId], $request);
            return ['ok' => true, 'duplicate' => true, 'payment_id' => (int) $existing['id']];
        }

        $order = Database::one('SELECT id, public_code, total, currency, payment_status FROM orders WHERE public_code = :code LIMIT 1', ['code' => $orderCode]);
        if ($order === null) {
            Audit::log('payment.webhook_unknown_order', 'payment', null, null, ['order_code' => $orderCode], $request);
            return ['ok' => false, 'error' => 'UNKNOWN_ORDER'];
        }

        if (in_array($status, ['paid', 'succeeded', 'success', 'captured'], true)) {
            $order = OrderService::markPaid((int) $order['id'], $provider, $transactionId, $amount ?? (float) $order['total'], $request);
            $payment = Database::one('SELECT id FROM payments WHERE provider = :provider AND provider_transaction_id = :tx LIMIT 1', ['provider' => $provider, 'tx' => $transactionId]);
            // Auto-fulfill items that need no manual step.
            FulfillmentService::autoFulfill((int) $order['id'], $request);
            Audit::log('payment.webhook_paid', 'payment', (int) ($payment['id'] ?? 0), null, ['order' => $orderCode, 'provider' => $provider], $request);
            return ['ok' => true, 'order' => $orderCode, 'status' => 'paid'];
        }

        Database::execute(
            'INSERT INTO payments (order_id, provider, provider_transaction_id, amount, currency, status, payload_json, created_at, updated_at)
             VALUES (:order_id, :provider, :tx, :amount, :currency, :recorded, :payload, NOW(), NOW())',
            [
                'order_id' => (int) $order['id'],
                'provider' => $provider,
                'tx' => $transactionId,
                'amount' => $amount ?? (float) $order['total'],
                'currency' => (string) $order['currency'],
                'recorded' => in_array($status, ['failed', 'cancelled', 'expired'], true) ? $status : 'processing',
                'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ],
        );
        Audit::log('payment.webhook_recorded', 'payment', (int) Database::lastInsertId(), null, ['order' => $orderCode, 'status' => $status], $request);
        return ['ok' => true, 'order' => $orderCode, 'status' => $status];
    }

    private static function verifySignature(Request $request, string $secret): bool
    {
        $signature = $request->header('X-KRAI-Signature');
        if ($signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $request->rawBody(), $secret);
        return hash_equals($expected, $signature);
    }
}
