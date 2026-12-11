<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_the_dashboard_shows_the_users_stats_and_tasks()
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user, 'owner')->create();
        Task::factory()->for($project)->create(['assignee_id' => $user->id, 'due_date' => now()->subDay()]);
        Task::factory()->for($project)->status(TaskStatus::Done)->create();
        Task::factory()->create(); // another user's project: not counted

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->where('stats.projects', 1)
                ->where('stats.open', 1)
                ->where('stats.overdue', 1)
                ->has('myTasks', 1));
    }
}
