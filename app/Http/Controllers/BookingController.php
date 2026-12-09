<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Pitch;
use App\Services\BookingService;
use App\Services\Paymob\PaymobGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function index(Request $request, PaymobGateway $paymob): Response
    {
        $bookings = $request->user()
            ->bookings()
            ->with(['pitch', 'slots', 'payments'])
            ->orderByDesc('booked_at')
            ->paginate(10);

        return Inertia::render('Bookings/Index', [
            'bookings' => BookingResource::collection($bookings),
            // The pay button only exists when the merchant keys are set.
            'onlinePayment' => $paymob->isConfigured(),
        ]);
    }

    public function store(StoreBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        $pitch = Pitch::query()->findOrFail($request->integer('pitch_id'));

        $booking = $bookings->book(
            user: $request->user(),
            pitch: $pitch,
            slotIds: $request->collect('slots')->map(fn ($id) => (int) $id)->all(),
            notes: $request->string('notes')->toString() ?: null,
        );

        return to_route('bookings.index')->with(
            'success',
            __('app.flash.booked', ['reference' => $booking->reference]),
        );
    }

    public function destroy(Request $request, Booking $booking, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $bookings->cancel($booking);

        return back()->with(
            'success',
            __('app.flash.cancelled', ['reference' => $booking->reference]),
        );
    }
}
