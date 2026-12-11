<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $projectIds = $user->projects()->pluck('projects.id');
        $tasks = Task::whereIn('project_id', $projectIds);

        return Inertia::render('Dashboard', [
            'stats' => [
                'projects' => $projectIds->count(),
                'open' => (clone $tasks)->where('status', '!=', TaskStatus::Done)->count(),
                'overdue' => (clone $tasks)->overdue()->count(),
                'doneThisWeek' => (clone $tasks)->where('completed_at', '>=', now()->startOfWeek())->count(),
            ],
            'myTasks' => $user->assignedTasks()
                ->whereIn('project_id', $projectIds)
                ->where('status', '!=', TaskStatus::Done)
                ->with('project:id,name,color')
                ->orderByRaw('due_date is null, due_date')
                ->limit(8)
                ->get(['id', 'project_id', 'title', 'status', 'priority', 'due_date']),
            'projects' => $user->projects()
                ->withCount(['tasks', 'tasks as done_count' => fn ($q) => $q->where('status', TaskStatus::Done)])
                ->latest('projects.updated_at')
                ->limit(6)
                ->get(['projects.id', 'name', 'color']),
        ]);
    }
}
