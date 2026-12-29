<?php

use App\Models\Project;
use App\Models\Task;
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

    $this->postJson("/api/projects/{$project->id}/tasks", ['title' => 'Test'])->assertCreated();

    assertDatabaseHas('tasks', ['title' => 'Test', 'created_by' => $user->id]);
});

it('only team users can create task', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);

    $this->postJson("/api/projects/{$project->id}/tasks", ['title' => 'Test'])->assertForbidden();

    assertDatabaseCount('tasks', 0);
});

it('task status must be from StatusEnum', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);

    $this->postJson("/api/projects/{$project->id}/tasks", ['title' => 'Test', 'status' => 'bla'])->assertUnprocessable();
    assertDatabaseCount('tasks', 0);
});

it('task priority must be from PriorityEnum', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);

    $this->postJson("/api/projects/{$project->id}/tasks", ['title' => 'Test', 'priority' => 'bla'])->assertUnprocessable();
    assertDatabaseCount('tasks', 0);
});

it('assigned user must be in team', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $user2 = User::factory()->create();

    $this->postJson("/api/projects/{$project->id}/tasks", ['title' => 'Test', 'assigned_to' => $user2->id])->assertUnprocessable();
});

it('due date cannot be in past', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);

    $this->postJson("/api/projects/{$project->id}/tasks", ['title' => 'Test', 'due_date' => Date::create(2020, 12, 12)])->assertUnprocessable();
    assertDatabaseCount('tasks', 0);
});

it('user can see all tasks', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory(3)->create(['project_id' => $project->id]);

    $this->getJson("/api/projects/{$project->id}/tasks")->assertOk()->assertJsonStructure(['data' => []])->assertJsonCount(3, 'data');
});

it('user can see specific task', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->getJson("/api/tasks/{$task->id}")->assertOk()->assertJsonStructure(['task' => []])->assertJsonPath('task.id', $task->id)->assertJsonCount(1);
});

it('assignee can edit task', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create([
        'project_id' => $project->id,
        'assigned_to' => $user->id,
        'title' => 'Original',
    ]);

    $this->patchJson("/api/tasks/{$task->id}", ['status' => 'completed'])->assertOk();

    assertDatabaseHas('tasks', [
        'id' => $task->id,
        'status' => 'completed',
        'title' => 'Original',
    ]);
});

it('unknown user is not allowed to edit task', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->patchJson("/api/tasks/{$task->id}", ['title' => 'Test'])->assertForbidden();
});

it('owner can delete task', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->deleteJson("/api/tasks/{$task->id}")->assertNoContent();
    assertDatabaseCount('tasks', 0);
});

it('creator can delete task', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id, 'created_by' => $user->id]);

    $this->deleteJson("/api/tasks/{$task->id}")->assertNoContent();
    assertDatabaseCount('tasks', 0);
});

it('assignee cannot delete task', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id, 'assigned_to' => $user->id]);

    $this->deleteJson("/api/tasks/{$task->id}")->assertForbidden();
    assertDatabaseCount('tasks', 1);
});

it('me only shows my tasks', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $user2 = User::factory()->create();
    $project = Project::factory()->create(['team_id' => $team->id]);
    Task::factory()->create(['project_id' => $project->id, 'assigned_to' => $user->id]);
    Task::factory()->create(['project_id' => $project->id, 'assigned_to' => $user->id]);
    Task::factory()->create(['project_id' => $project->id, 'assigned_to' => $user2->id]);

    $this->getJson('/api/me/tasks')->assertOk()->assertJsonStructure(['data' => []])->assertJsonCount(2, 'data');
});

it('me filtering works', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    Task::factory()->create(['project_id' => $project->id, 'priority' => 'low', 'assigned_to' => $user->id]);
    Task::factory()->create(['project_id' => $project->id, 'priority' => 'high', 'assigned_to' => $user->id]);

    $this->getJson('/api/me/tasks?priority=low')->assertOk()->assertJsonStructure(['data' => []])->assertJsonCount(1, 'data');
});

it('filtering does validation', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user);
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    Task::factory()->create(['project_id' => $project->id, 'priority' => 'low', 'assigned_to' => $user->id]);
    Task::factory()->create(['project_id' => $project->id, 'priority' => 'high', 'assigned_to' => $user->id]);

    $this->getJson('/api/me/tasks?priority=bla')->assertUnprocessable()->assertJsonValidationErrors('priority');
});
