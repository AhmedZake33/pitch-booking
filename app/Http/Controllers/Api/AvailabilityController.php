<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SlotResource;
use App\Models\Pitch;
use App\Queries\PitchAvailability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AvailabilityController extends Controller
{
    public function __invoke(Request $request, Pitch $pitch, PitchAvailability $availability): AnonymousResourceCollection
    {
        $timezone = $request->input('timezone') ?? $request->user()?->timezone ?? config('app.display_timezone', 'Africa/Cairo');

        abort_unless(in_array($timezone, timezone_identifiers_list(), true), 422, 'Unknown timezone.');

        $day = $availability->resolveDay($request->input('date'), $timezone);

        return SlotResource::collection($availability->forDay($pitch, $day, $timezone));
    }
}
