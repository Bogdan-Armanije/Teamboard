<?php

namespace App\Http\Controllers;

use App\Http\Resources\TeamResource;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TeamController extends Controller
{
    public function index(Request $request)
    {
       $teams = $request->user()->teams()->get();

        return response()->json([
            'teams' => TeamResource::collection($teams),
        ]);
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'min:3'],
        ]);

        $team = DB::transaction(function () use ($request,$validated) {
            $team = Team::create([
                'name' => $validated['name'],
                'owner_id' => $request->user()->id,
            ]);
            $team->users()->attach($request->user()->id);
            return $team;
        });

        return response()->json([
            'team' => new TeamResource($team),
        ])->setStatusCode(201);
    }

    public function show(Team $team)
    {
        Gate::authorize('view', $team);
        return response()->json([
            'team' => new TeamResource($team),
        ])->setStatusCode(200);
    }


    public function update(Request $request, Team $team)
    {
        Gate::authorize('update', $team);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'min:3'],
        ]);
        $team->update($validated);

        return response()->json([
            'team' => new TeamResource($team),
        ])->setStatusCode(200);
    }


    public function destroy(Team $team)
    {
        Gate::authorize('delete', $team);
        DB::transaction(function () use ($team) {
            $team->users()->detach();
            $team->delete();
        });
        return response()->json([],204);
    }
}
