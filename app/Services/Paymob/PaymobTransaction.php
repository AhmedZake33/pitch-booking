<?php

namespace App\Services\Paymob;

use App\Enums\PaymentStatus;

/**
 * Reads the fields we act on out of a Paymob callback, whichever shape it came
 * in: the POST "processed" callback nests everything under `obj`, while the
 * browser redirect carries the same values as flat query parameters.
 */
final class PaymobTransaction
{
    /** Our booking reference, which Paymob echoes back as merchant_order_id. */
    public static function reference(array $transaction): string
    {
        $order = is_array($transaction['order'] ?? null) ? $transaction['order'] : [];

        $candidates = [
            $order['merchant_order_id'] ?? null,
            $transaction['merchant_order_id'] ?? null,
            $order['special_reference'] ?? null,
            $transaction['special_reference'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                return trim((string) $candidate);
            }
        }

        return '';
    }

    /** The Paymob transaction id: our idempotency key for the payment row. */
    public static function id(array $transaction): string
    {
        $id = $transaction['id'] ?? '';

        return is_scalar($id) ? trim((string) $id) : '';
    }

    public static function amountCents(array $transaction): int
    {
        $amount = $transaction['amount_cents'] ?? 0;

        return is_scalar($amount) ? (int) $amount : 0;
    }

    public static function status(array $transaction): PaymentStatus
    {
        $refunded = filter_var($transaction['is_refunded'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $pending = filter_var($transaction['pending'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $success = filter_var($transaction['success'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($refunded) {
            return PaymentStatus::Refunded;
        }

        if ($pending) {
            return PaymentStatus::Pending;
        }

        return $success ? PaymentStatus::Paid : PaymentStatus::Failed;
    }
}
