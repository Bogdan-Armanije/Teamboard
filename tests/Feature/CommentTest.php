<?php

use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('user can comment on task', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user);
    $user2 = User::factory()->create();
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id, 'priority' => 'low', 'created_by' => $user2->id ]);

    $this->postJson("/api/tasks/$task->id/comments", ['body' => 'blabla','user_id' => $user->id])->assertCreated();
    assertDatabaseHas('comments', ['body' => 'blabla','user_id' => $user->id]);
});

it('comment must include body', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user);
    $user2 = User::factory()->create();
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id, 'priority' => 'low', 'created_by' => $user2->id ]);

    $this->postJson("/api/tasks/$task->id/comments", ['user_id' => $user->id])->assertUnprocessable();
    assertDatabaseCount('comments', 0);
});

it('user can see all comments', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user);
    $user2 = User::factory()->create();
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id, 'priority' => 'low', 'created_by' => $user2->id ]);
    Comment::factory(2)->create(['task_id' => $task->id, 'user_id' => $user->id]);
    Comment::factory()->create(['task_id' => $task->id, 'user_id' => $user2->id]);

    $this->getJson("/api/tasks/$task->id/comments")->assertOk()->assertJsonCount(3, 'data');
});

it('author can edit his comment', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user);
    $user2 = User::factory()->create();
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id, 'priority' => 'low', 'created_by' => $user2->id ]);
    $comment = Comment::factory()->create(['task_id' => $task->id, 'user_id' => $user->id]);

    $this->patchJson("/api/comments/{$comment->id}", ['body' => 'blabla'])->assertOk();
    assertDatabaseHas('comments', ['body' => 'blabla','user_id' => $user->id]);
});

it('only author can edit his comment', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $team->users()->attach($user);
    $user2 = User::factory()->create();
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id, 'priority' => 'low', 'created_by' => $user2->id ]);
    $comment = Comment::factory()->create(['task_id' => $task->id, 'user_id' => $user2->id]);

    $this->patchJson("/api/comments/{$comment->id}",['body' => 'blabla'])->assertForbidden();
});

it('author can delete his comment', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user);
    $user2 = User::factory()->create();
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id, 'priority' => 'low', 'created_by' => $user2->id ]);
    $comment = Comment::factory()->create(['task_id' => $task->id, 'user_id' => $user->id]);

    $this->deleteJson("/api/comments/{$comment->id}")->assertNoContent();
});

it('team owner can delete any comment', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    $team->users()->attach($user);
    $user2 = User::factory()->create();
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id, 'priority' => 'low', 'created_by' => $user2->id ]);
    $comment = Comment::factory()->create(['task_id' => $task->id, 'user_id' => $user2->id]);

    $this->deleteJson("/api/comments/{$comment->id}")->assertNoContent();
});

it('random user cannot delete other people comments', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->users()->attach($user);
    $user2 = User::factory()->create();
    actingAs($user);
    $project = Project::factory()->create(['team_id' => $team->id]);
    $task = Task::factory()->create(['project_id' => $project->id, 'priority' => 'low', 'created_by' => $user2->id ]);
    $comment = Comment::factory()->create(['task_id' => $task->id, 'user_id' => $user2->id]);

    $this->deleteJson("/api/comments/{$comment->id}")->assertForbidden();
});
