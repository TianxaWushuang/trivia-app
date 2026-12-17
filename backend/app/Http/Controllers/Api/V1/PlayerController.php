<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\GameStateUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlayerRequest;
use App\Http\Requests\UpdatePlayerRequest;
use App\Http\Resources\PlayerResource;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\GameQuestionAttempt;
use App\Models\Player;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class PlayerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['status' => 'sometimes|integer|in:0,1']);
        $query = Player::with(['matchRecords.match:id,ended_at']);

        if (array_key_exists('status', $filters)) {
            $query->where('status', $filters['status']);
        }

        $players = PlayerResource::collection($query->paginate(10));

        return response()->json($players);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePlayerRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['code'] = Player::generateUniqueCode();
        $data['points'] = 0;
        $data['status'] = 1;
        $player = Player::create($data);

        return response()->json([
            'message' => 'Compte créé.',
            'player' => new PlayerResource($player),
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
        $data = $request->validated();
        [$player, $affectedGames] = DB::transaction(function () use ($id, $data): array {
            $player = Player::query()->lockForUpdate()->findOrFail($id);
            $player->update($data);
            $affectedGames = [];

            if ((int) $player->status !== 1) {
                $affectedGames = $this->revokeGameParticipation($player);
            }

            return [$player, $affectedGames];
        }, attempts: 3);

        $this->dispatchGameStateUpdates($affectedGames);

        return response()->json([
            'message' => 'Informations mises à jour.',
            'player' => new PlayerResource($player),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        [$player, $affectedGames] = DB::transaction(function () use ($id): array {
            $player = Player::query()->lockForUpdate()->findOrFail($id);
            $player->update(['status' => 0]);
            $affectedGames = $this->revokeGameParticipation($player);

            return [$player, $affectedGames];
        }, attempts: 3);

        $this->dispatchGameStateUpdates($affectedGames);

        return response()->json([
            'message' => 'Compte supprimé.',
        ], 200);
    }

    public function restore(string $id): JsonResponse
    {
        $player = DB::transaction(function () use ($id): Player {
            $player = Player::query()
                ->where('status', 0)
                ->lockForUpdate()
                ->findOrFail($id);
            $player->update(['status' => 1]);

            return $player;
        });

        return response()->json([
            'message' => 'Compte restauré.',
            'player' => new PlayerResource($player),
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
            'player' => new PlayerResource($player),
        ]);
    }

    /**
     * @return list<Game>
     */
    private function revokeGameParticipation(Player $player): array
    {
        $gameIds = GamePlayer::query()
            ->where('player_id', $player->id)
            ->where('status', 1)
            ->pluck('game_id');
        $games = Game::query()
            ->whereIn('id', $gameIds)
            ->where('status', 1)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($games as $game) {
            if ((int) $game->buzzed_player_id === (int) $player->id) {
                GameQuestionAttempt::query()
                    ->where('game_id', $game->id)
                    ->where('question_id', $game->current_question_id)
                    ->where('player_id', $player->id)
                    ->where('outcome', GameQuestionAttempt::OUTCOME_PENDING)
                    ->update([
                        'outcome' => GameQuestionAttempt::OUTCOME_CANCELLED,
                        'points_awarded' => 0,
                    ]);
            }

            $game->update([
                'buzzer_open' => $game->buzzed_player_id !== null && (int) $game->buzzed_player_id === (int) $player->id
                    ? $game->current_question_id !== null
                    : $game->buzzer_open,
                'buzzed_player_id' => (int) $game->buzzed_player_id === (int) $player->id
                    ? null
                    : $game->buzzed_player_id,
                'state_version' => (int) $game->state_version + 1,
            ]);
        }

        GamePlayer::query()
            ->where('player_id', $player->id)
            ->update([
                'status' => 0,
                'access_token_hash' => null,
            ]);

        return $games->all();
    }

    /**
     * @param  list<Game>  $games
     */
    private function dispatchGameStateUpdates(array $games): void
    {
        foreach ($games as $game) {
            try {
                GameStateUpdated::dispatch($game, 'player_deactivated');
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
