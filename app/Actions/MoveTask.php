<?php

namespace App\Actions;

use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Support\Facades\DB;

/**
 * Moves a task to a column (status) and index on its project's board,
 * then renumbers the positions of both affected columns as 0, 1, 2, …
 */
class MoveTask
{
    public function handle(Task $task, TaskStatus $status, int $position): Task
    {
        return DB::transaction(function () use ($task, $status, $position) {
            $from = $task->status;

            $column = Task::query()
                ->where('project_id', $task->project_id)
                ->where('status', $status)
                ->whereKeyNot($task->getKey())
                ->orderBy('position')
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            $position = max(0, min($position, count($column)));
            array_splice($column, $position, 0, [$task->getKey()]);

            $task->status = $status;
            $task->position = $position;
            $task->save();

            $this->renumber($column);

            if ($from !== $status) {
                $this->renumber(Task::query()
                    ->where('project_id', $task->project_id)
                    ->where('status', $from)
                    ->orderBy('position')
                    ->pluck('id')
                    ->all());
            }

            return $task->refresh();
        });
    }

    /** @param list<int> $ids */
    private function renumber(array $ids): void
    {
        foreach ($ids as $index => $id) {
            Task::whereKey($id)->where('position', '!=', $index)->update(['position' => $index]);
        }
    }
}
