<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Repositories\TaskHistoryRepository;

class TaskHistoryService
{
    public function __construct(
        private TaskHistoryRepository $historyRepository,
    ) {}

    public function logCreated(Task $task, User $user): void
    {
        $this->historyRepository->create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'action' => 'created',
            'field' => null,
            'old_value' => null,
            'new_value' => null,
        ]);
    }

    public function logDeleted(Task $task, User $user): void
    {
        $this->historyRepository->create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'action' => 'deleted',
            'field' => null,
            'old_value' => null,
            'new_value' => null,
        ]);
    }

    public function logChanges(Task $task, array $original, array $changed, User $user): void
    {
        foreach ($changed as $field => $newValue) {
            $oldValue = $original[$field] ?? null;

            if ($field === 'assignee_id') {
                continue;
            }

            if ((string) $oldValue === (string) $newValue) {
                continue;
            }

            $action = $field === 'status' ? 'status_changed' : 'updated';

            $this->historyRepository->create([
                'task_id' => $task->id,
                'user_id' => $user->id,
                'action' => $action,
                'field' => $field,
                'old_value' => $oldValue,
                'new_value' => $newValue,
            ]);
        }
    }

    public function logAssigned(Task $task, ?User $oldAssignee, User $newAssignee, User $performedBy): void
    {
        $this->historyRepository->create([
            'task_id' => $task->id,
            'user_id' => $performedBy->id,
            'action' => 'assigned',
            'field' => 'assignee_id',
            'old_value' => $oldAssignee ? "{$oldAssignee->username} (id:{$oldAssignee->id})" : null,
            'new_value' => "{$newAssignee->username} (id:{$newAssignee->id})",
        ]);
    }

    public function logUnassigned(Task $task, User $oldAssignee, User $performedBy): void
    {
        $this->historyRepository->create([
            'task_id' => $task->id,
            'user_id' => $performedBy->id,
            'action' => 'unassigned',
            'field' => 'assignee_id',
            'old_value' => "{$oldAssignee->username} (id:{$oldAssignee->id})",
            'new_value' => null,
        ]);
    }

    public function getTaskHistory(Task $task): array
    {
        $histories = $this->historyRepository->listByTask($task);

        return [
            'data' => $histories,
            'meta' => $this->historyRepository->taskStats($histories),
        ];
    }

    public function getGlobalHistory(array $filters = []): array
    {
        return [
            'data' => $this->historyRepository->globalList($filters),
            'meta' => $this->historyRepository->globalStats(),
        ];
    }
}
