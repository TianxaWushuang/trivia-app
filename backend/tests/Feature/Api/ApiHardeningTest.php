<?php

use App\Events\GameStateUpdated;
use App\Models\Answer;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\GameQuestionAttempt;
use App\Models\Player;
use App\Models\Question;
use App\Models\Quizz;
use App\Models\Round;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

test('email verification remains optional but administrative access always requires the allowlist', function () {
    $user = User::factory()->unverified()->create();
    config(['app.env' => 'local', 'app.api_admin_emails' => []]);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/quizzs', ['title' => 'General knowledge'])
        ->assertForbidden();

    config(['app.env' => 'production', 'app.api_admin_emails' => [$user->email]]);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/quizzs', ['title' => 'General knowledge'])
        ->assertCreated();

    config(['app.env' => 'local', 'app.api_admin_emails' => [$user->email]]);
    $this->postJson('/api/v1/quizzs', ['title' => 'Friends trivia'])->assertCreated();
});

test('an email-less user can be granted administrator access by username', function () {
    $admin = User::factory()->create([
        'email' => null,
        'username' => 'local-admin',
    ]);
    config(['app.api_admin_emails' => [], 'app.api_admin_usernames' => ['local-admin']]);

    $this->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/quizzs', ['title' => 'Quiz local'])
        ->assertCreated();
});

test('API authentication, validation, and missing-resource errors are returned in French', function () {
    $this->postJson('/api/v1/games', [])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Vous devez vous authentifier pour accéder à cette ressource.');

    $this->postJson('/api/register', [])->assertUnprocessable()
        ->assertJsonPath('message', 'Les données fournies sont invalides.')
        ->assertJsonValidationErrors(['name', 'username', 'password']);

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->getJson('/api/v1/players/999999')
        ->assertNotFound()
        ->assertJsonPath('message', 'La ressource demandée est introuvable.');
});

test('a deactivated account cannot continue using an existing api token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('session')->plainTextToken;
    $user->forceFill(['status' => 0])->save();

    $this->withToken($token)
        ->getJson('/api/v1/players')
        ->assertForbidden()
        ->assertJsonPath('message', 'Ce compte est désactivé.');
});

