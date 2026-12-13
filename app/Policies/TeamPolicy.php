<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TeamPolicy
{

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Team $team): bool
    {
        return $team->users()->where('user_id', $user->id)->exists();
    }

    public function create(User $user, Team $team): bool
    {
        return $team->users()->where('user_id', $user->id)->exists();
    }

    public function update(User $user, Team $team): bool
    {
        return $team->owner_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Team $team): bool
    {
        return $team->owner_id === $user->id;
    }

    public function deleteUser(User $user, Team $team, User $member): bool
    {
        return $team->owner_id === $user->id || $user->id === $member->id;
    }


}
