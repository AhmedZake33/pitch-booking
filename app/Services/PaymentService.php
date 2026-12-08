<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidBookingException;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

final class PaymentService
{
    /**
     * Record the result of a payment attempt.
     *
     * Idempotent on (provider, provider_reference): a retried provider callback updates
     * the existing row instead of creating a second one.
     */
    public function record(
        Booking $booking,
        string $provider,
        int $amountCents,
        PaymentStatus $status,
        ?string $providerReference = null,
    ): Payment {
        if ($status === PaymentStatus::Paid && $amountCents !== $booking->total_cents) {
            throw new InvalidBookingException('The paid amount does not match the booking total.');
        }

        return DB::transaction(function () use ($booking, $provider, $amountCents, $status, $providerReference): Payment {
            /** @var Booking $locked */
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->getKey());

            $payment = Payment::query()->firstOrNew([
                'provider' => $provider,
                'provider_reference' => $providerReference,
            ]);

            $payment->fill([
                'booking_id' => $locked->id,
                'amount_cents' => $amountCents,
                'currency' => $locked->currency,
                'status' => $status,
                'paid_at' => $status === PaymentStatus::Paid ? ($payment->paid_at ?? now()) : null,
            ])->save();

            if ($status === PaymentStatus::Paid && $locked->status === BookingStatus::Pending) {
                $locked->update(['status' => BookingStatus::Confirmed, 'expires_at' => null]);
            }

            if ($status === PaymentStatus::Refunded) {
                $locked->update(['status' => BookingStatus::Cancelled, 'cancelled_at' => now()]);
            }

            return $payment->refresh();
        });
    }
}
