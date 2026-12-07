<?php

use App\Models\Team;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;

it('creates a team', function () {
    $user= User::factory()->create();
    Sanctum::actingAs($user);

     $this->postJson('/api/teams', [
       'name' => 'Test'
    ])->assertCreated();

    assertDatabaseCount('teams', 1);
    assertDatabaseHas('team_user', ['user_id' => $user->id]);
});

it('can access only teams user belongs to', function () {
    $user= User::factory()->create();
    Sanctum::actingAs($user);

    $team= Team::factory()->create();
    $team->users()->attach($user->id);
    Team::factory()->create();

    $response = $this->getJson("/api/teams")->assertOk();

    assertDatabaseCount('teams', 2);
    $response->assertJsonPath('teams.0.id', $team->id);

});

it('can not update teams its not owner', function () {
    $user= User::factory()->create();
    Sanctum::actingAs($user);

    $team= Team::factory()->create();
    $team->users()->attach($user->id);
    $team2 = Team::factory()->create();

    $response = $this->patchJson("/api/teams/{$team2->id}", ['name' => 'updated team'])->assertForbidden();
    $response = $this->patchJson("/api/teams/{$team->id}", ['name' => 'updated team'])->assertForbidden();

    expect($team->fresh()->name)->not->toBe('updated team');
});

it('owner can update team', function () {
    $user= User::factory()->create();
    Sanctum::actingAs($user);

    $team= Team::factory()->create(['owner_id' => $user->id]);

    $response = $this->patchJson("/api/teams/{$team->id}", ['name' => 'updated team'])->assertOk();
    expect($team->fresh()->name)->toBe('updated team');
});

