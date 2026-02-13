<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskHistoryResource;
use App\Models\Task;
use App\Services\TaskHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Vazifa tarixi
 */
class TaskHistoryController extends Controller
{
    public function __construct(
        private TaskHistoryService $historyService,
    ) {}

    /**
     * Vazifa tarixi
     * @urlParam task integer required Example: 1
     */
    public function taskHistory(Request $request, Task $task): JsonResponse
    {
        $user = $request->user();

        if ($user->isUser() && $task->assignee_id !== $user->id) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => 'Bu vazifani ko\'rish huquqingiz yo\'q.'],
            ], 403);
        }

        $result = $this->historyService->getTaskHistory($task);

        return response()->json([
            'success' => true,
            'data' => TaskHistoryResource::collection($result['data']),
            'meta' => $result['meta'],
        ]);
    }

    /**
     * Global tarix (Admin)
     * @queryParam search string Search task/user/action. Example: assigned
     * @queryParam action string Filter action type. Example: status_changed
     */
    public function globalHistory(Request $request): JsonResponse
    {
        $result = $this->historyService->getGlobalHistory(
            $request->only(['search', 'action']),
        );

        return response()->json([
            'success' => true,
            'data' => TaskHistoryResource::collection($result['data']),
            'meta' => $result['meta'],
        ]);
    }
}
