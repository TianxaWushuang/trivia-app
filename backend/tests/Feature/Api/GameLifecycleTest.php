<?php

use App\Events\GameStateUpdated;
use App\Models\Game;
use App\Models\GameHistory;
use App\Models\GamePlayer;
use App\Models\GameQuestionAttempt;
use App\Models\Player;
use App\Models\PlayerHistory;
use App\Models\Question;
use App\Models\Quizz;
use App\Models\Round;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Event;

test('an authenticated host can create a game room', function () {
    $host = User::factory()->unverified()->create();
    $quizz = Quizz::create(['title' => 'Friends quiz']);

    $response = $this->actingAs($host, 'sanctum')
        ->postJson('/api/v1/games', ['quizz_id' => $quizz->id]);

    $response->assertCreated()
        ->assertJsonPath('game.quizz_id', $quizz->id)
        ->assertJsonPath('game.host_id', $host->id)
        ->assertJsonPath('game.status', 1)
        ->assertJsonPath('game.question_states', []);

    $game = Game::firstOrFail();
    expect($game->room_code)->toMatch('/^[A-Z0-9]{10}$/')
        ->and($game->current_round_id)->toBeNull()
        ->and($game->current_question_id)->toBeNull();
});

test('the host can advance and end a game, while another user cannot change its state', function () {
    $host = User::factory()->create();
    $otherUser = User::factory()->create();
    $quizz = Quizz::create(['title' => 'Friends quiz']);
    $round = Round::create(['quizz_id' => $quizz->id, 'title' => 'Round one', 'order' => 1]);
    $theme = Theme::create(['round_id' => $round->id, 'title' => 'General']);
    $question = Question::create([
        'theme_id' => $theme->id,
        'content' => 'What is 2 + 2?',
        'type' => 'text',
        'points' => 100,
    ]);
    $game = Game::create([
        'quizz_id' => $quizz->id,
        'host_id' => $host->id,
        'room_code' => 'ROOM42',
        'status' => 1,
    ]);

    $this->actingAs($otherUser, 'sanctum')
        ->patchJson('/api/v1/games/'.$game->room_code.'/state', [
            'current_round_id' => $round->id,
            'current_question_id' => $question->id,
        ])
        ->assertForbidden();

    $this->getJson('/api/v1/games/'.$game->room_code.'/state')->assertNotFound();

    $this->actingAs($host, 'sanctum')
        ->patchJson('/api/v1/games/'.$game->room_code.'/state', [
            'current_round_id' => $round->id,
            'current_question_id' => $question->id,
        ])
        ->assertOk()
        ->assertJsonPath('game.current_round.id', $round->id)
        ->assertJsonPath('game.current_question.id', $question->id)
        ->assertJsonPath('game.state_version', 1)
        ->assertJsonPath('game.question_states.0.question_id', $question->id)
        ->assertJsonPath('game.question_states.0.played', true);

    $this->actingAs($host, 'sanctum')
        ->patchJson('/api/v1/games/'.$game->room_code.'/state', [
            'current_question_id' => $question->id,
        ])->assertOk();

    $this->patchJson('/api/v1/games/'.$game->room_code.'/state', [
        'current_question_id' => null,
    ])->assertOk()
        ->assertJsonPath('game.current_question_id', null)
        ->assertJsonPath('game.question_states.0.question_id', $question->id);

    $this->patchJson('/api/v1/games/'.$game->room_code.'/state', [
        'current_question_id' => $question->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('current_question_id');

    $this->getJson('/api/v1/games/'.$game->room_code.'/state')
        ->assertOk()
        ->assertJsonPath('game.current_question_id', null)
        ->assertJsonPath('game.question_states.0.question_id', $question->id);

    $secondGame = Game::create([
        'quizz_id' => $quizz->id,
        'host_id' => $host->id,
        'room_code' => 'ROOM44',
        'status' => 1,
    ]);
    $this->patchJson('/api/v1/games/'.$secondGame->room_code.'/state', [
        'current_round_id' => $round->id,
        'current_question_id' => $question->id,
    ])->assertOk();

    $this->deleteJson('/api/v1/games/'.$game->room_code)->assertNoContent();

    expect($game->fresh()->status)->toBe(0)
        ->and(GameHistory::query()->where('game_id', $game->id)->exists())->toBeFalse();
    $this->getJson('/api/v1/games/'.$game->room_code.'/state')->assertNotFound();
});

test('a host cannot put a question from another round on the game display', function () {
    $host = User::factory()->create();
    $quizz = Quizz::create(['title' => 'Friends quiz']);
    $otherQuizz = Quizz::create(['title' => 'Other quiz']);
    $round = Round::create(['quizz_id' => $quizz->id, 'title' => 'Round one', 'order' => 1]);
    $otherRound = Round::create(['quizz_id' => $otherQuizz->id, 'title' => 'Other round', 'order' => 1]);
    $theme = Theme::create(['round_id' => $otherRound->id, 'title' => 'Other theme']);
    $question = Question::create([
        'theme_id' => $theme->id,
        'content' => 'Question from another quiz',
        'type' => 'text',
        'points' => 100,
    ]);
    $game = Game::create([
        'quizz_id' => $quizz->id,
        'host_id' => $host->id,
        'room_code' => 'ROOM43',
        'status' => 1,
    ]);

    $this->actingAs($host, 'sanctum')
        ->patchJson('/api/v1/games/'.$game->room_code.'/state', [
            'current_round_id' => $round->id,
            'current_question_id' => $question->id,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('current_question_id');
});

test('selecting a clue opens the buzzer and the first active player buzz claims it', function () {
    $host = User::factory()->create();
    $quizz = Quizz::create(['title' => 'Buzz quiz']);
    $round = Round::create(['quizz_id' => $quizz->id, 'title' => 'Round one', 'order' => 1]);
    $theme = Theme::create(['round_id' => $round->id, 'title' => 'General']);
    $question = Question::create([
        'theme_id' => $theme->id,
        'content' => 'Who buzzed first?',
        'type' => 'text',
        'points' => 200,
    ]);
    $player = Player::create(['name' => 'Ada', 'code' => 'ADA123', 'status' => 1]);
    $game = Game::create([
        'quizz_id' => $quizz->id,
        'host_id' => $host->id,
        'room_code' => 'BUZZ42',
        'status' => 1,
    ]);

    Event::fake([GameStateUpdated::class]);

    expect((new GameStateUpdated($game, 'test'))->broadcastOn()[0])
        ->toBeInstanceOf(PrivateChannel::class);

    $this->actingAs($host, 'sanctum')
        ->patchJson('/api/v1/games/'.$game->room_code.'/state', [
            'current_round_id' => $round->id,
            'current_question_id' => $question->id,
        ])
        ->assertOk()
        ->assertJsonPath('game.buzzer_open', true)
        ->assertJsonPath('game.buzzed_player_id', null);

    $addPlayerResponse = $this->postJson('/api/v1/games/'.$game->room_code.'/players', [
        'player_id' => $player->id,
    ])->assertCreated()
        ->assertJsonPath('game_player.player_id', $player->id)
        ->assertJsonPath('game_player.player.name', 'Ada')
        ->assertJsonMissingPath('game_player.player.code')
        ->assertJsonMissingPath('game_player.access_token_hash')
        ->assertHeader('Cache-Control', 'no-store, private');
    $playerToken = $addPlayerResponse->json('player_token');

    expect($playerToken)->toBeString()->toHaveLength(64)
        ->and($playerToken)->not->toBe($addPlayerResponse->json('game_player.access_token_hash'));

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->getJson('/api/v1/games/'.$game->room_code.'/state')
        ->assertNotFound();

    $this->withHeader('X-Game-Player-Token', 'invalid-token')
        ->postJson('/api/v1/games/'.$game->room_code.'/buzz', ['player_id' => $player->id])
        ->assertUnauthorized();

    $this->withHeader('X-Game-Player-Token', $playerToken)
        ->getJson('/api/v1/games/'.$game->room_code.'/state')
        ->assertOk()
        ->assertJsonPath('game.current_question_id', $question->id);

    $this->withHeader('X-Game-Player-Token', $playerToken)
        ->postJson('/api/v1/games/'.$game->room_code.'/buzz', [
            'player_id' => $player->id,
        ])->assertOk()
        ->assertJsonPath('game.buzzer_open', false)
        ->assertJsonPath('game.buzzed_player_id', $player->id);

    $this->actingAs($host, 'sanctum')
        ->patchJson('/api/v1/games/'.$game->room_code.'/state', [
            'current_round_id' => $round->id,
            'current_question_id' => $question->id,
        ])->assertOk()
        ->assertJsonPath('game.buzzer_open', false)
        ->assertJsonPath('game.buzzed_player_id', $player->id);

    $this->withHeader('X-Game-Player-Token', $playerToken)
        ->postJson('/api/v1/games/'.$game->room_code.'/buzz', [
            'player_id' => $player->id,
        ])->assertUnprocessable()
        ->assertJsonValidationErrors('player_id');

    $this->actingAs($host, 'sanctum')
        ->postJson('/api/v1/games/'.$game->room_code.'/buzz/reset')
        ->assertOk()
        ->assertJsonPath('game.buzzer_open', true)
        ->assertJsonPath('game.buzzed_player_id', null);

    $this->withHeader('X-Game-Player-Token', $playerToken)
        ->postJson('/api/v1/games/'.$game->room_code.'/buzz', ['player_id' => $player->id])
        ->assertOk()
        ->assertJsonPath('game.buzzed_player_id', $player->id);

    $this->actingAs($host, 'sanctum')
        ->postJson('/api/v1/games/'.$game->room_code.'/buzz/reset')
        ->assertOk()
        ->assertJsonPath('game.buzzer_open', true);

    Event::assertDispatched(GameStateUpdated::class, function (GameStateUpdated $event): bool {
        return $event->type === 'question_selected';
    });
    Event::assertDispatched(GameStateUpdated::class, function (GameStateUpdated $event): bool {
        return $event->type === 'player_joined';
    });
    Event::assertDispatched(GameStateUpdated::class, function (GameStateUpdated $event): bool {
        return $event->type === 'player_buzzed';
    });
    Event::assertDispatched(GameStateUpdated::class, function (GameStateUpdated $event): bool {
        return $event->type === 'buzzer_reset';
    });
    expect($game->fresh())
        ->buzzer_open->toBeTrue()
        ->buzzed_player_id->toBeNull();

    $this->actingAs($host, 'sanctum')
        ->deleteJson('/api/v1/games/'.$game->room_code)
        ->assertNoContent();

    Event::assertDispatched(GameStateUpdated::class, function (GameStateUpdated $event): bool {
        return $event->type === 'game_ended';
    });

    $membership = GamePlayer::query()->where('game_id', $game->id)->firstOrFail();
    expect($membership->status)->toBe(0)
        ->and($membership->access_token_hash)->toBeNull()
        ->and(GameQuestionAttempt::query()->where('game_id', $game->id)->value('outcome'))
        ->toBe(GameQuestionAttempt::OUTCOME_CANCELLED);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->withHeader('X-Game-Player-Token', $playerToken)
        ->getJson('/api/v1/games/'.$game->room_code.'/state')
        ->assertNotFound();
});

test('Jeopardy scoring reopens a missed clue for eligible players and records the final result', function () {
    $host = User::factory()->create();
    $quizz = Quizz::create(['title' => 'Final score quiz']);
    $round = Round::create(['quizz_id' => $quizz->id, 'title' => 'Round one', 'order' => 1]);
    $theme = Theme::create(['round_id' => $round->id, 'title' => 'Geography']);
    $question = Question::create([
        'theme_id' => $theme->id,
        'content' => 'What is the capital of France?',
        'type' => 'text',
        'points' => 300,
    ]);
    $players = [
        Player::create(['name' => 'Ada Lovelace', 'code' => 'ADA300', 'status' => 1]),
        Player::create(['name' => 'Grace Hopper', 'code' => 'GRA300', 'status' => 1]),
    ];
    $game = Game::create([
        'quizz_id' => $quizz->id,
        'host_id' => $host->id,
        'room_code' => 'JEOP300',
        'status' => 1,
    ]);
    Event::fake([GameStateUpdated::class]);

    $this->actingAs($host, 'sanctum')
        ->patchJson('/api/v1/games/'.$game->room_code.'/state', [
            'current_round_id' => $round->id,
            'current_question_id' => $question->id,
        ])->assertOk()
        ->assertJsonPath('game.state_version', 1);

    $playerTokens = [];

    foreach ($players as $player) {
        $playerTokens[] = $this->actingAs($host, 'sanctum')
            ->postJson('/api/v1/games/'.$game->room_code.'/players', ['player_id' => $player->id])
            ->assertCreated()
            ->json('player_token');
    }

    $this->withHeader('X-Game-Player-Token', $playerTokens[0])
        ->postJson('/api/v1/games/'.$game->room_code.'/buzz', ['player_id' => $players[0]->id])
        ->assertOk();

    $this->actingAs($host, 'sanctum')
        ->postJson('/api/v1/games/'.$game->room_code.'/resolve', ['is_correct' => false])
        ->assertOk()
        ->assertJsonPath('game.current_question_id', $question->id)
        ->assertJsonPath('game.buzzer_open', true);

    expect(GamePlayer::query()->where('game_id', $game->id)->where('player_id', $players[0]->id)->value('score'))
        ->toBe(-300);

    $this->withHeader('X-Game-Player-Token', $playerTokens[0])
        ->postJson('/api/v1/games/'.$game->room_code.'/buzz', ['player_id' => $players[0]->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('player_id');

    $this->withHeader('X-Game-Player-Token', $playerTokens[1])
        ->postJson('/api/v1/games/'.$game->room_code.'/buzz', ['player_id' => $players[1]->id])
        ->assertOk();

    $this->actingAs($host, 'sanctum')
        ->postJson('/api/v1/games/'.$game->room_code.'/resolve', ['is_correct' => true])
        ->assertOk()
        ->assertJsonPath('game.current_question_id', null)
        ->assertJsonPath('game.buzzer_open', false);

    expect(GamePlayer::query()->where('game_id', $game->id)->where('player_id', $players[1]->id)->value('score'))
        ->toBe(300)
        ->and(GameQuestionAttempt::query()->where('game_id', $game->id)->where('player_id', $players[0]->id)->value('outcome'))
        ->toBe(GameQuestionAttempt::OUTCOME_INCORRECT)
        ->and(GameQuestionAttempt::query()->where('game_id', $game->id)->where('player_id', $players[1]->id)->value('outcome'))
        ->toBe(GameQuestionAttempt::OUTCOME_CORRECT);

    $this->actingAs($host, 'sanctum')
        ->deleteJson('/api/v1/games/'.$game->room_code)
        ->assertNoContent();

    $history = GameHistory::query()->where('game_id', $game->id)->firstOrFail();
    expect($history->winner_id)->toBe($players[1]->id)
        ->and(PlayerHistory::query()->where('match_id', $history->id)->where('player_id', $players[0]->id)->value('final_score'))
        ->toBe(-300)
        ->and(PlayerHistory::query()->where('match_id', $history->id)->where('player_id', $players[1]->id)->value('is_winner'))
        ->toBeTrue()
        ->and($players[1]->fresh()->total_games)->toBe(1)
        ->and($players[1]->fresh()->total_wins)->toBe(1);
});

test('tied Jeopardy scores keep all co-winners without choosing an arbitrary winner', function () {
    $host = User::factory()->create();
    $quizz = Quizz::create(['title' => 'Tie score quiz']);
    $players = [
        Player::create(['name' => 'Player One', 'code' => 'TIE001', 'status' => 1]),
        Player::create(['name' => 'Player Two', 'code' => 'TIE002', 'status' => 1]),
    ];
    $game = Game::create([
        'quizz_id' => $quizz->id,
        'host_id' => $host->id,
        'room_code' => 'TIEGAME01',
        'status' => 1,
    ]);

    foreach ($players as $player) {
        GamePlayer::create([
            'game_id' => $game->id,
            'player_id' => $player->id,
            'score' => 500,
            'status' => 1,
        ]);
    }

    $this->actingAs($host, 'sanctum')
        ->deleteJson('/api/v1/games/'.$game->room_code)
        ->assertNoContent();

    $history = GameHistory::query()->where('game_id', $game->id)->firstOrFail();
    expect($history->winner_id)->toBeNull()
        ->and(PlayerHistory::query()->where('match_id', $history->id)->where('is_winner', true)->count())
        ->toBe(2);
});

test('a Jeopardy clue closes when every active player has answered incorrectly', function () {
    $host = User::factory()->create();
    $quizz = Quizz::create(['title' => 'Exhausted clue quiz']);
    $round = Round::create(['quizz_id' => $quizz->id, 'title' => 'Round one', 'order' => 1]);
    $theme = Theme::create(['round_id' => $round->id, 'title' => 'Science']);
    $question = Question::create([
        'theme_id' => $theme->id,
        'content' => 'A clue no one knows',
        'type' => 'text',
        'points' => 100,
    ]);
    $players = [
        Player::create(['name' => 'Player Alpha', 'code' => 'ALP100', 'status' => 1]),
        Player::create(['name' => 'Player Beta', 'code' => 'BET100', 'status' => 1]),
    ];
    $game = Game::create([
        'quizz_id' => $quizz->id,
        'host_id' => $host->id,
        'room_code' => 'MISS100',
        'status' => 1,
    ]);
    Event::fake([GameStateUpdated::class]);

    $this->actingAs($host, 'sanctum')
        ->patchJson('/api/v1/games/'.$game->room_code.'/state', [
            'current_round_id' => $round->id,
            'current_question_id' => $question->id,
        ])->assertOk();

    $playerTokens = [];

    foreach ($players as $player) {
        $playerTokens[] = $this->actingAs($host, 'sanctum')
            ->postJson('/api/v1/games/'.$game->room_code.'/players', ['player_id' => $player->id])
            ->assertCreated()
            ->json('player_token');
    }

    foreach ($players as $index => $player) {
        $this->withHeader('X-Game-Player-Token', $playerTokens[$index])
            ->postJson('/api/v1/games/'.$game->room_code.'/buzz', ['player_id' => $player->id])
            ->assertOk();

        $response = $this->actingAs($host, 'sanctum')
            ->postJson('/api/v1/games/'.$game->room_code.'/resolve', ['is_correct' => false])
            ->assertOk();

        if ($index === 0) {
            $response->assertJsonPath('game.current_question_id', $question->id)
                ->assertJsonPath('game.buzzer_open', true);
        } else {
            $response->assertJsonPath('game.current_question_id', null)
                ->assertJsonPath('game.buzzer_open', false);
        }
    }

    expect(GamePlayer::query()->where('game_id', $game->id)->orderBy('id')->pluck('score')->all())
        ->toBe([-100, -100])
        ->and(GameQuestionAttempt::query()->where('game_id', $game->id)->where('outcome', GameQuestionAttempt::OUTCOME_INCORRECT)->count())
        ->toBe(2);
});
