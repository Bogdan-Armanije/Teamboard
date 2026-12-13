<?php

use App\Models\Team;
use App\Models\User;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

it('owner can create a project', function () {
   $user = User::factory()->create();
   $team = Team::factory()->create(['owner_id' => $user->id]);
   $team->users()->attach($user->id);
   actingAs($user);
   postJson("/api/teams/{$team->id}/projects", ['name' => 'test'])->assertCreated();

   assertDatabaseHas("projects", ['name' => 'test']);

});

it('user can create a project', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user->id);
    actingAs($user);
    postJson("/api/teams/{$team->id}/projects", ['name' => 'test', 'description' => 'blblblbl'])->assertCreated();

    assertDatabaseHas("projects", ['name' => 'test']);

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
   actingAs($user);
   getJson("/api/teams/{$team->id}/projects")->assertOk();


});
