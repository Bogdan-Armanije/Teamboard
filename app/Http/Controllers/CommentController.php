<?php

namespace App\Http\Controllers;

use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{

    public function index(Request $request, Task $task)
    {
        Gate::authorize('view', $task);
        $response = $task->comments()->with('user')->oldest()->get();

        return CommentResource::collection($response);

    }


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
        $comment->load('user');

        return response()->json([
            'comment' => new CommentResource($comment),
        ],201);
    }


    public function update(Request $request, Comment $comment)
    {
        Gate::authorize('update', $comment);
        $validate = $request->validate([
            'body' => ['required', 'string', 'max:1000','min:1'],
        ]);
        $comment->update($validate);
        $comment->load('user');

        return response()->json([
            'comment' => new CommentResource($comment),
        ]);
    }


    public function destroy(Comment $comment)
    {
        Gate::authorize('delete', $comment);
        $comment->delete();
        return response()->noContent();
    }
}
