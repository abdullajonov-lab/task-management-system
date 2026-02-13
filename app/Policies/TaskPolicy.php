<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // all authenticated users, scoping handled in controller
    }

    public function view(User $user, Task $task): bool
    {
        if ($user->isAdmin() || $user->isManager()) {
            return true;
        }

        return $task->assignee_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function update(User $user, Task $task): bool
    {
        if ($user->isAdmin() || $user->isManager()) {
            return true;
        }

        // Regular user can only update status of their assigned tasks
        return $task->assignee_id === $user->id;
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function assign(User $user, Task $task): bool
    {
        return $user->isAdmin() || $user->isManager();
    }
}
