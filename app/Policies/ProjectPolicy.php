<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProjectPolicy
{

    public function view(User $user, Project $project): bool
    {
        return $project->team->users()->where('user_id', $user->id)->exists();
    }



    public function update(User $user, Project $project): bool
    {
        return $project->team->owner_id === $user->id ||
            $project->creator() === $user->id;
    }

    public function delete(User $user, Project $project): bool
    {
        return false;
    }

}
