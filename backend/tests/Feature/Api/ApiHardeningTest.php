<?php

use App\Models\Answer;
use App\Models\Game;
use App\Models\Player;
use App\Models\Question;
use App\Models\Quizz;
use App\Models\Round;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('local users can manage games without email verification while production uses the admin allowlist', function () {
    $user = User::factory()->unverified()->create();
    config(['app.env' => 'production', 'app.api_admin_emails' => []]);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/quizzs', ['title' => 'General knowledge'])
        ->assertForbidden();

    config(['app.api_admin_emails' => [$user->email]]);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/quizzs', ['title' => 'General knowledge'])
        ->assertCreated();

    config(['app.env' => 'local', 'app.api_admin_emails' => []]);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/quizzs', ['title' => 'Friends trivia'])
        ->assertCreated();
});

test('an administrator can create answers with text, media, or both', function () {
    Storage::fake('public');
    $admin = User::factory()->create();
    config(['app.api_admin_emails' => [$admin->email]]);

    $quizz = Quizz::create(['title' => 'General knowledge']);
    $round = Round::create(['quizz_id' => $quizz->id, 'title' => 'Round 1', 'order' => 1]);
    $theme = Theme::create(['round_id' => $round->id, 'title' => 'History']);

    $response = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/questions', [
        'theme_id' => $theme->id,
        'content' => 'Who was the first president of the United States?',
        'type' => 'text',
        'points' => 100,
    ]);

    $response->assertCreated()
        ->assertJsonMissingPath('question.answer');

    $question = Question::firstOrFail();
    expect($question->theme_id)->toBe($theme->id);

    $this->postJson('/api/v1/questions/'.$question->id.'/answers', [
        'content' => 'George Washington',
    ])->assertCreated()
        ->assertJsonPath('answer.content', 'George Washington')
        ->assertJsonMissingPath('answer.type')
        ->assertJsonMissingPath('answer.is_correct');

    $this->postJson('/api/v1/questions/'.$question->id.'/answers', [
        'content' => 'Legacy typed answer payload',
        'type' => 'text',
    ])->assertUnprocessable()->assertJsonValidationErrors('type');

    $answer = Answer::query()->where('question_id', $question->id)->firstOrFail();
    expect($answer->content)->toBe('George Washington')
        ->and($answer->media_path)->toBeNull();

    $this->patch('/api/v1/questions/'.$question->id.'/answers/'.$answer->id, [
        'content' => 'George Washington, the first US president.',
        'media' => UploadedFile::fake()->image('answer.png'),
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('answer.content', 'George Washington, the first US president.')
        ->assertJsonPath('answer.media_mime_type', 'image/png')
        ->assertJsonMissingPath('answer.type')
        ->assertJsonMissingPath('answer.is_correct');

    $mediaPath = $answer->fresh()->media_path;
    expect($mediaPath)->not->toBeNull();
    Storage::disk('public')->assertExists($mediaPath);

    $this->patchJson('/api/v1/questions/'.$question->id.'/answers/'.$answer->id, [
        'remove_media' => true,
    ])->assertOk()->assertJsonPath('answer.media_url', null);
    Storage::disk('public')->assertMissing($mediaPath);

    $this->post('/api/v1/questions/'.$question->id.'/answers', [
        'media' => UploadedFile::fake()->image('media-only.png'),
    ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('answer.content', null)
        ->assertJsonPath('answer.media_mime_type', 'image/png');

    $this->postJson('/api/v1/questions/'.$question->id.'/answers', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['content', 'media']);

    foreach ([
        ['answer.wav', 'audio/wav'],
        ['answer.mp4', 'video/mp4'],
    ] as [$fileName, $mimeType]) {
        $this->post('/api/v1/questions/'.$question->id.'/answers', [
            'media' => UploadedFile::fake()->create($fileName, 100, $mimeType),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('answer.media_mime_type', $mimeType);
    }

    $this->post('/api/v1/questions/'.$question->id.'/answers', [
        'content' => 'Unsupported attachment',
        'media' => UploadedFile::fake()->create('answer.pdf', 100, 'application/pdf'),
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('media');

    $this->patchJson('/api/v1/questions/'.$question->id, ['status' => 0])->assertOk();
    $this->getJson('/api/v1/questions/'.$question->id)->assertOk()->assertJsonPath('question.status', 0);
    $this->getJson('/api/v1/questions?status=0')->assertOk()->assertJsonFragment(['id' => $question->id]);
});

test('round creation validates against the quizzs table and accepts an active quiz', function () {
    $admin = User::factory()->create();
    config(['app.api_admin_emails' => [$admin->email]]);
    $quizz = Quizz::create(['title' => 'General knowledge']);

    $this->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/rounds', [
            'quizz_id' => $quizz->id,
            'title' => 'Round One',
            'order' => 1,
        ])
        ->assertCreated()
        ->assertJsonPath('round.title', 'Round One');
});

test('player score and status can be updated and inactive profiles remain retrievable', function () {
    $admin = User::factory()->create();
    config(['app.api_admin_emails' => [$admin->email]]);

    $this->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/players', [
            'name' => 'Player One',
            'points' => 5000,
        ])
        ->assertCreated()
        ->assertJsonPath('player.points', 0);

    $player = Player::firstOrFail();
    $this->postJson('/api/v1/players', ['name' => 'Player Two'])->assertCreated();
    expect(Player::query()->distinct()->count('code'))->toBe(2);

    $this->deleteJson('/api/v1/players/'.$player->id)->assertOk();
    $this->getJson('/api/v1/players/'.$player->id)->assertOk()->assertJsonPath('status', 0);
    $this->getJson('/api/v1/players?status=0')->assertOk()->assertJsonFragment(['id' => $player->id]);

    $this->patchJson('/api/v1/players/'.$player->id, [
        'code' => 'ABC123',
        'points' => 25,
        'status' => 1,
    ])->assertOk()->assertJsonPath('player.points', 25)->assertJsonPath('player.status', 1);
});

test('a reconnect by room code returns the active game round and question', function () {
    $admin = User::factory()->create();
    config(['app.api_admin_emails' => [$admin->email]]);

    $quizz = Quizz::create(['title' => 'Friends game']);
    $round = Round::create(['quizz_id' => $quizz->id, 'title' => 'Final round', 'order' => 1]);
    $theme = Theme::create(['round_id' => $round->id, 'title' => 'Final theme']);
    $question = Question::create([
        'theme_id' => $theme->id,
        'content' => 'What is 2 + 2?',
        'type' => 'text',
        'points' => 100,
    ]);
    $game = Game::create([
        'quizz_id' => $quizz->id,
        'host_id' => $admin->id,
        'room_code' => 'ABC123',
        'current_round_id' => $round->id,
        'current_question_id' => $question->id,
    ]);

    $this->actingAs($admin, 'sanctum')
        ->getJson('/api/v1/games/'.$game->room_code.'/state')
        ->assertOk()
        ->assertJsonPath('game.current_round.id', $round->id)
        ->assertJsonPath('game.current_question.id', $question->id)
        ->assertJsonMissingPath('game.current_question.answer');
});
