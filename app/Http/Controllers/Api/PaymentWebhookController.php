<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Minimal payment gateway callback.
 *
 * The gateway signs the raw body with a shared secret, so the signature is checked
 * against the untouched payload before anything is parsed.
 */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments): JsonResponse
    {
        $secret = (string) config('services.payments.webhook_secret');
        $signature = (string) $request->header('X-Signature', '');
        $payload = $request->getContent();

        abort_if($secret === '' || $signature === '', 401, 'Missing webhook signature.');
        abort_unless(hash_equals(hash_hmac('sha256', $payload, $secret), $signature), 401, 'Invalid webhook signature.');

        $data = $request->validate([
            'reference' => ['required', 'string', 'max:24'],
            'provider' => ['required', 'string', 'max:40'],
            'provider_reference' => ['required', 'string', 'max:120'],
            'amount_cents' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:pending,paid,failed,refunded'],
        ]);

        $booking = Booking::query()->where('reference', $data['reference'])->firstOrFail();

        $payment = $payments->record(
            booking: $booking,
            provider: $data['provider'],
            amountCents: (int) $data['amount_cents'],
            status: PaymentStatus::from($data['status']),
            providerReference: $data['provider_reference'],
        );

        return response()->json([
            'payment' => [
                'id' => $payment->id,
                'status' => $payment->status->value,
                'amount_cents' => $payment->amount_cents,
            ],
            'booking' => [
                'reference' => $booking->reference,
                'status' => $booking->refresh()->status->value,
            ],
        ]);
    }
}
