<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TeamMemberController extends Controller
{

    public function index()
    {
        //
    }


    public function store(Request $request, Team $team)
    {
        Gate::authorize('update',$team);

        $validatedData = $request->validate([
            'email' => ['email', 'required', "exists:users,email"],
        ]);

        $newUser = User::where('email',$validatedData['email'])->first();

        if ($team->users()->where('user_id', $newUser->id)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['This user is already a member of the team.'],
            ]);
        }

        $team->users()->attach($newUser->id);

        return response()->json([
            'user' => new UserResource($newUser),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Team $team)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Team $team)
    {
      //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Team $team)
    {
        //
    }
}
