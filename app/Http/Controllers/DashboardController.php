<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Dashboard', [
            'role' => $user->role->value,
            'canManagePitches' => $user->canManagePitches(),
            'stats' => [
                'upcoming_bookings' => $user->bookings()->holdingSlots()->whereHas('slots', fn ($query) => $query->where('starts_at', '>=', now()))->count(),
                'total_bookings' => $user->bookings()->count(),
                'pitches' => $user->canManagePitches() ? $user->pitches()->count() : 0,
                'bookings_on_my_pitches' => $user->canManagePitches()
                    ? Booking::query()->holdingSlots()->whereIn('pitch_id', $user->pitches()->select('id'))->count()
                    : 0,
            ],
        ]);
    }
}
