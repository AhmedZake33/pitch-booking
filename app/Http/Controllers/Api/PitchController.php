<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PitchResource;
use App\Models\Pitch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PitchController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $pitches = Pitch::query()
            ->active()
            ->city($request->input('city'))
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->input('q').'%'))
            ->withCount('slots')
            ->orderBy('name')
            ->paginate(min((int) $request->input('per_page', 15), 50));

        return PitchResource::collection($pitches);
    }

    public function show(Pitch $pitch): PitchResource
    {
        return new PitchResource($pitch->load('owner')->loadCount('slots'));
    }
}
