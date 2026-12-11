<?php

namespace Tests\Feature\Projects;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Write tests',
            'description' => null,
            'status' => 'todo',
            'priority' => 'high',
            'due_date' => null,
            'assignee_id' => null,
            ...$overrides,
        ];
    }

    public function test_a_member_can_add_a_task_to_the_bottom_of_a_column(): void
    {
        $project = Project::factory()->create();
        Task::factory()->for($project)->create(['position' => 0]);

        $this->actingAs($project->owner)
            ->post("/projects/{$project->id}/tasks", $this->payload())
            ->assertSessionHasNoErrors();

        $task = Task::where('title', 'Write tests')->firstOrFail();
        $this->assertSame(1, $task->position);
        $this->assertSame($project->owner_id, $task->created_by);
    }

    public function test_outsiders_cannot_add_tasks(): void
    {
        $project = Project::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post("/projects/{$project->id}/tasks", $this->payload())
            ->assertForbidden();
    }

    public function test_the_assignee_must_be_a_project_member(): void
    {
        $project = Project::factory()->create();
        $stranger = User::factory()->create();

        $this->actingAs($project->owner)
            ->post("/projects/{$project->id}/tasks", $this->payload(['assignee_id' => $stranger->id]))
            ->assertSessionHasErrors('assignee_id');
    }

    public function test_marking_a_task_done_sets_completed_at(): void
    {
        $task = Task::factory()->create();

        $this->actingAs($task->project->owner)
            ->put("/tasks/{$task->id}", $this->payload(['status' => 'done']))
            ->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame(TaskStatus::Done, $task->status);
        $this->assertNotNull($task->completed_at);
    }

    public function test_a_member_can_delete_a_task(): void
    {
        $task = Task::factory()->create();

        $this->actingAs($task->project->owner)->delete("/tasks/{$task->id}");
        $this->assertModelMissing($task);
    }

    public function test_outsiders_cannot_change_or_delete_tasks(): void
    {
        $task = Task::factory()->create();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->put("/tasks/{$task->id}", $this->payload())->assertForbidden();
        $this->actingAs($stranger)->delete("/tasks/{$task->id}")->assertForbidden();
        $this->actingAs($stranger)->patch("/tasks/{$task->id}/move", ['status' => 'done', 'position' => 0])->assertForbidden();
    }
}
