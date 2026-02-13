<?php

namespace App\Repositories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class TaskRepository
{
    public function create(array $data): Task
    {
        return Task::create($data);
    }

    public function update(Task $task, array $data): Task
    {
        $task->update($data);

        return $task->fresh(['assignee', 'creator']);
    }

    public function delete(Task $task): void
    {
        $task->delete();
    }

    public function findWithRelations(Task $task): Task
    {
        return $task->load(['assignee', 'creator', 'comments.user', 'histories.user']);
    }

    public function list(array $filters = [], ?User $scopeUser = null): Collection
    {
        $query = Task::with(['assignee', 'creator']);

        $this->applyUserScope($query, $scopeUser);
        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function stats(?User $scopeUser = null): array
    {
        $query = Task::query();
        $this->applyUserScope($query, $scopeUser);

        return [
            'total' => (clone $query)->count(),
            'pending' => (clone $query)->where('status', 'pending')->count(),
            'in_progress' => (clone $query)->where('status', 'in_progress')->count(),
            'done' => (clone $query)->where('status', 'done')->count(),
        ];
    }

    private function applyUserScope(Builder $query, ?User $scopeUser): void
    {
        if ($scopeUser && $scopeUser->isUser()) {
            $query->where('assignee_id', $scopeUser->id);
        }
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['assignee_id'])) {
            $query->where('assignee_id', $filters['assignee_id']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
    }
}
