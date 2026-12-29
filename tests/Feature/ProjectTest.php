<?php

use App\Models\Project;
use App\Models\Team;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;

it('owner can create a project', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $team->users()->attach($user->id);
    actingAs($user);
    postJson("/api/teams/{$team->id}/projects", ['name' => 'test'])->assertCreated();

    assertDatabaseHas('projects', ['name' => 'test']);

});

it('user can create a project', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id);
    actingAs($user);
    postJson("/api/teams/{$team->id}/projects", ['name' => 'test', 'description' => 'blblblbl'])->assertCreated();

    assertDatabaseHas('projects', ['name' => 'test']);

});

it('unknown user cannot create a project', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    actingAs($user);
    postJson("/api/teams/{$team->id}/projects", ['name' => 'test'])->assertForbidden();

});

it('user can see projects', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id);
    Project::factory()->count(2)->create(['team_id' => $team->id]);
    actingAs($user);
    getJson("/api/teams/{$team->id}/projects")->assertOk()->assertJsonCount(2, 'projects');
});

it('non user cannot see projects', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    Project::factory()->count(2)->create(['team_id' => $team->id]);
    actingAs($user);
    getJson("/api/teams/{$team->id}/projects")->assertForbidden();

});

it('user cannot create project without name', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $team->users()->attach($user->id);
    actingAs($user);

    postJson("/api/teams/{$team->id}/projects")->assertUnprocessable()->assertJsonValidationErrors(['name']);

});

it('user can see project', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id);
    $project = Project::factory()->create(['team_id' => $team->id]);
    actingAs($user);

    getJson("/api/projects/{$project->id}")->assertOK();

});

it('non user cannot see project', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $project = Project::factory()->create(['team_id' => $team->id]);
    actingAs($user);

    getJson("/api/projects/{$project->id}")->assertForbidden();

});

it('creator can change project', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $project = Project::factory()->create(['team_id' => $team->id, 'created_by' => $user->id]);
    $team->users()->attach($user->id);
    actingAs($user);

    patchJson("/api/projects/{$project->id}", ['name' => 'test'])->assertOk();

    assertDatabaseHas('projects', ['name' => 'test']);
});

it('owner can change project', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $team->users()->attach($user->id);
    actingAs($user);

    patchJson("/api/projects/{$project->id}", ['name' => 'test'])->assertOk();

    assertDatabaseHas('projects', ['name' => 'test']);
});

it('only owner or creator can change project', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $project = Project::factory()->create(['team_id' => $team->id, 'name' => 'bla']);
    $team->users()->attach($user->id);
    actingAs($user);

    patchJson("/api/projects/{$project->id}", ['name' => 'blaaa'])->assertForbidden();
    assertDatabaseHas('projects', ['name' => 'bla']);
});

it('owner can delete a project', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $project = Project::factory()->create(['team_id' => $team->id, 'name' => 'bla']);
    $team->users()->attach($user->id);
    actingAs($user);

    deleteJson("/api/projects/{$project->id}")->assertNoContent();
    assertDatabaseMissing('projects', ['name' => 'bla']);
    assertDatabaseCount('projects', 0);
});

it('creator can delete a project', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $project = Project::factory()->create(['team_id' => $team->id, 'name' => 'bla', 'created_by' => $user->id]);
    $team->users()->attach($user->id);
    actingAs($user);

    deleteJson("/api/projects/{$project->id}")->assertNoContent();
    assertDatabaseMissing('projects', ['name' => 'bla']);
    assertDatabaseCount('projects', 0);
});

it('only owner or creator can delete a project', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $project = Project::factory()->create(['team_id' => $team->id, 'name' => 'bla']);
    $team->users()->attach($user->id);
    actingAs($user);

    deleteJson("/api/projects/{$project->id}")->assertForbidden();
    assertDatabaseCount('projects', 1);
});
