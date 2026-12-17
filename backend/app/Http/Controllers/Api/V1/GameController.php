<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\GameStateUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGameRequest;
use App\Http\Requests\UpdateGameRequest;
use App\Http\Resources\GamePlayerResource;
use App\Http\Resources\GameResource;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\GameQuestionState;
use App\Models\Question;
use App\Models\Round;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GameController extends Controller
{
    public function store(StoreGameRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $game = Game::create([
            'quizz_id' => $validated['quizz_id'],
            'host_id' => $request->user()->getAuthIdentifier(),
            'room_code' => $this->generateRoomCode(),
            'status' => 1,
        ]);

        return response()->json(['game' => new GameResource($game->load('questionStates'))], 201);
    }

    public function state(string $roomCode): JsonResponse
    {
        $game = Game::with([
            'currentRound',
            'currentQuestion',
            'buzzedPlayer',
            'players.player',
            'questionStates' => fn ($query) => $query->where('status', GameQuestionState::STATUS_PLAYED),
        ])
            ->where('room_code', $roomCode)
            ->where('status', 1)
            ->firstOrFail();

        return response()->json(['game' => new GameResource($game)]);
    }

    public function updateState(UpdateGameRequest $request, string $roomCode): JsonResponse
    {
        $validated = $request->validated();
        $game = DB::transaction(function () use ($request, $roomCode, $validated): Game {
            $game = $this->findHostedGame($request, $roomCode, lockForUpdate: true);
            $roundIdWasSubmitted = array_key_exists('current_round_id', $validated);
            $currentRoundId = $roundIdWasSubmitted
                ? $validated['current_round_id']
                : $game->current_round_id;

            if ($currentRoundId !== null) {
                $roundExistsInGameQuizz = Round::query()
                    ->where('quizz_id', $game->quizz_id)
                    ->where('status', 1)
                    ->whereKey($currentRoundId)
                    ->exists();

                if (! $roundExistsInGameQuizz) {
                    throw ValidationException::withMessages([
                        'current_round_id' => 'The selected round does not belong to this game’s quiz.',
                    ]);
                }
            }

            $roundChanged = $roundIdWasSubmitted && (int) $currentRoundId !== (int) $game->current_round_id;
            $currentQuestionId = array_key_exists('current_question_id', $validated)
                ? $validated['current_question_id']
                : ($roundChanged ? null : $game->current_question_id);

            if ($currentQuestionId !== null) {
                $questionExistsInCurrentRound = $currentRoundId !== null && Question::query()
                    ->where('status', 1)
                    ->whereHas('theme', function (Builder $query) use ($currentRoundId): void {
                        $query->where('round_id', $currentRoundId)
                            ->where('status', 1);
                    })
                    ->whereKey($currentQuestionId)
                    ->exists();

                if (! $questionExistsInCurrentRound) {
                    throw ValidationException::withMessages([
                        'current_question_id' => 'The selected question does not belong to the current round.',
                    ]);
                }

                $questionState = $game->questionStates()
                    ->where('question_id', $currentQuestionId)
                    ->lockForUpdate()
                    ->first();

                $questionWasAlreadyPlayed = $questionState !== null
                    && $questionState->status === GameQuestionState::STATUS_PLAYED
                    && (int) $game->current_question_id !== (int) $currentQuestionId;

                if ($questionWasAlreadyPlayed) {
                    throw ValidationException::withMessages([
                        'current_question_id' => 'This clue has already been played in this game.',
                    ]);
                }

                if ($questionState === null) {
                    $game->questionStates()->create([
                        'question_id' => $currentQuestionId,
                        'status' => GameQuestionState::STATUS_PLAYED,
                    ]);
                } elseif ((int) $questionState->status !== GameQuestionState::STATUS_PLAYED) {
                    $questionState->update(['status' => GameQuestionState::STATUS_PLAYED]);
                }
            }

            $game->update([
                'current_round_id' => $currentRoundId,
                'current_question_id' => $currentQuestionId,
                'buzzer_open' => $currentQuestionId !== null,
                'buzzed_player_id' => null,
            ]);

            return $game;
        }, attempts: 3);

        $game->load([
            'currentRound',
            'currentQuestion',
            'buzzedPlayer',
            'players.player',
            'questionStates' => fn ($query) => $query->where('status', GameQuestionState::STATUS_PLAYED),
        ]);

        GameStateUpdated::dispatch(
            $game,
            $game->current_question_id === null ? 'question_closed' : 'question_selected',
        );

        return response()->json([
            'game' => new GameResource($game),
        ]);
    }

    public function addPlayer(Request $request, string $roomCode): JsonResponse
    {
        $game = $this->findHostedGame($request, $roomCode);
        $validated = $request->validate([
            'player_id' => ['required', 'integer', 'exists:players,id,status,1'],
        ]);

        $gamePlayer = GamePlayer::query()->firstOrCreate(
            [
                'game_id' => $game->id,
                'player_id' => $validated['player_id'],
            ],
            [
                'score' => 0,
                'status' => 1,
            ],
        );

        if ((int) $gamePlayer->status !== 1) {
            $gamePlayer->update(['status' => 1]);
        }

        $gamePlayer->load('player');
        GameStateUpdated::dispatch(
            $game->fresh(['currentRound', 'currentQuestion', 'buzzedPlayer', 'players.player']),
            'player_joined',
        );

        return response()->json([
            'game_player' => new GamePlayerResource($gamePlayer),
        ], 201);
    }

    public function buzz(Request $request, string $roomCode): JsonResponse
    {
        $validated = $request->validate([
            'player_id' => ['required', 'integer', 'exists:players,id,status,1'],
        ]);

        $game = DB::transaction(function () use ($roomCode, $validated): Game {
            $game = Game::query()
                ->where('room_code', $roomCode)
                ->where('status', 1)
                ->lockForUpdate()
                ->firstOrFail();

            $playerIsInGame = GamePlayer::query()
                ->where('game_id', $game->id)
                ->where('player_id', $validated['player_id'])
                ->where('status', 1)
                ->exists();

            if (! $playerIsInGame) {
                throw ValidationException::withMessages([
                    'player_id' => 'This player is not an active participant in the game.',
                ]);
            }

            if (! $game->buzzer_open) {
                throw ValidationException::withMessages([
                    'player_id' => 'The buzzer is not open.',
                ]);
            }

            if ($game->buzzed_player_id !== null) {
                throw ValidationException::withMessages([
                    'player_id' => 'A player has already buzzed.',
                ]);
            }

            $game->update([
                'buzzer_open' => false,
                'buzzed_player_id' => $validated['player_id'],
            ]);

            return $game;
        }, attempts: 3);

        $game->load(['buzzedPlayer', 'players.player']);
        GameStateUpdated::dispatch($game, 'player_buzzed');

        return response()->json([
            'game' => new GameResource($game),
        ]);
    }

    public function resetBuzzer(Request $request, string $roomCode): JsonResponse
    {
        $game = $this->findHostedGame($request, $roomCode);

        if ($game->current_question_id === null) {
            throw ValidationException::withMessages([
                'current_question_id' => 'A question must be selected before the buzzer can be opened.',
            ]);
        }

        $game->update([
            'buzzer_open' => true,
            'buzzed_player_id' => null,
        ]);

        $game->load(['currentRound', 'currentQuestion', 'buzzedPlayer', 'players.player']);
        GameStateUpdated::dispatch($game, 'buzzer_reset');

        return response()->json([
            'game' => new GameResource($game),
        ]);
    }

    public function destroy(Request $request, string $roomCode): Response
    {
        $game = $this->findHostedGame($request, $roomCode);
        $game->update([
            'status' => 0,
            'buzzer_open' => false,
            'buzzed_player_id' => null,
        ]);

        GameStateUpdated::dispatch($game->fresh(), 'game_ended');

        return response()->noContent();
    }

    private function findHostedGame(Request $request, string $roomCode, bool $lockForUpdate = false): Game
    {
        $query = Game::query()
            ->where('room_code', $roomCode)
            ->where('status', 1);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $game = $query->firstOrFail();

        if ((int) $game->host_id !== (int) $request->user()->getAuthIdentifier()) {
            abort(403, 'Only the game host can change or end this game.');
        }

        return $game;
    }

    private function generateRoomCode(): string
    {
        do {
            $roomCode = Str::upper(Str::random(6));
        } while (Game::where('room_code', $roomCode)->exists());

        return $roomCode;
    }
}
