<?php

use App\Models\User;

it('register a user', function () {
    $response = $this->postJson('/api/register', [
        'email' => 'test@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'name' => 'Test',
    ]);

    $response->assertJsonStructure(['user' => ['name', 'email', 'id']]);
    $response->assertStatus(201);
});

it('login a user', function () {
    $user = User::factory()->create();

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);
    $response->assertStatus(200)
        ->assertJsonStructure([
            'user' => ['name', 'email', 'id'],
            'access_token',
        ]);

});

it('logout a user', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/logout')
        ->assertNoContent();

});

it('fails to register a user password', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Test',
        'email' => 'post@gmail.com',
        'password' => 'password',
    ])->assertStatus(422);
});

it('fails to register a user email', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Test',
        'email' => 'postgmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertStatus(422);
});

it('fails to register a user name', function () {
    $response = $this->postJson('/api/register', [
        'email' => 'post@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertStatus(422)->assertJsonValidationErrors(['name']);
});

it('fails to login a user password', function () {
    $user = User::factory()->create();
    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password1234',
    ])->assertStatus(422)->assertJsonValidationErrors(['email']);
});

it('fails to login a user email', function () {
    $user = User::factory()->create([
        'name' => 'Test',
        'email' => 'blanla@gmail.com',
        'password' => 'password',
    ]);
    $response = $this->postJson('/api/login', [
        'email' => 'email@gmail.com',
        'password' => 'password',
    ])->assertStatus(422)->assertJsonValidationErrors(['email']);
});

it('does not allow unautherized user to access me', function () {
    $this->getJson('/api/me')->assertUnauthorized();
});

it('does not allow unautherized user to logout', function () {
    $this->postJson('/api/logout')->assertUnauthorized();
});
