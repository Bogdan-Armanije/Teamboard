<?php

use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use App\Notifications\TaskAssigned;

use function Pest\Laravel\actingAs;

it('notifies assignee when task is created', function () {
    Notification::fake();
    $user = User::factory()->create();
    $assignee = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach([$user->id, $assignee->id]);
    $project = Project::factory()->create(['team_id' => $team->id]);
    actingAs($user);

    $this->postJson("/api/projects/{$project->id}/tasks", [
        'title' => 'Test',
        'assigned_to' => $assignee->id,
    ])->assertCreated();

    Notification::assertSentTo($assignee, TaskAssigned::class);
});

it('notifies assignee only if he is not creator of task', function () {
    Notification::fake();
    $user = User::factory()->create();
    $assignee = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach([$user->id, $assignee->id]);
    $project = Project::factory()->create(['team_id' => $team->id]);
    actingAs($assignee);

    $this->postJson("/api/projects/{$project->id}/tasks", [
        'title' => 'Test',
        'assigned_to' => $assignee->id,
    ])->assertCreated();

    Notification::assertNotSentTo($assignee, TaskAssigned::class);
});

it('notifies assignee when task is updated', function () {
    Notification::fake();
    $user = User::factory()->create();
    $assignee = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach([$user->id, $assignee->id]);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id, 'created_by' => $user->id]);
    actingAs($user);

    $this->patchJson("/api/tasks/{$task->id}", ['assigned_to' => $assignee->id])->assertOk();
    Notification::assertSentTo($assignee, TaskAssigned::class);
});
