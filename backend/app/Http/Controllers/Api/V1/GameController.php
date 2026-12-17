<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\GameStateUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResolveGameAnswerRequest;
use App\Http\Requests\StoreGamePlayerRequest;
use App\Http\Requests\StoreGameRequest;
use App\Http\Requests\UpdateGameRequest;
use App\Http\Resources\GamePlayerResource;
use App\Http\Resources\GameResource;
use App\Models\Game;
use App\Models\GameHistory;
use App\Models\GamePlayer;
use App\Models\GameQuestionAttempt;
use App\Models\GameQuestionState;
use App\Models\Player;
use App\Models\PlayerHistory;
use App\Models\Question;
use App\Models\Round;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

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

    public function state(Request $request, string $roomCode): JsonResponse
    {
        $game = Game::query()
            ->with([
                'currentRound',
                'currentQuestion',
                'buzzedPlayer',
                'players' => fn (HasMany $query) => $query->where('status', 1)->with('player'),
                'questionStates' => fn (HasMany $query) => $query->where('status', GameQuestionState::STATUS_PLAYED),
                'questionAttempts',
            ])
            ->where('room_code', $roomCode)
            ->where('status', 1)
            ->firstOrFail();

        $this->authorizeGameView($request, $game);

        return response()->json(['game' => new GameResource($game)])->header('Cache-Control', 'no-store');
    }

    public function updateState(UpdateGameRequest $request, string $roomCode): JsonResponse
    {
        $validated = $request->validated();
        [$game, $eventType] = DB::transaction(function () use ($request, $roomCode, $validated): array {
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
                        'current_round_id' => __('messages.game.round_not_in_quiz'),
                    ]);
                }
            }

            $roundChanged = (string) ($currentRoundId ?? '') !== (string) ($game->current_round_id ?? '');
            $currentQuestionId = array_key_exists('current_question_id', $validated)
                ? $validated['current_question_id']
                : ($roundChanged ? null : $game->current_question_id);
            $questionChanged = (string) ($currentQuestionId ?? '') !== (string) ($game->current_question_id ?? '');

            if (($roundChanged || $questionChanged) && $game->buzzed_player_id !== null) {
                throw ValidationException::withMessages([
                    'current_question_id' => __('messages.game.resolve_or_reset_buzz_first'),
                ]);
            }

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
                        'current_question_id' => __('messages.game.clue_not_in_round'),
                    ]);
                }

                $questionState = $game->questionStates()
                    ->where('question_id', $currentQuestionId)
                    ->lockForUpdate()
                    ->first();

                $questionWasAlreadyPlayed = $questionState !== null
                    && (int) $questionState->status === GameQuestionState::STATUS_PLAYED
                    && (int) $game->current_question_id !== (int) $currentQuestionId;

                if ($questionWasAlreadyPlayed) {
                    throw ValidationException::withMessages([
                        'current_question_id' => __('messages.game.clue_already_played'),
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

            $eventType = null;

            if ($roundChanged || $questionChanged) {
                $game->update([
                    'current_round_id' => $currentRoundId,
                    'current_question_id' => $currentQuestionId,
                    'buzzer_open' => $currentQuestionId !== null,
                    'buzzed_player_id' => null,
                    'state_version' => (int) $game->state_version + 1,
                ]);

                $eventType = $currentQuestionId === null
                    ? ($roundChanged ? 'round_changed' : 'question_closed')
                    : 'question_selected';
            }

            return [$game, $eventType];
        }, attempts: 3);

        $game->load([
            'currentRound',
            'currentQuestion',
            'buzzedPlayer',
            'players' => fn (HasMany $query) => $query->where('status', 1)->with('player'),
            'questionStates' => fn (HasMany $query) => $query->where('status', GameQuestionState::STATUS_PLAYED),
            'questionAttempts',
        ]);

        if ($eventType !== null) {
            $this->dispatchGameStateUpdate($game, $eventType);
        }

        return response()->json(['game' => new GameResource($game)])->header('Cache-Control', 'no-store');
    }

    public function addPlayer(StoreGamePlayerRequest $request, string $roomCode): JsonResponse
    {
        $validated = $request->validated();
        $playerToken = Str::random(64);
        $playerTokenHash = hash('sha256', $playerToken);

        [$game, $gamePlayer] = DB::transaction(function () use ($request, $roomCode, $validated, $playerTokenHash): array {
            $game = $this->findHostedGame($request, $roomCode, lockForUpdate: true);
            $playerIsActive = Player::query()
                ->whereKey($validated['player_id'])
                ->where('status', 1)
                ->lockForUpdate()
                ->exists();

            if (! $playerIsActive) {
                throw ValidationException::withMessages([
                    'player_id' => __('messages.game.player_inactive'),
                ]);
            }

            $gamePlayer = GamePlayer::query()
                ->where('game_id', $game->id)
                ->where('player_id', $validated['player_id'])
                ->lockForUpdate()
                ->first();

            if ($gamePlayer === null) {
                $gamePlayer = GamePlayer::query()->create([
                    'game_id' => $game->id,
                    'player_id' => $validated['player_id'],
                    'score' => 0,
                    'status' => 1,
                ]);
            } else {
                $gamePlayer->update(['status' => 1]);
            }

            $gamePlayer->forceFill(['access_token_hash' => $playerTokenHash])->save();
            $game->update(['state_version' => (int) $game->state_version + 1]);

            return [$game, $gamePlayer->load('player')];
        }, attempts: 3);

        $game->load([
            'currentRound',
            'currentQuestion',
            'buzzedPlayer',
            'players' => fn (HasMany $query) => $query->where('status', 1)->with('player'),
            'questionStates' => fn (HasMany $query) => $query->where('status', GameQuestionState::STATUS_PLAYED),
            'questionAttempts',
        ]);
        $this->dispatchGameStateUpdate($game, 'player_joined');

        return response()->json([
            'game_player' => new GamePlayerResource($gamePlayer),
            'player_token' => $playerToken,
        ], 201)->header('Cache-Control', 'no-store')->header('Pragma', 'no-cache');
    }

    public function buzz(Request $request, string $roomCode): JsonResponse
    {
        $validated = $request->validate([
            'player_id' => [
                'required',
                'integer',
                Rule::exists('players', 'id')->where('status', 1),
            ],
        ]);
        $playerTokenHash = GamePlayer::hashAccessToken($request->header('X-Game-Player-Token'));

        abort_if($playerTokenHash === null, 401, __('messages.game.player_authentication_required'));

        $game = DB::transaction(function () use ($roomCode, $validated, $playerTokenHash): Game {
            $game = Game::query()
                ->where('room_code', $roomCode)
                ->where('status', 1)
                ->lockForUpdate()
                ->firstOrFail();
            $gamePlayer = GamePlayer::query()
                ->where('game_id', $game->id)
                ->where('player_id', $validated['player_id'])
                ->where('status', 1)
                ->where('access_token_hash', $playerTokenHash)
                ->whereHas('player', fn (Builder $query) => $query->where('status', 1))
                ->lockForUpdate()
                ->first();

            if ($gamePlayer === null) {
                abort(403, __('messages.game.player_token_not_authorized'));
            }

            if ($game->current_question_id === null || ! $game->buzzer_open) {
                throw ValidationException::withMessages([
                    'player_id' => __('messages.game.buzzer_not_open'),
                ]);
            }

            if ($game->buzzed_player_id !== null) {
                throw ValidationException::withMessages([
                    'player_id' => __('messages.game.player_already_buzzed'),
                ]);
            }

            $attempt = GameQuestionAttempt::query()
                ->where('game_id', $game->id)
                ->where('question_id', $game->current_question_id)
                ->where('player_id', $gamePlayer->player_id)
                ->lockForUpdate()
                ->first();

            if ($attempt !== null && in_array($attempt->outcome, [
                GameQuestionAttempt::OUTCOME_CORRECT,
                GameQuestionAttempt::OUTCOME_INCORRECT,
            ], true)) {
                throw ValidationException::withMessages([
                    'player_id' => __('messages.game.player_already_answered_clue'),
                ]);
            }

            if ($attempt === null) {
                GameQuestionAttempt::query()->create([
                    'game_id' => $game->id,
                    'question_id' => $game->current_question_id,
                    'player_id' => $gamePlayer->player_id,
                    'outcome' => GameQuestionAttempt::OUTCOME_PENDING,
                    'points_awarded' => 0,
                ]);
            } else {
                $attempt->update([
                    'outcome' => GameQuestionAttempt::OUTCOME_PENDING,
                    'points_awarded' => 0,
                ]);
            }

            $game->update([
                'buzzer_open' => false,
                'buzzed_player_id' => $validated['player_id'],
                'state_version' => (int) $game->state_version + 1,
            ]);

            return $game;
        }, attempts: 3);

        $game->load([
            'currentRound',
            'currentQuestion',
            'buzzedPlayer',
            'players' => fn (HasMany $query) => $query->where('status', 1)->with('player'),
            'questionStates' => fn (HasMany $query) => $query->where('status', GameQuestionState::STATUS_PLAYED),
            'questionAttempts',
        ]);
        $this->dispatchGameStateUpdate($game, 'player_buzzed');

        return response()->json(['game' => new GameResource($game)])->header('Cache-Control', 'no-store');
    }

    public function resetBuzzer(Request $request, string $roomCode): JsonResponse
    {
        $game = DB::transaction(function () use ($request, $roomCode): Game {
            $game = $this->findHostedGame($request, $roomCode, lockForUpdate: true);

            if ($game->current_question_id === null) {
                throw ValidationException::withMessages([
                    'current_question_id' => __('messages.game.select_clue_before_reset'),
                ]);
            }

            if ($game->buzzed_player_id !== null) {
                GameQuestionAttempt::query()
                    ->where('game_id', $game->id)
                    ->where('question_id', $game->current_question_id)
                    ->where('player_id', $game->buzzed_player_id)
                    ->where('outcome', GameQuestionAttempt::OUTCOME_PENDING)
                    ->lockForUpdate()
                    ->update([
                        'outcome' => GameQuestionAttempt::OUTCOME_CANCELLED,
                        'points_awarded' => 0,
                    ]);
            }

            $game->update([
                'buzzer_open' => true,
                'buzzed_player_id' => null,
                'state_version' => (int) $game->state_version + 1,
            ]);

            return $game;
        }, attempts: 3);

        $game->load([
            'currentRound',
            'currentQuestion',
            'buzzedPlayer',
            'players' => fn (HasMany $query) => $query->where('status', 1)->with('player'),
            'questionStates' => fn (HasMany $query) => $query->where('status', GameQuestionState::STATUS_PLAYED),
            'questionAttempts',
        ]);
        $this->dispatchGameStateUpdate($game, 'buzzer_reset');

        return response()->json(['game' => new GameResource($game)])->header('Cache-Control', 'no-store');
    }

    public function resolveAnswer(ResolveGameAnswerRequest $request, string $roomCode): JsonResponse
    {
        $isCorrect = (bool) $request->validated('is_correct');

        [$game, $eventType] = DB::transaction(function () use ($request, $roomCode, $isCorrect): array {
            $game = $this->findHostedGame($request, $roomCode, lockForUpdate: true);

            if ($game->current_question_id === null || $game->buzzed_player_id === null || $game->buzzer_open) {
                throw ValidationException::withMessages([
                    'is_correct' => __('messages.game.no_buzz_to_resolve'),
                ]);
            }

            $gamePlayer = GamePlayer::query()
                ->where('game_id', $game->id)
                ->where('player_id', $game->buzzed_player_id)
                ->where('status', 1)
                ->whereHas('player', fn (Builder $query) => $query->where('status', 1))
                ->lockForUpdate()
                ->first();

            if ($gamePlayer === null) {
                throw ValidationException::withMessages([
                    'is_correct' => __('messages.game.buzzed_player_inactive'),
                ]);
            }

            $attempt = GameQuestionAttempt::query()
                ->where('game_id', $game->id)
                ->where('question_id', $game->current_question_id)
                ->where('player_id', $gamePlayer->player_id)
                ->where('outcome', GameQuestionAttempt::OUTCOME_PENDING)
                ->lockForUpdate()
                ->first();

            if ($attempt === null) {
                throw ValidationException::withMessages([
                    'is_correct' => __('messages.game.pending_attempt_not_found'),
                ]);
            }

            $question = Question::query()
                ->whereKey($game->current_question_id)
                ->lockForUpdate()
                ->firstOrFail();
            $clueValue = (int) $question->points;
            $pointsAwarded = $isCorrect ? $clueValue : -$clueValue;

            $gamePlayer->score = (int) $gamePlayer->score + $pointsAwarded;
            $gamePlayer->save();
            $attempt->update([
                'outcome' => $isCorrect
                    ? GameQuestionAttempt::OUTCOME_CORRECT
                    : GameQuestionAttempt::OUTCOME_INCORRECT,
                'points_awarded' => $pointsAwarded,
            ]);

            if ($isCorrect) {
                $game->update([
                    'current_question_id' => null,
                    'buzzer_open' => false,
                    'buzzed_player_id' => null,
                    'state_version' => (int) $game->state_version + 1,
                ]);

                return [$game, 'answer_correct'];
            }

            $eligiblePlayersRemain = GamePlayer::query()
                ->where('game_id', $game->id)
                ->where('status', 1)
                ->whereHas('player', fn (Builder $query) => $query->where('status', 1))
                ->whereNotIn('player_id', GameQuestionAttempt::query()
                    ->select('player_id')
                    ->where('game_id', $game->id)
                    ->where('question_id', $question->id)
                    ->whereIn('outcome', [
                        GameQuestionAttempt::OUTCOME_CORRECT,
                        GameQuestionAttempt::OUTCOME_INCORRECT,
                    ]))
                ->exists();

            $game->update([
                'current_question_id' => $eligiblePlayersRemain ? $game->current_question_id : null,
                'buzzer_open' => $eligiblePlayersRemain,
                'buzzed_player_id' => null,
                'state_version' => (int) $game->state_version + 1,
            ]);

            return [$game, $eligiblePlayersRemain ? 'answer_incorrect' : 'question_exhausted'];
        }, attempts: 3);

        $game->load([
            'currentRound',
            'currentQuestion',
            'buzzedPlayer',
            'players' => fn (HasMany $query) => $query->where('status', 1)->with('player'),
            'questionStates' => fn (HasMany $query) => $query->where('status', GameQuestionState::STATUS_PLAYED),
            'questionAttempts',
        ]);
        $this->dispatchGameStateUpdate($game, $eventType);

        return response()->json(['game' => new GameResource($game)])->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, string $roomCode): Response
    {
        $game = DB::transaction(function () use ($request, $roomCode): Game {
            $game = $this->findHostedGame($request, $roomCode, lockForUpdate: true);
            $gamePlayers = $game->players()->lockForUpdate()->get();
            if ($gamePlayers->isNotEmpty()) {
                $highestScore = $gamePlayers->max(fn (GamePlayer $gamePlayer): int => (int) $gamePlayer->score);
                $winningPlayers = $gamePlayers->filter(
                    fn (GamePlayer $gamePlayer): bool => (int) $gamePlayer->score === $highestScore,
                );
                $winnerId = $winningPlayers->count() === 1 ? $winningPlayers->first()->player_id : null;
                $endedAt = now();

                $history = GameHistory::query()->create([
                    'game_id' => $game->id,
                    'quizz_id' => $game->quizz_id,
                    'host_id' => $game->host_id,
                    'winner_id' => $winnerId,
                    'started_at' => $game->created_at ?? $endedAt,
                    'ended_at' => $endedAt,
                ]);

                foreach ($gamePlayers as $gamePlayer) {
                    PlayerHistory::query()->create([
                        'player_id' => $gamePlayer->player_id,
                        'match_id' => $history->id,
                        'final_score' => (int) $gamePlayer->score,
                        'is_winner' => (int) $gamePlayer->score === $highestScore,
                    ]);
                }
            }

            $game->questionAttempts()
                ->where('outcome', GameQuestionAttempt::OUTCOME_PENDING)
                ->update([
                    'outcome' => GameQuestionAttempt::OUTCOME_CANCELLED,
                    'points_awarded' => 0,
                ]);
            $game->update([
                'status' => 0,
                'buzzer_open' => false,
                'buzzed_player_id' => null,
                'state_version' => (int) $game->state_version + 1,
            ]);
            $game->players()->update([
                'status' => 0,
                'access_token_hash' => null,
            ]);

            return $game;
        }, attempts: 3);

        $this->dispatchGameStateUpdate($game->fresh(), 'game_ended');

        return response()->noContent();
    }

    private function authorizeGameView(Request $request, Game $game): void
    {
        $principal = $request->user();

        if ($principal instanceof User && (int) $game->host_id === (int) $principal->getAuthIdentifier()) {
            return;
        }

        $authenticatedGamePlayer = $request->attributes->get('game_player');

        if ($authenticatedGamePlayer instanceof GamePlayer && (int) $authenticatedGamePlayer->game_id === (int) $game->id) {
            return;
        }

        $playerTokenHash = GamePlayer::hashAccessToken($request->header('X-Game-Player-Token'));

        $isActiveParticipant = $playerTokenHash !== null && GamePlayer::query()
            ->where('game_id', $game->id)
            ->where('status', 1)
            ->where('access_token_hash', $playerTokenHash)
            ->whereHas('player', fn (Builder $query) => $query->where('status', 1))
            ->exists();

        abort_unless($isActiveParticipant, 404, __('messages.game.room_not_found'));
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

        $user = $request->user('sanctum');

        if (! $user instanceof User || (int) $game->host_id !== (int) $user->getAuthIdentifier()) {
            abort(403, __('messages.game.host_only'));
        }

        return $game;
    }

    private function dispatchGameStateUpdate(Game $game, string $type): void
    {
        try {
            GameStateUpdated::dispatch($game, $type);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function generateRoomCode(): string
    {
        do {
            $roomCode = Str::upper(Str::random(10));
        } while (Game::where('room_code', $roomCode)->exists());

        return $roomCode;
    }
}
