<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoundRequest;
use App\Http\Requests\UpdateRoundRequest;
use App\Http\Resources\RoundResource;
use App\Models\Round;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoundController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['status' => 'sometimes|integer|in:0,1']);
        $query = Round::withCount('themes');

        if (array_key_exists('status', $filters)) {
            $query->where('status', $filters['status']);
        }

        $rounds = RoundResource::collection($query->paginate(10));

        return response()->json($rounds);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRoundRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['status'] = 1;
        $round = Round::create($data);

        return response()->json([
            'message' => 'La manche a été créée.',
            'round' => new RoundResource($round),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $round = Round::findOrFail($id);

        return response()->json(new RoundResource($round));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRoundRequest $request, string $id): JsonResponse
    {
        $round = Round::findOrFail($id);
        $data = $request->validated();
        $round->update($data);

        return response()->json([
            'message' => 'La manche a été mise à jour.',
            'round' => new RoundResource($round),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $round = Round::findOrFail($id);
        $round->update(['status' => 0]);

        return response()->json([
            'message' => 'La manche a été supprimée.',
        ], 200);
    }

    // Custom method to restore a round
    public function restore(string $id): JsonResponse
    {
        $round = Round::where('status', 0)->findOrFail($id);
        $round->update(['status' => 1]);

        return response()->json([
            'message' => 'La manche a été restaurée.',
            'round' => new RoundResource($round),
        ], 200);
    }
}
