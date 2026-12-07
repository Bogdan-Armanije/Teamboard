<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $me = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $users = User::factory()->count(6)->create();


        $this->seedTeam($me, $users->random(3));


        $this->seedTeam($users[0], $users->slice(1)->random(2)->push($me));
    }

    private function seedTeam(User $owner, Collection $members): void
    {
        $team = Team::factory()->create(['owner_id' => $owner->id]);

        $team->users()->attach($owner->id);
        $team->users()->attach($members->pluck('id'));

        $teamUsers = $team->users()->get();

        foreach (range(1, 2) as $i) {
            $project = Project::factory()->create([
                'team_id' => $team->id,
                'created_by' => $teamUsers->random()->id,
            ]);

            $tasks = Task::factory()
                ->count(5)
                ->sequence(fn () => [
                    'created_by' => $teamUsers->random()->id,
                    'assigned_to' => fake()->boolean(75) ? $teamUsers->random()->id : null,
                ])
                ->create(['project_id' => $project->id]);

            foreach ($tasks as $task) {
                Comment::factory()
                    ->count(fake()->numberBetween(0, 3))
                    ->sequence(fn () => ['user_id' => $teamUsers->random()->id])
                    ->create(['task_id' => $task->id]);
            }
        }
    }



}
