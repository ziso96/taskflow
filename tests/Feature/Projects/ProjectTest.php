<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_see_projects(): void
    {
        $this->get('/projects')->assertRedirect('/login');
    }

    public function test_a_user_can_create_a_project_and_becomes_its_member(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/projects', [
            'name' => 'Launch',
            'description' => 'Ship it',
            'color' => '#10b981',
        ]);

        $project = Project::firstOrFail();
        $response->assertRedirect("/projects/{$project->id}");
        $this->assertSame($user->id, $project->owner_id);
        $this->assertTrue($project->hasMember($user));
    }

    public function test_project_validation(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/projects', ['name' => '', 'color' => 'red'])
            ->assertSessionHasErrors(['name', 'color']);
    }

    public function test_index_lists_only_the_users_projects(): void
    {
        $user = User::factory()->create();
        Project::factory()->for($user, 'owner')->create(['name' => 'Mine']);
        Project::factory()->create(['name' => 'Someone else']);

        $this->actingAs($user)->get('/projects')
            ->assertInertia(fn ($page) => $page
                ->component('projects/Index')
                ->has('projects', 1)
                ->where('projects.0.name', 'Mine'));
    }

    public function test_members_can_open_the_board_and_outsiders_cannot(): void
    {
        $project = Project::factory()->create();
        $member = User::factory()->create();
        $project->members()->attach($member);

        $this->actingAs($member)->get("/projects/{$project->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('projects/Show')->where('can.delete', false));

        $this->actingAs(User::factory()->create())->get("/projects/{$project->id}")->assertForbidden();
    }

    public function test_only_the_owner_can_delete_a_project(): void
    {
        $project = Project::factory()->create();
        $member = User::factory()->create();
        $project->members()->attach($member);

        $this->actingAs($member)->delete("/projects/{$project->id}")->assertForbidden();
        $this->actingAs($project->owner)->delete("/projects/{$project->id}")->assertRedirect('/projects');
        $this->assertModelMissing($project);
    }

    public function test_the_owner_can_add_and_remove_members(): void
    {
        $project = Project::factory()->create();
        $other = User::factory()->create(['email' => 'friend@example.com']);

        $this->actingAs($project->owner)
            ->post("/projects/{$project->id}/members", ['email' => 'friend@example.com'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($project->hasMember($other));

        $this->actingAs($project->owner)
            ->post("/projects/{$project->id}/members", ['email' => 'friend@example.com'])
            ->assertSessionHasErrors('email');

        $this->actingAs($project->owner)->delete("/projects/{$project->id}/members/{$other->id}");
        $this->assertFalse($project->hasMember($other));
    }

    public function test_the_owner_cannot_be_removed(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($project->owner)
            ->delete("/projects/{$project->id}/members/{$project->owner_id}")
            ->assertSessionHasErrors('member');
    }
}
