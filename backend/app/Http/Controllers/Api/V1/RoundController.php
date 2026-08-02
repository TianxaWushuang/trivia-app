<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoundRequest;
use App\Http\Resources\RoundResource;
use App\Models\Round;
use Illuminate\Http\Request;

class RoundController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $rounds = RoundResource::collection(Round::with('quizz')->where('status', 1)->paginate(10));
        return response()->json($rounds);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRoundRequest $request)
    {
        $data = $request->validated();
        $round = Round::create($data);
        return response()->json([
            'message' => 'Le round a été créé.',
            'round' => new RoundResource($round)
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $round = Round::findOrFail($id);
        return response()->json(new RoundResource($round));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $round = Round::findOrFail($id);
        $data = $request->validate([
            'title' => 'required|string|alpha_num|max:255',
            'order' => 'required|integer|min:1',
        ]);
        $round->update($data);
        return response()->json([
            'message' => 'Le round a été mis à jour.',
            'round' => new RoundResource($round)
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $round = Round::findOrFail($id);
        $round->update(['status' => 0]);

        return response()->json([
            'message' => 'Le round a été supprimé.'
        ], 200);
    }

    // Custom method to restore a round
    public function restore(string $id)
    {
        $round = Round::findOrFail($id);
        $round->update(['status' => 1]);

        return response()->json([
            'message' => 'Le round a été restauré.',
            'round' => new RoundResource($round)
        ], 200);
    }
}
