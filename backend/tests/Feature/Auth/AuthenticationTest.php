<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('users can obtain an api token with valid credentials', function () {
    $user = User::factory()->create();

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonPath('user.email', $user->email)
        ->assertJsonStructure(['token'])
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('users without an email can sign in with their username', function () {
    $user = User::factory()->create([
        'email' => null,
        'username' => 'local-player',
    ]);

    $this->postJson('/api/login', [
        'username' => 'LOCAL-PLAYER',
        'password' => 'password',
    ])->assertOk()
        ->assertJsonPath('user.username', 'local-player')
        ->assertJsonPath('user.email', null)
        ->assertJsonStructure(['token']);
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});

test('users can logout', function () {
    $user = User::factory()->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/logout')->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
});

test('api logout handles sanctum session users without a persisted personal token', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/logout')->assertNoContent();
});
