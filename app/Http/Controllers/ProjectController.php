<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('projects/Index', [
            'projects' => $request->user()->projects()
                ->with('owner:id,name')
                ->withCount(['members', 'tasks', 'tasks as done_count' => fn ($q) => $q->where('status', TaskStatus::Done)])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $project = new Project($request->validated());
        $project->owner_id = $request->user()->id;
        $project->save();

        return to_route('projects.show', $project)->with('success', 'Project created.');
    }

    public function show(Request $request, Project $project): Response
    {
        $this->authorize('view', $project);

        return Inertia::render('projects/Show', [
            'project' => $project->only('id', 'name', 'description', 'color', 'owner_id'),
            'members' => $project->members()->orderBy('name')->get(['users.id', 'name', 'email']),
            'tasks' => $project->tasks()
                ->with('assignee:id,name')
                ->orderBy('position')
                ->get(['id', 'project_id', 'assignee_id', 'title', 'description', 'status', 'priority', 'position', 'due_date']),
            'statuses' => TaskStatus::options(),
            'priorities' => TaskPriority::options(),
            'can' => [
                'delete' => $request->user()->can('delete', $project),
                'manageMembers' => $request->user()->can('manageMembers', $project),
            ],
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);
        $project->update($request->validated());

        return back()->with('success', 'Project updated.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);
        $project->delete();

        return to_route('projects.index')->with('success', 'Project deleted.');
    }
}
