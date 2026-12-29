<?php

use App\Models\Team;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;

it('creates a team', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/teams', [
        'name' => 'Test',
    ])->assertCreated();

    assertDatabaseCount('teams', 1);
    assertDatabaseHas('team_user', ['user_id' => $user->id]);
});

it('can access only teams user belongs to', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $team = Team::factory()->create();
    $team->users()->attach($user->id);
    Team::factory()->create();

    $response = $this->getJson('/api/teams')->assertOk();

    assertDatabaseCount('teams', 2);
    $response->assertJsonPath('teams.0.id', $team->id);

});

it('can not update teams its not owner', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $team = Team::factory()->create();
    $team->users()->attach($user->id);
    $team2 = Team::factory()->create();

    $this->patchJson("/api/teams/{$team2->id}", ['name' => 'updated team'])->assertForbidden();
    $this->patchJson("/api/teams/{$team->id}", ['name' => 'updated team'])->assertForbidden();

    expect($team->fresh()->name)->not->toBe('updated team');
});

it('owner can update team', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $team = Team::factory()->create(['owner_id' => $user->id]);

    $this->patchJson("/api/teams/{$team->id}", ['name' => 'updated team'])->assertOk();
    expect($team->fresh()->name)->toBe('updated team');
});

it('must be authorized to access index', function () {
    $this->getJson('/api/teams')->assertUnauthorized();
});

it('must be authorized to access store', function () {
    $this->postJson('/api/teams')->assertUnauthorized();
});

it('requires name to create team', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    Team::factory()->create(['owner_id' => $user->id]);
    $this->postJson('/api/teams/')->assertUnprocessable()->assertJsonValidationErrors(['name']);
});

it('team user can access team', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $team = Team::factory()->create();
    $team->users()->attach($user->id);

    $this->getJson("/api/teams/{$team->id}")->assertOk();
});

it('unknown user can not access team', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $team = Team::factory()->create();

    $this->getJson("/api/teams/{$team->id}")->assertForbidden();
});

it('user cannot access team that does not exist', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/teams/100')->assertNotFound();
});

it('guest user cannot access team', function () {
    $team = Team::factory()->create();
    $this->getJson("/api/teams/{$team->id}")->assertUnauthorized();
});

it('requires name to update team', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $team = Team::factory()->create(['owner_id' => $user->id]);
    $this->patchJson("/api/teams/{$team->id}")->assertUnprocessable()->assertJsonValidationErrors(['name']);
});

it('cannot update team if unauthorized', function () {
    $team = Team::factory()->create();
    $this->patchJson("/api/teams/{$team->id}")->assertUnauthorized();
});

it('owner can delete team', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $team = Team::factory()->create(['owner_id' => $user->id]);
    $this->deleteJson("/api/teams/{$team->id}")->assertNoContent();

    assertDatabaseMissing('teams', ['id' => $team->id]);
});

it('only owner can delete team', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $team = Team::factory()->create();
    $team->users()->attach($user->id);

    $this->deleteJson("/api/teams/{$team->id}")->assertForbidden();
    assertDatabaseHas('teams', ['id' => $team->id]);
});

it('guest cannot delete team', function () {
    $team = Team::factory()->create();
    $this->deleteJson("/api/teams/{$team->id}")->assertUnauthorized();
});

it('changes ownership of team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $user2 = User::factory()->create();
    $team->users()->attach($user->id);
    $team->users()->attach($user2->id);
    Sanctum::actingAs($user);
    $this->patchJson("/api/teams/{$team->id}/owner", ['user_id' => $user2->id])->assertOk();

    assertDatabaseHas('teams', ['owner_id' => $user2->id]);

});

it('only owner can change ownership of team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $user2 = User::factory()->create();
    $team->users()->attach($user->id);
    $team->users()->attach($user2->id);
    Sanctum::actingAs($user2);
    $this->patchJson("/api/teams/{$team->id}/owner", ['user_id' => $user2->id])->assertForbidden();

    assertDatabaseHas('teams', ['owner_id' => $user->id]);

});

it('can change ownership only if user is in team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $user2 = User::factory()->create();
    $team->users()->attach($user->id);
    Sanctum::actingAs($user);
    $this->patchJson("/api/teams/{$team->id}/owner", ['user_id' => $user2->id])->assertUnprocessable();

    assertDatabaseHas('teams', ['owner_id' => $user->id]);
});

it('can not give owner ownership of the same team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $team->users()->attach($user->id);
    Sanctum::actingAs($user);
    $this->patchJson("/api/teams/{$team->id}/owner", ['user_id' => $user->id])->assertUnprocessable();

});

it('must include user_id to change owner of the team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $user2 = User::factory()->create();
    $team->users()->attach($user->id);
    $team->users()->attach($user2->id);
    Sanctum::actingAs($user);
    $this->patchJson("/api/teams/{$team->id}/owner")->assertUnprocessable();

    assertDatabaseHas('teams', ['owner_id' => $user->id]);
});
