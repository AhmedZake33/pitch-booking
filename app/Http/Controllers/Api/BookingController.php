<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InvalidBookingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Pitch;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BookingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $bookings = $request->user()
            ->bookings()
            ->with(['pitch', 'slots', 'payments'])
            ->orderByDesc('booked_at')
            ->paginate(min((int) $request->input('per_page', 15), 50));

        return BookingResource::collection($bookings);
    }

    public function store(StoreBookingRequest $request, BookingService $bookings): JsonResponse
    {
        $pitch = Pitch::query()->findOrFail($request->integer('pitch_id'));

        $booking = $bookings->book(
            user: $request->user(),
            pitch: $pitch,
            slotIds: $request->collect('slots')->map(fn ($id) => (int) $id)->all(),
            notes: $request->string('notes')->toString() ?: null,
        );

        return (new BookingResource($booking->load(['pitch', 'slots', 'payments'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Booking $booking): BookingResource
    {
        Gate::authorize('view', $booking);

        return new BookingResource($booking->load(['pitch', 'slots', 'payments']));
    }

    public function destroy(Request $request, Booking $booking, BookingService $bookings): BookingResource
    {
        Gate::authorize('cancel', $booking);

        if ($booking->payments()->where('status', 'paid')->exists()) {
            throw new InvalidBookingException('This booking is paid. Refund it before cancelling.');
        }

        return new BookingResource($bookings->cancel($booking)->load(['pitch', 'slots', 'payments']));
    }
}
