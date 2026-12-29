<?php

use App\Models\Team;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('user can see all users in team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    Sanctum::actingAs($user);
    $user2 = User::factory()->create();
    $team->users()->attach($user->id);
    $team->users()->attach($user2->id);

    assertDatabaseCount('users', 2);
    assertDatabaseCount('teams', 1);
    $this->getJson("api/teams/{$team->id}/members")->assertOk()->assertJsonCount(2, 'users');
});

it('unknown user can not see all users in team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $user2 = User::factory()->create();
    Sanctum::actingAs($user2);
    $team->users()->attach($user->id);

    $this->getJson("api/teams/{$team->id}/members")->assertForbidden();
});

it('owner can add users to team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $user2 = User::factory()->create(['email' => 'test@gmail.com']);
    Sanctum::actingAs($user);

    $this->postJson("api/teams/{$team->id}/members", ['email' => 'test@gmail.com'])->assertCreated();
    assertDatabaseHas('team_user', [
        'team_id' => $team->id,
        'user_id' => $user2->id,
    ]);
});

it('user can not add users to team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $user2 = User::factory()->create(['email' => 'test@gmail.com']);
    Sanctum::actingAs($user);
    $team->users()->attach($user->id);

    $this->postJson("api/teams/{$team->id}/members", ['email' => 'test@gmail.com'])->assertForbidden();
});

it('email must exist', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    Sanctum::actingAs($user);

    $this->postJson("api/teams/{$team->id}/members", ['email' => 'fake@gmail.com'])->assertUnprocessable();
});

it('can not add user if he is already in team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    Sanctum::actingAs($user);
    $user2 = User::factory()->create(['email' => 'test@gmail.com']);
    $team->users()->attach($user2->id);

    $this->postJson("api/teams/{$team->id}/members", ['email' => 'test@gmail.com'])->assertUnprocessable();
});

it('owner can remove user from team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    Sanctum::actingAs($user);
    $user2 = User::factory()->create();
    $team->users()->attach($user2->id);

    $this->deleteJson("api/teams/{$team->id}/members/{$user2->id}")->assertNoContent();
    assertDatabaseCount('team_user', 0);

});

it('user can leave team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    Sanctum::actingAs($user);
    $team->users()->attach($user->id);

    $this->deleteJson("api/teams/{$team->id}/members/{$user->id}")->assertNoContent();
    assertDatabaseCount('team_user', 0);
});

it('user can not remove other user from team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    Sanctum::actingAs($user);
    $team->users()->attach($user->id);
    $user2 = User::factory()->create();
    $team->users()->attach($user2->id);

    $this->deleteJson("api/teams/{$team->id}/members/{$user2->id}")->assertForbidden();
    assertDatabaseCount('team_user', 2);
});

it('owner can not remove himself from team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    Sanctum::actingAs($user);
    $team->users()->attach($user->id);

    $this->deleteJson("api/teams/{$team->id}/members/{$user->id}")->assertUnprocessable();
    assertDatabaseCount('team_user', 1);
});

it('only users in team can leave', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    Sanctum::actingAs($user);

    $this->deleteJson("api/teams/{$team->id}/members/{$user->id}")->assertNotFound();
});
