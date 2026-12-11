<?php

namespace Tests\Feature\Projects;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoveTaskTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, list<string>> titles per column, in order */
    private function board(Project $project): array
    {
        return $project->tasks()->orderBy('position')->get()
            ->groupBy(fn (Task $t) => $t->status->value)
            ->map(fn ($tasks) => $tasks->pluck('title')->all())
            ->sortKeys()
            ->all();
    }

    private function column(Project $project, TaskStatus $status, array $titles): void
    {
        foreach ($titles as $i => $title) {
            Task::factory()->for($project)->status($status)->create(['title' => $title, 'position' => $i]);
        }
    }

    public function test_moving_a_task_within_a_column_reorders_it(): void
    {
        $project = Project::factory()->create();
        $this->column($project, TaskStatus::Todo, ['A', 'B', 'C']);
        $c = Task::where('title', 'C')->first();

        $this->actingAs($project->owner)
            ->patch("/tasks/{$c->id}/move", ['status' => 'todo', 'position' => 0])
            ->assertSessionHasNoErrors();

        $this->assertSame(['todo' => ['C', 'A', 'B']], $this->board($project));
    }

    public function test_moving_a_task_to_another_column_renumbers_both(): void
    {
        $project = Project::factory()->create();
        $this->column($project, TaskStatus::Todo, ['A', 'B', 'C']);
        $this->column($project, TaskStatus::Done, ['X', 'Y']);
        $b = Task::where('title', 'B')->first();

        $this->actingAs($project->owner)->patch("/tasks/{$b->id}/move", ['status' => 'done', 'position' => 1]);

        $this->assertSame(['done' => ['X', 'B', 'Y'], 'todo' => ['A', 'C']], $this->board($project));
        $this->assertSame([0, 1], Task::where('status', 'todo')->orderBy('position')->pluck('position')->all());
        $this->assertNotNull($b->refresh()->completed_at);
    }

    public function test_a_position_past_the_end_is_clamped(): void
    {
        $project = Project::factory()->create();
        $this->column($project, TaskStatus::Todo, ['A']);
        $this->column($project, TaskStatus::Review, ['R']);
        $a = Task::where('title', 'A')->first();

        $this->actingAs($project->owner)->patch("/tasks/{$a->id}/move", ['status' => 'review', 'position' => 99]);

        $this->assertSame(['review' => ['R', 'A']], $this->board($project));
        $this->assertSame(1, $a->refresh()->position);
    }

    public function test_an_unknown_status_is_rejected(): void
    {
        $task = Task::factory()->create();

        $this->actingAs($task->project->owner)
            ->patch("/tasks/{$task->id}/move", ['status' => 'archived', 'position' => 0])
            ->assertSessionHasErrors('status');
    }
}
