<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePitchRequest;
use App\Models\Pitch;
use App\Services\SlotGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PitchController extends Controller
{
    public function create(): Response
    {
        Gate::authorize('create', Pitch::class);

        return Inertia::render('Owner/Pitches/Create');
    }

    public function store(StorePitchRequest $request, SlotGenerator $slots): RedirectResponse
    {
        Gate::authorize('create', Pitch::class);

        $pitch = DB::transaction(function () use ($request, $slots): Pitch {
            $pitch = Pitch::create([
                ...$request->validated(),
                'owner_id' => $request->user()->id,
                'currency' => $request->input('currency', 'EGP'),
                'is_active' => true,
            ]);

            $slots->generate($pitch, $request->user()->timezone);

            return $pitch;
        });

        return to_route('owner.dashboard')->with(
            'success',
            __('app.flash.pitch_created', ['name' => $pitch->name]),
        );
    }
}
