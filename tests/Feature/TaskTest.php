<?php

use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('user creates task', function () {
   $team = Team::factory()->create();
   $user = User::factory()->create();
   $team->users()->attach($user);
   actingAs($user);
   $project = Project::factory()->create(['team_id' => $team->id]);

   $this->postJson("api/projects/{$project->id}/tasks",['title' => 'Test'])->assertCreated();

   assertDatabaseHas('tasks', ['title'=>'Test','created_by' => $user->id]);
});

it('only team users can create task', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);

    $this->postJson("api/projects/{$project->id}/tasks",['title' => 'Test'])->assertForbidden();

    assertDatabaseCount('tasks',0);
});

it('task status must be from StatusEnum', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);

    $this->postJson("api/projects/{$project->id}/tasks",['title' => 'Test', 'status' => 'bla'])->assertUnprocessable();
    assertDatabaseCount('tasks',0);
});

it('task priority must be from PriorityEnum', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);

    $this->postJson("api/projects/{$project->id}/tasks",['title' => 'Test', 'priority' => 'bla'])->assertUnprocessable();
    assertDatabaseCount('tasks',0);
});

it('assigned user must be in team', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $user2=User::factory()->create();

    $this->postJson("api/projects/{$project->id}/tasks",['title' => 'Test', 'assigned_to' => $user2->id])->assertUnprocessable();
});

it('due date cannot be in past', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);

    $this->postJson("api/projects/{$project->id}/tasks",['title' => 'Test', 'due_date' => Date::create(2020,12,12)])->assertUnprocessable();
    assertDatabaseCount('tasks',0);
});

