<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InvalidBookingException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Paymob\PaymobGateway;
use App\Services\Paymob\PaymobReconciler;
use App\Services\Paymob\PaymobSignature;
use App\Services\Paymob\PaymobTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
    public function __invoke(Request $request, PaymobGateway $paymob, PaymobReconciler $reconciler): JsonResponse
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
        $reference = PaymobTransaction::reference($transaction);

        abort_if($reference === '', 422, 'The callback carries no order reference.');
        abort_if(PaymobTransaction::id($transaction) === '', 422, 'The callback carries no transaction id.');

        $booking = Booking::query()->where('reference', $reference)->firstOrFail();

        try {
            $payment = $reconciler->apply($booking, $transaction);
        } catch (InvalidBookingException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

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
