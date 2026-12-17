<?php

use App\Models\User;

test('new users can register', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Test User',
        'username' => 'test-user',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertGuest();
    $response->assertNoContent();
    expect(User::query()->where('email', 'test@example.com')->exists())->toBeTrue();
});

test('users can register with a username and no email address', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Local Player',
        'username' => 'local-player',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertNoContent();
    expect(User::query()->where('username', 'local-player')->value('email'))->toBeNull();
});
