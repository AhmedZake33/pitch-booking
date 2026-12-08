<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PitchStats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OwnerStatsController extends Controller
{
    public function __invoke(Request $request, PitchStats $stats): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->canManagePitches(), 403, 'Only pitch owners and admins can read these stats.');

        return response()->json($stats->overview(
            $user->pitches()->orderBy('name')->get(),
            $request->string('period')->toString() ?: 'month',
            $user->timezone,
        ));
    }
}
