<?php

namespace App\Http\Controllers\Payments;

use App\Enums\BookingStatus;
use App\Exceptions\PaymobException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Paymob\PaymobGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Starts a Paymob payment for a booking that is still holding its slots.
 *
 * With no merchant keys the action simply says so and sends the player back:
 * the booking stays pending and the scheduled expiry releases the slots, which
 * is exactly how the app behaved before Paymob was wired in.
 */
class PaymobCheckoutController extends Controller
{
    public function __invoke(Booking $booking, PaymobGateway $paymob): RedirectResponse
    {
        Gate::authorize('pay', $booking);

        if (! $paymob->isConfigured()) {
            return back()->with('error', __('app.flash.pay_unavailable'));
        }

        if ($booking->status !== BookingStatus::Pending || $booking->expires_at?->isPast()) {
            return back()->with('error', __('app.flash.pay_closed'));
        }

        try {
            $intention = $paymob->createIntention($booking);
        } catch (PaymobException $exception) {
            report($exception);

            return back()->with('error', __('app.flash.pay_failed'));
        }

        return redirect()->away($paymob->checkoutUrl($intention->clientSecret));
    }
}
