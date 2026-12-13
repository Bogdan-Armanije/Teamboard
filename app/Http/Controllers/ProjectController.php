<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Team $team, Request $request)
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Team $team)
    {
        Gate::authorize('view', $team);

        $validated = $request->validate([
            'name' => ['required','string','max:255','min:3'],
            'description' => ['nullable','string','max:1000'],
        ]);

        $project = $team->projects()->create([
            'created_by' => $request->user()->id,
            'name' => $validated['name'],
            'description' => $validated['description'],
        ]);

        return response()->json([
            'project' => new ProjectResource($project),
        ],201);

    }

    /**
     * Display the specified resource.
     */
    public function show(Project $project)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Project $project)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Project $project)
    {
        //
    }
}
