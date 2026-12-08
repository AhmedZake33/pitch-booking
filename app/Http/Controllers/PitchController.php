<?php

namespace App\Http\Controllers;

use App\Http\Resources\PitchResource;
use App\Http\Resources\SlotResource;
use App\Models\Pitch;
use App\Queries\PitchAvailability;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PitchController extends Controller
{
    public function index(Request $request): Response
    {
        $pitches = Pitch::query()
            ->active()
            ->city($request->input('city'))
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->input('q').'%'))
            ->withCount('slots')
            ->orderBy('name')
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('Pitches/Index', [
            'pitches' => PitchResource::collection($pitches),
            'filters' => [
                'city' => $request->input('city'),
                'q' => $request->input('q'),
            ],
            'cities' => Pitch::query()->active()->distinct()->orderBy('city')->pluck('city'),
        ]);
    }

    public function show(Request $request, Pitch $pitch, PitchAvailability $availability): Response
    {
        $timezone = $request->user()?->timezone ?? config('app.display_timezone', 'Africa/Cairo');
        $day = $availability->resolveDay($request->input('date'), $timezone);
        $slots = $availability->forDay($pitch, $day, $timezone);

        return Inertia::render('Pitches/Show', [
            // Plain arrays: the Vue page maps over the slots directly.
            'pitch' => (new PitchResource($pitch->load('owner')))->toArray($request),
            'slots' => SlotResource::collection($slots)->toArray($request),
            'date' => $day->format('Y-m-d'),
            'timezone' => $timezone,
            'canBook' => $request->user() !== null,
        ]);
    }
}
