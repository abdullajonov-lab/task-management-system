<?php

namespace App\Repositories;

use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Database\Eloquent\Collection;

class TaskCommentRepository
{
    public function create(array $data): TaskComment
    {
        $comment = TaskComment::create($data);

        return $comment->load('user');
    }

    public function listByTask(Task $task): Collection
    {
        return $task->comments()->with('user')->orderBy('created_at')->get();
    }
}
