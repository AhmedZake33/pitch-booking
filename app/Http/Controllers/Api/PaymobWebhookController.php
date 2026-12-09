<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Exceptions\InvalidBookingException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Paymob\PaymobGateway;
use App\Services\Paymob\PaymobSignature;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Paymob transaction callback (POST "processed" callback).
 *
 * The body is signed over twenty of its fields in a fixed order, so the HMAC is
 * checked before anything in the body is trusted. The booking is found through
 * the special_reference we sent with the intention, which Paymob echoes back as
 * the order's merchant_order_id.
 */
class PaymobWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments, PaymobGateway $paymob): JsonResponse
    {
        $secret = $paymob->hmacSecret();

        abort_if($secret === '', 503, 'Paymob is not configured.');

        $hmac = (string) $request->query('hmac', '');
        $body = $request->json()->all();
        $processed = is_array($body['obj'] ?? null);
        $data = $processed ? $body : $request->all();
        $fields = $processed ? PaymobSignature::PROCESSED_FIELDS : PaymobSignature::RESPONSE_FIELDS;

        abort_unless(PaymobSignature::verify($data, $fields, $secret, $hmac), 401, 'Invalid Paymob HMAC.');

        $transaction = $processed ? $body['obj'] : $data;
        $order = is_array($transaction['order'] ?? null) ? $transaction['order'] : [];

        $reference = (string) ($order['merchant_order_id']
            ?? $transaction['merchant_order_id']
            ?? $order['special_reference']
            ?? $transaction['special_reference']
            ?? '');

        abort_if($reference === '', 422, 'The callback carries no order reference.');

        $booking = Booking::query()->where('reference', $reference)->firstOrFail();

        $transactionId = (string) ($transaction['id'] ?? '');

        abort_if($transactionId === '', 422, 'The callback carries no transaction id.');

        $status = $this->statusOf($transaction);

        try {
            $payment = $payments->record(
                booking: $booking,
                provider: 'paymob',
                amountCents: (int) ($transaction['amount_cents'] ?? 0),
                status: $status,
                providerReference: $transactionId,
            );
        } catch (InvalidBookingException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $booking->refresh();

        if ($status === PaymentStatus::Paid && ! $booking->status->holdsSlots()) {
            // Money captured for a booking that had already expired or been
            // cancelled: the payment is recorded, and this line is the signal
            // that a refund is owed.
            Log::warning('Paymob payment captured for a booking that no longer holds its slots.', [
                'booking' => $booking->reference,
                'booking_status' => $booking->status->value,
                'transaction' => $transactionId,
            ]);
        }

        return response()->json([
            'payment' => [
                'id' => $payment->id,
                'status' => $payment->status->value,
                'amount_cents' => $payment->amount_cents,
            ],
            'booking' => [
                'reference' => $booking->reference,
                'status' => $booking->status->value,
            ],
        ]);
    }

    /** @param array<string, mixed> $transaction */
    private function statusOf(array $transaction): PaymentStatus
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
