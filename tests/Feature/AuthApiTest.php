<?php

use App\Models\User;

test('a user can log in and receives a plain text token', function () {
    User::factory()->create(['email' => 'compte@reparation.test']);

    $this->postJson('/api/login', [
        'email' => 'compte@reparation.test',
        'password' => 'password',
    ])
        ->assertCreated()
        ->assertJsonStructure(['token']);
});

test('invalid credentials return 422', function () {
    User::factory()->create(['email' => 'compte@reparation.test']);

    $this->postJson('/api/login', [
        'email' => 'compte@reparation.test',
        'password' => 'mauvais-mot-de-passe',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email')
        ->assertJsonPath('errors.email.0', 'Identifiants invalides.');
});

test('logout revokes the current token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/logout')->assertNoContent();

    $this->assertDatabaseCount('personal_access_tokens', 0);

    $this->app['auth']->forgetGuards();

    $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
});
