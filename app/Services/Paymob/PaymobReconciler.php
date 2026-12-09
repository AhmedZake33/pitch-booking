<?php

namespace App\Services\Paymob;

use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Enums\PaymentStatus;
use Illuminate\Support\Facades\Log;

/**
 * Writes a Paymob transaction onto our own ledger.
 *
 * Both entry points use this: the signed POST callback, and the signed browser
 * redirect (the redirect only counts after its HMAC checks out, so a tampered
 * query string can never move a booking). Because PaymentService::record() is
 * keyed on the Paymob transaction id, seeing the same transaction twice is a
 * no-op rather than a second payment.
 */
final class PaymobReconciler
{
    public function __construct(private readonly PaymentService $payments) {}

    /** @param array<string, mixed> $transaction */
    public function apply(Booking $booking, array $transaction): Payment
    {
        $status = PaymobTransaction::status($transaction);

        $payment = $this->payments->record(
            booking: $booking,
            provider: 'paymob',
            amountCents: PaymobTransaction::amountCents($transaction),
            status: $status,
            providerReference: PaymobTransaction::id($transaction),
        );

        $booking->refresh();

        if ($status === PaymentStatus::Paid && ! $booking->status->holdsSlots()) {
            // Money captured for a booking that had already expired or been
            // cancelled: the payment is recorded for reconciliation, and this
            // line is the signal that a refund is owed.
            Log::warning('Paymob payment captured for a booking that no longer holds its slots.', [
                'booking' => $booking->reference,
                'booking_status' => $booking->status->value,
                'transaction' => PaymobTransaction::id($transaction),
            ]);
        }

        return $payment;
    }
}
