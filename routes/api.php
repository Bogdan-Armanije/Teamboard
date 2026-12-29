<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::get('/me', [UserController::class, 'me'])->middleware('auth:sanctum');

Route::get('/teams', [TeamController::class, 'index'])->middleware('auth:sanctum');
Route::post('/teams', [TeamController::class, 'store'])->middleware('auth:sanctum');
Route::get('/teams/{team}', [TeamController::class, 'show'])->middleware('auth:sanctum');
Route::patch('/teams/{team}', [TeamController::class, 'update'])->middleware('auth:sanctum');
Route::delete('/teams/{team}', [TeamController::class, 'destroy'])->middleware('auth:sanctum');
Route::patch('/teams/{team}/owner', [TeamController::class, 'changeOwnership'])->middleware('auth:sanctum');

Route::post('/teams/{team}/members', [TeamMemberController::class, 'store'])->middleware('auth:sanctum');
Route::get('/teams/{team}/members', [TeamMemberController::class, 'index'])->middleware('auth:sanctum');
Route::delete('teams/{team}/members/{user}', [TeamMemberController::class, 'destroy'])->middleware('auth:sanctum');

Route::get('/teams/{team}/projects', [ProjectController::class, 'index'])->middleware('auth:sanctum');
Route::post('/teams/{team}/projects', [ProjectController::class, 'store'])->middleware('auth:sanctum');
Route::get('/projects/{project}', [ProjectController::class, 'show'])->middleware('auth:sanctum');
Route::patch('/projects/{project}', [ProjectController::class, 'update'])->middleware('auth:sanctum');
Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->middleware('auth:sanctum');

Route::get('/projects/{project}/tasks', [TaskController::class, 'index'])->middleware('auth:sanctum');
Route::post('/projects/{project}/tasks', [TaskController::class, 'store'])->middleware('auth:sanctum');
Route::get('/tasks/{task}', [TaskController::class, 'show'])->middleware('auth:sanctum');
Route::patch('/tasks/{task}', [TaskController::class, 'update'])->middleware('auth:sanctum');
Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->middleware('auth:sanctum');

Route::get('/me/tasks', [TaskController::class, 'myTasks'])->middleware('auth:sanctum');

Route::get('/tasks/{task}/comments', [CommentController::class, 'index'])->middleware('auth:sanctum');
Route::post('/tasks/{task}/comments', [CommentController::class, 'store'])->middleware('auth:sanctum');
Route::patch('/comments/{comment}', [CommentController::class, 'update'])->middleware('auth:sanctum');
Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->middleware('auth:sanctum');
