<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\PitchStats;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatsController extends Controller
{
    public function __invoke(Request $request, PitchStats $stats): Response
    {
        $user = $request->user();

        return Inertia::render('Owner/Stats', [
            'overview' => $stats->overview(
                $user->pitches()->orderBy('name')->get(),
                $request->string('period')->toString() ?: 'month',
                $user->timezone,
            ),
        ]);
    }
}
