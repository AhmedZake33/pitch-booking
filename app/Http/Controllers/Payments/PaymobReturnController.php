<?php

namespace App\Http\Controllers\Payments;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\Paymob\PaymobGateway;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where Paymob sends the player after the checkout.
 *
 * The query string Paymob appends is not authenticated, so nothing from it is
 * read: the page shows the booking as it stands in our own database, and the
 * webhook is what moves it to paid.
 */
class PaymobReturnController extends Controller
{
    public function __invoke(Booking $booking, PaymobGateway $paymob): Response
    {
        Gate::authorize('view', $booking);

        $booking->refresh()->load(['pitch', 'slots', 'payments']);

        return Inertia::render('Payments/Return', [
            'booking' => new BookingResource($booking),
            'payable' => $paymob->isConfigured()
                && $booking->status === BookingStatus::Pending
                && $booking->expires_at?->isPast() !== true,
        ]);
    }
}
