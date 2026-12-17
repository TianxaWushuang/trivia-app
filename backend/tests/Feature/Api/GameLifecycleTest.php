<?php

use App\Events\GameStateUpdated;
use App\Models\Game;
use App\Models\Player;
use App\Models\Question;
use App\Models\Quizz;
use App\Models\Round;
use App\Models\Theme;
use App\Models\User;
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
    expect($game->room_code)->toMatch('/^[A-Z0-9]{6}$/')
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

    $this->actingAs($host, 'sanctum')
        ->patchJson('/api/v1/games/'.$game->room_code.'/state', [
            'current_round_id' => $round->id,
            'current_question_id' => $question->id,
        ])
        ->assertOk()
        ->assertJsonPath('game.current_round.id', $round->id)
        ->assertJsonPath('game.current_question.id', $question->id)
        ->assertJsonPath('game.question_states.0.question_id', $question->id)
        ->assertJsonPath('game.question_states.0.played', true);

    $this->patchJson('/api/v1/games/'.$game->room_code.'/state', [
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

    expect($game->fresh()->status)->toBe(0);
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

    $this->actingAs($host, 'sanctum')
        ->patchJson('/api/v1/games/'.$game->room_code.'/state', [
            'current_round_id' => $round->id,
            'current_question_id' => $question->id,
        ])
        ->assertOk()
        ->assertJsonPath('game.buzzer_open', true)
        ->assertJsonPath('game.buzzed_player_id', null);

    $this->postJson('/api/v1/games/'.$game->room_code.'/players', [
        'player_id' => $player->id,
    ])->assertCreated()
        ->assertJsonPath('game_player.player_id', $player->id);

    $this->postJson('/api/v1/games/'.$game->room_code.'/buzz', [
        'player_id' => $player->id,
    ])->assertOk()
        ->assertJsonPath('game.buzzer_open', false)
        ->assertJsonPath('game.buzzed_player_id', $player->id);

    $this->postJson('/api/v1/games/'.$game->room_code.'/buzz', [
        'player_id' => $player->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('player_id');

    $this->postJson('/api/v1/games/'.$game->room_code.'/buzz/reset')
        ->assertOk()
        ->assertJsonPath('game.buzzer_open', true)
        ->assertJsonPath('game.buzzed_player_id', null);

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
});
