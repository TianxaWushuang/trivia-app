<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Player;
use App\Http\Requests\StorePlayerRequest;
use App\Http\Requests\UpdatePlayerRequest;
use App\Http\Resources\PlayerResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlayerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['status' => 'sometimes|integer|in:0,1']);
        $players = PlayerResource::collection(
            Player::with(['matchRecords.match:id,ended_at'])
                ->where('status', $filters['status'] ?? 1)
                ->paginate(10)
        );
        return response()->json($players);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePlayerRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['code'] = $this->generateUniquePlayerCode();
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
        $player = Player::where('status', 0)->findOrFail($id);
        $player->update(['status' => 1]);

        return response()->json([
            'message' => 'Compte restauré.',
            'player' => new PlayerResource($player)
        ], 200);
    }

    /**
     * Update only the points of a player.
     */
    public function updatePoints(Request $request, string $player): JsonResponse
    {
        $player = Player::findOrFail($player);
        $validated = $request->validate([
            'points' => 'required|integer|min:0|max:2147483647',
        ]);

        $player->update(['points' => $validated['points']]);

        return response()->json([
            'message' => 'Les points du joueur ont été mis à jour avec succès.',
            'player' => new PlayerResource($player)
        ]);
    }

    private function generateUniquePlayerCode(): string
    {
        do {
            $code = Str::upper(Str::random(6));
        } while (Player::where('code', $code)->exists());

        return $code;
    }
}
