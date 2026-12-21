<?php

declare(strict_types=1);

namespace Broken\Core;

final class PromoCode
{
    private const MAX_SUBTOTAL = 1000000.0;

    /**
     * Validates a promo code against a subtotal and returns the discount preview.
     * Usage counters are intentionally NOT incremented here: checkout has no real
     * payment yet, so a validation alone must not burn a code's limited uses.
     *
     * @return array{ok: bool, code: string, discount: float, total: float, message: string}
     */
    public static function validate(string $code, float $subtotal): array
    {
        $code = strtoupper(trim($code));
        $subtotal = max(0.0, min($subtotal, self::MAX_SUBTOTAL));
        $reject = static fn (string $message): array => [
            'ok' => false, 'code' => $code, 'discount' => 0.0, 'total' => $subtotal, 'message' => $message,
        ];

        if ($code === '' || !preg_match('/^[A-Z0-9_-]{3,40}$/', $code)) {
            return $reject('Введи коректний промокод.');
        }
        if ($subtotal <= 0.0) {
            return $reject('Кошик порожній — застосовувати промокод нічого до.');
        }

        try {
            $row = Database::one(
                'SELECT code, discount_type, discount_value, max_uses, used_count, expires_at, is_active FROM promo_codes WHERE code = :code LIMIT 1',
                ['code' => $code],
            );
        } catch (\Throwable $exception) {
            Logger::error('promo.validate', ['message' => $exception->getMessage()]);
            return $reject('Сервіс промокодів тимчасово недоступний.');
        }

        if ($row === null || !(int) $row['is_active']) {
            return $reject('Промокод не знайдено або його деактивовано.');
        }
        if ($row['expires_at'] !== null && strtotime((string) $row['expires_at']) < time()) {
            return $reject('Термін дії промокода закінчився.');
        }
        if ($row['max_uses'] !== null && (int) $row['used_count'] >= (int) $row['max_uses']) {
            return $reject('Ліміт використань промокода вичерпано.');
        }

        $type = (string) $row['discount_type'] === 'fixed' ? 'fixed' : 'percent';
        $value = (float) $row['discount_value'];
        $discount = $type === 'percent'
            ? round($subtotal * min(max($value, 0.0), 100.0) / 100, 2)
            : round(min(max($value, 0.0), $subtotal), 2);

        return [
            'ok' => true,
            'code' => (string) $row['code'],
            'discount' => $discount,
            'total' => round(max(0.0, $subtotal - $discount), 2),
            'message' => 'Промокод застосовано.',
        ];
    }
}
