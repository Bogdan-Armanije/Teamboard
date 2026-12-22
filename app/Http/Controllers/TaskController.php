<?php

namespace App\Http\Controllers;

use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, Project $project)
    {
        Gate::authorize('view', $project);
        // for filtering
        $request->validate([
            'status' => ['sometimes', Rule::enum(TaskStatus::class)],
            'priority' =>[ 'sometimes', Rule::enum(TaskPriority::class)],
            'sort' => ['sometimes', Rule::in([
                'due_date', '-due_date',
                'created_at', '-created_at',
                'title', '-title',
            ])],
        ]);

        $response = $project->tasks()
            ->when($request->query('status'), function ($query, $status) {
                    return $query->where('status', $status);
            })
            ->when($request->query('priority'), function ($query, $priority) {
                return $query->where('priority', $priority);
            })
            ->when($request->query('sort'), function ($query, $sort) {
                $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
                $column = ltrim($sort, '-');

                $query->orderBy($column, $direction);
            })->get();


        return response()->json([
            'tasks' => TaskResource::collection($response)
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Project $project)
    {
        Gate::authorize('view', $project);
        $validated = $request->validate([
            'title' => ['required','string','max:255','min:3'],
            'description' => ['nullable','string','max:1000'],
            'status' => ['sometimes', Rule::enum(TaskStatus::class)],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'due_date' => ['nullable', 'date','after_or_equal:today'],
            'assigned_to' => ['nullable','integer','exists:users,id'],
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

       return response()->json([
           'task' => (new TaskResource($task)),
       ],201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Task $task)
    {
        Gate::authorize('view', $task);
        return response()->json([
            'task' =>new TaskResource($task)
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Task $task)
    {
        Gate::authorize('update', $task);
        $validated = $request->validate([
           'title' => ['sometimes','required','string','max:255','min:3'],
           'description' => ['nullable','string','max:1000'],
           'status' => ['sometimes', Rule::enum(TaskStatus::class)],
           'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
           'due_date' => ['nullable', 'date','after_or_equal:today'],
           'assigned_to' => ['nullable','integer','exists:users,id'],
        ]);

        if (isset($validated['assigned_to'])
            && ! $task->project->team->users()->where('user_id', $validated['assigned_to'])->exists()) {
            throw ValidationException::withMessages([
                'assigned_to' => ['Assignee must be a member of the team.'],
            ]);
        }

        $task->update($validated);
        return response()->json([
            'task' => new TaskResource($task)
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Task $task)
    {
        Gate::authorize('delete', $task);
        $task->delete();
        return response()->noContent();
    }
}