test('an administrator can create answers with text, media, or both', function () {
    Storage::fake('public');
    Storage::fake('local');
    $fakePng = static fn (string $fileName): UploadedFile => UploadedFile::fake()->create(
        $fileName,
        1,
        'image/png',
    );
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

    $this->patchJson('/api/v1/questions/'.$question->id, ['type' => 'image'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('media');

    $this->patch('/api/v1/questions/'.$question->id, [
        'type' => 'image',
        'media' => $fakePng('question.png'),
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('question.type', 'image');

    $this->patchJson('/api/v1/questions/'.$question->id, ['type' => 'text'])
        ->assertOk()
        ->assertJsonPath('question.media_url', null);

    $this->postJson('/api/v1/questions', [
        'theme_id' => $theme->id,
        'content' => 'A duplicate point value',
        'type' => 'text',
        'points' => 100,
    ])->assertUnprocessable()->assertJsonValidationErrors('points');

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
        'media' => $fakePng('answer.png'),
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('answer.content', 'George Washington, the first US president.')
        ->assertJsonPath('answer.media_mime_type', 'image/png')
        ->assertJsonMissingPath('answer.type')
        ->assertJsonMissingPath('answer.is_correct');

    $mediaPath = $answer->fresh()->media_path;
    expect($mediaPath)->not->toBeNull();
    Storage::disk('local')->assertExists($mediaPath);
    Storage::disk('public')->assertMissing($mediaPath);

    $this->patch('/api/v1/questions/'.$question->id.'/answers/'.$answer->id, [
        'remove_media' => true,
        'media' => $fakePng('replacement.png'),
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('media');

    $this->patchJson('/api/v1/questions/'.$question->id.'/answers/'.$answer->id, [
        'remove_media' => true,
    ])->assertOk()->assertJsonPath('answer.media_url', null);
    Storage::disk('local')->assertMissing($mediaPath);

    $mediaOnlyAnswerResponse = $this->post('/api/v1/questions/'.$question->id.'/answers', [
        'media' => $fakePng('media-only.png'),
    ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('answer.content', null)
        ->assertJsonPath('answer.media_mime_type', 'image/png');

    $mediaOnlyAnswer = Answer::query()->where('question_id', $question->id)->latest('id')->firstOrFail();
    $mediaUrl = $mediaOnlyAnswerResponse->json('answer.media_url');
    expect($mediaUrl)->toBe(route('api.v1.questions.answers.media', [
        'question' => $question->id,
        'answer' => $mediaOnlyAnswer->id,
    ]));

    $this->actingAs(User::factory()->create(), 'sanctum')
        ->get($mediaUrl)
        ->assertForbidden();

    $this->actingAs($admin, 'sanctum')
        ->get($mediaUrl)
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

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
    $this->getJson('/api/v1/questions')->assertOk()->assertJsonFragment(['id' => $question->id]);
});

test('previously public answer media can be moved to private storage without loading it all into memory', function () {
    Storage::fake('public');
    Storage::fake('local');
    Storage::disk('public')->put('answers/legacy-answer.bin', str_repeat('answer-data-', 1024));

    $this->artisan('app:protect-answer-media')->assertExitCode(0);

    Storage::disk('public')->assertMissing('answers/legacy-answer.bin');
    Storage::disk('local')->assertExists('answers/legacy-answer.bin');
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

    $this->postJson('/api/v1/rounds', [
        'quizz_id' => $quizz->id,
        'title' => 'A duplicate round position',
        'order' => 1,
    ])->assertUnprocessable()->assertJsonValidationErrors('order');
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
    $this->getJson('/api/v1/players')->assertOk()->assertJsonFragment(['id' => $player->id]);

    $this->patchJson('/api/v1/players/'.$player->id, [
        'code' => 'ABC123',
        'points' => 25,
        'status' => 1,
    ])->assertOk()->assertJsonPath('player.points', 25)->assertJsonPath('player.status', 1);
});

test('players created directly still receive unique codes', function () {
    $firstPlayer = Player::create(['name' => 'Direct Player One']);
    $secondPlayer = Player::create(['name' => 'Direct Player Two']);

    expect($firstPlayer->code)->toMatch('/^[A-Z0-9]{6}$/')
        ->and($secondPlayer->code)->toMatch('/^[A-Z0-9]{6}$/')
        ->and($firstPlayer->code)->not->toBe($secondPlayer->code);
});

test('deactivating a player revokes their active game participant credentials', function () {
    $admin = User::factory()->create();
    config(['app.api_admin_emails' => [$admin->email]]);

    $player = Player::create(['name' => 'Player One', 'code' => 'REV123', 'status' => 1]);
    $quizz = Quizz::create(['title' => 'Revocation quiz']);
    $round = Round::create(['quizz_id' => $quizz->id, 'title' => 'Round one', 'order' => 1]);
    $theme = Theme::create(['round_id' => $round->id, 'title' => 'General']);
    $question = Question::create([
        'theme_id' => $theme->id,
        'content' => 'A clue',
        'type' => 'text',
        'points' => 100,
    ]);
    $game = Game::create([
        'quizz_id' => $quizz->id,
        'host_id' => $admin->id,
        'room_code' => 'REVOKE42',
        'current_round_id' => $round->id,
        'current_question_id' => $question->id,
        'buzzer_open' => false,
        'buzzed_player_id' => $player->id,
        'status' => 1,
    ]);
    $gamePlayer = GamePlayer::create([
        'game_id' => $game->id,
        'player_id' => $player->id,
        'score' => 0,
        'status' => 1,
    ]);
    $gamePlayer->forceFill(['access_token_hash' => hash('sha256', str_repeat('a', 64))])->save();
    $attempt = GameQuestionAttempt::create([
        'game_id' => $game->id,
        'question_id' => $question->id,
        'player_id' => $player->id,
        'outcome' => GameQuestionAttempt::OUTCOME_PENDING,
        'points_awarded' => 0,
    ]);
    Event::fake([GameStateUpdated::class]);

    $this->actingAs($admin, 'sanctum')
        ->deleteJson('/api/v1/players/'.$player->id)
        ->assertOk();

    expect($gamePlayer->fresh()->status)->toBe(0)
        ->and($gamePlayer->fresh()->access_token_hash)->toBeNull()
        ->and($game->fresh()->buzzed_player_id)->toBeNull()
        ->and($game->fresh()->buzzer_open)->toBeTrue()
        ->and($game->fresh()->state_version)->toBe(1)
        ->and($attempt->fresh()->outcome)->toBe(GameQuestionAttempt::OUTCOME_CANCELLED);

    Event::assertDispatched(GameStateUpdated::class, function (GameStateUpdated $event) use ($game): bool {
        return $event->game->is($game) && $event->type === 'player_deactivated';
    });
});

test('email-less accounts receive a French explanation when requesting email verification', function () {
    $user = User::factory()->create(['email' => null]);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/email/verification-notification')
        ->assertConflict()
        ->assertJsonPath('message', 'Un compte sans adresse courriel ne peut pas être vérifié.');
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
