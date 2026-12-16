<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGameRequest;
use App\Http\Requests\UpdateGameRequest;
use App\Http\Resources\GameResource;
use App\Models\Game;
use App\Models\GameQuestionState;
use App\Models\Question;
use App\Models\Round;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
            'questionStates' => fn (Builder $query) => $query->where('status', GameQuestionState::STATUS_PLAYED),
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
            ]);

            return $game;
        }, attempts: 3);

        return response()->json([
            'game' => new GameResource($game->load([
                'currentRound',
                'currentQuestion',
                'questionStates' => fn (Builder $query) => $query->where('status', GameQuestionState::STATUS_PLAYED),
            ])),
        ]);
    }

    public function destroy(Request $request, string $roomCode): JsonResponse
    {
        $game = $this->findHostedGame($request, $roomCode);
        $game->update(['status' => 0]);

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
