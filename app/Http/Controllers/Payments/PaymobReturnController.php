<?php

namespace App\Http\Controllers\Payments;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidBookingException;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\Paymob\PaymobGateway;
use App\Services\Paymob\PaymobReconciler;
use App\Services\Paymob\PaymobSignature;
use App\Services\Paymob\PaymobTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where Paymob sends the player after the checkout.
 *
 * The query string is only believed after Paymob's HMAC over the documented
 * response fields checks out with our own secret. When it does, the payment is
 * written through the same reconciler the webhook uses, so a player whose
 * server Paymob cannot reach (a laptop, a tunnel that is down) still sees the
 * truth instead of a page that waits forever. The page itself always renders
 * the booking from our database.
 */
class PaymobReturnController extends Controller
{
    public function __invoke(
        Request $request,
        Booking $booking,
        PaymobGateway $paymob,
        PaymobReconciler $reconciler,
    ): Response {
        Gate::authorize('view', $booking);

        $this->reconcileSignedReturn($request, $booking, $paymob, $reconciler);

        $booking->refresh()->load(['pitch', 'slots', 'payments']);

        return Inertia::render('Payments/Return', [
            'booking' => new BookingResource($booking),
            'payable' => $paymob->isConfigured()
                && $booking->status === BookingStatus::Pending
                && $booking->expires_at?->isPast() !== true,
        ]);
    }

    private function reconcileSignedReturn(
        Request $request,
        Booking $booking,
        PaymobGateway $paymob,
        PaymobReconciler $reconciler,
    ): void {
        $hmac = (string) $request->query('hmac', '');

        if ($hmac === '' || ! $paymob->isConfigured()) {
            return;
        }

        $data = $request->query();

        if (! PaymobSignature::verify($data, PaymobSignature::RESPONSE_FIELDS, $paymob->hmacSecret(), $hmac)) {
            Log::warning('A Paymob return URL failed its HMAC check.', ['booking' => $booking->reference]);

            return;
        }

        // A valid signature is still only about the transaction it names: it may
        // not touch a different booking.
        if (PaymobTransaction::reference($data) !== $booking->reference || PaymobTransaction::id($data) === '') {
            return;
        }

        try {
            $reconciler->apply($booking, $data);
        } catch (InvalidBookingException $exception) {
            Log::warning('A Paymob return did not match the booking total.', [
                'booking' => $booking->reference,
                'reason' => $exception->getMessage(),
            ]);
        }
    }
}
