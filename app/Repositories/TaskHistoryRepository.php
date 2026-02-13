<?php

namespace App\Repositories;

use App\Models\Task;
use App\Models\TaskHistory;
use Illuminate\Database\Eloquent\Collection;

class TaskHistoryRepository
{
    public function create(array $data): TaskHistory
    {
        return TaskHistory::create($data);
    }

    public function listByTask(Task $task): Collection
    {
        return $task->histories()->with('user')->orderBy('created_at', 'desc')->get();
    }

    public function globalList(array $filters = []): Collection
    {
        $query = TaskHistory::with(['user', 'task']);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('task', function ($tq) use ($search) {
                    $tq->where('title', 'like', "%{$search}%");
                })
                ->orWhereHas('user', function ($uq) use ($search) {
                    $uq->where('username', 'like', "%{$search}%");
                })
                ->orWhere('action', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function globalStats(): array
    {
        return [
            'total_events' => TaskHistory::count(),
            'tasks_created' => TaskHistory::where('action', 'created')->count(),
            'status_changes' => TaskHistory::where('action', 'status_changed')->count(),
            'assignments' => TaskHistory::where('action', 'assigned')->count(),
        ];
    }

    public function taskStats(Collection $histories): array
    {
        return [
            'total_events' => $histories->count(),
            'participants' => $histories->pluck('user_id')->unique()->filter()->count(),
            'status_changes' => $histories->where('action', 'status_changed')->count(),
        ];
    }
}
