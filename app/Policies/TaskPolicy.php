<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /** A task can be changed by anyone who is a member of its project. */
    public function update(User $user, Task $task): bool
    {
        return $task->project->hasMember($user);
    }

    public function delete(User $user, Task $task): bool
    {
        return $task->project->hasMember($user);
    }
}
