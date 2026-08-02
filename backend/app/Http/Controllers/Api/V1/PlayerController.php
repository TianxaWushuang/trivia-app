<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Player;
use App\Http\Requests\StorePlayerRequest;
use App\Http\Requests\UpdatePlayerRequest;
use App\Http\Resources\PlayerResource;
use Illuminate\Http\JsonResponse;

class PlayerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $players = PlayerResource::collection(Player::where('status', 1)->paginate(10));
        return response()->json($players);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePlayerRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['status'] = 1;
        $player = Player::create($data);
        return response()->json([
            'message' => 'Compte créé.',
            'player' => new PlayerResource($player)
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $player = Player::findOrFail($id);
        return response()->json(new PlayerResource($player));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePlayerRequest $request, string $id): JsonResponse
    {
        $player = Player::findOrFail($id);
        $data = $request->validated();
        $player->update($data);
        return response()->json([
            'message' => 'Informations mises à jour.',
            'player' => new PlayerResource($player)
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $player = Player::findOrFail($id);
        $player->update(['status' => 0]);

        return response()->json([
            'message' => 'Compte supprimé.'
        ], 200);
    }

    public function restore(string $id): JsonResponse
    {
        $player = Player::findOrFail($id);
        $player->update(['status' => 1]);

        return response()->json([
            'message' => 'Compte restauré.',
            'player' => new PlayerResource($player)
        ], 200);
    }

    /**
     * Update only the points of a player.
     */
    public function updatePoints(string $id): JsonResponse
    {
        $player = Player::findOrFail($id);
        $validated = request()->validate([
            'points' => 'required|integer|min:0',
        ]);

        $player->update(['points' => $validated['points']]);

        return response()->json([
            'message' => 'Les points du joueur ont été mis à jour avec succès.',
            'player' => new PlayerResource($player)
        ]);
    }
}
