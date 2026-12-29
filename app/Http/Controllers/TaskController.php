<?php

namespace App\Http\Controllers;

use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    private function notifyAssignee(Task $task, User $actor): void
    {
        if ($task->assigned_to && $task->assigned_to !== $actor->id) {
            $task->assignee->notify(new TaskAssigned($task));
        }
    }

    private function filterRules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(TaskStatus::class)],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'sort' => ['sometimes', Rule::in([
                'due_date', '-due_date',
                'created_at', '-created_at',
                'title', '-title',
            ])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function index(Request $request, Project $project)
    {
        Gate::authorize('view', $project);

        $filters = $request->validate($this->filterRules());

        $response = $project->tasks()
            ->filter($filters)
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        return TaskResource::collection($response);
    }

    public function store(Request $request, Project $project)
    {
        Gate::authorize('view', $project);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255', 'min:3'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['sometimes', Rule::enum(TaskStatus::class)],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if (isset($validated['assigned_to'])
            && ! $project->team->users()->where('user_id', $validated['assigned_to'])->exists()) {
            throw ValidationException::withMessages([
                'assigned_to' => ['Assignee must be a member of the team.'],
            ]);
        }

        $task = $project->tasks()->create([
            ...$validated,
            'created_by' => auth()->user()->id,
        ]);

        $this->notifyAssignee($task, $request->user());

        return response()->json([
            'task' => (new TaskResource($task)),
        ], 201);
    }

    public function show(Task $task)
    {
        Gate::authorize('view', $task);

        return response()->json([
            'task' => new TaskResource($task),
        ]);
    }

    public function update(Request $request, Task $task)
    {
        Gate::authorize('update', $task);
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255', 'min:3'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['sometimes', Rule::enum(TaskStatus::class)],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if (isset($validated['assigned_to'])
            && ! $task->project->team->users()->where('user_id', $validated['assigned_to'])->exists()) {
            throw ValidationException::withMessages([
                'assigned_to' => ['Assignee must be a member of the team.'],
            ]);
        }

        $task->update($validated);

        if ($task->wasChanged('assigned_to')) {
            $this->notifyAssignee($task, $request->user());
        }

        return response()->json([
            'task' => new TaskResource($task),
        ]);
    }

    public function destroy(Task $task)
    {
        Gate::authorize('delete', $task);
        $task->delete();

        return response()->noContent();
    }

    public function myTasks(Request $request)
    {
        $filters = $request->validate($this->filterRules());

        $pok = $request->user()->assignedTasks()
            ->filter($filters)
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        return TaskResource::collection($pok);
    }
}
