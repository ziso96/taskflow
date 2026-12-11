<?php

namespace App\Http\Controllers;

use App\Actions\MoveTask;
use App\Enums\TaskStatus;
use App\Http\Requests\MoveTaskRequest;
use App\Http\Requests\TaskRequest;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;

class TaskController extends Controller
{
    public function store(TaskRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $task = new Task($request->validated());
        $task->created_by = $request->user()->id;
        // New tasks go to the bottom of their column.
        $task->position = $project->tasks()->where('status', $task->status)->max('position') + 1;
        $project->tasks()->save($task);

        return back()->with('success', 'Task added.');
    }

    public function update(TaskRequest $request, Task $task, MoveTask $move): RedirectResponse
    {
        $this->authorize('update', $task);

        $data = $request->validated();
        $status = TaskStatus::from($data['status']);
        $task->update(collect($data)->except('status')->all());

        // A status change from the edit dialog puts the task at the bottom of the new column.
        if ($status !== $task->status) {
            $move->handle($task, $status, PHP_INT_MAX);
        }

        return back()->with('success', 'Task saved.');
    }

    public function move(MoveTaskRequest $request, Task $task, MoveTask $move): RedirectResponse
    {
        $move->handle($task, TaskStatus::from($request->validated('status')), (int) $request->validated('position'));

        return back();
    }

    public function destroy(Task $task): RedirectResponse
    {
        $this->authorize('delete', $task);
        $task->delete();

        return back()->with('success', 'Task deleted.');
    }
}
