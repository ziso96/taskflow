<?php

namespace Database\Seeders;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo data. Log in with the demo account from config/app.php (demo@taskflow.test / password).
     */
    public function run(): void
    {
        $demo = User::factory()->create([
            'name' => 'Demo User',
            'email' => config('app.demo.email'),
            'password' => Hash::make(config('app.demo.password')),
        ]);
        $team = collect([
            ['Aylin Karimova', 'aylin@taskflow.test'],
            ['Murad Aliyev', 'murad@taskflow.test'],
            ['Leyla Hasanova', 'leyla@taskflow.test'],
        ])->map(fn ($u) => User::factory()->create(['name' => $u[0], 'email' => $u[1]]));

        $boards = [
            ['Website redesign', 'New marketing site: design system, pages and launch.', '#6366f1', [
                ['Audit the current site', TaskStatus::Done, TaskPriority::Medium, -10],
                ['Moodboard and colour palette', TaskStatus::Done, TaskPriority::Low, -6],
                ['Design system in Figma', TaskStatus::Review, TaskPriority::High, 2],
                ['Home page layout', TaskStatus::InProgress, TaskPriority::High, 4],
                ['Pricing page copy', TaskStatus::InProgress, TaskPriority::Medium, -1],
                ['Blog listing and article templates', TaskStatus::Todo, TaskPriority::Medium, 9],
                ['Set up redirects from old URLs', TaskStatus::Todo, TaskPriority::High, 12],
                ['Lighthouse pass (95+ on mobile)', TaskStatus::Todo, TaskPriority::Low, null],
            ]],
            ['Mobile app v2', 'Offline mode, push notifications and the new onboarding.', '#10b981', [
                ['Offline cache for the feed', TaskStatus::InProgress, TaskPriority::High, 3],
                ['Push notification service', TaskStatus::Todo, TaskPriority::High, 7],
                ['New onboarding screens', TaskStatus::Review, TaskPriority::Medium, 1],
                ['Crash on Android 9 when rotating', TaskStatus::Todo, TaskPriority::High, -2],
                ['Release notes for v2.0', TaskStatus::Todo, TaskPriority::Low, 14],
                ['Upgrade to the latest SDK', TaskStatus::Done, TaskPriority::Medium, -4],
            ]],
            ['Customer support', 'Help-centre articles and recurring support issues.', '#f59e0b', [
                ['Write "How to reset your password"', TaskStatus::Done, TaskPriority::Low, -3],
                ['Macro for refund requests', TaskStatus::InProgress, TaskPriority::Medium, 5],
                ['Monthly support report', TaskStatus::Todo, TaskPriority::Medium, 6],
            ]],
        ];

        foreach ($boards as $i => [$name, $description, $color, $tasks]) {
            $project = new Project(compact('name', 'description', 'color'));
            $project->owner_id = $i === 2 ? $team[0]->id : $demo->id;
            $project->save();
            $project->members()->syncWithoutDetaching([$demo->id, ...$team->pluck('id')->all()]);
            $people = $project->members()->pluck('users.id')->all();

            $positions = [];
            foreach ($tasks as $n => [$title, $status, $priority, $dueIn]) {
                $project->tasks()->create([
                    'title' => $title,
                    'status' => $status,
                    'priority' => $priority,
                    'position' => $positions[$status->value] = ($positions[$status->value] ?? -1) + 1,
                    'due_date' => $dueIn === null ? null : now()->addDays($dueIn),
                    'assignee_id' => $n % 4 === 3 ? null : $people[$n % count($people)],
                ]);
            }
        }
    }
}
