<?php

namespace App\Http\Controllers\Owner;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $pitchIds = $user->pitches()->select('id');

        $bookings = Booking::query()
            ->with(['pitch', 'slots', 'user'])
            ->whereIn('pitch_id', $pitchIds)
            ->orderByDesc('booked_at')
            ->limit(20)
            ->get();

        $revenueCents = Booking::query()
            ->whereIn('pitch_id', $pitchIds)
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Pending->value])
            ->where('booked_at', '>=', Carbon::now()->startOfMonth())
            ->sum('total_cents');

        return Inertia::render('Owner/Dashboard', [
            'pitches' => $user->pitches()->withCount('slots')->orderBy('name')->get(['id', 'name', 'slug', 'city', 'price_per_hour_cents', 'currency', 'is_active']),
            'bookings' => BookingResource::collection($bookings),
            'stats' => [
                'pitches' => $pitchIds->count(),
                'bookings_this_month' => Booking::query()
                    ->whereIn('pitch_id', $pitchIds)
                    ->where('booked_at', '>=', Carbon::now()->startOfMonth())
                    ->count(),
                'revenue_this_month_cents' => (int) $revenueCents,
            ],
        ]);
    }
}
