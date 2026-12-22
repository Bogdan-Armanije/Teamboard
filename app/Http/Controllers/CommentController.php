<?php

namespace App\Http\Controllers;

use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, Task $task)
    {
        Gate::authorize('view', $task);
        $response = $request->user()->tasks()->comments()->where('task_id', $task->id)->get();
        return response()->json([
            'comments' => $response,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Task $task)
    {
        Gate::authorize('view', $task);
        $validate = $request->validate([
            'body' => ['required', 'string', 'max:1000','min:1'],
        ]);
        $comment = $task->comments()->create([
            ...$validate,
            'user_id' => $request->user()->id,
        ]);
        $comment->load('task');

        return response()->json([
            'comment' => new CommentResource($comment),
        ],201);
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Comment $comment)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Comment $comment)
    {
        //
    }
}
