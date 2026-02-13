<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Repositories\TaskRepository;
use App\Repositories\UserRepository;

class TaskService
{
    public function __construct(
        private TaskRepository $taskRepository,
        private UserRepository $userRepository,
        private TaskHistoryService $historyService,
    ) {}

    public function list(array $filters, User $user): array
    {
        $scopeUser = $user->isUser() ? $user : null;

        return [
            'data' => $this->taskRepository->list($filters, $scopeUser),
            'meta' => $this->taskRepository->stats($scopeUser),
        ];
    }

    public function show(Task $task): Task
    {
        return $this->taskRepository->findWithRelations($task);
    }

    public function create(array $data, User $creator): Task
    {
        $task = $this->taskRepository->create([
            'title' => $data['title'],
            'description' => $data['description'],
            'status' => $data['status'] ?? 'pending',
            'assignee_id' => $data['assignee_id'] ?? null,
            'creator_id' => $creator->id,
            'due_date' => $data['due_date'] ?? null,
        ]);

        $this->historyService->logCreated($task, $creator);

        if (!empty($data['assignee_id'])) {
            $assignee = $this->userRepository->findById($data['assignee_id']);
            if ($assignee) {
                $this->historyService->logAssigned($task, null, $assignee, $creator);
            }
        }

        return $task->load(['assignee', 'creator']);
    }

    public function update(Task $task, array $data, User $user): Task
    {
        $trackableFields = ['title', 'description', 'status', 'due_date'];
        $original = $task->only($trackableFields);

        $changed = [];
        foreach ($trackableFields as $field) {
            if (array_key_exists($field, $data)) {
                $oldVal = $field === 'due_date' && $original[$field]
                    ? $original[$field]->format('Y-m-d')
                    : $original[$field];
                $newVal = $data[$field];

                if ((string) $oldVal !== (string) $newVal) {
                    $changed[$field] = $newVal;
                }
            }
        }

        if (!empty($changed)) {
            $originalStrings = [];
            foreach ($changed as $field => $newValue) {
                $originalStrings[$field] = $field === 'due_date' && $original[$field]
                    ? $original[$field]->format('Y-m-d')
                    : $original[$field];
            }

            $this->taskRepository->update($task, $data);
            $this->historyService->logChanges($task, $originalStrings, $changed, $user);
        }

        return $task->fresh(['assignee', 'creator']);
    }

    public function delete(Task $task, User $user): void
    {
        $this->historyService->logDeleted($task, $user);
        $this->taskRepository->delete($task);
    }

    public function assign(Task $task, User $assignee, User $performedBy): Task
    {
        $oldAssignee = $task->assignee;
        $this->taskRepository->update($task, ['assignee_id' => $assignee->id]);
        $this->historyService->logAssigned($task, $oldAssignee, $assignee, $performedBy);

        return $task->fresh(['assignee', 'creator']);
    }

    public function unassign(Task $task, User $performedBy): Task
    {
        $oldAssignee = $task->assignee;
        if ($oldAssignee) {
            $this->taskRepository->update($task, ['assignee_id' => null]);
            $this->historyService->logUnassigned($task, $oldAssignee, $performedBy);
        }

        return $task->fresh(['assignee', 'creator']);
    }

    public function isAssigneeActive(int $userId): bool
    {
        $user = $this->userRepository->findById($userId);

        return $user && $user->isActive();
    }
}
